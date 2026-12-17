<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\GoogleIndexingService;
use Google\Client as GoogleClient;
use Google\Service\Indexing as GoogleIndexing;
use Illuminate\Http\Request;

class GoogleIndexingController extends Controller
{
    public function uploadJson(Request $request)
    {
        $request->validate([
            'json_file' => 'required|file|mimetypes:application/json,text/plain|max:2048'
        ]);

        $file = $request->file('json_file');
        $raw = file_get_contents($file->getRealPath());
        $decoded = json_decode((string) $raw, true);

        if (!is_array($decoded) || ($decoded['type'] ?? '') !== 'service_account' || empty($decoded['private_key'])) {
            return redirect()->back()->withErrors(['File JSON bukan kredensial Google Service Account yang valid.']);
        }

        $file->storeAs('google', 'service-account.json', 'local');
        Setting::setValue('g_index_auth_mode', 'json');

        return redirect()->back()->with('success', 'File JSON Service Account berhasil diupload dan diaktifkan.');
    }

    public function oauthRedirect()
    {
        $client = $this->getGoogleClient();

        if (!$client) {
            return redirect()->back()->withErrors(['Kredensial Google Client ID dan Secret belum dikonfigurasi di tab Integrasi.']);
        }

        return redirect($client->createAuthUrl());
    }

    public function oauthCallback(Request $request)
    {
        if ($request->has('error')) {
            return redirect()->route('admin.settings.general')->withErrors(['Gagal login: ' . $request->error]);
        }

        if (!$request->has('code')) {
            return redirect()->route('admin.settings.general')->withErrors(['Kode autentikasi tidak ditemukan.']);
        }

        $client = $this->getGoogleClient();

        try {
            $token = $client->fetchAccessTokenWithAuthCode($request->code);

            if (isset($token['error'])) {
                return redirect()->route('admin.settings.general')->withErrors(['Error token: ' . $token['error_description']]);
            }

            Setting::setValue('g_index_access_token', json_encode($token));
            Setting::setValue('g_index_auth_mode', 'oauth');

            return redirect()->route('admin.settings.general')->with('success', 'Berhasil terhubung ke Google Search Console (OAuth).');
        } catch (\Exception $e) {
            return redirect()->route('admin.settings.general')->withErrors(['Gagal mengambil token: ' . $e->getMessage()]);
        }
    }

    public function submitUrls(Request $request, GoogleIndexingService $indexingService)
    {
        $request->validate([
            'urls' => 'required|string',
            'action_type' => 'required|in:URL_UPDATED,URL_DELETED'
        ]);

        $urlsRaw = explode("\n", str_replace("\r", "", (string) $request->input('urls')));
        $result = $indexingService->submitBatch($urlsRaw, (string) $request->input('action_type'), 'manual:bulk');

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
        ]);
    }

    private function getGoogleClient()
    {
        $clientId = Setting::getValue('google_client_id');
        $clientSecret = Setting::getValue('google_client_secret');

        if (!$clientId || !$clientSecret) {
            return null;
        }

        $client = new GoogleClient();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri(url('/auth/google-indexing/callback'));
        $client->addScope(GoogleIndexing::INDEXING);
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        return $client;
    }
}
