<?php

namespace App\Services;

use App\Models\GoogleIndexingLog;
use App\Models\Setting;
use Google\Client as GoogleClient;
use Google\Service\Indexing as GoogleIndexing;
use Google\Service\Indexing\PublishUrlNotificationResponse;
use Google\Service\Indexing\UrlNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class GoogleIndexingService
{
    public const DAILY_QUOTA_LIMIT = 200;

    /**
     * Resolve canonical public URL for Google Indexing (never sends 127.0.0.1 / localhost).
     */
    public function buildPublicUrl(string $relativePath): string
    {
        $cleanPath = '/' . ltrim($relativePath, '/');
        $appUrl = rtrim((string) config('app.url', 'https://wismaindo.com'), '/');

        if ($appUrl === '' || $this->isLocalUrl($appUrl)) {
            $appUrl = 'https://wismaindo.com';
        }

        return $appUrl . $cleanPath;
    }

    /**
     * Check whether the Service Account JSON credential exists and is readable.
     */
    public function resolveServiceAccountPath(): ?string
    {
        $primary = storage_path('app/google/service-account.json');
        if (is_file($primary) && is_readable($primary)) {
            return $primary;
        }

        $legacy = base_path('wismaindo-504816-f6014a87c478.json');
        if (is_file($legacy) && is_readable($legacy)) {
            return $legacy;
        }

        return null;
    }

    /**
     * Count real API calls used today (excludes local dry-run skips where status_code = 0).
     */
    public function getQuotaUsedToday(): int
    {
        try {
            return GoogleIndexingLog::whereDate('created_at', today())
                ->where('status_code', '>', 0)
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Safely submit a single URL to Google Indexing API (used by Model Observers).
     * Never throws exceptions so saving Articles or Listings always succeeds.
     *
     * @return array{success:bool,status_code:int,message:string}
     */
    public function submitSingle(string $url, string $actionType = 'URL_UPDATED', string $source = 'auto'): array
    {
        $actionType = in_array($actionType, ['URL_UPDATED', 'URL_DELETED'], true)
            ? $actionType
            : 'URL_UPDATED';

        try {
            if (str_starts_with($source, 'auto') && Setting::getValue('g_index_auto_enabled', '1') === '0') {
                return [
                    'success' => false,
                    'status_code' => 0,
                    'message' => 'Auto-Indexing nonaktif di pengaturan.',
                ];
            }

            // Skip live API call on localhost / non-production unless explicitly allowed
            if (str_starts_with($source, 'auto') && $this->isLocalEnvironment() && Setting::getValue('g_index_allow_local', '0') !== '1') {
                $msg = '[Auto-Index Localhost] Dilewati di lingkungan lokal; otomatis terkirim ke Google saat berjalan di produksi.';
                $this->recordLog($url, $actionType, $source, 0, $msg);

                return [
                    'success' => true,
                    'status_code' => 0,
                    'message' => $msg,
                ];
            }

            if ($this->getQuotaUsedToday() >= self::DAILY_QUOTA_LIMIT) {
                $msg = 'Kuota harian Google Indexing API (200 request/hari) telah tercapai.';
                $this->recordLog($url, $actionType, $source, 429, $msg);

                return [
                    'success' => false,
                    'status_code' => 429,
                    'message' => $msg,
                ];
            }

            $clientResult = $this->buildAuthenticatedClient();
            if (!$clientResult['ok']) {
                $this->recordLog($url, $actionType, $source, 500, $clientResult['message']);
                return [
                    'success' => false,
                    'status_code' => 500,
                    'message' => $clientResult['message'],
                ];
            }

            /** @var GoogleClient $client */
            $client = $clientResult['client'];
            $indexingService = new GoogleIndexing($client);

            $notification = new UrlNotification();
            $notification->setUrl($url);
            $notification->setType($actionType);

            $indexingService->urlNotifications->publish($notification);

            $this->recordLog($url, $actionType, $source, 200, 'Success');

            return [
                'success' => true,
                'status_code' => 200,
                'message' => 'Success',
            ];
        } catch (\Google\Service\Exception $e) {
            $status = (int) ($e->getCode() ?: 500);
            $msg = mb_substr($e->getMessage(), 0, 1000);
            $this->recordLog($url, $actionType, $source, $status, $msg);
            Log::warning("Google Indexing API error ({$source}) for {$url}: {$msg}");

            return [
                'success' => false,
                'status_code' => $status,
                'message' => $msg,
            ];
        } catch (\Throwable $e) {
            $msg = mb_substr($e->getMessage(), 0, 1000);
            $this->recordLog($url, $actionType, $source, 500, $msg);
            Log::warning("Google Indexing exception ({$source}) for {$url}: {$msg}");

            return [
                'success' => false,
                'status_code' => 500,
                'message' => $msg,
            ];
        }
    }

    /**
     * Submit batch URLs (used by Admin Bulk Manager).
     *
     * @param  array<int, string>  $urls
     * @return array{success:bool,message:string,success_count:int,fail_count:int}
     */
    public function submitBatch(array $urls, string $actionType = 'URL_UPDATED', string $source = 'manual:bulk'): array
    {
        $actionType = in_array($actionType, ['URL_UPDATED', 'URL_DELETED'], true)
            ? $actionType
            : 'URL_UPDATED';

        $urls = array_values(array_filter(array_map('trim', $urls)));
        if (count($urls) === 0) {
            return [
                'success' => false,
                'message' => 'Tidak ada URL valid yang diberikan.',
                'success_count' => 0,
                'fail_count' => 0,
            ];
        }

        if ($this->getQuotaUsedToday() >= self::DAILY_QUOTA_LIMIT) {
            return [
                'success' => false,
                'message' => 'Kuota harian Google Indexing API (200 requests) telah habis untuk hari ini.',
                'success_count' => 0,
                'fail_count' => count($urls),
            ];
        }

        if (count($urls) > 100) {
            $urls = array_slice($urls, 0, 100);
        }

        $clientResult = $this->buildAuthenticatedClient();
        if (!$clientResult['ok']) {
            return [
                'success' => false,
                'message' => $clientResult['message'],
                'success_count' => 0,
                'fail_count' => count($urls),
            ];
        }

        /** @var GoogleClient $client */
        $client = $clientResult['client'];
        $indexingService = new GoogleIndexing($client);
        $client->setUseBatch(true);
        $batch = $indexingService->createBatch();

        foreach ($urls as $index => $url) {
            $urlNotification = new UrlNotification();
            $urlNotification->setUrl($url);
            $urlNotification->setType($actionType);

            $requestObj = $indexingService->urlNotifications->publish($urlNotification);
            $batch->add($requestObj, 'req_' . $index);
        }

        try {
            $results = $batch->execute();
            $successCount = 0;
            $failCount = 0;

            foreach ($urls as $index => $url) {
                $responseId = 'response-req_' . $index;
                $res = $results[$responseId] ?? null;

                $status = 500;
                $msg = 'Unknown error';

                if ($res instanceof \Google\Service\Exception) {
                    $status = (int) ($res->getCode() ?: 500);
                    $msg = mb_substr($res->getMessage(), 0, 1000);
                    $failCount++;
                } elseif ($res instanceof PublishUrlNotificationResponse) {
                    $status = 200;
                    $msg = 'Success';
                    $successCount++;
                } else {
                    $failCount++;
                }

                $this->recordLog($url, $actionType, $source, $status, $msg);
            }

            return [
                'success' => true,
                'message' => "Proses submit selesai. {$successCount} sukses, {$failCount} gagal.",
                'success_count' => $successCount,
                'fail_count' => $failCount,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                'success_count' => 0,
                'fail_count' => count($urls),
            ];
        }
    }

    /**
     * Build configured Google Client using Service Account JSON or OAuth token.
     *
     * @return array{ok:bool,client?:GoogleClient,message:string}
     */
    protected function buildAuthenticatedClient(): array
    {
        $mode = Setting::getValue('g_index_auth_mode', 'json');

        if ($mode === 'json') {
            $jsonPath = $this->resolveServiceAccountPath();
            if (!$jsonPath) {
                return [
                    'ok' => false,
                    'message' => 'File JSON Service Account tidak ditemukan. Silakan upload terlebih dahulu.',
                ];
            }

            $client = new GoogleClient();
            $client->setAuthConfig($jsonPath);
            $client->addScope(GoogleIndexing::INDEXING);

            return ['ok' => true, 'client' => $client, 'message' => 'OK'];
        }

        $clientId = Setting::getValue('google_client_id');
        $clientSecret = Setting::getValue('google_client_secret');
        if (!$clientId || !$clientSecret) {
            return [
                'ok' => false,
                'message' => 'Google Client tidak terkonfigurasi dengan benar.',
            ];
        }

        $tokenJson = Setting::getValue('g_index_access_token');
        if (!$tokenJson) {
            return [
                'ok' => false,
                'message' => 'Anda belum login via OAuth.',
            ];
        }

        $client = new GoogleClient();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri(url('/auth/google-indexing/callback'));
        $client->addScope(GoogleIndexing::INDEXING);
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        $token = json_decode($tokenJson, true);
        if (!is_array($token)) {
            return [
                'ok' => false,
                'message' => 'Format token OAuth tidak valid.',
            ];
        }

        $client->setAccessToken($token);

        if ($client->isAccessTokenExpired()) {
            if ($client->getRefreshToken()) {
                $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
                Setting::setValue('g_index_access_token', json_encode($client->getAccessToken()));
            } else {
                return [
                    'ok' => false,
                    'message' => 'Token OAuth expired dan Refresh Token tidak ditemukan. Silakan Login ulang.',
                ];
            }
        }

        return ['ok' => true, 'client' => $client, 'message' => 'OK'];
    }

    protected function recordLog(string $url, string $actionType, string $source, int $statusCode, string $message): void
    {
        try {
            $data = [
                'url' => mb_substr($url, 0, 500),
                'action_type' => $actionType,
                'status_code' => $statusCode,
                'response_message' => mb_substr($message, 0, 1000),
            ];

            if (Schema::hasColumn('google_indexing_logs', 'source')) {
                $data['source'] = mb_substr($source, 0, 50);
            }

            GoogleIndexingLog::create($data);
        } catch (\Throwable $e) {
            Log::warning('Failed to persist GoogleIndexingLog: ' . $e->getMessage());
        }
    }

    protected function isLocalEnvironment(): bool
    {
        if (app()->environment(['local', 'testing'])) {
            return true;
        }

        return $this->isLocalUrl((string) config('app.url', ''));
    }

    protected function isLocalUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local');
    }
}
