@extends('layouts.admin')
@section('title', 'Edit Artikel')
@section('page-title', 'Edit Artikel')
@section('content')

@if($errors->any())
<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-900 text-sm">
    <div class="font-extrabold mb-1">Periksa kembali input Anda:</div>
    <ul class="list-disc pl-5 space-y-0.5 text-xs">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
    <form id="articleForm" action="{{ route('admin.articles.update', $article->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Judul Artikel</label>
                    <input type="text" name="title" value="{{ old('title', $article->title) }}" class="w-full rounded-xl border-slate-300 focus:border-[#0194F3] focus:ring-[#0194F3]" required>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">SLUG URL</label>
                    <input type="text" name="slug" value="{{ old('slug', $article->slug) }}" class="w-full rounded-xl border-slate-300 focus:border-[#0194F3] focus:ring-[#0194F3]" placeholder="opsional-jika-kosong-otomatis-dari-judul">
                </div>
                <div id="article-editor-wrapper">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label class="block text-sm font-bold text-slate-700">Konten Artikel</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="generateAiArticle()" id="btnAiDesc" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-indigo-500 to-purple-500 rounded-lg shadow hover:opacity-90 transition">
                                <i data-lucide="bot" class="w-3.5 h-3.5"></i> Generate Konten AI
                            </button>
                            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5">
                                <button type="button" id="btnModeVisual" onclick="switchArticleEditorMode('visual')" class="px-3 py-1.5 text-xs font-bold rounded-md bg-[#0194F3] text-white shadow-sm transition">
                                    Mode Visual
                                </button>
                                <button type="button" id="btnModeHtml" onclick="switchArticleEditorMode('html')" class="px-3 py-1.5 text-xs font-bold rounded-md bg-white text-slate-600 hover:bg-slate-100 transition font-mono">
                                    &lt;/&gt; Source HTML
                                </button>
                            </div>
                        </div>
                    </div>
                    <textarea name="content" id="article-content-editor" class="w-full rounded-xl border-slate-300">{!! old('content', $article->content) !!}</textarea>
                    <textarea id="article-html-source" rows="22" class="hidden w-full rounded-xl border-slate-300 font-mono text-xs bg-slate-900 text-emerald-300 p-4 focus:border-[#0194F3] focus:ring-[#0194F3]" placeholder="Edit kode sumber HTML artikel secara langsung..."></textarea>
                </div>
            </div>
            
            <div class="space-y-6">
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Publikasi</label>
                    <label class="flex items-center gap-2 mb-4">
                        <input type="checkbox" name="is_published" value="1" {{ old('is_published', $article->is_published) ? 'checked' : '' }} class="rounded text-[#0194F3] focus:ring-[#0194F3]">
                        <span class="text-sm font-bold text-slate-700">Publish Langsung</span>
                    </label>
                    <button type="submit" class="w-full bg-[#0194F3] text-white px-4 py-3 rounded-xl font-bold hover:bg-blue-600 transition">Update Artikel</button>
                </div>

                <!-- Kategori dan Gambar Sampul -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Kategori</label>
                    <select name="category_id" class="w-full rounded-xl border-slate-300 focus:border-[#0194F3] focus:ring-[#0194F3]">
                        <option value="">Pilih Kategori...</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $article->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Gambar Sampul</label>
                    @if($article->image)
                    <img src="{{ asset($article->image) }}" class="w-full h-32 object-cover rounded-xl mb-3 border">
                    @endif
                    <input type="file" name="image" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-[#0194F3] hover:file:bg-blue-100">
                </div>
            </div>
        </div>

        <!-- UPGRADED SEO SECTION -->
        <hr class="my-8 border-slate-200">

        <div class="bg-slate-50/70 rounded-2xl border border-slate-200 p-6 space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <h3 class="text-base md:text-lg font-extrabold text-slate-800 flex items-center gap-2">
                        <i data-lucide="search-check" class="w-5 h-5 text-[#0194F3]"></i>
                        Pengaturan SEO Artikel
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Kosongkan untuk fallback otomatis, atau klik Generate SEO Otomatis dari judul, ringkasan &amp; konten.
                    </p>
                </div>
                <button type="button" id="btnGenerateAutoSeo" onclick="generateAutoSeo()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0194F3] hover:bg-blue-600 text-white text-xs font-extrabold shadow-sm transition">
                    <i data-lucide="sparkles" class="w-4 h-4"></i> Generate SEO Otomatis
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Left: SEO Image -->
                <div class="lg:col-span-1 space-y-3">
                    <label class="block text-sm font-bold text-slate-700">SEO Image</label>
                    <div class="relative group">
                        <div class="w-full aspect-[2/1] rounded-2xl border-2 border-dashed border-slate-300 overflow-hidden flex flex-col items-center justify-center bg-white hover:bg-slate-100 transition cursor-pointer relative" onclick="document.getElementById('seo_image_input').click()">
                            <img id="seo_image_preview" src="{{ $article->seo_image ? asset($article->seo_image) : '' }}" class="{{ $article->seo_image ? '' : 'hidden' }} w-full h-full object-cover absolute inset-0 z-0">
                            <div class="{{ $article->seo_image ? 'hidden' : 'flex' }} z-10 flex-col items-center justify-center text-slate-400 group-hover:text-[#0194F3]">
                                <i data-lucide="image" class="w-8 h-8 mb-2"></i>
                                <span class="text-sm font-medium">Klik untuk upload gambar</span>
                            </div>
                        </div>
                        <div class="absolute -bottom-3 -right-3 w-10 h-10 bg-[#5438FF] rounded-full flex items-center justify-center text-white shadow-lg cursor-pointer hover:bg-blue-700 z-20" onclick="document.getElementById('seo_image_input').click()">
                            <i data-lucide="cloud-upload" class="w-5 h-5"></i>
                        </div>
                        <input type="file" name="seo_image" id="seo_image_input" accept=".png,.jpg,.jpeg,.webp" class="hidden" onchange="previewSeoImage(this)">
                    </div>
                    <p class="text-xs text-slate-500 mt-2 font-medium">Supported Files: <b>.png, .jpg, .jpeg, .webp</b>. Rekomendasi ukuran <b>1180x600px</b>.</p>
                </div>

                <!-- Right: Meta fields & Submit -->
                <div class="lg:col-span-2 space-y-5">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="seo_title" class="block text-sm font-bold text-slate-700">SEO Title</label>
                            <span id="seo_title_counter" class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-slate-100 text-slate-600">0/65</span>
                        </div>
                        <input type="text" name="seo_title" id="seo_title" value="{{ old('seo_title', $article->seo_title ?: $article->meta_title) }}" placeholder="Judul optimal pencarian Google (maks. 65 karakter)" class="w-full rounded-xl border-slate-300 focus:border-[#0194F3] focus:ring-[#0194F3]">
                    </div>

                    <div>
                        <label for="meta_keywords" class="block text-sm font-bold text-slate-700 mb-2">
                            Meta Keywords <span class="text-slate-400 font-normal text-xs ml-1">Pisahkan dengan koma (,) atau tekan Enter</span>
                        </label>
                        <input type="text" name="meta_keywords" id="meta_keywords" value="{{ old('meta_keywords', $article->meta_keywords) }}" class="w-full rounded-xl border-slate-300 focus:border-[#0194F3] focus:ring-[#0194F3]">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="meta_desc" class="block text-sm font-bold text-slate-700">Meta Description</label>
                            <span id="meta_desc_counter" class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-slate-100 text-slate-600">0/160</span>
                        </div>
                        <textarea name="meta_desc" id="meta_desc" rows="3" placeholder="Ringkasan artikel optimal untuk hasil pencarian Google (145–160 karakter)" class="w-full rounded-xl border-slate-300 focus:border-[#0194F3] focus:ring-[#0194F3]">{{ old('meta_desc', $article->meta_desc) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="social_title" class="block text-sm font-bold text-slate-700 mb-2">Social Title</label>
                            <input type="text" name="social_title" id="social_title" value="{{ old('social_title', $article->social_title) }}" class="w-full rounded-xl border-slate-300 focus:border-[#0194F3] focus:ring-[#0194F3]">
                        </div>
                        <div>
                            <label for="social_desc" class="block text-sm font-bold text-slate-700 mb-2">Social Description</label>
                            <textarea name="social_desc" id="social_desc" rows="3" class="w-full rounded-xl border-slate-300 focus:border-[#0194F3] focus:ring-[#0194F3]">{{ old('social_desc', $article->social_desc) }}</textarea>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-[#3B30FF] text-white px-4 py-3 rounded-xl font-bold hover:bg-blue-700 transition">Update Artikel</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@include('admin.articles._editor_and_seo_scripts')
@endpush
