<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\SchoolAccounts;
use Illuminate\Http\Request;

class AccountStatusController extends Controller
{
    public function archive(User $account, string $role)
    {
        SchoolAccounts::remove($account, $role, archiveOnly: true);

        return to_route($role.'s.show', $account)->with('status', 'Account archived.');
    }

    public function reactivate(Request $request, User $account, string $role)
    {
        $fields = $request->validate([
            'confirm_reactivation' => ['accepted'],
            'password' => ['bail', 'required', 'string', 'min:12', 'max:72', 'confirmed',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Use a password of no more than 72 bytes with no null bytes.');
                    }
                },
            ],
        ]);
        SchoolAccounts::reactivate($account, $role, $fields['password']);

        return to_route($role.'s.show', $account)->with('status', 'Account reactivated. Review class or teaching assignments separately.');
    }
}
