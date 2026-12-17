<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ImageWebpService;
use App\Services\PushNotificationDispatcher;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function create()
    {
        $users = User::select(['id', 'name', 'email'])->orderBy('name')->get();
        $totalUsers = $users->count();
        return view('admin.notifications.create', compact('users', 'totalUsers'));
    }

    public function store(Request $request, PushNotificationDispatcher $dispatcher)
    {
        $request->validate([
            'target'     => 'required|in:all,specific',
            'user_ids'   => 'required_if:target,specific|array',
            'user_ids.*' => 'integer|exists:users,id',
            'title'      => 'required|string|max:255',
            'message'    => 'required|string',
            'url'        => 'nullable|url|max:500',
            'image'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'send_email' => 'nullable|boolean',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = app(ImageWebpService::class)->storePublicUrl($request->file('image'), 'notifications', 1200, 82);
        }

        // Default true: send simultaneously to In-App + Email unless explicitly unchecked
        $sendEmail = $request->has('send_email_control')
            ? $request->boolean('send_email')
            : true;

        $summary = $dispatcher->dispatch(
            (string) $request->input('target'),
            (array) $request->input('user_ids', []),
            [
                'title'   => (string) $request->input('title'),
                'message' => (string) $request->input('message'),
                'image'   => $imagePath,
                'url'     => $request->filled('url') ? (string) $request->input('url') : null,
            ],
            $sendEmail
        );

        $emailSuccessCount = $summary['email_sent'] + $summary['email_queued'];
        $emailLabel = $summary['email_queued'] > 0
            ? "{$summary['email_queued']} email masuk antrean"
            : "{$summary['email_sent']} email terkirim ke inbox user";

        $successMessage = "Notifikasi berhasil dikirim ke {$summary['in_app_sent']} akun user (In-App)";
        if ($sendEmail) {
            $successMessage .= " dan {$emailLabel}.";
        } else {
            $successMessage .= '.';
        }

        $redirect = redirect()
            ->route('admin.notifications.create')
            ->with('success', $successMessage);

        if ($sendEmail && ($summary['email_failed'] > 0 || ($summary['email_skipped'] > 0 && $emailSuccessCount === 0))) {
            $warningMsg = "Notifikasi In-App tetap terkirim penuh ({$summary['in_app_sent']} akun), namun pengiriman email mengalami kendala ({$summary['email_failed']} gagal, {$summary['email_skipped']} dilewati).";
            if (!empty($summary['email_error'])) {
                $warningMsg .= ' Detail SMTP: ' . mb_substr($summary['email_error'], 0, 180);
            }
            $redirect->with('warning', $warningMsg);
        }

        return $redirect;
    }
}
