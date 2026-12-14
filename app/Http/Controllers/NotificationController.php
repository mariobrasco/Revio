<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAllRead(Request $request, NotificationService $notificationService): RedirectResponse
    {
        $notificationService->markAllRead($request->user());

        return back()->with('toast_ok', 'Semua notifikasi ditandai telah dibaca.');
    }
}
