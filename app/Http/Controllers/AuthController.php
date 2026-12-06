<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog, User};
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin() { return view('login'); }

    /** Sign in with the employee number (1, 11584...), the e-mail address or the mobile number. */
    public function login(Request $r)
    {
        $d = $r->validate(['login' => 'required|string|max:255', 'password' => 'required']);
        $user = $this->resolve(trim($d['login']));

        if (! $user || ! Auth::attempt(['id' => $user->id, 'password' => $d['password']], $r->boolean('remember'))) {
            AuditLog::create(['action' => 'login_failed', 'model_type' => 'login:'.mb_substr($d['login'], 0, 60), 'ip' => $r->ip()]);
            return back()->withErrors(['login' => 'بيانات الدخول غير صحيحة'])->onlyInput('login');
        }

        $r->session()->regenerate();
        AuditLog::create(['user_id' => Auth::id(), 'action' => 'login', 'ip' => $r->ip()]);
        return redirect()->intended('/');
    }

    /**
     * The three identifiers can never be confused: e-mails contain "@", employee numbers are plain digits
     * starting with 1-9, mobile numbers start with 0 or +. A mobile number shared by two accounts logs nobody in.
     */
    private function resolve(string $login): ?User
    {
        if (str_contains($login, '@')) return User::where('email', mb_strtolower($login))->first();
        if (preg_match('/^[1-9][0-9]*$/', $login)) return User::where('employee_number', $login)->first();

        $phone = Phone::normalize($login);
        if (! Phone::valid($phone)) return null;

        $matches = User::where('phone', $phone)->limit(2)->get();
        return $matches->count() === 1 ? $matches->first() : null;
    }

    public function logout(Request $r)
    {
        AuditLog::create(['user_id' => Auth::id(), 'action' => 'logout', 'ip' => $r->ip()]);
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
