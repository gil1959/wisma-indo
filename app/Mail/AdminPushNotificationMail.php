<?php

namespace App\Mail;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminPushNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $recipientName;
    public string $recipientEmail;
    public string $notifTitle;
    public string $notifMessageHtml;
    public string $notifMessagePlain;
    public ?string $notifImageUrl;
    public string $actionUrl;
    public string $unsubscribeUrl;
    public string $brandName;
    public string $supportEmail;
    public string $siteUrl;

    public function __construct(
        string $recipientName,
        string $recipientEmail,
        string $notifTitle,
        string $notifMessageHtml,
        ?string $notifImageUrl = null,
        ?string $actionUrl = null,
        ?string $unsubscribeUrl = null
    ) {
        $this->recipientName = trim($recipientName) !== '' ? trim($recipientName) : 'Pengguna Wismaindo';
        $this->recipientEmail = trim($recipientEmail);
        $this->notifTitle = trim($notifTitle);
        $this->notifMessageHtml = $notifMessageHtml;
        $this->notifMessagePlain = $this->htmlToPlainText($notifMessageHtml);

        $baseUrl = rtrim((string) config('app.url', 'https://wismaindo.com'), '/');
        if ($baseUrl === '' || str_contains($baseUrl, '127.0.0.1') || str_contains($baseUrl, 'localhost')) {
            $baseUrl = 'https://wismaindo.com';
        }
        $this->siteUrl = $baseUrl;

        if (!empty($notifImageUrl)) {
            $this->notifImageUrl = str_starts_with($notifImageUrl, 'http://') || str_starts_with($notifImageUrl, 'https://')
                ? $notifImageUrl
                : $baseUrl . '/' . ltrim($notifImageUrl, '/');
        } else {
            $this->notifImageUrl = null;
        }

        $this->actionUrl = !empty($actionUrl) ? $actionUrl : ($baseUrl . '/notifikasi');
        $this->unsubscribeUrl = !empty($unsubscribeUrl) ? $unsubscribeUrl : ($baseUrl . '/akun');

        $this->brandName = trim((string) Setting::getValue('brand_name', 'Wismaindo')) ?: 'Wismaindo';

        $footerEmail = trim((string) Setting::getValue('footer_email', ''));
        $this->supportEmail = filter_var($footerEmail, FILTER_VALIDATE_EMAIL)
            ? $footerEmail
            : 'halo@wismaindo.com';
    }

    public function build()
    {
        $fromAddress = trim((string) config('mail.from.address', 'noreply@wismaindo.com'));
        if (!filter_var($fromAddress, FILTER_VALIDATE_EMAIL) || str_contains(strtolower($fromAddress), 'example.com')) {
            $fromAddress = 'noreply@wismaindo.com';
        }

        $cleanSubject = $this->sanitizeSubject($this->notifTitle);
        $supportEmail = $this->supportEmail;
        $unsubscribeUrl = $this->unsubscribeUrl;

        return $this
            ->from($fromAddress, $this->brandName)
            ->replyTo($supportEmail, 'Tim Support ' . $this->brandName)
            ->subject($cleanSubject)
            ->view('emails.admin_push_notification')
            ->text('emails.admin_push_notification_plain')
            ->withSwiftMessage(function ($message) use ($supportEmail, $unsubscribeUrl) {
                $headers = $message->getHeaders();
                $headers->addTextHeader(
                    'List-Unsubscribe',
                    '<mailto:' . $supportEmail . '?subject=Unsubscribe>, <' . $unsubscribeUrl . '>'
                );
                $headers->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
                $headers->addTextHeader('X-Auto-Response-Suppress', 'OOF, AutoReply');
            });
    }

    /**
     * Clean subject line to reduce spam filter triggers (excessive punctuation / ALL CAPS).
     */
    protected function sanitizeSubject(string $title): string
    {
        $subject = trim(preg_replace('/\s+/', ' ', strip_tags($title)));
        // Collapse repeated exclamation/question marks (e.g. "!!!" -> "!")
        $subject = preg_replace('/([!?]){2,}/', '$1', $subject);

        // If the entire subject is ALL CAPS and longer than 10 chars, convert to title-like case
        if (mb_strlen($subject) > 10 && mb_strtoupper($subject, 'UTF-8') === $subject) {
            $subject = mb_convert_case(mb_strtolower($subject, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        if ($subject === '') {
            $subject = 'Informasi Terbaru dari ' . $this->brandName;
        }

        return mb_substr($subject, 0, 120);
    }

    /**
     * Convert HTML notification body to readable Plain-Text for multipart/alternative deliverability.
     */
    protected function htmlToPlainText(string $html): string
    {
        $text = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6])\b[^>]*>/i', "\n", $html);
        $text = preg_replace('/<li\b[^>]*>/i', "- ", $text);
        $text = strip_tags((string) $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim($text);
    }
}
