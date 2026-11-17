<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;

class SystemController extends Controller
{
    public function clearCache(Request $request)
    {
        // Extra safety (walau sudah di middleware)
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        try {
            Artisan::call('optimize:clear');
        } catch (\Throwable $e) {
            try { Artisan::call('cache:clear'); } catch (\Throwable $t) {}
            try { Artisan::call('view:clear'); } catch (\Throwable $t) {}
            try { Artisan::call('config:clear'); } catch (\Throwable $t) {}
            try { Artisan::call('route:clear'); } catch (\Throwable $t) {}
        }

        // Failsafe: pastikan file cache statis di bootstrap/cache terhapus secara fisik
        $cacheFiles = [
            base_path('bootstrap/cache/config.php'),
            base_path('bootstrap/cache/routes-v7.php'),
        ];
        foreach ($cacheFiles as $file) {
            if (file_exists($file)) {
                @unlink($file);
            }
        }

        $previousUrl = url()->previous();
        if ($previousUrl && !str_contains($previousUrl, '/admin/system/clear-cache')) {
            return redirect()->to($previousUrl)->with('success', 'Cache berhasil dibersihkan.');
        }

        return redirect()->route('admin.dashboard')->with('success', 'Cache berhasil dibersihkan.');
    }
}
