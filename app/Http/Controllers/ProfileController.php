<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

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
}
