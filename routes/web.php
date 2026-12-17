<?php

use Illuminate\Support\Facades\Route;

// FRONT ROUTES
Route::get('/register-partner', [\App\Http\Controllers\Front\PartnerRegistrationController::class, 'create'])->name('partner.register');
Route::post('/register-partner', [\App\Http\Controllers\Front\PartnerRegistrationController::class, 'store'])->middleware('throttle:5,1')->name('partner.register.store');
Route::get('/register-partner/success', [\App\Http\Controllers\Front\PartnerRegistrationController::class, 'success'])->name('partner.register.success');

Route::get('/', [\App\Http\Controllers\Front\HomeController::class, 'index'])->name('home');
Route::get('/dijual', [\App\Http\Controllers\Front\ListingController::class, 'dijual'])->name('dijual');
Route::get('/disewakan', [\App\Http\Controllers\Front\ListingController::class, 'disewakan'])->name('disewakan');
Route::get('/properti', [\App\Http\Controllers\Front\ListingController::class, 'properti'])->name('properti');
Route::get('/barang-dan-jasa', [\App\Http\Controllers\Front\ListingController::class, 'barangJasa'])->name('barangjasa');
Route::get('/simulasi', [\App\Http\Controllers\Front\SimulasiController::class, 'index'])->name('simulasi');
Route::get('/kemampuan-cicilan', [\App\Http\Controllers\Front\SimulasiController::class, 'kemampuan'])->name('simulasi.kemampuan');
Route::get('/quran', [\App\Http\Controllers\Front\QuranController::class, 'index'])->name('quran');
Route::get('/kategori/{categorySlug}', [\App\Http\Controllers\Front\ListingController::class, 'category'])->name('category.show');
Route::get('/co-broke', [\App\Http\Controllers\Front\CoBrokeController::class, 'index'])->name('cobroke');
Route::get('/artikel', [\App\Http\Controllers\Front\ArticleController::class, 'index'])->name('articles');
Route::get('/artikel/{slug}', [\App\Http\Controllers\Front\ArticleController::class, 'show'])->name('articles.show');

Route::get('/profil/{slug}', [\App\Http\Controllers\Front\AgentController::class, 'show'])->name('agent.show');

Route::post('/iklan/{id}/lead', [\App\Http\Controllers\Front\ListingController::class, 'storeLead'])->middleware('throttle:10,1')->name('front.lead.store');
Route::post('/iklan/{id}/survey', [\App\Http\Controllers\Front\ListingController::class, 'storeSurvey'])->middleware('throttle:10,1')->name('front.survey.store');

Route::get('/privacy-policy', [\App\Http\Controllers\Front\LegalController::class, 'privacy'])->name('privacy');
Route::get('/terms-conditions', [\App\Http\Controllers\Front\LegalController::class, 'terms'])->name('terms');
Route::get('/contact', [\App\Http\Controllers\Front\LegalController::class, 'contact'])->name('contact');

Route::get('/sitemap.xml', [\App\Http\Controllers\Front\SitemapController::class, 'index']);

// Lightweight CSRF token refresh endpoint (prevents 419 Page Expired on idle login/form tabs)
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->middleware('throttle:30,1')->name('csrf.refresh');

Route::get('/page/{slug}', [\App\Http\Controllers\Front\PageController::class, 'show'])->name('page.show');

// Google Auth Routes (Outside auth middleware)
Route::get('/auth/google', [\App\Http\Controllers\Auth\GoogleController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\GoogleController::class, 'handleGoogleCallback']);


// USER DASHBOARD (Requires Auth)
Route::middleware(['auth'])->group(function () {
    Route::get('/akun', [\App\Http\Controllers\User\DashboardController::class, 'index'])->name('akun');
    Route::get('/iklan-saya', [\App\Http\Controllers\User\ListingController::class, 'index'])->name('iklan.saya')->middleware('premium.partner');
    Route::get('/iklan-favorit', [\App\Http\Controllers\User\FavoriteController::class, 'index'])->name('iklan.favorit');
    
    // Bulk Uploads
    Route::get('/bulk-uploads', [\App\Http\Controllers\User\BulkListingController::class, 'index'])->name('bulk-uploads.index');
    Route::post('/bulk-uploads', [\App\Http\Controllers\User\BulkListingController::class, 'store'])->name('bulk-uploads.store');
    Route::get('/bulk-uploads/template/{type}', [\App\Http\Controllers\User\BulkListingController::class, 'downloadTemplate'])->name('bulk-uploads.template');

    
    // Top Up
    Route::get('/top-up', [\App\Http\Controllers\User\TopupController::class, 'index'])->name('topup');
    Route::get('/top-up/checkout/{package}', [\App\Http\Controllers\User\TopupController::class, 'checkout'])->name('topup.checkout');
    Route::post('/top-up/process/{package}', [\App\Http\Controllers\User\TopupController::class, 'process'])->name('topup.process');

    // Partner Routes
    Route::middleware(['role:partner'])->group(function () {
        // Premium Partner Only Routes
        Route::middleware(['premium.partner'])->group(function () {
            Route::get('/partner/leads', [\App\Http\Controllers\User\PartnerController::class, 'leads'])->name('partner.leads');
            Route::get('/partner/leads/{id}', [\App\Http\Controllers\User\PartnerController::class, 'showLead'])->name('partner.leads.show');
            Route::post('/partner/leads/{id}/activity', [\App\Http\Controllers\User\PartnerController::class, 'addLeadActivity'])->name('partner.leads.activity');
            
            Route::get('/partner/surveys', [\App\Http\Controllers\User\PartnerController::class, 'surveys'])->name('partner.surveys');
            Route::post('/partner/surveys/{id}/status', [\App\Http\Controllers\User\PartnerController::class, 'updateSurveyStatus'])->name('partner.surveys.status');
            
            Route::get('/partner/statistics', [\App\Http\Controllers\User\PartnerController::class, 'statistics'])->name('partner.statistics');
            
            Route::get('/partner/whatsapp', [\App\Http\Controllers\User\PartnerController::class, 'whatsapp'])->name('partner.whatsapp');
            Route::post('/partner/whatsapp', [\App\Http\Controllers\User\PartnerController::class, 'updateWhatsapp'])->name('partner.whatsapp.update');
        });
        
        Route::get('/partner/billing', [\App\Http\Controllers\User\PartnerController::class, 'billing'])->name('partner.billing');

        // Partner Profile
        Route::get('/partner/profile', [\App\Http\Controllers\Partner\ProfileController::class, 'edit'])->name('partner.profile.edit');
        Route::put('/partner/profile', [\App\Http\Controllers\Partner\ProfileController::class, 'update'])->name('partner.profile.update');
        Route::put('/partner/profile/password', [\App\Http\Controllers\Partner\ProfileController::class, 'updatePassword'])->name('partner.profile.password');
        
        // Partner KPR
        Route::middleware(['premium.partner'])->group(function () {
            Route::get('/partner/kpr', function () {
                return view('user.partner.kpr.index');
            })->name('partner.kpr');
        });

        // Partner Billing / Subscription
        Route::get('/partner/billing/checkout/{package}', [\App\Http\Controllers\User\PartnerSubscriptionController::class, 'checkout'])->name('partner.billing.checkout');
        Route::post('/partner/billing/process/{package}', [\App\Http\Controllers\User\PartnerSubscriptionController::class, 'process'])->name('partner.billing.process');
        Route::get('/partner/billing/upload-proof/{transaction}', [\App\Http\Controllers\User\PartnerSubscriptionController::class, 'uploadProof'])->name('partner.billing.upload_proof');
        Route::post('/partner/billing/upload-proof/{transaction}', [\App\Http\Controllers\User\PartnerSubscriptionController::class, 'storeProof'])->name('partner.billing.store_proof');

    });
    Route::get('/top-up/waiting/{transaction}', [\App\Http\Controllers\User\TopupController::class, 'waiting'])->name('topup.waiting');
    Route::get('/top-up/upload-proof/{transaction}', [\App\Http\Controllers\User\TopupController::class, 'uploadProof'])->name('topup.upload_proof');
    Route::post('/top-up/upload-proof/{transaction}', [\App\Http\Controllers\User\TopupController::class, 'storeProof'])->name('topup.store_proof');
    
    Route::get('/transaksi', [\App\Http\Controllers\User\TransactionController::class, 'index'])->name('transaksi');
    
    // Listing Promotions (Sundul / Premium)
    Route::get('/promosi-iklan/{listing}/paket', [\App\Http\Controllers\User\ListingPromotionController::class, 'packages'])->name('listing_promotions.packages');
    Route::get('/promosi-iklan/{listing}/checkout/{package}', [\App\Http\Controllers\User\ListingPromotionController::class, 'checkout'])->name('listing_promotions.checkout');
    Route::post('/promosi-iklan/{listing}/process/{package}', [\App\Http\Controllers\User\ListingPromotionController::class, 'process'])->name('listing_promotions.process');
    Route::get('/promosi-iklan/upload-proof/{transaction}', [\App\Http\Controllers\User\ListingPromotionController::class, 'uploadProof'])->name('listing_promotions.upload_proof');
    Route::post('/promosi-iklan/upload-proof/{transaction}', [\App\Http\Controllers\User\ListingPromotionController::class, 'storeProof'])->name('listing_promotions.store_proof');

    // Notifications
    Route::get('/notifikasi', [\App\Http\Controllers\User\NotificationController::class, 'index'])->name('user.notifications.index');
    Route::get('/notifikasi/{id}', [\App\Http\Controllers\User\NotificationController::class, 'show'])->name('user.notifications.show');
    Route::post('/notifications/{id}/mark-read', [\App\Http\Controllers\NotificationCenterController::class, 'markRead'])->name('notifications.markRead');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationCenterController::class, 'readAll'])->name('notifications.readAll');

    // Verified only
    Route::middleware(['verified'])->group(function () {
        Route::get('/user/profile/edit', [\App\Http\Controllers\User\ProfileController::class, 'edit'])->name('user.profile.edit');
        Route::put('/user/profile/update', [\App\Http\Controllers\User\ProfileController::class, 'update'])->name('user.profile.update');
        Route::post('/user/profile/reset-password-link', [\App\Http\Controllers\User\ProfileController::class, 'sendPasswordResetLink'])->name('user.profile.reset-password-link');
        Route::get('/pasang-iklan', [\App\Http\Controllers\User\ListingController::class, 'create'])->name('pasang.iklan');
        Route::post('/pasang-iklan', [\App\Http\Controllers\User\ListingController::class, 'store'])->middleware('throttle:15,1')->name('pasang.iklan.store');
        Route::get('/iklan-saya/{listing}/edit', [\App\Http\Controllers\User\ListingController::class, 'edit'])->name('iklan.saya.edit');
        Route::put('/iklan-saya/{listing}', [\App\Http\Controllers\User\ListingController::class, 'update'])->name('iklan.saya.update');
        Route::delete('/iklan-saya/{listing}', [\App\Http\Controllers\User\ListingController::class, 'destroy'])->name('iklan.saya.destroy');
        Route::post('/iklan-favorit/{listing}', [\App\Http\Controllers\User\FavoriteController::class, 'store'])->name('iklan.favorit.store');
        Route::delete('/iklan-favorit/{listing}', [\App\Http\Controllers\User\FavoriteController::class, 'destroy'])->name('iklan.favorit.destroy');

        // AI Generator Route
        Route::post('/ai/generate', [\App\Http\Controllers\AiController::class, 'generate'])->name('ai.generate');
        
        // Autopost Routes
        Route::get('/autopost/auth/meta', [\App\Http\Controllers\User\AutopostController::class, 'authMeta'])->name('autopost.auth.meta');
        Route::get('/autopost/callback/meta', [\App\Http\Controllers\User\AutopostController::class, 'callbackMeta'])->name('autopost.callback.meta');
        
        Route::get('/autopost/auth/threads', [\App\Http\Controllers\User\AutopostController::class, 'authThreads'])->name('autopost.auth.threads');
        Route::get('/autopost/callback/threads', [\App\Http\Controllers\User\AutopostController::class, 'callbackThreads'])->name('autopost.callback.threads');
        Route::post('/autopost/generate-caption', [\App\Http\Controllers\User\AutopostController::class, 'generateCaption'])->name('autopost.generate');
        Route::post('/autopost/publish', [\App\Http\Controllers\User\AutopostController::class, 'publish'])->name('autopost.publish');
        Route::get('/autopost/logs', [\App\Http\Controllers\User\AutopostController::class, 'logs'])->name('autopost.logs');
    });

    // Leave Impersonation
    Route::get('/leave-impersonate', [\App\Http\Controllers\Admin\UserController::class, 'leaveImpersonate'])->name('leave-impersonate');

    // Push Subscriptions
    Route::post('/push/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'store'])->name('push.subscribe');
});

Route::middleware(['auth', \Spatie\Permission\Middleware\RoleMiddleware::class . ':admin|site_moderator'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // Settings
    Route::get('/settings/general', [\App\Http\Controllers\Admin\SettingController::class, 'general'])->name('settings.general');
    Route::post('/settings/general', [\App\Http\Controllers\Admin\SettingController::class, 'saveGeneral'])->name('settings.general.save');
    Route::post('/settings/general/footer-logos', [\App\Http\Controllers\Admin\SettingController::class, 'storeFooterLogo'])->name('settings.footer_logo.store');
    Route::post('/settings/general/footer-logos/{logo}', [\App\Http\Controllers\Admin\SettingController::class, 'destroyFooterLogo'])->name('settings.footer_logo.destroy');
    
    // Popup Widget Settings
    Route::get('/settings/popup', [\App\Http\Controllers\Admin\PopupWidgetController::class, 'edit'])->name('settings.popup.edit');
    Route::post('/settings/popup', [\App\Http\Controllers\Admin\PopupWidgetController::class, 'update'])->name('settings.popup.save');
    
    Route::get('/settings/payment', [\App\Http\Controllers\Admin\SettingController::class, 'payment'])->name('settings.payment');
    Route::post('/settings/payment', [\App\Http\Controllers\Admin\SettingController::class, 'updatePayment'])->name('settings.payment.save');
    Route::post('/settings/payment/test', [\App\Http\Controllers\Admin\SettingController::class, 'testPaymentGateway'])->name('settings.payment.test');

    // Google Indexing API Settings
    Route::post('/settings/google-indexing/upload-json', [\App\Http\Controllers\Admin\GoogleIndexingController::class, 'uploadJson'])->name('settings.google_indexing.upload_json');
    Route::post('/settings/clear-cache', [\App\Http\Controllers\Admin\SettingController::class, 'clearCache'])->name('settings.clear_cache');
    Route::post('/settings/google-indexing/submit', [\App\Http\Controllers\Admin\GoogleIndexingController::class, 'submitUrls'])->name('settings.google_indexing.submit');
    Route::get('/auth/google-indexing/redirect', [\App\Http\Controllers\Admin\GoogleIndexingController::class, 'oauthRedirect'])->name('settings.google_indexing.oauth_redirect');
    Route::get('/auth/google-indexing/callback', [\App\Http\Controllers\Admin\GoogleIndexingController::class, 'oauthCallback'])->name('settings.google_indexing.oauth_callback');

    // Home Settings
    Route::get('/settings/home', [\App\Http\Controllers\Admin\HomeSettingController::class, 'index'])->name('settings.home');
    Route::post('/settings/home/hero', [\App\Http\Controllers\Admin\HomeSettingController::class, 'updateHero'])->name('settings.home.hero');
    Route::post('/settings/home/features', [\App\Http\Controllers\Admin\HomeSettingController::class, 'updateFeaturesPanel'])->name('settings.home.features');
    Route::post('/settings/home/texts', [\App\Http\Controllers\Admin\HomeSettingController::class, 'updateSectionTexts'])->name('settings.home.texts');
    Route::post('/settings/home/banners', [\App\Http\Controllers\Admin\HomeSettingController::class, 'storeBanner'])->name('settings.home.banner.store');
    Route::delete('/settings/home/banners/{banner}', [\App\Http\Controllers\Admin\HomeSettingController::class, 'destroyBanner'])->name('settings.home.banner.destroy');
    Route::post('/settings/home/buttons', [\App\Http\Controllers\Admin\HomeSettingController::class, 'storeButton'])->name('settings.home.button.store');
    Route::delete('/settings/home/buttons/{button}', [\App\Http\Controllers\Admin\HomeSettingController::class, 'destroyButton'])->name('settings.home.button.destroy');
    Route::post('/settings/home/locations', [\App\Http\Controllers\Admin\HomeSettingController::class, 'storeLocation'])->name('settings.home.location.store');
    Route::put('/settings/home/locations/{location}', [\App\Http\Controllers\Admin\HomeSettingController::class, 'updateLocation'])->name('settings.home.location.update');
    Route::delete('/settings/home/locations/{location}', [\App\Http\Controllers\Admin\HomeSettingController::class, 'destroyLocation'])->name('settings.home.location.destroy');

    Route::post('/settings/home/testimonials', [\App\Http\Controllers\Admin\HomeSettingController::class, 'storeTestimonial'])->name('settings.home.testimonial.store');
    Route::put('/settings/home/testimonials/{testimonial}', [\App\Http\Controllers\Admin\HomeSettingController::class, 'updateTestimonial'])->name('settings.home.testimonial.update');
    Route::delete('/settings/home/testimonials/{testimonial}', [\App\Http\Controllers\Admin\HomeSettingController::class, 'destroyTestimonial'])->name('settings.home.testimonial.destroy');

    Route::post('/settings/home/bank-partners', [\App\Http\Controllers\Admin\HomeSettingController::class, 'storeBankPartner'])->name('settings.home.bank_partner.store');
    Route::put('/settings/home/bank-partners/{bankPartner}', [\App\Http\Controllers\Admin\HomeSettingController::class, 'updateBankPartner'])->name('settings.home.bank_partner.update');
    Route::delete('/settings/home/bank-partners/{bankPartner}', [\App\Http\Controllers\Admin\HomeSettingController::class, 'destroyBankPartner'])->name('settings.home.bank_partner.destroy');

    // Admin Referral Leads
    Route::get('/referrals', [\App\Http\Controllers\Admin\ReferralLeadController::class, 'index'])->name('referrals.index');
    Route::get('/referrals/create', [\App\Http\Controllers\Admin\ReferralLeadController::class, 'create'])->name('referrals.create');
    Route::post('/referrals', [\App\Http\Controllers\Admin\ReferralLeadController::class, 'store'])->name('referrals.store');

    // Admin Profile
    Route::get('/profile/edit', [\App\Http\Controllers\Admin\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/update', [\App\Http\Controllers\Admin\ProfileController::class, 'update'])->name('profile.update');

    // System Cache
    Route::match(['get', 'post'], '/system/clear-cache', [\App\Http\Controllers\Admin\SystemController::class, 'clearCache'])->name('system.clear-cache');
    
    // Users Management
    Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
    Route::post('users/update-popup', [\App\Http\Controllers\Admin\UserController::class, 'updatePopup'])->name('users.update_popup');
    Route::post('users/toggle-global-quota', [\App\Http\Controllers\Admin\UserController::class, 'toggleGlobalFreeQuota'])->name('users.toggle_global_quota');
    Route::post('/users/{user}/impersonate', [\App\Http\Controllers\Admin\UserController::class, 'impersonate'])->name('users.impersonate');
    Route::post('users/{user}/toggle-quota', [\App\Http\Controllers\Admin\UserController::class, 'toggleFreeQuota'])->name('users.toggle_quota');
    Route::post('users/{user}/add-quota', [\App\Http\Controllers\Admin\UserController::class, 'addQuota'])->name('users.add_quota');
    Route::post('users/{user}/subtract-quota', [\App\Http\Controllers\Admin\UserController::class, 'subtractQuota'])->name('users.subtract_quota');
    
    // Pages CMS
    Route::resource('pages', \App\Http\Controllers\Admin\PageController::class)->except('show');

    // Listing Categories
    Route::resource('listing-categories', \App\Http\Controllers\Admin\ListingCategoryController::class)->except(['show']);
    
    // Articles
    Route::resource('article-categories', \App\Http\Controllers\Admin\ArticleCategoryController::class);
    Route::get('articles/import', [\App\Http\Controllers\Admin\ArticleController::class, 'importForm'])->name('articles.import');
    Route::post('articles/import', [\App\Http\Controllers\Admin\ArticleController::class, 'importProcess'])->name('articles.import.process');
    Route::post('articles/upload-image', [\App\Http\Controllers\Admin\ArticleController::class, 'uploadImage'])->name('articles.upload_image');
    Route::resource('articles', \App\Http\Controllers\Admin\ArticleController::class);
    
    // Notifications
    Route::get('/notifications/create', [\App\Http\Controllers\Admin\NotificationController::class, 'create'])->name('notifications.create');
    Route::post('/notifications/store', [\App\Http\Controllers\Admin\NotificationController::class, 'store'])->name('notifications.store');

    // Partner Registrations
    Route::get('/partner-registrations', [\App\Http\Controllers\Admin\PartnerRegistrationController::class, 'index'])->name('partner_registrations.index');
    Route::get('/partner-registrations/{id}', [\App\Http\Controllers\Admin\PartnerRegistrationController::class, 'show'])->name('partner_registrations.show');
    Route::post('/partner-registrations/{id}/approve', [\App\Http\Controllers\Admin\PartnerRegistrationController::class, 'approve'])->name('partner_registrations.approve');
    Route::post('/partner-registrations/{id}/reject', [\App\Http\Controllers\Admin\PartnerRegistrationController::class, 'reject'])->name('partner_registrations.reject');
    Route::post('/partner-registrations/{id}/suspend', [\App\Http\Controllers\Admin\PartnerRegistrationController::class, 'suspend'])->name('partner_registrations.suspend');
    Route::post('/partner-registrations/{id}/unsuspend', [\App\Http\Controllers\Admin\PartnerRegistrationController::class, 'unsuspend'])->name('partner_registrations.unsuspend');
    Route::delete('/partner-registrations/{id}', [\App\Http\Controllers\Admin\PartnerRegistrationController::class, 'destroy'])->name('partner_registrations.destroy');

    // Listings
    Route::resource('listings', \App\Http\Controllers\Admin\ListingController::class);
    Route::post('listings/{listing}/approve', [\App\Http\Controllers\Admin\ListingController::class, 'approve'])->name('listings.approve');
    Route::post('listings/{listing}/reject', [\App\Http\Controllers\Admin\ListingController::class, 'reject'])->name('listings.reject');

    // Admin Legal Routes
    Route::get('/legal/privacy', [\App\Http\Controllers\Admin\LegalController::class, 'privacy'])->name('legal.privacy');
    Route::post('/legal/privacy', [\App\Http\Controllers\Admin\LegalController::class, 'updatePrivacy'])->name('legal.privacy.update');
    Route::get('/legal/terms', [\App\Http\Controllers\Admin\LegalController::class, 'terms'])->name('legal.terms');
    Route::post('/legal/terms', [\App\Http\Controllers\Admin\LegalController::class, 'updateTerms'])->name('legal.terms.update');
    Route::get('/legal/contact', [\App\Http\Controllers\Admin\LegalController::class, 'contact'])->name('legal.contact');
    Route::post('/legal/contact', [\App\Http\Controllers\Admin\LegalController::class, 'updateContact'])->name('legal.contact.update');
    
    // Topups
    Route::resource('topups', \App\Http\Controllers\Admin\TopupController::class);
    Route::post('topups/{topup}/approve', [\App\Http\Controllers\Admin\TopupController::class, 'approve'])->name('topups.approve');
    Route::post('topups/{topup}/reject', [\App\Http\Controllers\Admin\TopupController::class, 'reject'])->name('topups.reject');
    Route::resource('topup-packages', \App\Http\Controllers\Admin\TopupPackageController::class);
    
    // Partner Subscriptions
    Route::resource('partner-subscriptions', \App\Http\Controllers\Admin\PartnerSubscriptionController::class)->names([
        'index' => 'partner_subscriptions.index',
        'create' => 'partner_subscriptions.create',
        'store' => 'partner_subscriptions.store',
        'show' => 'partner_subscriptions.show',
        'edit' => 'partner_subscriptions.edit',
        'update' => 'partner_subscriptions.update',
        'destroy' => 'partner_subscriptions.destroy',
    ]);
    
    // Partner Packages
    Route::resource('partner-packages', \App\Http\Controllers\Admin\PartnerPackageController::class)->names([
        'index' => 'partner_packages.index',
        'create' => 'partner_packages.create',
        'store' => 'partner_packages.store',
        'edit' => 'partner_packages.edit',
        'update' => 'partner_packages.update',
        'destroy' => 'partner_packages.destroy',
    ]);
    Route::post('partner-packages/update-free', [\App\Http\Controllers\Admin\PartnerPackageController::class, 'updateFree'])->name('partner_packages.update_free');
    
    // Reports
    Route::get('reports', [\App\Http\Controllers\Admin\TransactionReportController::class, 'index'])->name('reports.index');
    
    Route::resource('offline-payment-methods', \App\Http\Controllers\Admin\OfflinePaymentMethodController::class)->only(['store', 'destroy']);
    
    // Listing Promotions
    Route::resource('listing-packages', \App\Http\Controllers\Admin\ListingPackageController::class)->except(['show']);
    Route::resource('listing-promotions', \App\Http\Controllers\Admin\ListingPromotionController::class)->only(['index', 'update', 'destroy']);
});

Route::get('/hapus-akun', [\App\Http\Controllers\AccountDeletionController::class, 'index'])->name('account-deletion.index');
Route::post('/hapus-akun', [\App\Http\Controllers\AccountDeletionController::class, 'request'])->middleware('throttle:5,1')->name('account-deletion.request');
Route::get('/hapus-akun/konfirmasi/{user}', [\App\Http\Controllers\AccountDeletionController::class, 'confirm'])->middleware('throttle:20,1')->name('account-deletion.confirm');
Route::post('/hapus-akun/konfirmasi/{user}', [\App\Http\Controllers\AccountDeletionController::class, 'destroy'])->middleware('throttle:5,1');

require __DIR__ . '/auth.php';

// Hardened fallback route for storage files when symlink() is disabled on shared hosting
Route::get('storage/{path}', function ($path) {
    $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
    if ($cleanPath === '' || str_contains($cleanPath, '..') || str_starts_with(basename($cleanPath), '.')) {
        abort(404);
    }

    // Block execution/serving of PHP or server config files
    $ext = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
    if (in_array($ext, ['php', 'phtml', 'phar', 'htaccess', 'env', 'sh', 'exe', 'bat', 'sql'], true)) {
        abort(403);
    }

    $baseDir = realpath(storage_path('app/public'));
    $filePath = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $cleanPath) : false;

    if (!$baseDir || !$filePath || !str_starts_with($filePath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($filePath)) {
        abort(404);
    }

    $mime = \Illuminate\Support\Facades\File::mimeType($filePath) ?: 'application/octet-stream';
    return response()->file($filePath, [
        'Content-Type' => $mime,
        'Cache-Control' => 'public, max-age=31536000',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('path', '.*');

// Dynamic Listing Route (must be at the very end to avoid capturing /admin/dashboard, /storage/*, etc)
Route::get('/{kategori}/{slug}', [\App\Http\Controllers\Front\ListingController::class, 'show'])->name('listing.show');
