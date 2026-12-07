<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function notifications() { return view('profile.notifications'); }

    public function updateNotifications(Request $r)
    {
        $r->user()->update([
            'notify_visual' => $r->boolean('notify_visual'),
            'notify_sound' => $r->boolean('notify_sound'),
            'notify_appointments' => $r->boolean('notify_appointments'),
            'notify_tasks' => $r->boolean('notify_tasks'),
            'notify_chat' => $r->boolean('notify_chat'),
        ]);

        return back()->with('ok', 'تم حفظ تفضيلات الإشعارات');
    }

    public function password() { return view('profile.password'); }

    /** Any logged-in user changes his own password (current password is verified first). */
    public function updatePassword(Request $r)
    {
        $d = $r->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (! Hash::check($d['current_password'], $r->user()->password)) {
            return back()->withErrors(['current_password' => 'كلمة المرور الحالية غير صحيحة'])->withInput();
        }

        $r->user()->update(['password' => $d['password']]);

        return back()->with('ok', 'تم تغيير كلمة المرور بنجاح');
    }
}
