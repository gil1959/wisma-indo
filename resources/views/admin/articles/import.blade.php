@extends('layouts.admin')
@section('title', 'Import Artikel (.md / HTML)')
@section('page-title', 'Import Artikel (.md / HTML)')
@section('content')

@if(session('success'))
<div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-emerald-900">
    <div class="flex items-center gap-2 font-extrabold text-sm">
        <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
        <span>{{ session('success') }}</span>
    </div>

    @if(session('import_results') && count(session('import_results')) > 0)
    <div class="mt-3 overflow-x-auto bg-white rounded-xl border border-emerald-200/80">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="bg-emerald-50/70 border-b border-emerald-100 text-emerald-900">
                    <th class="px-3 py-2 font-bold">Sumber</th>
                    <th class="px-3 py-2 font-bold">Judul Artikel</th>
                    <th class="px-3 py-2 font-bold">Status</th>
                    <th class="px-3 py-2 font-bold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach(session('import_results') as $res)
                <tr>
                    <td class="px-3 py-2 text-slate-500 font-mono">{{ $res['source'] }}</td>
                    <td class="px-3 py-2 font-bold text-slate-800">{{ $res['title'] }}</td>
                    <td class="px-3 py-2">
                        @if($res['is_published'])
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold">Published</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold">Draft</span>
                        @endif
                    </td>
                    <td class="px-3 py-2 text-right space-x-2 whitespace-nowrap">
                        <a href="{{ route('admin.articles.edit', $res['id']) }}" class="text-[#0194F3] font-bold hover:underline">Edit</a>
                        @if($res['is_published'])
                        <a href="{{ route('articles.show', $res['slug']) }}" target="_blank" class="text-emerald-600 font-bold hover:underline">Lihat</a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endif

@if(session('error'))
<div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-red-900 font-bold text-sm">
    {{ session('error') }}
</div>
@endif

@if(session('import_errors') && count(session('import_errors')) > 0)
<div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-amber-900 text-sm">
    <div class="font-extrabold mb-1">Beberapa file gagal diproses:</div>
    <ul class="list-disc pl-5 space-y-1 text-xs">
        @foreach(session('import_errors') as $err)
        <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

@if($errors->any())
<div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-red-900 text-sm">
    <div class="font-extrabold mb-1">Terjadi kesalahan validasi:</div>
    <ul class="list-disc pl-5 space-y-1 text-xs">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-4 bg-slate-50/70">
        <div>
            <h2 class="text-lg md:text-xl font-extrabold text-slate-800 flex items-center gap-2">
                <i data-lucide="upload-cloud" class="w-5 h-5 text-[#0194F3]"></i>
                Import Massal SEOWriting.ai / Artikel (.html / .md / Paste)
            </h2>
            <p class="text-xs md:text-sm text-slate-500 mt-1">
                Unggah hingga <strong>50 file</strong> (.md, .markdown, .html, .htm, .txt) sekaligus atau tempelkan konten artikel langsung. Mendukung GitHub Flavored Markdown (tabel, heading H1–H4, list, blockquote), YAML Frontmatter, serta ekstraksi SEO otomatis.
            </p>
        </div>
        <a href="{{ route('admin.articles.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 flex items-center gap-1.5">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Daftar Artikel
        </a>
    </div>

    <form id="bulkImportForm" action="{{ route('admin.articles.import.process') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
        @csrf

        {{-- 1. Upload File Artikel Massal --}}
        <div class="bg-slate-50 rounded-2xl border-2 border-dashed border-slate-300 p-6 hover:border-[#0194F3] transition">
            <label for="bulk_files_input" class="block text-sm font-extrabold text-slate-800 mb-2">
                Upload File Artikel Massal (Maksimal 50 File per Batch)
            </label>
            <input
                type="file"
                id="bulk_files_input"
                name="files[]"
                multiple
                accept=".html,.htm,.md,.markdown,.txt"
                class="w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-[#0194F3] file:text-white hover:file:bg-blue-600 cursor-pointer"
            >
            <p class="text-xs text-slate-500 mt-2">
                Format didukung: <code>.html</code>, <code>.htm</code>, <code>.md</code>, <code>.markdown</code>, <code>.txt</code>. Anda dapat memilih campuran file <code>.html</code> dan <code>.md</code> dalam satu batch sekaligus.
            </p>
            <div id="selectedFilesInfo" class="hidden mt-3 p-3 bg-white rounded-xl border border-slate-200 text-xs text-slate-700"></div>
        </div>

        {{-- 2. Pengaturan Batch (Format, Status, Kategori, Focus Keyword) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="format" class="block text-sm font-bold text-slate-700 mb-2">Format Input</label>
                <select id="format" name="format" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#0194F3] focus:ring-[#0194F3]">
                    <option value="auto" {{ old('format', 'auto') === 'auto' ? 'selected' : '' }}>Auto-Detect (Otomatis dari ekstensi file / isi)</option>
                    <option value="markdown" {{ old('format') === 'markdown' ? 'selected' : '' }}>Markdown (.md / .markdown)</option>
                    <option value="html" {{ old('format') === 'html' ? 'selected' : '' }}>HTML (.html / .htm)</option>
                </select>
                <p class="text-xs text-slate-500 mt-1">Mode Auto-Detect mendukung campuran file .html dan .md dalam satu batch.</p>
            </div>

            <div>
                <label for="is_published" class="block text-sm font-bold text-slate-700 mb-2">Status Publikasi</label>
                <select id="is_published" name="is_published" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#0194F3] focus:ring-[#0194F3]">
                    <option value="1" {{ old('is_published', '1') == '1' ? 'selected' : '' }}>Dipublikasikan (Langsung Tayang di Blog)</option>
                    <option value="0" {{ old('is_published') === '0' ? 'selected' : '' }}>Draft (Simpan sebagai Konsep)</option>
                </select>
            </div>

            <div>
                <label for="category_id" class="block text-sm font-bold text-slate-700 mb-2">Kategori Blog</label>
                <select id="category_id" name="category_id" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#0194F3] focus:ring-[#0194F3]">
                    <option value="">Otomatis dari Frontmatter / Tanpa Kategori</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="focus_keyword" class="block text-sm font-bold text-slate-700 mb-2">Focus Keyword SEO (Opsional)</label>
                <input
                    type="text"
                    id="focus_keyword"
                    name="focus_keyword"
                    value="{{ old('focus_keyword') }}"
                    placeholder="Kosongkan untuk ekstraksi otomatis dari metadata/judul"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-[#0194F3] focus:ring-[#0194F3]"
                >
                <p class="text-xs text-slate-500 mt-1">Jika dikosongkan, sistem otomatis mengekstrak Focus Keyword dari YAML frontmatter atau judul artikel.</p>
            </div>
        </div>

        {{-- 3. Kolom Paste Satu Konten Artikel --}}
        <div>
            <label for="pasted_content" class="block text-sm font-bold text-slate-700 mb-2">
                Kolom Paste Satu Konten Artikel (Opsional — Markdown atau HTML)
            </label>
            <textarea
                id="pasted_content"
                name="pasted_content"
                rows="10"
                class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-[#0194F3] focus:ring-[#0194F3]"
                placeholder="---&#10;title: Panduan Pasang Iklan Properti Cepat Laku&#10;description: Tips praktis memasarkan rumah agar cepat terjual di Wismaindo.&#10;keywords: iklan properti gratis, tips jual rumah&#10;---&#10;&#10;# Panduan Pasang Iklan Properti Cepat Laku&#10;&#10;Tulis atau tempelkan konten Markdown / HTML dari SEOWriting.ai di sini..."
            >{{ old('pasted_content') }}</textarea>
            <p class="text-xs text-slate-500 mt-1">Gunakan kolom ini untuk menempelkan langsung teks Markdown/HTML apabila tidak mengunggah file.</p>
        </div>

        {{-- 4. Opsi Auto-Download Gambar Eksternal & Base64 --}}
        <div class="bg-blue-50/70 border border-blue-200 rounded-2xl p-4">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="hidden" name="download_images" value="0">
                <input
                    type="checkbox"
                    name="download_images"
                    value="1"
                    {{ old('download_images', '1') == '1' ? 'checked' : '' }}
                    class="mt-1 w-5 h-5 rounded text-[#0194F3] focus:ring-[#0194F3]"
                >
                <div>
                    <span class="block text-sm font-extrabold text-slate-800">
                        Auto-Download Gambar Eksternal &amp; Base64 ke Server Lokal
                    </span>
                    <span class="block text-xs text-slate-600 mt-1 leading-relaxed">
                        Secara otomatis mengunduh gambar dari URL eksternal (<code>src</code>, <code>data-src</code>, <code>srcset</code>, <code>![alt](url)</code>) serta men-decode gambar Base64 (<code>data:image/...</code>) ke <code>storage/app/public/articles/imported/</code>, mengganti URL konten menjadi path lokal, menjadikan gambar pertama sebagai <strong>Gambar Sampul &amp; SEO Image</strong> otomatis, serta membungkus embed <code>&lt;iframe&gt;</code> YouTube agar responsif.
                    </span>
                </div>
            </label>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
            <a href="{{ route('admin.articles.index') }}" class="px-6 py-3 rounded-xl border border-slate-200 text-slate-600 font-bold text-sm hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" id="btnRunImport" class="bg-[#0194F3] hover:bg-blue-600 text-white px-8 py-3 rounded-xl font-bold text-sm shadow-sm flex items-center gap-2 transition">
                <i data-lucide="rocket" class="w-4 h-4"></i> Mulai Import Artikel
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('bulk_files_input');
    const infoBox = document.getElementById('selectedFilesInfo');
    const form = document.getElementById('bulkImportForm');
    const submitBtn = document.getElementById('btnRunImport');

    if (fileInput && infoBox) {
        fileInput.addEventListener('change', function() {
            const files = Array.from(this.files || []);
            if (files.length === 0) {
                infoBox.classList.add('hidden');
                infoBox.innerHTML = '';
                return;
            }
            if (files.length > 50) {
                Swal.fire('Batas Maksimal', 'Maksimal 50 file artikel dalam satu batch import.', 'warning');
                this.value = '';
                infoBox.classList.add('hidden');
                return;
            }
            const names = files.slice(0, 8).map(f => `<span class="inline-block bg-slate-100 px-2 py-0.5 rounded font-mono mr-1 mb-1">${f.name}</span>`).join('');
            const more = files.length > 8 ? `<span class="text-slate-500 font-semibold">+${files.length - 8} file lainnya</span>` : '';
            infoBox.innerHTML = `<div class="font-bold text-slate-800 mb-1.5">Terpilih ${files.length} file siap diimpor:</div><div>${names}${more}</div>`;
            infoBox.classList.remove('hidden');
        });
    }

    if (form && submitBtn) {
        form.addEventListener('submit', function() {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Sedang Memproses Import...';
            if (window.lucide) lucide.createIcons();
        });
    }
});
</script>
@endpush
