<?php

namespace App\Services;

use App\Mail\AdminPushNotificationMail;
use App\Models\User;
use App\Notifications\PushNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PushNotificationDispatcher
{
    /**
     * Dispatch admin notification synchronously to In-App database channel
     * and Email channel (queue when configured, or safe throttled chunking on sync driver).
     *
     * @param  string  $target  'all' or 'specific'
     * @param  array<int|string>  $userIds
     * @param  array{title:string,message:string,image:?string,url:?string}  $payload
     * @param  bool  $sendEmail
     * @return array{total_users:int,in_app_sent:int,email_sent:int,email_queued:int,email_failed:int,email_skipped:int,email_error:?string}
     */
    public function dispatch(string $target, array $userIds, array $payload, bool $sendEmail = true): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $query = $this->buildRecipientQuery($target, $userIds);
        $totalUsers = (clone $query)->count();

        $summary = [
            'total_users'  => $totalUsers,
            'in_app_sent'  => 0,
            'email_sent'   => 0,
            'email_queued' => 0,
            'email_failed' => 0,
            'email_skipped'=> 0,
            'email_error'  => null,
        ];

        if ($totalUsers === 0) {
            return $summary;
        }

        $queueConnection = (string) config('queue.default', 'sync');
        $useQueue = $queueConnection !== 'sync';
        $safeHtmlMessage = HtmlSanitizer::sanitizeUserHtml((string) ($payload['message'] ?? ''));

        $notificationData = [
            'title'          => (string) ($payload['title'] ?? ''),
            'message'        => $safeHtmlMessage,
            'image'          => $payload['image'] ?? null,
            'url'            => !empty($payload['url']) ? (string) $payload['url'] : null,
            'type'           => 'admin_push',
            'sent_via_email' => $sendEmail,
        ];

        $consecutiveSmtpErrors = 0;
        $smtpCircuitBroken = false;
        $shouldThrottleSync = !$useQueue && $totalUsers > 10;

        $query->chunkById(50, function ($users) use (
            &$summary,
            &$consecutiveSmtpErrors,
            &$smtpCircuitBroken,
            $notificationData,
            $safeHtmlMessage,
            $sendEmail,
            $useQueue,
            $shouldThrottleSync
        ) {
            foreach ($users as $user) {
                // Channel 1: In-App Notification (Database -> Bell Icon & User Dashboard)
                try {
                    $user->notify(new PushNotification($notificationData));
                    $summary['in_app_sent']++;
                } catch (\Throwable $e) {
                    Log::error('In-App PushNotification failed for user #' . $user->id . ': ' . $e->getMessage());
                }

                // Channel 2: Email Notification (Inbox-Optimized Multipart HTML + Plain-Text)
                if (!$sendEmail) {
                    continue;
                }

                $email = trim((string) $user->email);
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $summary['email_skipped']++;
                    continue;
                }

                if ($smtpCircuitBroken) {
                    $summary['email_skipped']++;
                    continue;
                }

                try {
                    $mailable = new AdminPushNotificationMail(
                        (string) ($user->name ?? 'Pengguna Wismaindo'),
                        $email,
                        $notificationData['title'],
                        $safeHtmlMessage,
                        $notificationData['image'],
                        $notificationData['url']
                    );

                    if ($useQueue) {
                        Mail::to($email)->queue($mailable);
                        $summary['email_queued']++;
                    } else {
                        Mail::to($email)->send($mailable);
                        $summary['email_sent']++;
                        if ($shouldThrottleSync) {
                            // Light 100ms pacing to avoid shared-hosting SMTP rate-limit bursts
                            usleep(100000);
                        }
                    }

                    $consecutiveSmtpErrors = 0;
                } catch (\Throwable $e) {
                    $summary['email_failed']++;
                    $consecutiveSmtpErrors++;
                    if ($summary['email_error'] === null) {
                        $summary['email_error'] = $e->getMessage();
                    }
                    Log::warning('AdminPushNotificationMail failed for ' . $email . ': ' . $e->getMessage());

                    // Avoid hanging 300+ requests if SMTP host is unreachable or credentials rejected
                    if (!$useQueue && $consecutiveSmtpErrors >= 3) {
                        $smtpCircuitBroken = true;
                    }
                }
            }
        });

        return $summary;
    }

    protected function buildRecipientQuery(string $target, array $userIds): Builder
    {
        $query = User::query()->select(['id', 'name', 'email']);

        if ($target !== 'all') {
            $cleanIds = array_values(array_filter(array_map('intval', $userIds)));
            $query->whereIn('id', $cleanIds);
        }

        return $query->orderBy('id');
    }
}
