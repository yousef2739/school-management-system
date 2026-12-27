<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolProfile extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->routeIs('students.update') ? 'student' : 'teacher';

        return $this->user()?->role === 'admin' && $this->route($role)?->role === $role;
    }

    public function rules(): array
    {
        $account = $this->route('student') ?? $this->route('teacher');

        return [
            'fName' => ['required', 'string', 'max:15'],
            'lName' => ['required', 'string', 'max:15'],
            'father' => ['required', 'string', 'max:15'],
            'mother' => ['required', 'string', 'max:15'],
            'address' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'digits:8', Rule::unique('users', 'phone')->ignore($account)],
            'birthdate' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account)],
            'genderID' => ['required', 'integer', 'exists:genders,genderID'],
            'nationalityID' => ['required', 'integer', 'exists:nationalities,nationalityID'],
        ];
    }
}
