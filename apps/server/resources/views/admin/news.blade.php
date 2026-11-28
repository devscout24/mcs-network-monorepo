@extends('admin.layouts.app')

@section('title', 'News CMS')
@section('page_title', 'News & Editorial CMS')
@section('page_subtitle', 'Publish industry guides, maintenance tips, and select the single featured hero article')

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar & Filters -->
    <div class="glass-panel rounded-3xl p-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <!-- Search Form -->
            <form action="{{ route('admin.news') }}" method="GET" class="flex items-center gap-2">
                <div class="relative">
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Search articles..." 
                        class="bg-obsidian-900 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500/50 w-56 sm:w-64"
                    />
                    @if(request('search'))
                        <a href="{{ route('admin.news') }}" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-white text-xs">✕</a>
                    @endif
                </div>

                <!-- Category Filter -->
                <select 
                    name="category_id" 
                    onchange="this.form.submit()" 
                    class="bg-obsidian-900 border border-white/10 rounded-xl px-3 py-2 text-xs text-slate-300 focus:outline-none focus:border-emerald-500/50"
                >
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>

                <!-- Status Filter -->
                <select 
                    name="status" 
                    onchange="this.form.submit()" 
                    class="bg-obsidian-900 border border-white/10 rounded-xl px-3 py-2 text-xs text-slate-300 focus:outline-none focus:border-emerald-500/50"
                >
                    <option value="">All Statuses</option>
                    <option value="featured" {{ request('status') === 'featured' ? 'selected' : '' }}>Featured Hero Only</option>
                    <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                </select>
            </form>
        </div>

        <!-- Post Action Button -->
        <div class="flex items-center gap-3">
            <a 
                href="{{ route('admin.news.create') }}" 
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/20 transition-all cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Create New Article</span>
            </a>
        </div>
    </div>

    <!-- Articles Table -->
    <div class="glass-panel rounded-3xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/5 bg-white/[0.01] text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="p-4 font-semibold">Post</th>
                        <th class="p-4 font-semibold">Category</th>
                        <th class="p-4 font-semibold text-center">Featured Post</th>
                        <th class="p-4 font-semibold">Views</th>
                        <th class="p-4 font-semibold">Status</th>
                        <th class="p-4 font-semibold">Date</th>
                        <th class="p-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($articles as $art)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-white/[0.02] transition-colors {{ $art->is_featured ? 'bg-amber-500/[0.04]' : '' }}">
                            <!-- Thumbnail & Title -->
                            <td class="p-4">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-white/10 overflow-hidden flex-shrink-0 relative">
                                        @if($art->featured_image)
                                            <img 
                                                src="{{ str_starts_with($art->featured_image, 'http') || str_starts_with($art->featured_image, '/') ? $art->featured_image : asset('storage/' . $art->featured_image) }}" 
                                                alt="{{ $art->title }}" 
                                                class="w-full h-full object-cover" 
                                                onerror="this.onerror=null; this.src='/images/news-placeholder.svg';"
                                            />
                                        @else
                                            <div class="w-full h-full flex flex-col items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-400">
                                                <svg class="w-4 h-4 text-slate-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                                <span class="text-[9px] font-mono text-slate-400">No img</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0 max-w-sm">
                                        <div class="font-bold text-slate-900 dark:text-white text-sm truncate flex items-center gap-2">
                                            <span class="truncate">{{ $art->title }}</span>
                                            @if($art->is_featured)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-amber-50 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">
                                                    ★ HERO
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono truncate mt-0.5">/news/{{ $art->slug }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- Category -->
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-slate-300 text-[11px] font-semibold border border-blue-200/80 dark:border-white/5 shadow-2xs">
                                    {{ $art->category->name ?? 'General' }}
                                </span>
                            </td>

                            <!-- Featured Toggle -->
                            <td class="p-4 text-center">
                                <form action="{{ route('admin.news.toggle-featured', $art->id) }}" method="POST" class="inline">
                                    @csrf
                                    @if($art->is_featured)
                                        <button 
                                            type="submit" 
                                            title="Click to unfeature. Only 1 article can be featured at a time."
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold bg-amber-50 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/40 hover:bg-amber-100 dark:hover:bg-amber-500/30 transition-all cursor-pointer shadow-2xs"
                                        >
                                            <svg class="w-3.5 h-3.5 fill-amber-500 text-amber-500 dark:fill-amber-400 dark:text-amber-400" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                            <span>Featured</span>
                                        </button>
                                    @else
                                        <button 
                                            type="submit" 
                                            title="Click to make this the single featured article on the news page."
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-semibold bg-slate-50 dark:bg-white/[0.03] hover:bg-amber-50 dark:hover:bg-amber-500/15 text-slate-600 dark:text-slate-400 hover:text-amber-700 dark:hover:text-amber-300 border border-slate-200 dark:border-white/10 hover:border-amber-200 dark:hover:border-amber-500/30 transition-all cursor-pointer shadow-2xs"
                                        >
                                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                            </svg>
                                            <span>Make Feature</span>
                                        </button>
                                    @endif
                                </form>
                            </td>

                            <!-- Views -->
                            <td class="p-4 font-mono text-slate-600 dark:text-slate-300">
                                {{ number_format($art->views_count ?? 0) }} views
                            </td>

                            <!-- Publish Status -->
                            <td class="p-4">
                                <form action="{{ route('admin.news.toggle', $art->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button 
                                        type="submit" 
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold tracking-wider uppercase cursor-pointer transition-all {{ $art->is_published ? 'bg-emerald-50 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/30 border border-emerald-200 dark:border-emerald-500/30 shadow-2xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-white/5 shadow-2xs' }}"
                                    >
                                        {{ $art->is_published ? 'Published' : 'Draft' }}
                                    </button>
                                </form>
                            </td>

                            <!-- Date -->
                            <td class="p-4 text-slate-500 dark:text-slate-400 font-mono text-[11px]">
                                {{ $art->published_at ? $art->published_at->format('d M Y') : $art->created_at->format('d M Y') }}
                            </td>

                            <!-- Actions -->
                            <td class="p-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Edit Button -->
                                    <a 
                                        href="{{ route('admin.news.edit', $art->id) }}" 
                                        title="Edit Article"
                                        class="p-2 text-slate-400 hover:text-emerald-400 hover:bg-emerald-500/10 rounded-xl transition-all cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </a>

                                    <!-- Delete Button -->
                                    <form action="{{ route('admin.news.delete', $art->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button 
                                            type="submit" 
                                            data-confirm="Are you sure you want to delete '{{ addslashes($art->title) }}'? This action cannot be undone." 
                                            data-confirm-title="Delete Article"
                                            data-confirm-variant="destructive"
                                            data-confirm-button="Delete Article"
                                            title="Delete Article"
                                            class="p-2 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-xl transition-all cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-12 text-center text-slate-400">
                                <div class="max-w-sm mx-auto flex flex-col items-center">
                                    <div class="w-12 h-12 rounded-2xl bg-white/[0.02] border border-white/5 flex items-center justify-center text-slate-500 mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path>
                                        </svg>
                                    </div>
                                    <div class="font-bold text-white text-sm mb-1">No articles found</div>
                                    <p class="text-xs text-slate-500 mb-4">Start publishing industry news, servicing guides, and updates for the MCS Network.</p>
                                    <a 
                                        href="{{ route('admin.news.create') }}" 
                                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-lg shadow-emerald-600/20"
                                    >
                                        Create First Article
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($articles->hasPages())
            <div class="p-4 border-t border-white/5">
                {{ $articles->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
