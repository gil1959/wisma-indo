<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * Setting keys grouped per admin General Settings tab / section.
     */
    public const SECTION_KEYS = [
        'identitas'    => ['brand_name'],
        'seo'          => ['seo_meta_title', 'seo_meta_desc', 'seo_meta_keywords',
                           'home_seo_active', 'home_seo_title', 'home_seo_left_content', 'home_seo_right_title', 'home_seo_right_content'],
        'kontak'       => ['footer_address', 'footer_phone', 'footer_email', 'footer_whatsapp',
                           'footer_tagline', 'footer_copyright', 'admin_notification_email'],
        'pembayaran'   => ['tripay_merchant_code', 'tripay_api_key', 'tripay_private_key', 'tripay_active', 'tripay_mode',
                           'xendit_api_key', 'xendit_active', 'xendit_callback_token'],
        'offline_code' => ['offline_unique_code_min', 'offline_unique_code_max'],
        'integrasi'    => ['google_login_active', 'google_client_id', 'google_client_secret', 'google_maps_api_key', 'gemini_api_key',
                           'meta_app_id', 'meta_app_secret', 'threads_app_id', 'threads_app_secret', 'autopost_status'],
        'ads'          => ['tracking_script_head', 'tracking_script_body'],
        'ad_slots'     => ['ad_slot_description_middle', 'ad_slot_description_bottom',
                           'ad_slot_article_1', 'ad_slot_article_2', 'ad_slot_article_3'],
    ];

    /**
     * Secret keys: never overwritten by an empty value and never rendered back into HTML.
     */
    public const SECRET_KEYS = [
        'tripay_api_key', 'tripay_private_key', 'xendit_api_key', 'xendit_callback_token',
        'google_client_secret', 'meta_app_secret', 'threads_app_secret',
    ];

    /**
     * Legacy route /admin/settings/payment -> General Settings, tab Pembayaran.
     */
    public function payment()
    {
        return redirect()->route('admin.settings.general')->with('active_tab', 'pembayaran');
    }

    public function updatePayment(Request $request)
    {
        $request->merge(['_active_tab' => 'pembayaran']);
        return $this->saveGeneral($request);
    }

    /**
     * Clear payment channel cache and test the connection to the active Payment Gateway.
     */
    public function testPaymentGateway()
    {
        $result = app(\App\Services\PaymentChannelService::class)->getChannels(true);

        $redirect = redirect()->route('admin.settings.general')->with('active_tab', 'pembayaran');

        if (!$result['pg_enabled']) {
            return $redirect->withErrors(['Payment Gateway belum aktif atau API Key masih kosong.']);
        }

        if (empty($result['channels'])) {
            return $redirect->withErrors(['Koneksi Payment Gateway GAGAL: ' . ($result['error'] ?? 'unknown error')]);
        }

        $names = collect($result['channels'])->pluck('name')->take(12)->implode(', ');
        return $redirect->with('success', 'Koneksi ' . strtoupper((string) $result['provider']) . ' berhasil. '
            . count($result['channels']) . ' channel aktif dimuat ulang & di-cache 60 menit: ' . $names);
    }

    public function general()
    {
        $settings = Setting::pluck('value', 'key');
        $footerLogos = \App\Models\FooterLogo::orderBy('order')->get();
        $offlineMethods = \App\Models\OfflinePaymentMethod::all();
        
        // Google Indexing Stats & Logs
        $googleIndexingLogs = \App\Models\GoogleIndexingLog::latest()->take(25)->get();
        
        $totalSubmitted = \App\Models\GoogleIndexingLog::count();
        $totalSuccess = \App\Models\GoogleIndexingLog::where('status_code', 200)->count();
        $totalFailed = \App\Models\GoogleIndexingLog::where('status_code', '>', 0)->where('status_code', '!=', 200)->count();
        
        $quotaUsedToday = \App\Models\GoogleIndexingLog::whereDate('created_at', today())->where('status_code', '>', 0)->count();
        $quotaLimit = 200;

        // Data for Chart (last 7 days)
        $chartLabels = [];
        $chartSuccess = [];
        $chartFailed = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $chartLabels[] = now()->subDays($i)->translatedFormat('D');
            
            $chartSuccess[] = \App\Models\GoogleIndexingLog::whereDate('created_at', $date)->where('status_code', 200)->count();
            $chartFailed[] = \App\Models\GoogleIndexingLog::whereDate('created_at', $date)->where('status_code', '>', 0)->where('status_code', '!=', 200)->count();
        }

        $googleIndexingStats = [
            'total' => $totalSubmitted,
            'success' => $totalSuccess,
            'failed' => $totalFailed,
            'success_rate' => $totalSubmitted > 0 ? round(($totalSuccess / $totalSubmitted) * 100) : 0,
            'quota_used' => $quotaUsedToday,
            'quota_limit' => $quotaLimit,
            'chart_labels' => $chartLabels,
            'chart_success' => $chartSuccess,
            'chart_failed' => $chartFailed,
        ];

        return view('admin.settings.general', compact('settings', 'footerLogos', 'offlineMethods', 'googleIndexingLogs', 'googleIndexingStats'));
    }

    public function storeFooterLogo(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'required|image|max:2048',
            'url' => 'nullable|url|max:255',
            'order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $data['image'] = app(\App\Services\ImageWebpService::class)->storePublicUrl($request->file('image'), 'footer_logos', 800, 82);
        $data['is_active'] = $request->has('is_active');
        $data['order'] = $data['order'] ?? 0;

        \App\Models\FooterLogo::create($data);

        return redirect()->back()->with('success', 'Logo footer berhasil ditambahkan!');
    }

    public function destroyFooterLogo(\App\Models\FooterLogo $logo)
    {
        $logo->delete();
        return redirect()->back()->with('success', 'Logo footer berhasil dihapus!');
    }

    public function saveGeneral(Request $request)
    {
        $data = $request->validate([
            'brand_name'       => ['nullable', 'string', 'max:100'],
            'seo_meta_title'   => ['nullable', 'string', 'max:255'],
            'seo_meta_desc'    => ['nullable', 'string', 'max:500'],
            'seo_meta_keywords'=> ['nullable', 'string', 'max:2000'],

            // Homepage SEO Block (Above Footer)
            'home_seo_active'        => ['nullable', 'boolean'],
            'home_seo_title'         => ['nullable', 'string', 'max:255'],
            'home_seo_left_content'  => ['nullable', 'string'],
            'home_seo_right_title'   => ['nullable', 'string', 'max:255'],
            'home_seo_right_content' => ['nullable', 'string'],
            
            'footer_address'   => ['nullable', 'string', 'max:1000'],
            'footer_phone'     => ['nullable', 'string', 'max:50'],
            'footer_email'     => ['nullable', 'email', 'max:255'],
            'footer_whatsapp'  => ['nullable', 'string', 'max:30'],
            'footer_tagline'   => ['nullable', 'string', 'max:400'],
            'footer_copyright' => ['nullable', 'string', 'max:200'],
            'admin_notification_email' => ['nullable', 'email', 'max:255'],

            'site_logo'        => ['nullable', 'image', 'max:2048'],
            'site_favicon'     => ['nullable', 'file', 'mimes:ico,png,jpg,jpeg', 'max:1024'],

            'tripay_merchant_code' => ['nullable', 'string', 'max:100'],
            'tripay_api_key'       => ['nullable', 'string', 'max:255'],
            'tripay_private_key'   => ['nullable', 'string', 'max:255'],
            'tripay_active'        => ['nullable', 'boolean'],
            'tripay_mode'          => ['nullable', 'string', 'in:sandbox,production'],
            'xendit_api_key'       => ['nullable', 'string', 'max:255'],
            'xendit_active'        => ['nullable', 'boolean'],
            'xendit_callback_token'=> ['nullable', 'string', 'max:255'],
            'offline_unique_code_min' => ['nullable', 'numeric'],
            'offline_unique_code_max' => ['nullable', 'numeric'],
            
            // Integrations
            'google_login_active'  => ['nullable', 'boolean'],
            'google_client_id'     => ['nullable', 'string', 'max:255'],
            'google_client_secret' => ['nullable', 'string', 'max:255'],
            'google_maps_api_key'  => ['nullable', 'string', 'max:255'],
            'gemini_api_key'       => ['nullable', 'string', 'max:255'],

            'tracking_script_head' => ['nullable', 'string'],
            'tracking_script_body' => ['nullable', 'string'],

            // Ad Slots (Listing Detail Description - All Categories)
            'ad_slot_description_middle' => ['nullable', 'string'],
            'ad_slot_description_bottom' => ['nullable', 'string'],

            // Ad Slots (In-Article Ads)
            'ad_slot_article_1' => ['nullable', 'string'],
            'ad_slot_article_2' => ['nullable', 'string'],
            'ad_slot_article_3' => ['nullable', 'string'],

            // Social Autopost Integrations
            'meta_app_id'          => ['nullable', 'string', 'max:255'],
            'meta_app_secret'      => ['nullable', 'string', 'max:255'],
            'threads_app_id'       => ['nullable', 'string', 'max:255'],
            'threads_app_secret'   => ['nullable', 'string', 'max:255'],
            'autopost_status'      => ['nullable', 'boolean'],
        ]);

        // Only persist the keys that belong to the tab/section that was actually submitted.
        // This prevents saving e.g. the SEO tab from silently overwriting Payment Gateway
        // credentials with browser-autofilled values from hidden tabs.
        $section = (string) ($request->input('_section') ?: $request->input('_active_tab', ''));
        $sectionKeys = self::SECTION_KEYS[$section] ?? null;
        $keys = $sectionKeys ?? array_merge(...array_values(self::SECTION_KEYS));

        foreach ($keys as $key) {
            if (!$request->has($key)) {
                continue;
            }
            $value = $data[$key] ?? '';

            // Never overwrite a stored secret with an empty submission.
            if (in_array($key, self::SECRET_KEYS, true) && trim((string) $value) === '') {
                continue;
            }

            if (in_array($key, self::SECRET_KEYS, true) || in_array($key, ['tripay_merchant_code'], true)) {
                $value = trim((string) $value);
            }

            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        if ($sectionKeys === null || $section === 'pembayaran') {
            app(\App\Services\PaymentChannelService::class)->flushCache();
        }

        $webpService = app(\App\Services\ImageWebpService::class);

        if (($sectionKeys === null || $section === 'identitas') && $request->hasFile('site_logo')) {
            $logoUrl = $webpService->storePublicUrl($request->file('site_logo'), 'settings', 1000, 85);
            Setting::updateOrCreate(['key' => 'site_logo'], ['value' => $logoUrl]);
        }

        if (($sectionKeys === null || $section === 'identitas') && $request->hasFile('site_favicon')) {
            $favFile = $request->file('site_favicon');
            if (strtolower((string) $favFile->getClientOriginalExtension()) === 'ico') {
                $path = $favFile->store('public/settings');
                $favUrl = Storage::url($path);
            } else {
                $favUrl = $webpService->storePublicUrl($favFile, 'settings', 512, 85);
            }
            Setting::updateOrCreate(['key' => 'site_favicon'], ['value' => $favUrl]);
        }

        try {
            Artisan::call('view:clear');
            Artisan::call('cache:clear');
        } catch (\Throwable $e) {
            // Safe fallback if cache driver is unavailable
        }

        $redirect = redirect()->back()->with('success', 'General Settings berhasil disimpan dan cache telah dibersihkan!');
        if ($request->filled('_active_tab')) {
            $redirect->with('active_tab', $request->input('_active_tab'));
        }

        return $redirect;
    }

    public function clearCache(Request $request)
    {
        try {
            Artisan::call('view:clear');
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
        } catch (\Throwable $e) {
            return redirect()->back()->withErrors(['Gagal membersihkan cache: ' . $e->getMessage()]);
        }

        $redirect = redirect()->back()->with('success', 'Seluruh cache aplikasi (view, cache, config, route) berhasil dibersihkan!');
        if ($request->filled('_active_tab')) {
            $redirect->with('active_tab', $request->input('_active_tab'));
        }

        return $redirect;
    }
}
