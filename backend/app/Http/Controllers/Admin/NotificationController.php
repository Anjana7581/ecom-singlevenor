<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = AdminNotification::latest()->paginate(30);

        return view('pages.admin.notifications.index', [
            'title' => 'Notifications',
            'notifications' => $notifications,
        ]);
    }

    public function readAll()
    {
        AdminNotification::where('is_read', false)->update(['is_read' => true]);

        return back();
    }
    public function read(AdminNotification $notification)
{
    $notification->update(['is_read' => true]);

    return redirect($notification->link ?: route('admin.notifications.index'));
}
}