<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesSchoolUsers;
use Tests\TestCase;

class PortalSecurityTest extends TestCase
{
    use CreatesSchoolUsers, RefreshDatabase;

    public static function portalRoles(): array
    {
        return [
            'administrator' => ['admin', '/dachboard', ['/teacher', '/studentPage']],
            'teacher' => ['teacher', '/teacher', ['/dachboard', '/studentPage', '/students', '/teachers', '/classes', '/terms']],
            'student' => ['student', '/studentPage', ['/dachboard', '/teacher', '/students', '/teachers', '/classes', '/terms']],
        ];
    }

    #[DataProvider('portalRoles')]
    public function test_only_the_matching_role_can_open_each_portal(string $role, string $allowed, array $forbidden): void
    {
        $this->get($allowed)->assertRedirect(route('login'));
        $this->actingAs($this->createSchoolUser($role))->get($allowed)->assertOk();

        foreach ($forbidden as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    #[DataProvider('portalRoles')]
    public function test_login_rotates_session_and_csrf_token_and_redirects_by_role(string $role, string $destination, array $forbidden): void
    {
        $user = $this->createSchoolUser($role);
        $this->withSession(['marker' => true]);
        $session = $this->app['session']->driver();
        $oldId = $session->getId();
        $oldToken = $session->token();

        $this->from('/')->post('/login', [
            'email' => $user->email,
            'password' => 'fixture-only-password',
            'remember' => 'on',
        ])->assertRedirect($destination)->assertCookie(Auth::guard()->getRecallerName());

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldId, $session->getId());
        $this->assertNotSame($oldToken, $session->token());
        $this->get($destination)->assertOk();
    }

    public function test_invalid_credentials_and_unsupported_roles_receive_the_same_login_error(): void
    {
        $user = $this->createSchoolUser('unknown');

        foreach ([$user->email, 'unknown@example.invalid'] as $email) {
            $this->from('/')->post('/login', ['email' => $email, 'password' => 'fixture-only-password'])
                ->assertRedirect('/')
                ->assertSessionHasErrorsIn('login', ['email' => trans('auth.failed')]);
            $this->assertGuest();
        }

        $this->get('/')->assertOk()->assertSeeText(trans('auth.failed'));
    }

    public function test_login_limits_attempts_for_one_normalized_email_and_ip(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/login', ['email' => 'fixture@example.invalid', 'password' => 'incorrect-password'])
                ->assertUnprocessable();
        }

        $this->postJson('/login', ['email' => 'FIXTURE@example.invalid', 'password' => 'incorrect-password'])
            ->assertTooManyRequests()->assertHeader('Retry-After');
        $this->postJson('/login', ['email' => 'another@example.invalid', 'password' => 'incorrect-password'])
            ->assertUnprocessable();

        $this->travel(61)->seconds();
        $this->postJson('/login', ['email' => 'fixture@example.invalid', 'password' => 'incorrect-password'])
            ->assertUnprocessable();
    }

    public function test_login_limits_attempts_from_one_ip_across_different_emails(): void
    {
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->postJson('/login', ['email' => "fixture{$attempt}@example.invalid", 'password' => 'incorrect-password'])
                ->assertUnprocessable();
        }

        $this->postJson('/login', ['email' => 'other@example.invalid', 'password' => 'incorrect-password'])
            ->assertTooManyRequests();
    }

    public function test_logout_requires_post_authentication_and_a_csrf_token(): void
    {
        $this->post('/logout')->assertRedirect(route('login'));

        $student = $this->createSchoolUser('student');
        $this->actingAs($student)->withSession(['marker' => true]);
        $session = $this->app['session']->driver();
        $oldId = $session->getId();
        $oldToken = $session->token();

        // Exercise the framework's CSRF middleware, which skips checks in the testing environment.
        $this->app->instance('env', 'local');
        $this->get('/logout')->assertMethodNotAllowed();
        $this->post('/logout')->assertStatus(419);
        $this->assertAuthenticatedAs($student);

        $this->post('/logout', ['_token' => $oldToken])->assertRedirect(route('login'))->assertSessionMissing('marker');
        $this->assertGuest();
        $this->assertNotSame($oldId, $session->getId());
        $this->assertNotSame($oldToken, $session->token());
    }

    public function test_deletion_requires_an_administrator_and_the_correct_target_role(): void
    {
        $admin = $this->createSchoolUser('admin');
        $teacher = $this->createSchoolUser('teacher');
        $student = $this->createSchoolUser('student');
        $studentUrl = '/students/'.$student->getKey();
        $teacherUrl = '/teachers/'.$teacher->getKey();

        $this->delete($studentUrl)->assertRedirect(route('login'));
        $this->actingAs($teacher)->delete($studentUrl)->assertForbidden();
        $this->actingAs($student)->delete($teacherUrl)->assertForbidden();

        $this->actingAs($admin);
        $this->delete('/students/'.$teacher->getKey())->assertNotFound();
        $this->delete('/teachers/'.$student->getKey())->assertNotFound();
        $this->delete('/students/'.$admin->getKey())->assertNotFound();
        $this->delete('/teachers/'.$admin->getKey())->assertNotFound();
        $this->assertDatabaseCount('users', 3);

        $this->delete($studentUrl)->assertOk()->assertExactJson(['delete']);
        $this->delete($teacherUrl)->assertRedirect(route('teachers.index'));
        $this->assertDatabaseMissing('users', ['userID' => $student->getKey()]);
        $this->assertDatabaseMissing('users', ['userID' => $teacher->getKey()]);
        $this->assertDatabaseHas('users', ['userID' => $admin->getKey()]);
    }

    public function test_non_administrators_are_denied_before_account_lookup(): void
    {
        $this->actingAs($this->createSchoolUser('teacher'));

        $this->delete('/students/999')->assertForbidden();
        $this->delete('/teachers/999')->assertForbidden();
        $this->post('/classes', ['schoolarYear' => 2027])->assertForbidden();
        $this->post('/terms', ['termID' => 999])->assertForbidden();
    }

    public function test_standalone_image_upload_is_disabled_for_guests_and_administrators(): void
    {
        $disk = Storage::fake('local');

        $this->get('/image')->assertNotFound();
        $this->post('/image')->assertNotFound();
        $this->actingAs($this->createSchoolUser('admin'));
        $this->get('/image')->assertNotFound();
        $this->post('/image')->assertNotFound();

        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], $disk->allFiles());
    }
}
