@php
    $seoTitleVal = old('seo_title', isset($listing) ? ($listing->seo_title ?? '') : '');
    $metaKeywordsVal = old('meta_keywords', isset($listing) ? ($listing->meta_keywords ?? '') : '');
    $metaDescVal = old('meta_description', isset($listing) ? ($listing->meta_description ?? '') : '');
    $hasExistingSeo = trim((string) $seoTitleVal) !== '' || trim((string) $metaKeywordsVal) !== '' || trim((string) $metaDescVal) !== '';
    $listingKategoriSlug = $kategori ?? 'properti';
@endphp

{{-- SEO IKLAN (OTOMATIS / OPSIONAL) --}}
<div
    id="listingSeoCard"
    x-data="{ seoOpen: {{ $hasExistingSeo ? 'true' : 'false' }} }"
    @open-listing-seo.window="seoOpen = true"
    class="bg-white rounded-3xl p-6 md:p-8 border border-slate-200 shadow-sm"
>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-lg md:text-xl font-bold text-slate-800 flex items-center gap-2">
                    <i data-lucide="search-check" class="w-5 h-5 text-[#0194F3] shrink-0"></i>
                    SEO Iklan
                </h3>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-[#0194F3] border border-blue-100">
                    Opsional — Otomatis Terisi Saat Simpan
                </span>
            </div>
            <p class="text-xs md:text-sm text-slate-500 mt-1">
                Klik tombol Generate SEO Otomatis untuk mengisi judul, deskripsi, dan kata kunci pencarian Google secara instan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                id="btnGenerateListingSeo"
                onclick="generateListingAutoSeo()"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-[#0194F3] via-indigo-500 to-purple-500 rounded-xl shadow hover:opacity-95 transition"
            >
                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                <span>Generate SEO Otomatis</span>
            </button>
            <button
                type="button"
                @click="seoOpen = !seoOpen"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition"
            >
                <span x-text="seoOpen ? 'Sembunyikan' : 'Lihat / Edit Manual'">Lihat / Edit Manual</span>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" :class="seoOpen ? 'rotate-180' : ''"></i>
            </button>
        </div>
    </div>

    <div x-show="seoOpen" x-cloak class="mt-6 pt-6 border-t border-slate-100 space-y-5">
        <div>
            <div class="flex items-center justify-between mb-2">
                <label for="listing_seo_title" class="block text-sm font-bold text-slate-700">SEO Title</label>
                <span id="listing_seo_title_counter" class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-slate-100 text-slate-600">0/65</span>
            </div>
            <input
                type="text"
                id="listing_seo_title"
                name="seo_title"
                value="{{ $seoTitleVal }}"
                maxlength="255"
                placeholder="Otomatis terisi saat klik Generate SEO Otomatis atau saat iklan disimpan (maks. 65 karakter)"
                class="w-full rounded-xl border-slate-200 focus:border-[#0194F3] focus:ring focus:ring-[#0194F3]/20 text-sm"
            >
        </div>

        <div>
            <label for="listing_meta_keywords" class="block text-sm font-bold text-slate-700 mb-2">
                Meta Keywords <span class="text-xs font-normal text-slate-400 ml-1">Pisahkan dengan tanda koma (,)</span>
            </label>
            <input
                type="text"
                id="listing_meta_keywords"
                name="meta_keywords"
                value="{{ $metaKeywordsVal }}"
                placeholder="Contoh: jual rumah bekasi, iklan properti gratis, rumah minimalis..."
                class="w-full rounded-xl border-slate-200 focus:border-[#0194F3] focus:ring focus:ring-[#0194F3]/20 text-sm"
            >
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <label for="listing_meta_description" class="block text-sm font-bold text-slate-700">Meta Description</label>
                <span id="listing_meta_description_counter" class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-slate-100 text-slate-600">0/160</span>
            </div>
            <textarea
                id="listing_meta_description"
                name="meta_description"
                rows="3"
                maxlength="500"
                placeholder="Ringkasan iklan untuk hasil pencarian Google (target 140–160 karakter)"
                class="w-full rounded-xl border-slate-200 focus:border-[#0194F3] focus:ring focus:ring-[#0194F3]/20 text-sm"
            >{{ $metaDescVal }}</textarea>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
(function() {
    const LISTING_SEO_STOP_WORDS = new Set([
        'dan', 'yang', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'atau', 'ini', 'itu',
        'adalah', 'sebagai', 'dalam', 'akan', 'juga', 'oleh', 'agar', 'karena', 'lebih',
        'dapat', 'bisa', 'anda', 'kita', 'kami', 'mereka', 'tidak', 'belum', 'sudah', 'telah',
        'saat', 'ketika', 'secara', 'tentang', 'bagi', 'serta', 'namun', 'tetapi', 'seperti',
        'sangat', 'hanya', 'langsung', 'hubungi', 'segera', 'tersedia', 'harga', 'mulai',
        'the', 'and', 'for', 'with', 'from', 'that', 'this', 'your'
    ]);

    function updateListingSeoCounter(inputId, counterId, maxLen, idealMin) {
        const input = document.getElementById(inputId);
        const badge = document.getElementById(counterId);
        if (!input || !badge) return;

        const len = (input.value || '').trim().length;
        badge.textContent = len + '/' + maxLen;
        badge.classList.remove('bg-slate-100', 'text-slate-600', 'bg-emerald-100', 'text-emerald-700', 'bg-amber-100', 'text-amber-700', 'bg-red-100', 'text-red-700');

        if (len === 0) {
            badge.classList.add('bg-slate-100', 'text-slate-600');
        } else if (len > maxLen) {
            badge.classList.add('bg-red-100', 'text-red-700');
        } else if (idealMin && len < idealMin) {
            badge.classList.add('bg-amber-100', 'text-amber-700');
        } else {
            badge.classList.add('bg-emerald-100', 'text-emerald-700');
        }
    }

    function refreshListingSeoCounters() {
        updateListingSeoCounter('listing_seo_title', 'listing_seo_title_counter', 65, 30);
        updateListingSeoCounter('listing_meta_description', 'listing_meta_description_counter', 160, 120);
    }

    function truncateWordBoundary(text, maxLen) {
        const clean = (text || '').replace(/\s+/g, ' ').trim();
        if (clean.length <= maxLen) return clean;
        let cut = clean.slice(0, maxLen);
        const lastSpace = cut.lastIndexOf(' ');
        if (lastSpace >= Math.floor(maxLen * 0.55)) {
            cut = cut.slice(0, lastSpace);
        }
        return cut.replace(/[\s,.;:\-|—–/]+$/, '');
    }

    function extractShortLocation(locationStr, serviceAreaStr, addressStr) {
        const raw = (locationStr || serviceAreaStr || addressStr || '').trim();
        if (!raw) return '';
        const parts = raw.split(',').map(s => s.trim()).filter(Boolean);
        if (!parts.length) return '';
        let candidate = parts[0];
        if (candidate.length > 24 && parts[1] && parts[1].length <= 24) {
            candidate = parts[1];
        }
        return truncateWordBoundary(candidate, 24);
    }

    function stripHtmlToPlain(html) {
        const doc = new DOMParser().parseFromString(html || '', 'text/html');
        doc.querySelectorAll('script, style, noscript, table, svg, iframe').forEach(el => el.remove());
        return (doc.body.textContent || '').replace(/\u00A0/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function formatRupiahSimple(val) {
        const num = parseFloat(String(val || '').replace(/[^\d.]/g, ''));
        if (!num || num <= 0) return '';
        return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(num);
    }

    function buildListingSeoTitle(title, kategori, shortLoc) {
        const brand = 'Wismaindo';
        const cleanTitle = (title || '').replace(/\s+/g, ' ').trim();
        if (!cleanTitle) return brand;

        const hasBrand = cleanTitle.toLowerCase().includes(brand.toLowerCase());
        const suffix = hasBrand ? '' : ' | ' + brand;
        const hasLoc = shortLoc && cleanTitle.toLowerCase().includes(shortLoc.toLowerCase());

        let base = cleanTitle;
        let withLoc = cleanTitle;

        if (kategori === 'barang') {
            base = /^(?:jual|dijual)\b/i.test(cleanTitle) ? cleanTitle : 'Jual ' + cleanTitle;
            withLoc = (!hasLoc && shortLoc) ? (base + ' ' + shortLoc) : base;
        } else if (kategori === 'jasa') {
            base = /\bprofesional\b/i.test(cleanTitle) ? cleanTitle : (cleanTitle + ' Profesional');
            withLoc = (!hasLoc && shortLoc) ? (base + ' ' + shortLoc) : base;
        } else {
            base = cleanTitle;
            withLoc = (!hasLoc && shortLoc) ? (base + ' di ' + shortLoc) : base;
        }

        if ((withLoc + suffix).length <= 65) return withLoc + suffix;
        if ((base + suffix).length <= 65) return base + suffix;
        if ((cleanTitle + suffix).length <= 65) return cleanTitle + suffix;

        const budget = 65 - suffix.length;
        if (suffix && budget >= 30) {
            const short = truncateWordBoundary(withLoc, budget);
            if (short.length >= 24) return short + suffix;
        }
        return truncateWordBoundary(withLoc, 65);
    }

    function buildListingMetaDesc(title, plainDesc, shortLoc, priceFormatted) {
        const bits = [];
        if (shortLoc && !plainDesc.toLowerCase().includes(shortLoc.toLowerCase())) {
            bits.push('Lokasi ' + shortLoc);
        }
        if (priceFormatted && !plainDesc.toLowerCase().includes(priceFormatted.toLowerCase())) {
            bits.push('Harga ' + priceFormatted);
        }

        const prefix = bits.length ? bits.join(', ') + '. ' : '';
        const cta = 'Cek detail & hubungi penjual di Wismaindo.';
        const ctaTail = ' ' + cta;
        const body = plainDesc || title;

        if (!body) return truncateWordBoundary(prefix + cta, 160);

        if (prefix && (prefix + body).length <= (160 - ctaTail.length)) {
            return (prefix + body.replace(/[.\s]+$/, '') + '.' + ctaTail).trim();
        }

        const targetBodyLen = 160 - prefix.length - ctaTail.length;
        if (targetBodyLen >= 55) {
            const trimmedBody = truncateWordBoundary(body, targetBodyLen);
            const combined = (prefix + trimmedBody.replace(/[.\s]+$/, '') + '.' + ctaTail).trim();
            if (combined.length <= 160) return combined;
        }

        const full = (prefix + body).trim();
        if (full.length <= 160) return full;

        const slice = full.slice(0, 160);
        const sent = slice.match(/^(.{125,160}?[.!?])(?:\s|$)/);
        if (sent) return sent[1].trim();

        return truncateWordBoundary(full, 160);
    }

    function buildListingKeywords(title, rawHtmlDesc, kategori, categoryName, transactionType, shortLoc, brandName) {
        const phrases = [];
        const seen = new Set();

        const add = (raw) => {
            if (phrases.length >= 10 || !raw) return;
            let clean = String(raw)
                .replace(/\u00A0/g, ' ')
                .replace(/[^\p{L}\p{N}\s\-&]/gu, ' ')
                .replace(/\s+/g, ' ')
                .trim();
            let lower = clean.toLowerCase();
            if (!lower || lower.length < 3 || lower.length > 55) return;

            const words = lower.split(' ');
            if (words.length > 6) {
                lower = words.slice(0, 5).join(' ');
            }
            if (LISTING_SEO_STOP_WORDS.has(lower) || seen.has(lower)) return;
            seen.add(lower);
            phrases.push(lower);
        };

        const catClean = (categoryName && categoryName.toLowerCase() !== 'pilih kategori...') ? categoryName.trim() : '';

        if (kategori === 'properti') {
            const tx = (transactionType === 'disewa') ? 'sewa' : 'jual';
            if (catClean && shortLoc) add(`${tx} ${catClean} ${shortLoc}`);
            if (catClean) add(`${tx} ${catClean}`);
            if (shortLoc) add(`properti ${shortLoc}`);
        } else if (kategori === 'barang') {
            if (catClean && shortLoc) add(`jual ${catClean} ${shortLoc}`);
            if (catClean) add(`jual ${catClean}`);
            if (brandName) add(`jual ${brandName}`);
        } else {
            if (catClean && shortLoc) add(`${catClean} ${shortLoc}`);
            if (catClean) add(catClean);
            if (shortLoc) add(`jasa ${shortLoc}`);
        }

        (title || '').split(/\s*[:|\-–—,]\s*/).forEach(part => add(part));

        const doc = new DOMParser().parseFromString(rawHtmlDesc || '', 'text/html');
        doc.querySelectorAll('h2, h3, strong, b').forEach(el => {
            if (phrases.length < 8) add(el.textContent);
        });

        if (kategori === 'properti') {
            add('iklan properti gratis');
            add('pasang iklan properti gratis');
            add('iklan properti indonesia');
        } else if (kategori === 'barang') {
            add('pasang iklan jual barang');
            add('pasang iklan jual beli');
            add('situs pasang iklan gratis');
        } else {
            add('pasang iklan jasa');
            add('pasang iklan layanan');
            add('situs pasang iklan gratis');
        }

        if (phrases.length < 6) {
            const plain = ((title || '') + ' ' + stripHtmlToPlain(rawHtmlDesc))
                .toLowerCase()
                .replace(/[^\p{L}\p{N}\s]/gu, ' ');
            const freq = {};
            plain.split(/\s+/).forEach(w => {
                if (w.length >= 4 && !/^\d+$/.test(w) && !LISTING_SEO_STOP_WORDS.has(w)) {
                    freq[w] = (freq[w] || 0) + 1;
                }
            });
            Object.keys(freq)
                .sort((a, b) => freq[b] - freq[a])
                .forEach(w => {
                    if (phrases.length < 8) add(w);
                });
        }

        return phrases.slice(0, 10).join(', ');
    }

    window.generateListingAutoSeo = function() {
        const titleEl = document.querySelector('input[name="title"]');
        const title = titleEl ? titleEl.value.trim() : '';

        let rawHtmlDesc = '';
        if (window.tinymce && tinymce.get('listingDesc')) {
            rawHtmlDesc = tinymce.get('listingDesc').getContent() || '';
        } else {
            const descEl = document.getElementById('listingDesc');
            rawHtmlDesc = descEl ? (descEl.value || '') : '';
        }
        const plainDesc = stripHtmlToPlain(rawHtmlDesc);

        if (!title && !plainDesc) {
            if (window.Swal) {
                Swal.fire('Perhatian', 'Silakan isi Judul Iklan atau Deskripsi Lengkap terlebih dahulu.', 'warning');
            } else {
                alert('Silakan isi Judul Iklan atau Deskripsi Lengkap terlebih dahulu.');
            }
            return;
        }

        const kategori = '{{ $listingKategoriSlug }}';
        const catSelect = document.querySelector('select[name="listing_category_id"]');
        const categoryName = (catSelect && catSelect.value && catSelect.options[catSelect.selectedIndex])
            ? catSelect.options[catSelect.selectedIndex].text.trim()
            : '';

        const txSelect = document.querySelector('select[name="transaction_type"]');
        const transactionType = txSelect ? txSelect.value : 'dijual';

        const locationEl = document.querySelector('input[name="location"]');
        const serviceAreaEl = document.querySelector('input[name="service_area"]');
        const addressEl = document.querySelector('input[name="address"], textarea[name="address"]');
        const priceEl = document.querySelector('input[name="price"]');
        const brandEl = document.querySelector('input[name="brand"]');

        const shortLoc = extractShortLocation(
            locationEl ? locationEl.value : '',
            serviceAreaEl ? serviceAreaEl.value : '',
            addressEl ? addressEl.value : ''
        );
        const priceFormatted = formatRupiahSimple(priceEl ? priceEl.value : '');
        const brandName = brandEl ? brandEl.value.trim() : '';

        const seoTitle = buildListingSeoTitle(title || 'Iklan Wismaindo', kategori, shortLoc);
        const metaDesc = buildListingMetaDesc(title, plainDesc, shortLoc, priceFormatted);
        const metaKeywords = buildListingKeywords(title, rawHtmlDesc, kategori, categoryName, transactionType, shortLoc, brandName);

        const seoTitleInput = document.getElementById('listing_seo_title');
        const metaKeywordsInput = document.getElementById('listing_meta_keywords');
        const metaDescInput = document.getElementById('listing_meta_description');

        if (seoTitleInput) seoTitleInput.value = seoTitle;
        if (metaKeywordsInput) metaKeywordsInput.value = metaKeywords;
        if (metaDescInput) metaDescInput.value = metaDesc;

        // Open accordion automatically so user can review/edit generated SEO
        window.dispatchEvent(new CustomEvent('open-listing-seo'));
        refreshListingSeoCounters();

        // Button brief success feedback
        const btn = document.getElementById('btnGenerateListingSeo');
        if (btn) {
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<span>&#10003; SEO Berhasil Digenerate</span>';
            btn.classList.remove('from-[#0194F3]', 'via-indigo-500', 'to-purple-500');
            btn.classList.add('bg-emerald-600');
            setTimeout(() => {
                btn.innerHTML = originalHtml;
                btn.classList.remove('bg-emerald-600');
                btn.classList.add('from-[#0194F3]', 'via-indigo-500', 'to-purple-500');
                if (window.lucide) lucide.createIcons();
            }, 2400);
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        const seoTitleInput = document.getElementById('listing_seo_title');
        const metaDescInput = document.getElementById('listing_meta_description');
        if (seoTitleInput) {
            seoTitleInput.addEventListener('input', () => updateListingSeoCounter('listing_seo_title', 'listing_seo_title_counter', 65, 30));
        }
        if (metaDescInput) {
            metaDescInput.addEventListener('input', () => updateListingSeoCounter('listing_meta_description', 'listing_meta_description_counter', 160, 120));
        }
        refreshListingSeoCounters();
    });
})();
</script>
@endpush
@endonce
