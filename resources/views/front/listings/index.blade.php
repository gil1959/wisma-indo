@extends('layouts.front')

@php
    $seoByType = [
        'dijual' => [
            'meta_title' => 'Properti Dijual - Iklan Jual Properti Gratis, Rumah & Perumahan | Wismaindo',
            'meta_description' => 'Temukan iklan properti rumah, tanah, ruko, dan perumahan dijual di seluruh Indonesia. Pasang iklan jual properti gratis dan pasang iklan perumahan terbaik di Wismaindo agar cepat laku.',
            'meta_keywords' => 'iklan jual properti gratis, iklan properti rumah, pasang iklan perumahan, iklan properti terbaik, pasang iklan properti gratis, rumah dijual, properti dijual indonesia',
            'h1' => 'Properti Dijual — Iklan Jual Properti Gratis & Perumahan',
            'intro' => 'Jelajahi pilihan iklan properti rumah, apartemen, ruko, tanah kavling, hingga unit perumahan dijual dari pemilik langsung dan agen terpercaya. Ingin menjual rumah? Pasang iklan properti gratis di Wismaindo sekarang.',
            'seo_title' => 'Pasang Iklan Jual Properti Gratis & Perumahan Terbaik di Wismaindo',
            'seo_p1' => 'Halaman Properti Dijual Wismaindo menyajikan daftar lengkap iklan properti rumah siap huni, rumah second, perumahan baru dari developer, apartemen, ruko strategis, serta tanah kavling di berbagai kota Indonesia. Setiap listing menampilkan spesifikasi lengkap mulai dari luas tanah, luas bangunan, legalitas sertifikat SHM/HGB, hingga kontak langsung penjual.',
            'seo_p2' => 'Bagi pemilik maupun developer yang ingin memasarkan unit lebih cepat, Wismaindo merupakan situs iklan properti terbaik untuk pasang iklan properti gratis dan pasang iklan perumahan tanpa biaya tersembunyi. Optimalkan judul, foto berkualitas, serta detail lokasi agar iklan jual properti gratis Anda cepat ditemukan calon pembeli di Google.',
        ],
        'disewakan' => [
            'meta_title' => 'Properti Disewakan - Iklan Properti Gratis Rumah, Apartemen & Ruko | Wismaindo',
            'meta_description' => 'Cari iklan properti rumah, apartemen, ruko, dan kantor disewakan dengan harga kompetitif. Pasang iklan properti gratis untuk pemilik & iklan agen properti cepat laku di Wismaindo.',
            'meta_keywords' => 'iklan properti gratis, iklan properti rumah, situs iklan properti gratis, iklan agen properti, pasang iklan cepat laku, rumah disewakan, sewa apartemen, sewa ruko',
            'h1' => 'Properti Disewakan — Sewa Rumah, Apartemen, Ruko & Kantor',
            'intro' => 'Temukan hunian dan ruang usaha disewakan mulai dari rumah kontrakan, apartemen bulanan/tahunan, ruko, hingga kantor strategis. Pemilik & agen dapat memanfaatkan situs iklan properti gratis Wismaindo agar unit cepat tersewa.',
            'seo_title' => 'Situs Iklan Properti Gratis untuk Sewa Rumah, Apartemen & Ruang Usaha',
            'seo_p1' => 'Sedang mencari hunian fleksibel atau lokasi bisnis strategis? Wismaindo memudahkan pencarian iklan properti rumah disewakan, apartemen full furnished/unfurnished, ruko pinggir jalan, gudang, hingga ruang kantor di seluruh Indonesia dengan filter harga, tipe, dan lokasi yang akurat.',
            'seo_p2' => 'Untuk pemilik properti dan profesional pemasaran, Wismaindo menyediakan layanan iklan agen properti serta pasang iklan properti gratis dengan jangkauan luas sehingga iklan Anda lebih cepat laku dan langsung dihubungi calon penyewa melalui WhatsApp maupun telepon.',
        ],
        'properti' => [
            'meta_title' => 'Katalog Iklan Properti Indonesia - Aplikasi & Platform Properti Gratis | Wismaindo',
            'meta_description' => 'Jelajahi katalog iklan properti Indonesia terlengkap untuk jual dan sewa rumah, perumahan, apartemen, ruko, dan tanah. Platform & aplikasi iklan properti gratis untuk pemilik dan agen properti.',
            'meta_keywords' => 'iklan properti indonesia, aplikasi iklan properti, iklan agen properti, pasang iklan perumahan, platform iklan properti gratis, iklan properti terbaik, iklan properti rumah',
            'h1' => 'Katalog Iklan Properti Indonesia — Jual & Sewa Terlengkap',
            'intro' => 'Temukan beragam listing properti dijual maupun disewakan di seluruh Indonesia melalui platform dan aplikasi iklan properti gratis Wismaindo. Cocok untuk pencari hunian, investor, developer perumahan, dan agen properti.',
            'seo_title' => 'Platform & Aplikasi Iklan Properti Gratis Terbaik di Indonesia',
            'seo_p1' => 'Wismaindo adalah platform iklan properti gratis yang menghubungkan pencari hunian dengan ribuan iklan properti Indonesia dari pemilik langsung, developer perumahan, serta mitra iklan agen properti terverifikasi. Filter pencarian lengkap memudahkan Anda membandingkan harga, lokasi, sertifikat, dan fasilitas rumah, apartemen, tanah, maupun ruko.',
            'seo_p2' => 'Dengan dukungan website responsif dan aplikasi iklan properti yang mudah digunakan, Anda dapat pasang iklan perumahan atau properti pribadi kapan saja dan di mana saja secara gratis. Manfaatkan pula fitur Simulasi KPR dan Cek Kemampuan Cicilan untuk merencanakan pembelian properti dengan lebih matang.',
        ],
        'barang-jasa' => [
            'meta_title' => 'Pasang Iklan Jual Beli Barang & Layanan Jasa Gratis Cepat Laku | Wismaindo',
            'meta_description' => 'Situs pasang iklan gratis untuk pasang iklan jual beli barang baru/bekas dan pasang iklan jasa profesional di Indonesia. Alternatif mudah seperti pasang iklan OLX & pasang iklan FB agar cepat laku.',
            'meta_keywords' => 'pasang iklan jual beli, pasang iklan jual barang, pasang iklan jasa, pasang iklan layanan, pasang iklan gratis, situs pasang iklan gratis, pasang iklan cepat laku, pasang iklan olx, pasang iklan fb',
            'h1' => 'Pasang Iklan Jual Beli Barang & Layanan Jasa Gratis',
            'intro' => 'Temukan dan promosikan berbagai perlengkapan rumah, elektronik, furnitur, hingga layanan jasa profesional. Wismaindo adalah situs pasang iklan gratis yang praktis dan cepat laku untuk kebutuhan jual beli barang & jasa Anda.',
            'seo_title' => 'Kemudahan Pasang Iklan Jual Barang & Layanan Jasa Gratis di Wismaindo',
            'seo_p1' => 'Selain properti, Wismaindo hadir sebagai situs pasang iklan gratis bagi UMKM, penjual perorangan, dan penyedia layanan profesional di seluruh Indonesia. Anda dapat pasang iklan jual barang baru maupun bekas—mulai dari furnitur, material bangunan, perlengkapan kantor, hingga kebutuhan rumah tangga—serta pasang iklan jasa dan pasang iklan layanan seperti renovasi rumah, service AC, kontraktor, desain interior, hingga jasa digital.',
            'seo_p2' => 'Dirancang sesimpel pengalaman pasang iklan OLX dan pasang iklan FB namun lebih terstruktur dan ramah mesin pencari Google, Wismaindo membantu strategi pasang iklan jual beli Anda agar lebih cepat laku. Cukup unggah foto jelas, cantumkan harga transparan, dan terima pesan langsung dari calon pembeli via WhatsApp.',
        ],
    ];
    $pageSeo = $seoByType[$type] ?? $seoByType['properti'];
@endphp

@section('meta_title', $pageSeo['meta_title'])
@section('meta_description', $pageSeo['meta_description'])
@section('meta_keywords', $pageSeo['meta_keywords'])

@section('content')

<div class="bg-slate-50 min-h-screen py-10 pt-24">
    <div class="max-w-7xl mx-auto px-4">
        
        {{-- Breadcrumb & Title --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-2">
                <a href="{{ route('home') }}" class="hover:text-[#0194F3]">{{ $siteSettings['brand_name'] ?? 'Wismaindo' }}</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span class="text-slate-800 font-semibold capitalize">{{ str_replace('-', ' ', $type) }}</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-extrabold text-slate-800">
                {{ $pageSeo['h1'] }}
            </h1>
            <p class="text-sm text-slate-600 mt-2 max-w-4xl leading-relaxed">
                {{ $pageSeo['intro'] }}
            </p>
        </div>

        {{-- Tab Kategori --}}
        @php
            $isBarangJasaPage = $type == 'barang-jasa';
            
            // Determine active states
            $isBarang = $isBarangJasaPage && request('kategori', 'barang') == 'barang';
            $isJasa = $isBarangJasaPage && request('kategori') == 'jasa';
            $isProperti = !$isBarangJasaPage;

            // Generate strict links
            $linkProperti = $isProperti ? url()->current() : route('properti');
            $linkBarang = route('barangjasa', ['kategori' => 'barang']);
            $linkJasa = route('barangjasa', ['kategori' => 'jasa']);
        @endphp

        <div class="flex items-center gap-2 mb-8 border-b border-slate-200">
            <a href="{{ $linkProperti }}" class="px-6 py-3 font-semibold text-sm border-b-2 {{ $isProperti ? 'border-[#0194F3] text-[#0194F3]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                Properti
            </a>
            <a href="{{ $linkBarang }}" class="px-6 py-3 font-semibold text-sm border-b-2 {{ $isBarang ? 'border-[#0194F3] text-[#0194F3]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                Barang
            </a>
            <a href="{{ $linkJasa }}" class="px-6 py-3 font-semibold text-sm border-b-2 {{ $isJasa ? 'border-[#0194F3] text-[#0194F3]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                Jasa
            </a>
        </div>

        <div class="flex flex-col lg:flex-row gap-8">
            
            {{-- SIDEBAR FILTER --}}
            <div class="w-full lg:w-1/4 shrink-0">
                <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm sticky top-24">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="font-bold text-slate-800 flex items-center gap-2">
                            <i data-lucide="filter" class="w-5 h-5 text-[#0194F3]"></i> Filter
                        </h3>
                        <a href="{{ url()->current() }}" class="text-sm font-semibold text-rose-500 hover:text-rose-600">Reset</a>
                    </div>

                    <form action="{{ url()->current() }}" method="GET" class="space-y-5">
                        <input type="hidden" name="kategori" value="{{ request('kategori') }}">

                        {{-- Kata Kunci --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Kata Kunci</label>
                            <input type="text" name="q" placeholder="Cari judul iklan..." value="{{ request('q') }}" class="w-full border-slate-300 rounded-xl focus:ring-[#0194F3] focus:border-[#0194F3] bg-slate-50 text-sm">
                        </div>

                        {{-- Jenis Transaksi (Hanya untuk Properti) --}}
                        @if($isProperti)
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Jenis Transaksi</label>
                            <div class="grid grid-cols-2 gap-2 bg-slate-100 p-1 rounded-xl">
                                <label class="cursor-pointer text-center">
                                    <input type="radio" name="transaksi" value="dijual" class="peer sr-only" {{ request('transaksi', $type == 'dijual' ? 'dijual' : '') == 'dijual' ? 'checked' : '' }}>
                                    <div class="py-2 text-sm font-semibold rounded-lg text-slate-500 peer-checked:bg-white peer-checked:text-[#0194F3] peer-checked:shadow-sm transition">Jual</div>
                                </label>
                                <label class="cursor-pointer text-center">
                                    <input type="radio" name="transaksi" value="disewa" class="peer sr-only" {{ request('transaksi', $type == 'disewakan' ? 'disewa' : '') == 'disewa' ? 'checked' : '' }}>
                                    <div class="py-2 text-sm font-semibold rounded-lg text-slate-500 peer-checked:bg-white peer-checked:text-[#0194F3] peer-checked:shadow-sm transition">Sewa</div>
                                </label>
                            </div>
                        </div>

                        {{-- Tipe Properti --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Tipe Properti</label>
                            <select name="tipe" class="w-full border-slate-300 rounded-xl focus:ring-[#0194F3] focus:border-[#0194F3] bg-slate-50 text-sm">
                                <option value="">Semua Tipe</option>
                                <option value="rumah" {{ request('tipe') == 'rumah' ? 'selected' : '' }}>Rumah</option>
                                <option value="apartemen" {{ request('tipe') == 'apartemen' ? 'selected' : '' }}>Apartemen</option>
                                <option value="ruko" {{ request('tipe') == 'ruko' ? 'selected' : '' }}>Ruko</option>
                                <option value="tanah" {{ request('tipe') == 'tanah' ? 'selected' : '' }}>Tanah</option>
                            </select>
                        </div>
                        @endif

                        {{-- Harga --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Rentang Harga (Rp)</label>
                            <div class="flex items-center gap-2">
                                <input type="number" name="min_price" placeholder="Min" value="{{ request('min_price') }}" class="w-full border-slate-300 rounded-xl focus:ring-[#0194F3] focus:border-[#0194F3] bg-slate-50 text-sm">
                                <span class="text-slate-400">-</span>
                                <input type="number" name="max_price" placeholder="Max" value="{{ request('max_price') }}" class="w-full border-slate-300 rounded-xl focus:ring-[#0194F3] focus:border-[#0194F3] bg-slate-50 text-sm">
                            </div>
                        </div>

                        {{-- Lokasi --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Lokasi / Daerah</label>
                            <input type="text" id="searchLokasi" name="lokasi" placeholder="Mencari lokasi saat ini..." value="{{ request('lokasi') }}" class="w-full border-slate-300 rounded-xl focus:ring-[#0194F3] focus:border-[#0194F3] bg-slate-50 text-sm">
                        </div>

                        {{-- Submit --}}
                        <button type="submit" class="w-full py-3 bg-[#0194F3] hover:bg-blue-600 text-white font-bold rounded-xl shadow-md transition flex items-center justify-center gap-2">
                            Terapkan Filter
                        </button>
                    </form>
                </div>
            </div>

            {{-- GRID HASIL LISTING --}}
            <div class="w-full lg:w-3/4">
                
                {{-- Toolbar --}}
                <div class="flex items-center justify-between mb-6">
                    <p class="text-slate-600 font-medium">Menampilkan <span class="font-bold text-slate-800">{{ $listings->total() }}</span> {{ $isBarangJasaPage ? 'iklan barang & jasa' : 'properti' }}</p>
                    
                    <div class="flex items-center gap-3">
                        <span class="text-sm text-slate-500 font-medium hidden sm:block">Urutkan:</span>
                        <select class="border-slate-300 rounded-xl focus:ring-[#0194F3] focus:border-[#0194F3] bg-white text-sm font-semibold">
                            <option value="terbaru">Terbaru</option>
                            <option value="harga_murah">Harga Terendah</option>
                            <option value="harga_mahal">Harga Tertinggi</option>
                        </select>
                    </div>
                </div>

                @if($listings->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach($listings as $item)
                    <a href="{{ $item->url }}" class="group bg-white rounded-3xl overflow-hidden border border-slate-200 shadow-sm hover:shadow-xl hover:border-[#0194F3]/30 transition-all duration-300 flex flex-col h-full">
                        <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
                            @if($item->cover_image)
                                <img src="{{ asset($item->cover_image) }}" alt="{{ $item->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-slate-300">
                                    <i data-lucide="image" class="w-12 h-12"></i>
                                </div>
                            @endif
                            @if($item->is_premium)
                            <div class="absolute top-3 right-3 bg-yellow-400 text-yellow-900 px-2 py-1 rounded-md text-xs font-bold shadow-sm flex items-center gap-1 z-10">
                                <i class="fas fa-star text-xs"></i> Premium
                            </div>
                            @endif
                            <div class="absolute top-3 left-3 z-10 flex flex-col gap-1.5">
                                <span class="px-2.5 py-1 bg-white/90 backdrop-blur-sm text-slate-700 text-xs font-bold rounded-lg shadow-sm capitalize">{{ $item->listingCategory->name ?? '' }}</span>
                                @if($item->transaction_type)
                                <span class="px-2.5 py-1 bg-[#0194F3] text-white text-xs font-bold rounded-lg shadow-sm capitalize">{{ $item->transaction_type }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="p-4 flex flex-col flex-1">
                            <div class="flex flex-col gap-1.5 mb-1.5">
                                <h3 class="font-bold text-slate-800 text-base line-clamp-2 group-hover:text-[#0194F3] transition">{{ $item->title }}</h3>
                                @if(optional($item->user)->hasRole('partner'))
                                    <span class="w-fit px-2 py-0.5 rounded text-[9px] font-bold bg-[#0194F3]/10 text-[#0194F3] border border-[#0194F3]/20 flex items-center gap-1">
                                        <i data-lucide="shield-check" class="w-2.5 h-2.5"></i> Agen Partner
                                    </span>
                                @endif
                            </div>
                            <div class="flex justify-between items-center mb-3">
                                <div class="text-slate-400 text-xs flex items-center gap-1">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span class="line-clamp-1">{{ $item->location ?? $item->address ?? 'Lokasi tidak diketahui' }}</span>
                                </div>
                                <div class="text-slate-400 text-xs flex items-center gap-1">
                                    <i data-lucide="eye" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span>{{ $item->views ?? 0 }}</span>
                                </div>
                            </div>

                            {{-- Detail berdasarkan tipe --}}
                            @if($item->type == 'property')
                            <div class="flex items-center gap-3 text-slate-500 text-xs mb-3 flex-wrap">
                                @if($item->bedrooms)
                                <span class="flex items-center gap-1"><i data-lucide="bed" class="w-3.5 h-3.5"></i> {{ $item->bedrooms }} KT</span>
                                @endif
                                @if($item->bathrooms)
                                <span class="flex items-center gap-1"><i data-lucide="bath" class="w-3.5 h-3.5"></i> {{ $item->bathrooms }} KM</span>
                                @endif
                                @if($item->building_area)
                                <span class="flex items-center gap-1"><i data-lucide="maximize-2" class="w-3.5 h-3.5"></i> {{ $item->building_area }} m²</span>
                                @endif
                                @if($item->land_area && !$item->building_area)
                                <span class="flex items-center gap-1"><i data-lucide="map" class="w-3.5 h-3.5"></i> {{ $item->land_area }} m²</span>
                                @endif
                            </div>
                            @elseif($item->type == 'goods')
                            <div class="flex items-center gap-2 flex-wrap mb-3">
                                @if($item->condition)
                                <span class="px-2 py-0.5 bg-slate-100 text-slate-600 text-xs font-semibold rounded-md">{{ $item->condition }}</span>
                                @endif
                                @if($item->brand)
                                <span class="px-2 py-0.5 bg-slate-100 text-slate-600 text-xs font-semibold rounded-md">{{ $item->brand }}</span>
                                @endif
                            </div>
                            @elseif($item->type == 'service')
                            <div class="flex items-center gap-1 text-slate-400 text-xs mb-3">
                                <i data-lucide="navigation" class="w-3.5 h-3.5 shrink-0"></i>
                                <span class="line-clamp-1">{{ $item->service_area ?? 'Area layanan belum diisi' }}</span>
                            </div>
                            @endif

                            <div class="text-lg font-bold text-[#0194F3] mt-auto">Rp {{ number_format($item->price, 0, ',', '.') }}</div>
                        </div>
                    </a>
                    @endforeach
                </div>
                
                <div class="mt-8">
                    {{ $listings->withQueryString()->links() }}
                </div>
                @else
                {{-- Empty State --}}
                <div class="bg-white rounded-3xl p-12 border border-slate-200 text-center flex flex-col items-center justify-center min-h-[400px]">
                    <div class="w-24 h-24 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mb-6">
                        <i data-lucide="folder-x" class="w-12 h-12"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-slate-800 mb-2">Data tidak ditemukan</h3>
                    <p class="text-slate-500 mb-6 max-w-md">Coba ubah atau hapus beberapa filter pencarian Anda untuk melihat lebih banyak hasil.</p>
                    <a href="{{ url()->current() }}" class="px-6 py-2 border-2 border-slate-200 text-slate-600 font-bold rounded-xl hover:bg-slate-50 transition">
                        Reset Filter
                    </a>
                </div>
                @endif

            </div>

        </div>

        {{-- BLOK INFORMASI SEO PER KATEGORI --}}
        <section class="mt-14 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 md:p-8">
            <h2 class="text-lg md:text-xl font-extrabold text-slate-800 mb-3">{{ $pageSeo['seo_title'] }}</h2>
            <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                <p>{{ $pageSeo['seo_p1'] }}</p>
                <p>{{ $pageSeo['seo_p2'] }}</p>
            </div>
        </section>
    </div>
</div>

@endsection

@push('scripts')
@if(isset($siteSettings['google_maps_api_key']) && $siteSettings['google_maps_api_key'] != '')
<script src="https://maps.googleapis.com/maps/api/js?key={{ $siteSettings['google_maps_api_key'] }}&libraries=places"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var input = document.getElementById('searchLokasi');
        if (input) {
            new google.maps.places.Autocomplete(input);
            
            // Otomatis deteksi jika kosong
            if (!input.value) {
                const fallbackToIP = function() {
                    fetch('https://get.geojs.io/v1/ip/geo.json')
                        .then(response => response.json())
                        .then(data => {
                            if(data.city) {
                                input.value = data.city + (data.region ? ', ' + data.region : '');
                            } else {
                                input.placeholder = "Ketik nama lokasi...";
                            }
                        }).catch(err => {
                            input.placeholder = "Ketik nama lokasi...";
                        });
                };

                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function(position) {
                        var pos = { lat: position.coords.latitude, lng: position.coords.longitude };
                        var geocoder = new google.maps.Geocoder();
                        geocoder.geocode({ location: pos }, function(results, status) {
                            if (status === 'OK' && results[0]) {
                                // Ambil kota atau address
                                let city = results[0].address_components.find(c => c.types.includes('administrative_area_level_2'));
                                let val = city ? city.long_name : results[0].formatted_address;
                                input.value = val;
                            } else {
                                fallbackToIP();
                            }
                        });
                    }, function(error) {
                        console.warn("Geolokasi browser gagal (kode " + error.code + "): " + error.message);
                        fallbackToIP();
                    }, { enableHighAccuracy: true });
                } else {
                    fallbackToIP();
                }
            }
        }
    });
</script>
@endif
@endpush
