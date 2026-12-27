<?php

namespace App\Http\Controllers;

use App\Support\SchoolAccounts;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $fields = $request->validateWithBag('login', [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $authenticated = Auth::attemptWhen(
            $fields,
            fn ($user) => in_array($user->role, ['admin', 'teacher', 'student'], true),
            $request->boolean('remember'),
        );

        if (! $authenticated) {
            throw ValidationException::withMessages(['email' => trans('auth.failed')])->errorBag('login');
        }

        $request->session()->regenerate();
        $request->session()->put('school_account_version', SchoolAccounts::sessionVersion($request->user()));

        return to_route(match ($request->user()->role) {
            'admin' => 'admin.dashboard',
            'student' => 'student.portal',
            'teacher' => 'teacher',
        });
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    public function verifyNotice() {
        return view('auth.verify-email');
    }

    public function verifyEmail(EmailVerificationRequest $request) {
        $request->fulfill();
     
        return redirect('/dachboard');
    }

    public function resendEmail (Request $request) {
        $request->user()->sendEmailVerificationNotification();
     
        return back()->with('message', 'Verification link sent!');
    }
}
