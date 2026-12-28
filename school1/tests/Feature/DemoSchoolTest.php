<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DemoSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSchoolTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_has_recorded_history_and_distinct_generated_credentials(): void
    {
        $credentials = app(DemoSchool::class)->create();

        $this->assertCount(3, $credentials);
        $this->assertCount(3, array_unique(array_column($credentials, 'password')));
        foreach ($credentials as $account) {
            $user = User::where('email', $account['email'])->sole();
            $this->assertTrue(password_verify($account['password'], $user->password));
        }
        $this->assertDatabaseCount('academic_years', 2);
        $this->assertDatabaseCount('terms', 4);
        $this->assertDatabaseCount('student_enrollments', 66);
        $this->assertDatabaseCount('grade_enrollments', 111);
        $this->assertDatabaseHas('grades', ['grade' => 0]);
        $this->assertDatabaseHas('terms', ['termName' => 'Autumn Term', 'active' => 'yes']);
        $this->assertEquals(33, DB::table('classes')->sum('nbrStud'));
    }

    public function test_demo_command_rejects_other_databases_even_with_the_local_flag(): void
    {
        $this->artisan('school:demo')->assertFailed();
        $this->app->instance('env', 'local');
        config(['meridian.demo_enabled' => true, 'app.url' => 'http://127.0.0.1:8000']);
        $this->artisan('school:demo')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_demo_credentials_and_existing_sessions_require_local_opt_in(): void
    {
        [$admin] = app(DemoSchool::class)->create();
        $token = bin2hex(random_bytes(20));
        $credentials = ['email' => $admin['email'], 'password' => $admin['password'], '_token' => $token];
        config(['meridian.demo_enabled' => true, 'app.url' => 'http://localhost']);
        $this->app->instance('env', 'production');
        $this->withSession(['_token' => $token])->post('/login', $credentials)->assertSessionHasErrorsIn('login', 'email');
        $this->assertGuest();

        $this->app->instance('env', 'local');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.25'])->post('/login', $credentials)
            ->assertSessionHasErrorsIn('login', 'email');
        $this->assertGuest();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post('/login', $credentials)
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();

        config(['meridian.demo_enabled' => false]);
        Auth::forgetGuards();
        $this->get('/dachboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
