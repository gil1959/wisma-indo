<link href="https://cdn.jsdelivr.net/npm/@yaireo/tagify/dist/tagify.css" rel="stylesheet" type="text/css" />
<script src="https://cdn.jsdelivr.net/npm/@yaireo/tagify"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js"></script>

<script>
(function() {
    let articleEditorMode = 'visual'; // 'visual' | 'html'
    let articleKeywordsTagify = null;

    // 1. Initialize Tagify for Meta Keywords
    const keywordsInput = document.querySelector('#meta_keywords');
    if (keywordsInput) {
        articleKeywordsTagify = new Tagify(keywordsInput, {
            delimiters: ',',
            maxTags: 12,
        });
        window.articleKeywordsTagify = articleKeywordsTagify;
    }

    // 2. Real-time Character Counters (SEO Title <= 65, Meta Description <= 160)
    function updateCharCounter(inputId, counterId, maxLen, idealMin) {
        const el = document.getElementById(inputId);
        const counter = document.getElementById(counterId);
        if (!el || !counter) return;

        const len = (el.value || '').trim().length;
        counter.textContent = len + '/' + maxLen;

        counter.classList.remove('bg-slate-100', 'text-slate-600', 'bg-emerald-100', 'text-emerald-700', 'bg-amber-100', 'text-amber-700', 'bg-red-100', 'text-red-700');
        if (len === 0) {
            counter.classList.add('bg-slate-100', 'text-slate-600');
        } else if (len > maxLen) {
            counter.classList.add('bg-red-100', 'text-red-700');
        } else if (idealMin && len < idealMin) {
            counter.classList.add('bg-amber-100', 'text-amber-700');
        } else {
            counter.classList.add('bg-emerald-100', 'text-emerald-700');
        }
    }

    function refreshAllSeoCounters() {
        updateCharCounter('seo_title', 'seo_title_counter', 65, 30);
        updateCharCounter('meta_desc', 'meta_desc_counter', 160, 120);
    }

    const seoTitleInput = document.getElementById('seo_title');
    const metaDescInput = document.getElementById('meta_desc');
    if (seoTitleInput) {
        seoTitleInput.addEventListener('input', () => updateCharCounter('seo_title', 'seo_title_counter', 65, 30));
    }
    if (metaDescInput) {
        metaDescInput.addEventListener('input', () => updateCharCounter('meta_desc', 'meta_desc_counter', 160, 120));
    }
    refreshAllSeoCounters();

    // 3. SEO Image Preview
    window.previewSeoImage = function(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('seo_image_preview');
                if (img) {
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                }
                const placeholder = input.parentElement.querySelector('.z-10.flex-col');
                if (placeholder) {
                    placeholder.classList.remove('flex');
                    placeholder.classList.add('hidden');
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    };

    // 4. Helper to read & set article HTML content across Visual & Source HTML modes
    window.getArticleEditorContent = function() {
        const sourceArea = document.getElementById('article-html-source');
        const hiddenArea = document.getElementById('article-content-editor');
        if (articleEditorMode === 'html' && sourceArea) {
            return sourceArea.value || '';
        }
        const ed = window.tinymce ? tinymce.get('article-content-editor') : null;
        if (ed) {
            return ed.getContent() || '';
        }
        return hiddenArea ? (hiddenArea.value || '') : '';
    };

    window.setArticleEditorContent = function(html) {
        const sourceArea = document.getElementById('article-html-source');
        const hiddenArea = document.getElementById('article-content-editor');
        if (sourceArea) sourceArea.value = html;
        if (hiddenArea) hiddenArea.value = html;
        const ed = window.tinymce ? tinymce.get('article-content-editor') : null;
        if (ed) {
            ed.setContent(html);
            ed.save();
        }
    };

    // 5. Mode Switcher: "Mode Visual" <-> "</> Source HTML"
    window.switchArticleEditorMode = function(mode) {
        if (mode === articleEditorMode) return;

        const btnVisual = document.getElementById('btnModeVisual');
        const btnHtml = document.getElementById('btnModeHtml');
        const sourceArea = document.getElementById('article-html-source');
        const hiddenArea = document.getElementById('article-content-editor');
        const ed = window.tinymce ? tinymce.get('article-content-editor') : null;
        const toxContainer = ed ? ed.getContainer() : document.querySelector('#article-editor-wrapper .tox-tinymce');

        if (mode === 'html') {
            const currentHtml = ed ? ed.getContent() : (hiddenArea ? hiddenArea.value : '');
            if (sourceArea) {
                sourceArea.value = currentHtml;
                sourceArea.classList.remove('hidden');
            }
            if (toxContainer) {
                toxContainer.style.display = 'none';
            }
            articleEditorMode = 'html';

            if (btnHtml) {
                btnHtml.classList.add('bg-[#0194F3]', 'text-white', 'shadow-sm');
                btnHtml.classList.remove('bg-white', 'text-slate-600', 'hover:bg-slate-100');
            }
            if (btnVisual) {
                btnVisual.classList.remove('bg-[#0194F3]', 'text-white', 'shadow-sm');
                btnVisual.classList.add('bg-white', 'text-slate-600', 'hover:bg-slate-100');
            }
        } else {
            const rawHtml = sourceArea ? sourceArea.value : (hiddenArea ? hiddenArea.value : '');
            if (hiddenArea) hiddenArea.value = rawHtml;
            if (ed) {
                ed.setContent(rawHtml);
                ed.save();
            }
            if (sourceArea) {
                sourceArea.classList.add('hidden');
            }
            if (toxContainer) {
                toxContainer.style.display = '';
            }
            articleEditorMode = 'visual';

            if (btnVisual) {
                btnVisual.classList.add('bg-[#0194F3]', 'text-white', 'shadow-sm');
                btnVisual.classList.remove('bg-white', 'text-slate-600', 'hover:bg-slate-100');
            }
            if (btnHtml) {
                btnHtml.classList.remove('bg-[#0194F3]', 'text-white', 'shadow-sm');
                btnHtml.classList.add('bg-white', 'text-slate-600', 'hover:bg-slate-100');
            }
        }
    };

    // Keep textarea synchronized on form submission regardless of active mode
    const articleForm = document.getElementById('articleForm');
    if (articleForm) {
        articleForm.addEventListener('submit', function() {
            const sourceArea = document.getElementById('article-html-source');
            const hiddenArea = document.getElementById('article-content-editor');
            const ed = window.tinymce ? tinymce.get('article-content-editor') : null;

            if (articleEditorMode === 'html' && sourceArea) {
                if (hiddenArea) hiddenArea.value = sourceArea.value;
                if (ed) {
                    ed.setContent(sourceArea.value);
                    ed.save();
                }
            } else if (ed) {
                ed.save();
            }
        });
    }

    // 6. Initialize Upgraded Isolated TinyMCE 6 ONLY for #article-content-editor
    if (window.tinymce && document.getElementById('article-content-editor')) {
        tinymce.init({
            selector: '#article-content-editor',
            height: 540,
            menubar: 'edit view insert format table tools',
            branding: false,
            promotion: false,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | ' +
                     'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | ' +
                     'blockquote table link image media | removeformat code fullscreen',
            toolbar_mode: 'wrap',
            block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4',
            // Preserve all imported HTML structures (tables, figures, iframes, JSON-LD, div/span classes & styles)
            valid_elements: '*[*]',
            extended_valid_elements: 'script[type|src|async|defer],iframe[src|width|height|frameborder|allow|allowfullscreen|style|class|title|loading|referrerpolicy],table[*],thead[*],tbody[*],tfoot[*],tr[*],td[*],th[*],figure[*],figcaption[*],div[*],span[*],style[*]',
            verify_html: false,
            cleanup: false,
            entity_encoding: 'raw',
            relative_urls: false,
            remove_script_host: false,
            convert_urls: false,
            media_live_embeds: true,
            sandbox_iframes: false,
            // Local Server Image Upload Endpoint
            automatic_uploads: true,
            images_upload_url: '{{ route("admin.articles.upload_image") }}',
            images_upload_handler: function(blobInfo, progress) {
                return new Promise(function(resolve, reject) {
                    const formData = new FormData();
                    formData.append('file', blobInfo.blob(), blobInfo.filename());

                    fetch('{{ route("admin.articles.upload_image") }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: formData
                    })
                    .then(function(response) {
                        if (!response.ok) {
                            throw new Error('HTTP Error: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(function(json) {
                        if (!json || typeof json.location !== 'string') {
                            reject('Respon upload gambar tidak valid.');
                            return;
                        }
                        resolve(json.location);
                    })
                    .catch(function(err) {
                        reject('Gagal mengunggah gambar: ' + err.message);
                    });
                });
            },
            content_style: [
                'body { font-family: Nunito, Helvetica, Arial, sans-serif; font-size: 16px; line-height: 1.75; color: #334155; padding: 12px 16px; }',
                'h2 { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin-top: 1.5em; margin-bottom: 0.6em; }',
                'h3 { font-size: 1.25rem; font-weight: 700; color: #1e293b; margin-top: 1.3em; margin-bottom: 0.5em; }',
                'h4 { font-size: 1.1rem; font-weight: 700; color: #334155; margin-top: 1.1em; margin-bottom: 0.4em; }',
                'table { width: 100%; border-collapse: collapse; margin: 1.25rem 0; }',
                'table th, table td { border: 1px solid #cbd5e1; padding: 8px 12px; text-align: left; }',
                'table th { background: #f8fafc; font-weight: 700; }',
                'blockquote { border-left: 4px solid #0194F3; background: #f8fafc; padding: 10px 16px; margin: 1rem 0; color: #475569; }',
                'img { max-width: 100%; height: auto; border-radius: 10px; }',
                '.video-responsive, .youtube-embed-wrapper, .aspect-video { position: relative; width: 100%; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 12px; margin: 1.5rem 0; }',
                '.video-responsive iframe, .youtube-embed-wrapper iframe, .aspect-video iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0; }'
            ].join(' '),
            setup: function(editor) {
                editor.on('change keyup undo redo', function() {
                    editor.save();
                    const sourceArea = document.getElementById('article-html-source');
                    if (sourceArea && articleEditorMode === 'visual') {
                        sourceArea.value = editor.getContent();
                    }
                });
            }
        });
    }

    // 7. Smart "Generate SEO Otomatis" Logic
    const SEO_STOP_WORDS = new Set([
        'dan', 'yang', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'atau', 'ini', 'itu',
        'adalah', 'sebagai', 'dalam', 'akan', 'juga', 'oleh', 'agar', 'karena', 'lebih',
        'dapat', 'bisa', 'anda', 'kita', 'kami', 'mereka', 'tidak', 'belum', 'sudah', 'telah',
        'saat', 'ketika', 'secara', 'tentang', 'bagi', 'serta', 'namun', 'tetapi', 'seperti',
        'the', 'and', 'for', 'with', 'from', 'that', 'this', 'your', 'about', 'into', 'are',
        'cara', 'tips', 'panduan', 'lengkap', 'terbaru', 'tahun', 'berapa', 'mengapa', 'bagaimana'
    ]);

    function truncateOnWordBoundary(text, maxLen) {
        const clean = (text || '').replace(/\s+/g, ' ').trim();
        if (clean.length <= maxLen) return clean;
        let cut = clean.slice(0, maxLen);
        const lastSpace = cut.lastIndexOf(' ');
        if (lastSpace >= Math.floor(maxLen * 0.6)) {
            cut = cut.slice(0, lastSpace);
        }
        return cut.replace(/[\s,.;:\-|—–/]+$/, '');
    }

    function buildSeoTitle(title) {
        const brand = 'Wismaindo';
        const suffix = ' | ' + brand;
        const clean = (title || '').replace(/\s+/g, ' ').trim();
        if (!clean) return '';

        const hasBrand = clean.toLowerCase().includes(brand.toLowerCase());
        if (!hasBrand && (clean + suffix).length <= 65) {
            return clean + suffix;
        }
        if (hasBrand && clean.length <= 65) {
            return clean;
        }
        if (!hasBrand) {
            const budget = 65 - suffix.length;
            if (budget >= 32) {
                const shortTitle = truncateOnWordBoundary(clean, budget);
                if (shortTitle.length >= 24) {
                    return shortTitle + suffix;
                }
            }
        }
        return truncateOnWordBoundary(clean, 65);
    }

    function buildMetaDescription(html, fallbackTitle) {
        const doc = new DOMParser().parseFromString(html || '', 'text/html');
        doc.querySelectorAll('script, style, noscript, table, svg, iframe, h1, h2, h3, h4, h5, h6').forEach(el => el.remove());

        const paragraphs = Array.from(doc.querySelectorAll('p'))
            .map(p => (p.textContent || '').replace(/\u00A0/g, ' ').replace(/\s+/g, ' ').trim())
            .filter(t => t.length >= 25);

        let text = '';
        if (paragraphs.length > 0) {
            const collected = [];
            for (const p of paragraphs) {
                collected.push(p);
                if (collected.join(' ').length >= 220) break;
            }
            text = collected.join(' ');
        } else {
            text = (doc.body.textContent || '').replace(/\u00A0/g, ' ').replace(/\s+/g, ' ').trim();
        }

        if (!text) text = (fallbackTitle || '').trim();
        if (text.length <= 160) return text;

        const slice = text.slice(0, 160);
        const sentenceMatch = slice.match(/^(.{120,160}?[.!?])(?:\s|$)/);
        if (sentenceMatch) {
            return sentenceMatch[1].trim();
        }
        return truncateOnWordBoundary(text, 160);
    }

    function buildMetaKeywords(title, html, categoryName) {
        const doc = new DOMParser().parseFromString(html || '', 'text/html');
        const phrases = [];
        const seen = new Set();

        const addPhrase = (raw) => {
            if (phrases.length >= 8 || !raw) return;
            let clean = String(raw)
                .replace(/\u00A0/g, ' ')
                .replace(/^\s*(?:\d+[\.\)\-:]\s*|[a-zA-Z][\.\)]\s*)/, '')
                .replace(/[^\p{L}\p{N}\s\-&]/gu, ' ')
                .replace(/\s+/g, ' ')
                .trim();

            let lower = clean.toLowerCase();
            if (!lower || lower.length < 3 || lower.length > 55) return;

            const words = clean.split(' ');
            if (words.length > 6) {
                clean = words.slice(0, 5).join(' ');
                lower = clean.toLowerCase();
            }

            if (SEO_STOP_WORDS.has(lower) || seen.has(lower)) return;
            seen.add(lower);
            phrases.push(clean);
        };

        // 1. Title phrases
        (title || '').split(/\s*[:|\-–—]\s*/).forEach(part => addPhrase(part));

        // 2. Category
        if (categoryName && categoryName.toLowerCase() !== 'pilih kategori...') {
            addPhrase(categoryName);
        }

        // 3. Headings H2 & H3
        doc.querySelectorAll('h2, h3').forEach(el => addPhrase(el.textContent));

        // 4. Bold / strong terms
        doc.querySelectorAll('strong, b').forEach(el => addPhrase(el.textContent));

        // 5. Fallback frequent significant terms if < 5
        if (phrases.length < 5) {
            const plain = ((title || '') + ' ' + (doc.body.textContent || ''))
                .toLowerCase()
                .replace(/[^\p{L}\p{N}\s]/gu, ' ');
            const freq = {};
            plain.split(/\s+/).forEach(w => {
                if (w.length >= 4 && !/^\d+$/.test(w) && !SEO_STOP_WORDS.has(w)) {
                    freq[w] = (freq[w] || 0) + 1;
                }
            });
            Object.keys(freq)
                .sort((a, b) => freq[b] - freq[a])
                .forEach(w => {
                    if (phrases.length < 5) addPhrase(w);
                });
        }

        return phrases.slice(0, 8);
    }

    window.generateAutoSeo = function() {
        const titleInput = document.querySelector('input[name="title"]');
        const title = titleInput ? titleInput.value.trim() : '';
        const htmlContent = window.getArticleEditorContent();

        if (!title && !htmlContent.trim()) {
            Swal.fire('Perhatian', 'Silakan isi Judul Artikel atau Konten terlebih dahulu sebelum generate SEO otomatis.', 'warning');
            return;
        }

        let categoryName = '';
        const catSelect = document.querySelector('select[name="category_id"]');
        if (catSelect && catSelect.value && catSelect.options[catSelect.selectedIndex]) {
            categoryName = catSelect.options[catSelect.selectedIndex].text.trim();
        }

        const seoTitle = buildSeoTitle(title || 'Artikel Wismaindo');
        const metaDesc = buildMetaDescription(htmlContent, title);
        const keywords = buildMetaKeywords(title, htmlContent, categoryName);

        const seoTitleEl = document.getElementById('seo_title');
        const metaDescEl = document.getElementById('meta_desc');
        const socialTitleEl = document.getElementById('social_title');
        const socialDescEl = document.getElementById('social_desc');

        if (seoTitleEl) seoTitleEl.value = seoTitle;
        if (metaDescEl) metaDescEl.value = metaDesc;
        if (socialTitleEl) socialTitleEl.value = seoTitle;
        if (socialDescEl) socialDescEl.value = metaDesc;

        if (articleKeywordsTagify) {
            articleKeywordsTagify.removeAllTags();
            if (keywords.length > 0) {
                articleKeywordsTagify.addTags(keywords);
            }
        } else if (keywordsInput) {
            keywordsInput.value = keywords.join(', ');
        }

        refreshAllSeoCounters();

        if (window.Swal) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'SEO otomatis berhasil diisi!',
                showConfirmButton: false,
                timer: 2200
            });
        }
    };

    // 8. Existing AI Content Generator (updated for #article-content-editor & select[name="category_id"])
    window.generateAiArticle = function() {
        const titleInput = document.querySelector('input[name="title"]');
        const title = titleInput ? titleInput.value.trim() : '';
        if (!title) {
            Swal.fire('Perhatian', 'Silakan isi Judul Artikel terlebih dahulu.', 'warning');
            return;
        }

        const btn = document.getElementById('btnAiDesc');
        const originalText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i> Loading...';
            btn.disabled = true;
            if (window.lucide) lucide.createIcons();
        }

        let category = '';
        const categorySelect = document.querySelector('select[name="category_id"]');
        if (categorySelect && categorySelect.value && categorySelect.options[categorySelect.selectedIndex]) {
            category = categorySelect.options[categorySelect.selectedIndex].text;
        }

        fetch('{{ route("ai.generate") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                type: 'article',
                title: title,
                category: category
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.setArticleEditorContent(data.data);
            } else {
                Swal.fire('Gagal', data.message || 'Gagal generate dengan AI.', 'error');
            }
        })
        .catch(error => {
            Swal.fire('Error', 'Terjadi kesalahan koneksi saat menghubungi AI.', 'error');
            console.error(error);
        })
        .finally(() => {
            if (btn) {
                btn.innerHTML = originalText;
                btn.disabled = false;
                if (window.lucide) lucide.createIcons();
            }
        });
    };
})();
</script>
