@extends('admin.layouts.app')

@section('title', 'Edit Article')
@section('page_title', 'Edit News Article')
@section('page_subtitle', 'Update article content, manage featured hero status, and publication lifecycle')

@push('styles')
<!-- Summernote Lite CSS (No Bootstrap dependency, clean integration with Tailwind) -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<style>
    /* =========================================================================
       Summernote Lite WYSIWYG Styling (Dark & Light Theme Adaptable)
       ========================================================================= */

    /* Universal Frame */
    .note-editor.note-frame {
        border-radius: 1rem !important;
        overflow: hidden !important;
        transition: all 0.2s ease !important;
    }

    /* DARK THEME (Obsidian) */
    html.dark .note-editor.note-frame {
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        background-color: #0b0f17 !important;
    }
    html.dark .note-toolbar {
        background-color: #0e1420 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        padding: 8px 12px !important;
    }
    html.dark .note-btn {
        background-color: rgba(255, 255, 255, 0.05) !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        color: #cbd5e1 !important;
        border-radius: 0.5rem !important;
        font-size: 12px !important;
        padding: 4px 8px !important;
        transition: all 0.2s !important;
    }
    html.dark .note-btn:hover, html.dark .note-btn.active {
        background-color: rgba(16, 185, 129, 0.15) !important;
        border-color: rgba(16, 185, 129, 0.3) !important;
        color: #34d399 !important;
    }
    html.dark .note-dropdown-menu {
        background-color: #111827 !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        border-radius: 0.75rem !important;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5) !important;
        color: #f1f5f9 !important;
    }
    html.dark .note-dropdown-item {
        color: #e2e8f0 !important;
        padding: 6px 12px !important;
        font-size: 13px !important;
    }
    html.dark .note-dropdown-item:hover {
        background-color: rgba(16, 185, 129, 0.15) !important;
        color: #34d399 !important;
    }
    html.dark .note-editable {
        background-color: #070a10 !important;
        color: #f1f5f9 !important;
        min-height: 380px !important;
        font-family: 'Inter', sans-serif !important;
        font-size: 14px !important;
        line-height: 1.7 !important;
        padding: 20px !important;
    }
    html.dark .note-editable h2 {
        font-size: 22px !important;
        font-weight: 700 !important;
        color: #ffffff !important;
        margin-top: 1.25rem !important;
        margin-bottom: 0.5rem !important;
    }
    html.dark .note-editable h3 {
        font-size: 18px !important;
        font-weight: 600 !important;
        color: #ffffff !important;
        margin-top: 1rem !important;
        margin-bottom: 0.5rem !important;
    }
    html.dark .note-editable p {
        margin-bottom: 0.75rem !important;
        color: #cbd5e1 !important;
    }
    html.dark .note-editable ul {
        list-style-type: disc !important;
        padding-left: 1.5rem !important;
        margin-bottom: 0.75rem !important;
    }
    html.dark .note-editable ol {
        list-style-type: decimal !important;
        padding-left: 1.5rem !important;
        margin-bottom: 0.75rem !important;
    }
    html.dark .note-editable blockquote {
        border-left: 4px solid #10b981 !important;
        padding-left: 1rem !important;
        font-style: italic !important;
        color: #94a3b8 !important;
        margin: 1rem 0 !important;
    }
    html.dark .note-statusbar {
        background-color: #0e1420 !important;
        border-top: 1px solid rgba(255, 255, 255, 0.05) !important;
    }
    html.dark .note-modal-content {
        background-color: #111827 !important;
        color: #f8fafc !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        border-radius: 1rem !important;
    }
    html.dark .note-modal-header {
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    }
    html.dark .note-modal-footer {
        border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
    }
    html.dark .note-form-control {
        background-color: #070a10 !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        color: #ffffff !important;
        border-radius: 0.5rem !important;
        padding: 6px 10px !important;
    }

    /* LIGHT THEME (Clean Crisp Elevation) */
    html:not(.dark) .note-editor.note-frame {
        border: 1px solid #cbd5e1 !important;
        background-color: #ffffff !important;
        box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.08), 0 1px 2px -1px rgba(15, 23, 42, 0.05) !important;
    }
    html:not(.dark) .note-toolbar {
        background-color: #f8fafc !important;
        border-bottom: 1px solid #e2e8f0 !important;
        padding: 8px 12px !important;
    }
    html:not(.dark) .note-btn {
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        color: #334155 !important;
        border-radius: 0.5rem !important;
        font-size: 12px !important;
        padding: 4px 8px !important;
        transition: all 0.2s !important;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.03) !important;
    }
    html:not(.dark) .note-btn:hover, html:not(.dark) .note-btn.active {
        background-color: #ecfdf5 !important;
        border-color: #a7f3d0 !important;
        color: #059669 !important;
    }
    html:not(.dark) .note-dropdown-menu {
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.75rem !important;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.1), 0 8px 10px -6px rgba(15, 23, 42, 0.05) !important;
        color: #1e293b !important;
    }
    html:not(.dark) .note-dropdown-item {
        color: #334155 !important;
        padding: 6px 12px !important;
        font-size: 13px !important;
    }
    html:not(.dark) .note-dropdown-item:hover {
        background-color: #f0fdf4 !important;
        color: #059669 !important;
    }
    html:not(.dark) .note-editable {
        background-color: #ffffff !important;
        color: #0f172a !important;
        min-height: 380px !important;
        font-family: 'Inter', sans-serif !important;
        font-size: 14px !important;
        line-height: 1.7 !important;
        padding: 20px !important;
    }
    html:not(.dark) .note-editable h2 {
        font-size: 22px !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        margin-top: 1.25rem !important;
        margin-bottom: 0.5rem !important;
    }
    html:not(.dark) .note-editable h3 {
        font-size: 18px !important;
        font-weight: 600 !important;
        color: #1e293b !important;
        margin-top: 1rem !important;
        margin-bottom: 0.5rem !important;
    }
    html:not(.dark) .note-editable p {
        margin-bottom: 0.75rem !important;
        color: #334155 !important;
    }
    html:not(.dark) .note-editable ul {
        list-style-type: disc !important;
        padding-left: 1.5rem !important;
        margin-bottom: 0.75rem !important;
        color: #334155 !important;
    }
    html:not(.dark) .note-editable ol {
        list-style-type: decimal !important;
        padding-left: 1.5rem !important;
        margin-bottom: 0.75rem !important;
        color: #334155 !important;
    }
    html:not(.dark) .note-editable blockquote {
        border-left: 4px solid #10b981 !important;
        padding-left: 1rem !important;
        font-style: italic !important;
        color: #475569 !important;
        background-color: #f8fafc !important;
        border-radius: 0 0.5rem 0.5rem 0 !important;
        padding: 0.75rem 1rem !important;
        margin: 1rem 0 !important;
    }
    html:not(.dark) .note-statusbar {
        background-color: #f8fafc !important;
        border-top: 1px solid #e2e8f0 !important;
    }
    html:not(.dark) .note-modal-content {
        background-color: #ffffff !important;
        color: #0f172a !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 1rem !important;
        box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.1) !important;
    }
    html:not(.dark) .note-modal-header {
        border-bottom: 1px solid #e2e8f0 !important;
    }
    html:not(.dark) .note-modal-footer {
        border-top: 1px solid #e2e8f0 !important;
    }
    html:not(.dark) .note-form-control {
        background-color: #f8fafc !important;
        border: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
        border-radius: 0.5rem !important;
        padding: 6px 10px !important;
    }
</style>
@endpush

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumb & Back -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.news') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Back to News Articles</span>
        </a>

        <div class="flex items-center gap-2">
            <span class="text-xs text-slate-400 font-mono">ID: #{{ $article->id }}</span>
            @if($article->is_featured)
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">
                    ★ Current Hero
                </span>
            @endif
        </div>
    </div>

    <!-- Error Validation Callout -->
    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-1">
            <div class="font-bold">Please correct the following errors:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form -->
    <form action="{{ route('admin.news.update', $article->id) }}" method="POST" enctype="multipart/form-data" class="space-y-8">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Content (Left 2 cols) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Title & Slug -->
                <div class="glass-panel rounded-3xl p-6 space-y-4">
                    <div>
                        <label for="title" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                            Article Title <span class="text-rose-400">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="title" 
                            id="title" 
                            value="{{ old('title', $article->title) }}" 
                            required 
                            class="w-full bg-obsidian-900 border border-white/10 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500/50"
                            oninput="updateSlugPreview(this.value)"
                        />
                        <div class="mt-1.5 text-[11px] text-slate-400 font-mono">
                            URL Slug: <span id="slug-preview" class="text-emerald-400">/news/{{ $article->slug }}</span>
                        </div>
                    </div>

                    <!-- Excerpt -->
                    <div>
                        <label for="excerpt" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                            Excerpt / Short Summary
                        </label>
                        <textarea 
                            name="excerpt" 
                            id="excerpt" 
                            rows="3" 
                            class="w-full bg-obsidian-900 border border-white/10 rounded-xl px-4 py-3 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500/50 leading-relaxed"
                        >{{ old('excerpt', $article->excerpt) }}</textarea>
                    </div>
                </div>

                <!-- Rich Text Body with Summernote -->
                <div class="glass-panel rounded-3xl p-6 space-y-3">
                    <div class="flex items-center justify-between">
                        <label for="summernote" class="block text-xs font-bold uppercase tracking-wider text-slate-300">
                            Article Content (Summernote WYSIWYG) <span class="text-rose-400">*</span>
                        </label>
                        <span class="text-[10px] text-slate-400">Full HTML format supported</span>
                    </div>

                    <textarea id="summernote" name="content" required>{{ old('content', $article->content) }}</textarea>
                </div>
            </div>

            <!-- Sidebar Controls (Right col) -->
            <div class="space-y-6">
                <!-- Publishing & Featured Controls -->
                <div class="glass-panel rounded-3xl p-6 space-y-6">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white border-b border-white/5 pb-3">
                        Publishing Options
                    </h3>

                    <!-- Featured Post Setting -->
                    <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 space-y-2">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input 
                                type="checkbox" 
                                name="is_featured" 
                                value="1" 
                                {{ old('is_featured', $article->is_featured) ? 'checked' : '' }}
                                class="w-4 h-4 rounded text-amber-500 bg-obsidian-900 border-white/20 focus:ring-amber-500 cursor-pointer"
                            />
                            <span class="text-xs font-bold text-amber-300 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 fill-amber-400" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" /></svg>
                                Make Single Featured Post
                            </span>
                        </label>
                        <p class="text-[11px] text-amber-200/80 leading-normal pl-7">
                            Only <strong>ONE</strong> post can be featured at any time. Selecting this automatically unfeatures any other post and sets this article as the hero on the news page.
                        </p>
                    </div>

                    <!-- Publish Immediate Toggle -->
                    <div class="space-y-2">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input 
                                type="checkbox" 
                                name="is_published" 
                                value="1" 
                                {{ old('is_published', $article->is_published) ? 'checked' : '' }}
                                class="w-4 h-4 rounded text-emerald-500 bg-obsidian-900 border-white/20 focus:ring-emerald-500 cursor-pointer"
                            />
                            <span class="text-xs font-semibold text-slate-200">
                                Published
                            </span>
                        </label>
                        <p class="text-[11px] text-slate-400 pl-7">
                            When published, this article is live for customers and search engines.
                        </p>
                    </div>

                    <!-- Category -->
                    <div class="space-y-2 pt-2 border-t border-white/5">
                        <label for="category_id" class="block text-xs font-bold uppercase tracking-wider text-slate-300">
                            Category
                        </label>
                        <select 
                            name="category_id" 
                            id="category_id" 
                            class="w-full bg-obsidian-900 border border-white/10 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-emerald-500/50"
                        >
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $article->category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>

                        <!-- Or Add New Category -->
                        <div class="pt-2">
                            <input 
                                type="text" 
                                name="new_category_name" 
                                value="{{ old('new_category_name') }}"
                                placeholder="+ Or create new category..." 
                                class="w-full bg-obsidian-900 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500/50"
                            />
                        </div>
                    </div>


                </div>

                <!-- Featured Image -->
                <div class="glass-panel rounded-3xl p-6 space-y-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white border-b border-white/5 pb-3">
                        Featured Cover Photo
                    </h3>

                    @php
                        $resolvedCurrentImg = null;
                        if (!empty($article->featured_image)) {
                            $resolvedCurrentImg = str_starts_with($article->featured_image, 'http') || str_starts_with($article->featured_image, '/')
                                ? $article->featured_image
                                : asset('storage/' . $article->featured_image);
                        }
                    @endphp

                    <!-- Image Upload -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">
                            Replace Image (Upload Max 5MB)
                        </label>
                        <input 
                            type="file" 
                            name="featured_image_file" 
                            accept="image/*" 
                            id="image-file-input"
                            onchange="previewUploadImage(this)"
                            class="w-full text-xs text-slate-400 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-500/20 file:text-emerald-300 hover:file:bg-emerald-500/30 cursor-pointer"
                        />
                    </div>



                    <!-- Live Preview Box -->
                    <div id="image-preview-container" class="aspect-[16/9] rounded-2xl bg-obsidian-950 border border-white/10 overflow-hidden flex items-center justify-center relative">
                        <img 
                            id="image-preview-img" 
                            src="{{ $resolvedCurrentImg ?? '' }}" 
                            alt="Preview" 
                            class="w-full h-full object-cover {{ $resolvedCurrentImg ? '' : 'hidden' }}" 
                            onerror="this.onerror=null; this.src='/images/news-placeholder.svg';"
                        />
                        <div id="image-preview-placeholder" class="flex flex-col items-center justify-center p-6 text-center {{ $resolvedCurrentImg ? 'hidden' : '' }}">
                            <div class="w-12 h-12 rounded-2xl bg-white/[0.04] border border-white/5 flex items-center justify-center mb-2 text-slate-500">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            <span class="text-xs font-semibold text-slate-300">No cover image</span>
                            <span class="text-[11px] text-slate-500 mt-0.5">Upload a JPEG, PNG, or WebP up to 5MB</span>
                        </div>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="flex items-center gap-3">
                    <button 
                        type="submit" 
                        class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/20 transition-all cursor-pointer flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span>Update Article</span>
                    </button>

                    <a 
                        href="{{ route('admin.news') }}" 
                        class="py-3 px-4 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-slate-300 text-xs font-semibold transition-all cursor-pointer"
                    >
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<!-- jQuery (Required for Summernote Lite) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Summernote Lite JS -->
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>

<script>
    $(document).ready(function() {
        $('#summernote').summernote({
            placeholder: 'Write your comprehensive article content here... Formats, headings, images, and lists are supported.',
            tabsize: 2,
            height: 380,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });
    });

    function updateSlugPreview(title) {
        const slug = title
            .toLowerCase()
            .trim()
            .replace(/[^\w\s-]/g, '')
            .replace(/[\s_-]+/g, '-')
            .replace(/^-+|-+$/g, '');
        document.getElementById('slug-preview').textContent = slug ? '/news/' + slug : '/news/...';
    }

    function previewUploadImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('image-preview-img');
                const placeholder = document.getElementById('image-preview-placeholder');
                img.src = e.target.result;
                img.classList.remove('hidden');
                placeholder.classList.add('hidden');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }


</script>
@endpush
