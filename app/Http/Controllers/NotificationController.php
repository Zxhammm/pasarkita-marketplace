<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function read(Request $request, string $id): RedirectResponse
    {
        $notif = $request->user()->notifications()->whereKey($id)->first();
        if (! $notif) {
            return back();
        }

        $notif->markAsRead();

        return redirect($notif->data['url'] ?? route('home'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
