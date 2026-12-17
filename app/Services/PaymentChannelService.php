<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Centralised loader for Payment Gateway (Tripay / Xendit) payment channels.
 *
 * - HTTP timeout 15s (was 5s, too short for Tripay production API).
 * - Successful channel lists are cached for CACHE_MINUTES (Cache::remember semantics),
 *   failures are NOT cached so the next request retries automatically.
 * - Returns diagnostic info so checkout views can tell "PG disabled" apart from
 *   "PG enabled but channel API failed".
 */
class PaymentChannelService
{
    public const CACHE_KEY = 'payment_gateway_channels_v1';
    public const CACHE_MINUTES = 60;
    public const HTTP_TIMEOUT = 15;

    /**
     * @return array{channels: array, pg_enabled: bool, error: ?string, provider: ?string, cached: bool}
     */
    public function getChannels(bool $forceRefresh = false, bool $includeXenditEwallets = false): array
    {
        $settings = $this->settings();
        $pgEnabled = $this->isPgEnabled($settings);

        if (!$pgEnabled) {
            return ['channels' => [], 'pg_enabled' => false, 'error' => null, 'provider' => null, 'cached' => false];
        }

        $cacheKey = self::CACHE_KEY . ($includeXenditEwallets ? '_ew' : '') . '_' . md5(json_encode($settings));

        if ($forceRefresh) {
            $this->flushCache();
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached['channels'])) {
            $cached['cached'] = true;
            return $cached;
        }

        $result = $this->fetch($settings, $includeXenditEwallets);

        if (!empty($result['channels'])) {
            Cache::put($cacheKey, $result, now()->addMinutes(self::CACHE_MINUTES));
        }

        $result['cached'] = false;
        return $result;
    }

    public function flushCache(): void
    {
        $settings = $this->settings();
        foreach (['', '_ew'] as $suffix) {
            Cache::forget(self::CACHE_KEY . $suffix . '_' . md5(json_encode($settings)));
        }
    }

    public function isPgEnabled(?array $settings = null): bool
    {
        $settings = $settings ?? $this->settings();
        return ($settings['tripay_active'] === '1' && $settings['tripay_api_key'] !== '')
            || ($settings['xendit_active'] === '1' && $settings['xendit_api_key'] !== '');
    }

    protected function settings(): array
    {
        $raw = Setting::whereIn('key', ['tripay_active', 'tripay_api_key', 'tripay_mode', 'xendit_active', 'xendit_api_key'])
            ->pluck('value', 'key');

        return [
            'tripay_active'  => (string) ($raw['tripay_active'] ?? '0'),
            'tripay_api_key' => trim((string) ($raw['tripay_api_key'] ?? '')),
            'tripay_mode'    => (string) ($raw['tripay_mode'] ?? '') ?: 'sandbox',
            'xendit_active'  => (string) ($raw['xendit_active'] ?? '0'),
            'xendit_api_key' => trim((string) ($raw['xendit_api_key'] ?? '')),
        ];
    }

    protected function fetch(array $settings, bool $includeXenditEwallets): array
    {
        $channels = [];
        $errors = [];
        $provider = null;

        if ($settings['tripay_active'] === '1' && $settings['tripay_api_key'] !== '') {
            $baseUrl = $settings['tripay_mode'] === 'production' ? 'https://tripay.co.id/api/' : 'https://tripay.co.id/api-sandbox/';
            try {
                $response = Http::withHeaders(['Authorization' => 'Bearer ' . $settings['tripay_api_key']])
                    ->timeout(self::HTTP_TIMEOUT)
                    ->get($baseUrl . 'merchant/payment-channel');

                $data = $response->json();
                if ($response->successful() && isset($data['data']) && is_array($data['data'])) {
                    foreach ($data['data'] as $channel) {
                        if (!empty($channel['active'])) {
                            $channels[] = [
                                'code'     => $channel['code'],
                                'name'     => $channel['name'],
                                'type'     => $channel['type'] ?? 'Tripay',
                                'logo'     => $channel['icon_url'] ?? null,
                                'provider' => 'tripay',
                            ];
                        }
                    }
                    $provider = 'tripay';
                    if (empty($channels)) {
                        $errors[] = 'Tripay: tidak ada channel aktif di akun merchant.';
                    }
                } else {
                    $msg = is_array($data) && isset($data['message']) ? $data['message'] : substr((string) $response->body(), 0, 300);
                    $errors[] = 'Tripay (HTTP ' . $response->status() . '): ' . $msg;
                    Log::error('Tripay Get Channels API Error: ' . $response->body());
                }
            } catch (\Throwable $e) {
                $errors[] = 'Tripay: ' . $e->getMessage();
                Log::error('Tripay Get Channels Exception: ' . $e->getMessage());
            }
        }

        if (empty($channels) && $settings['xendit_active'] === '1' && $settings['xendit_api_key'] !== '') {
            try {
                $vaResponse = Http::withBasicAuth($settings['xendit_api_key'], '')
                    ->timeout(self::HTTP_TIMEOUT)
                    ->get('https://api.xendit.co/available_virtual_account_banks');

                if ($vaResponse->successful() && is_array($vaResponse->json())) {
                    foreach ($vaResponse->json() as $bank) {
                        $channels[] = [
                            'code'     => 'XENDIT_' . strtoupper($bank['bank_code'] ?? $bank['code'] ?? 'VA'),
                            'name'     => ($bank['name'] ?? $bank['bank_code'] ?? 'Virtual Account') . ' (Xendit)',
                            'type'     => 'Bank Transfer',
                            'logo'     => null,
                            'provider' => 'xendit',
                        ];
                    }
                    $provider = 'xendit';
                } else {
                    $errors[] = 'Xendit (HTTP ' . $vaResponse->status() . '): ' . substr((string) $vaResponse->body(), 0, 300);
                    Log::error('Xendit Get Channels API Error: ' . $vaResponse->body());
                }

                if ($includeXenditEwallets) {
                    $ewResponse = Http::withBasicAuth($settings['xendit_api_key'], '')
                        ->timeout(self::HTTP_TIMEOUT)
                        ->get('https://api.xendit.co/ewallets');
                    if ($ewResponse->successful() && is_array($ewResponse->json())) {
                        foreach ($ewResponse->json() as $ewallet) {
                            if (isset($ewallet['ewallet_type'])) {
                                $channels[] = [
                                    'code'     => 'XENDIT_' . strtoupper($ewallet['ewallet_type']),
                                    'name'     => strtoupper($ewallet['ewallet_type']) . ' (Xendit)',
                                    'type'     => 'E-Wallet',
                                    'logo'     => null,
                                    'provider' => 'xendit',
                                ];
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                $errors[] = 'Xendit: ' . $e->getMessage();
                Log::error('Xendit Get Channels Exception: ' . $e->getMessage());
            }
        }

        return [
            'channels'   => $channels,
            'pg_enabled' => true,
            'error'      => empty($channels) ? (implode(' | ', $errors) ?: 'Channel pembayaran tidak tersedia.') : null,
            'provider'   => $provider,
        ];
    }
}
