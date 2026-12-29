<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.panel', [
            'notifications' => $request->user()->notifications()->limit(15)->get(),
        ]);
    }

    public function open(Request $request, string $id)
    {
        // dicari hanya di notifikasi milik sendiri
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect()->route('tickets.show', $notification->data['ticket_id']);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function unread(Request $request)
    {
        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
            'message' => $request->user()->unreadNotifications()->first()?->data['message'],
        ]);
    }
}