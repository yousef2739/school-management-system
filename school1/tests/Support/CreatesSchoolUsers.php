<?php

namespace Tests\Support;

use App\Models\Classe;
use App\Models\User;
use Illuminate\Support\Facades\DB;

trait CreatesSchoolUsers
{
    protected function createSchoolUser(string $role, ?Classe $classe = null, array $attributes = []): User
    {
        DB::table('genders')->insertOrIgnore(['genderID' => 1, 'genderName' => 'Fixture']);
        DB::table('nationalities')->insertOrIgnore(['nationalityID' => 1, 'nationalityName' => 'Fixture']);

        return User::forceCreate(array_replace([
            'fName' => 'Fixture',
            'lName' => 'Account',
            'father' => 'Fixture',
            'mother' => 'Fixture',
            'address' => 'Fixture',
            'phone' => fake()->unique()->numerify('########'),
            'birthdate' => '2000-01-01',
            'genderID' => 1,
            'nationalityID' => 1,
            'classeID' => $classe?->getKey(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'fixture-only-password',
            'role' => $role,
            'image' => '',
        ], $attributes));
    }
}
