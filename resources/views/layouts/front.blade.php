<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@php
  $seoBrandName = trim((string) ($siteSettings['brand_name'] ?? 'Wismaindo')) ?: 'Wismaindo';
  $defaultSeoTitle = trim((string) ($siteSettings['seo_meta_title'] ?? '')) ?: 'Wismaindo - Situs Pasang Iklan Properti Gratis, Jual Beli Barang & Jasa Terbaik di Indonesia';
  $defaultSeoDesc = trim((string) ($siteSettings['seo_meta_desc'] ?? '')) ?: 'Wismaindo adalah platform dan aplikasi iklan properti gratis terbaik di Indonesia. Pasang iklan jual properti rumah, perumahan, jual beli barang, hingga layanan jasa profesional dengan cepat laku tanpa biaya.';
  $defaultSeoKeywords = trim((string) ($siteSettings['seo_meta_keywords'] ?? '')) ?: 'iklan properti gratis, iklan properti terbaik, iklan properti rumah, iklan agen properti, aplikasi iklan properti, iklan properti indonesia, pasang iklan properti gratis, situs iklan properti gratis, platform iklan properti gratis, iklan jual properti gratis, pasang iklan perumahan, pasang iklan gratis, pasang iklan olx, pasang iklan rumah123, pasang iklan fb, situs pasang iklan gratis, pasang iklan cepat laku, pasang iklan jual beli, pasang iklan jual barang, pasang iklan jasa, pasang iklan layanan';

  $decodeSection = function (?string $val): string {
      return trim(html_entity_decode((string) ($val ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
  };

  $resolvedMetaTitle = View::hasSection('meta_title')
      ? $decodeSection(View::getSection('meta_title'))
      : (View::hasSection('title') ? $decodeSection(View::getSection('title')) : $defaultSeoTitle);

  $resolvedMetaDesc = View::hasSection('meta_description')
      ? $decodeSection(View::getSection('meta_description'))
      : (View::hasSection('meta_desc') ? $decodeSection(View::getSection('meta_desc')) : $defaultSeoDesc);

  $resolvedMetaKeywords = View::hasSection('meta_keywords')
      ? $decodeSection(View::getSection('meta_keywords'))
      : $defaultSeoKeywords;

  $resolvedOgTitle = View::hasSection('social_title')
      ? $decodeSection(View::getSection('social_title'))
      : $resolvedMetaTitle;

  $resolvedOgDesc = View::hasSection('social_desc')
      ? $decodeSection(View::getSection('social_desc'))
      : $resolvedMetaDesc;

  $resolvedCanonical = View::hasSection('canonical')
      ? $decodeSection(View::getSection('canonical'))
      : url()->current();

  $resolvedOgType = View::hasSection('og_type')
      ? $decodeSection(View::getSection('og_type'))
      : 'website';

  $resolvedSeoImage = View::hasSection('seo_image')
      ? $decodeSection(View::getSection('seo_image'))
      : (!empty($siteSettings['site_logo']) ? asset($siteSettings['site_logo']) : asset('images/logo.png'));

  $schemaOrg = [
      '@type' => 'Organization',
      '@id' => url('/') . '#organization',
      'name' => $seoBrandName,
      'url' => url('/'),
      'logo' => [
          '@type' => 'ImageObject',
          'url' => !empty($siteSettings['site_logo']) ? asset($siteSettings['site_logo']) : asset('images/logo.png'),
      ],
      'description' => $defaultSeoDesc,
      'areaServed' => [
          '@type' => 'Country',
          'name' => 'Indonesia',
      ],
  ];
  if (!empty($siteSettings['footer_phone']) || !empty($siteSettings['footer_email'])) {
      $contactPoint = [
          '@type' => 'ContactPoint',
          'contactType' => 'customer service',
          'areaServed' => 'ID',
          'availableLanguage' => 'Indonesian',
      ];
      if (!empty($siteSettings['footer_phone'])) {
          $contactPoint['telephone'] = $siteSettings['footer_phone'];
      }
      if (!empty($siteSettings['footer_email'])) {
          $contactPoint['email'] = $siteSettings['footer_email'];
      }
      $schemaOrg['contactPoint'] = $contactPoint;
  }

  $schemaGraph = [
      '@context' => 'https://schema.org',
      '@graph' => [
          [
              '@type' => 'WebSite',
              '@id' => url('/') . '#website',
              'name' => $seoBrandName,
              'alternateName' => 'Wisma Indo',
              'url' => url('/'),
              'description' => $defaultSeoDesc,
              'inLanguage' => 'id-ID',
              'publisher' => ['@id' => url('/') . '#organization'],
              'potentialAction' => [
                  '@type' => 'SearchAction',
                  'target' => [
                      '@type' => 'EntryPoint',
                      'urlTemplate' => route('properti') . '?q={search_term_string}',
                  ],
                  'query-input' => 'required name=search_term_string',
              ],
          ],
          $schemaOrg,
      ],
  ];
@endphp
<head>
  <link rel="icon" type="image/x-icon" href="{{ isset($siteSettings['site_favicon']) && $siteSettings['site_favicon'] != '' ? asset($siteSettings['site_favicon']) : asset('favicon.ico') }}?v=4">

  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>{{ $resolvedMetaTitle }}</title>
  <meta name="description" content="{{ $resolvedMetaDesc }}">
  <meta name="keywords" content="{{ $resolvedMetaKeywords }}">
  <meta name="author" content="{{ $seoBrandName }}">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="{{ $resolvedCanonical }}">

  {{-- Open Graph --}}
  <meta property="og:type" content="{{ $resolvedOgType }}">
  <meta property="og:locale" content="id_ID">
  <meta property="og:site_name" content="{{ $seoBrandName }}">
  <meta property="og:url" content="{{ $resolvedCanonical }}">
  <meta property="og:title" content="{{ $resolvedOgTitle }}">
  <meta property="og:description" content="{{ $resolvedOgDesc }}">
  @if($resolvedSeoImage)
  <meta property="og:image" content="{{ $resolvedSeoImage }}">
  @endif

  {{-- Twitter Card --}}
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $resolvedOgTitle }}">
  <meta name="twitter:description" content="{{ $resolvedOgDesc }}">
  @if($resolvedSeoImage)
  <meta name="twitter:image" content="{{ $resolvedSeoImage }}">
  @endif

  {{-- Schema.org JSON-LD (WebSite + SearchAction & Organization) --}}
  <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
  @stack('json_ld')

  {{-- FONT --}}
  <link rel="stylesheet" href="https://fonts.bunny.net/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap">

  {{-- APP CSS via MIX --}}
  <link rel="preload" as="style" href="{{ mix('css/app.css') }}">
  <link rel="stylesheet" href="{{ mix('css/app.css') }}">

  <script defer src="{{ mix('js/app.js') }}"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>

  <meta name="csrf-token" content="{{ csrf_token() }}">

  <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css">
  <meta name="theme-color" content="#0194F3">
  <style>
    [x-cloak] { display: none !important; }
  </style>

  @if(!request()->is('hapus-akun*') && !empty($siteSettings['tracking_script_head']))
  {!! $siteSettings['tracking_script_head'] !!}
  @endif
</head>

<body class="bg-slate-50 font-[Poppins] text-slate-800 antialiased">
  @if(!request()->is('hapus-akun*') && !empty($siteSettings['tracking_script_body']))
  {!! $siteSettings['tracking_script_body'] !!}
  @endif

  <div class="min-h-screen flex flex-col">
    @if(session()->has('impersonator_id'))
    <div class="bg-amber-100 border-b border-amber-200 text-amber-800 px-4 py-2 text-center text-sm font-bold shadow-sm z-[9999] relative flex items-center justify-center gap-4">
        Anda sedang login sebagai {{ auth()->user()->name }}
        <a href="{{ route('leave-impersonate') }}" class="px-3 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs transition">Kembali ke Admin</a>
    </div>
    @endif
    
    @include('front.partials.navbar')

    <main class="flex-1 pb-24 lg:pb-0">
      @yield('content')
    </main>

    @include('front.partials.footer')

    @include('front.partials.mobile-bottom-nav')

    @include('shared.popup-widget')
  </div>

  @yield('scripts')

  <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
  <script>
    AOS.init({
      once: true,
      duration: 700,
      offset: 80
    });
  </script>

  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    lucide.createIcons();

    @if(session('status'))
      Swal.fire({
          icon: 'success',
          title: 'Berhasil!',
          text: "{{ session('status') }}",
          confirmButtonColor: '#0194F3',
          timer: 5000
      });
    @endif

    @if(request()->has('verified') && request('verified') == 1)
      Swal.fire({
          icon: 'success',
          title: 'Email Terverifikasi!',
          text: 'Alamat email Anda telah berhasil diverifikasi.',
          confirmButtonColor: '#0194F3',
          timer: 5000
      });
    @endif

    @if($errors->any())
      Swal.fire({
          icon: 'error',
          title: 'Oops...',
          html: '<ul style="text-align:left; list-style:disc; padding-left:20px; font-size:14px;">' +
                @foreach($errors->all() as $error)
                  '<li>{{ $error }}</li>' +
                @endforeach
                '</ul>',
          confirmButtonColor: '#0194F3'
      });
    @endif
  </script>

  {{-- Page-specific scripts (pushed AFTER lucide is ready) --}}
  @stack('scripts')

</body>
</html>