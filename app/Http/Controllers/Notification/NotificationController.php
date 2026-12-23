<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** Halaman "Lihat semua" Notifikasi (PRD 21 Q11); data dari API /api/v1/notifications. */
class NotificationController extends Controller
{
    public function index(): View
    {
        return view('notifications.index', [
            'pageSize' => config('notification.page_size'),
        ]);
    }
}
