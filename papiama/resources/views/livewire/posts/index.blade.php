@php
    use App\Support\IndonesianFormatter as Fmt;

    $sortOptions = [
        'score' => 'Skor popularitas',
        'views' => 'Views',
        'reach' => 'Reach',
        'er' => 'Engagement rate',
        'saves' => 'Disimpan (saves)',
        'posted_at' => 'Tanggal posting',
    ];
    $hasFilter = $search || $format || $categoryId || $hashtagId || $period || $sortBy !== 'score';
@endphp

<div class="space-y-5">
    <!-- Filter Card -->
    <div class="bg-white rounded-2xl border border-stone-border p-4 sm:p-5 shadow-2xs space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-stone-500 mb-1">Cari di Caption</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-stone-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Mis. Ayam Geprek, diskon..."
                        class="w-full rounded-xl border border-stone-border pl-9 pr-3 py-2 text-xs text-stone-900 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-stone-500 mb-1">Format</label>
                <select wire:model.live="format" class="w-full rounded-xl border border-stone-border px-3 py-2 text-xs text-stone-800 bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                    <option value="">Semua format</option>
                    @foreach($formats as $key => $meta)
                        <option value="{{ $key }}">{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-stone-500 mb-1">Kategori</label>
                <select wire:model.live="categoryId" class="w-full rounded-xl border border-stone-border px-3 py-2 text-xs text-stone-800 bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat['id'] }}">{{ $cat['name'] }}</option>
                    @endforeach
                    <option value="none">Belum dikategorikan</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-stone-500 mb-1">Hashtag</label>
                <select wire:model.live="hashtagId" class="w-full rounded-xl border border-stone-border px-3 py-2 text-xs text-stone-800 bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                    <option value="">Semua hashtag</option>
                    @foreach($hashtags as $tag)
                        <option value="{{ $tag['id'] }}">#{{ $tag['name'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-stone-500 mb-1">Diposting</label>
                <select wire:model.live="period" class="w-full rounded-xl border border-stone-border px-3 py-2 text-xs text-stone-800 bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                    <option value="0">Semua waktu</option>
                    <option value="7">7 hari terakhir</option>
                    <option value="30">30 hari terakhir</option>
                    <option value="90">90 hari terakhir</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <div class="flex flex-wrap items-center gap-2">
                <label class="text-[11px] font-semibold text-stone-500">Urutkan:</label>
                <select wire:model.live="sortBy" class="rounded-lg border border-stone-border px-2.5 py-1 text-xs text-stone-800 bg-white focus:outline-none">
                    @foreach($sortOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="$set('sortDir', '{{ $sortDir === 'desc' ? 'asc' : 'desc' }}')" class="px-2 py-1 rounded-lg border border-stone-border text-xs text-stone-700 hover:bg-stone-50 cursor-pointer" title="Balik urutan">
                    {{ $sortDir === 'desc' ? '↓ Tertinggi' : '↑ Terendah' }}
                </button>
                @if($hasFilter)
                    <button type="button" wire:click="resetFilters" class="text-xs font-medium text-brand-600 hover:underline cursor-pointer">Reset filter</button>
                @endif
            </div>

            <div class="flex items-center gap-3">
                <p class="text-xs text-stone-500">
                    <span class="font-semibold text-stone-800">{{ $totalMatched }}</span> postingan
                </p>
                <div class="inline-flex rounded-xl border border-stone-border p-0.5 bg-stone-50">
                    @foreach(['grid' => 'Grid', 'table' => 'Tabel'] as $mode => $label)
                        <button type="button" wire:click="$set('view', '{{ $mode }}')"
                            class="px-3 py-1 rounded-lg text-xs font-semibold cursor-pointer transition {{ $view === $mode ? 'bg-white text-stone-900 shadow-2xs' : 'text-stone-500 hover:text-stone-800' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @if($view === 'grid')
        <!-- Grid ala Instagram -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
            @forelse($posts as $post)
                <a href="{{ route('posts.show', $post['id']) }}" wire:key="post-{{ $post['id'] }}" class="group bg-white rounded-2xl border border-stone-border overflow-hidden shadow-2xs hover:border-brand-300 hover:shadow-md transition">
                    <div class="relative aspect-square bg-stone-100">
                        <img src="{{ $post['thumbnail_url'] }}" alt="" loading="lazy" referrerpolicy="no-referrer" class="w-full h-full object-cover">
                        <x-format-badge :format="$post['format']" class="absolute top-2 left-2 shadow-xs" />
                        <span class="absolute top-2 right-2 px-2 py-0.5 rounded-lg text-[11px] font-bold tabular-nums bg-white/95 text-brand-700 shadow-xs">★ {{ Fmt::decimal($post['score'], 0) }}</span>
                        <div class="absolute inset-0 bg-stone-900/55 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-4 text-white text-xs font-semibold tabular-nums">
                            <span>♥ {{ Fmt::compactNumber($post['likes']) }}</span>
                            <span>💬 {{ Fmt::compactNumber($post['comments']) }}</span>
                            <span>🔖 {{ Fmt::compactNumber($post['saves']) }}</span>
                        </div>
                    </div>
                    <div class="p-3">
                        <p class="text-xs font-semibold text-stone-900 truncate group-hover:text-brand-600">{{ $post['title'] }}</p>
                        <p class="text-[11px] text-stone-400 mt-0.5 truncate">{{ $post['category']['name'] ?? 'Belum dikategorikan' }} · {{ Fmt::dateShort($post['posted_at']) }}</p>
                        <div class="flex items-center justify-between mt-2 text-[11px] tabular-nums">
                            <span class="text-stone-500"><strong class="text-stone-900">{{ Fmt::compactNumber($post['views']) }}</strong> views</span>
                            <span class="text-stone-500">ER <strong class="text-stone-900">{{ Fmt::percent($post['er']) }}</strong></span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-stone-border p-12 text-center text-sm text-stone-500">
                    Tidak ada postingan yang sesuai dengan filter saat ini.
                </div>
            @endforelse
        </div>

        @if($posts->hasPages())
            <div class="bg-white rounded-2xl border border-stone-border px-4 py-3">{{ $posts->links() }}</div>
        @endif
    @else
        <!-- Tabel -->
        <div class="bg-white rounded-2xl border border-stone-border shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-stone-border bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="py-3 px-4">Postingan</th>
                            <th class="py-3 px-3">Format</th>
                            <th class="py-3 px-3">Kategori</th>
                            @foreach(['posted_at' => 'Tanggal', 'views' => 'Views', 'reach' => 'Reach', 'er' => 'ER', 'saves' => 'Saves', 'score' => 'Skor'] as $col => $label)
                                <th class="py-3 px-3 {{ $col === 'posted_at' ? '' : 'text-right' }}">
                                    <button type="button" wire:click="sort('{{ $col }}')" class="inline-flex items-center gap-1 hover:text-stone-900 cursor-pointer">
                                        {{ $label }}
                                        @if($sortBy === $col) <span>{{ $sortDir === 'desc' ? '↓' : '↑' }}</span> @endif
                                    </button>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-sm">
                        @forelse($posts as $post)
                            <tr class="hover:bg-stone-50/80 transition" wire:key="row-{{ $post['id'] }}">
                                <td class="py-3 px-4">
                                    <a href="{{ route('posts.show', $post['id']) }}" class="flex items-center gap-3 group">
                                        <img src="{{ $post['thumbnail_url'] }}" alt="" referrerpolicy="no-referrer" class="w-11 h-11 rounded-xl object-cover bg-stone-100 shrink-0">
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-stone-900 group-hover:text-brand-600 truncate max-w-[240px]">{{ $post['title'] }}</p>
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                @foreach(collect($post['hashtags'])->reject(fn ($h) => in_array($h['name'], \App\Services\DummyAnalyticsService::BRAND_HASHTAGS, true))->take(3) as $t)
                                                    <span class="text-[10px] text-stone-500 bg-stone-100 px-1.5 py-0.5 rounded">#{{ $t['name'] }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </a>
                                </td>
                                <td class="py-3 px-3"><x-format-badge :format="$post['format']" /></td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    @if($post['category'])
                                        <span class="inline-flex items-center gap-1.5 text-xs text-stone-700">
                                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $post['category']['color'] }}"></span>
                                            {{ $post['category']['name'] }}
                                        </span>
                                    @else
                                        <span class="text-xs text-stone-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap text-xs text-stone-500 tabular-nums">{{ Fmt::dateShort($post['posted_at']) }}</td>
                                <td class="py-3 px-3 text-right text-xs font-semibold text-stone-900 tabular-nums">{{ Fmt::compactNumber($post['views']) }}</td>
                                <td class="py-3 px-3 text-right text-xs text-stone-700 tabular-nums">{{ Fmt::compactNumber($post['reach']) }}</td>
                                <td class="py-3 px-3 text-right text-xs text-stone-700 tabular-nums">{{ Fmt::percent($post['er']) }}</td>
                                <td class="py-3 px-3 text-right text-xs text-stone-700 tabular-nums">{{ Fmt::compactNumber($post['saves']) }}</td>
                                <td class="py-3 px-3 text-right">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold tabular-nums {{ $post['score'] >= 70 ? 'bg-brand-50 text-brand-700' : ($post['score'] >= 45 ? 'bg-amber-50 text-amber-700' : 'bg-stone-100 text-stone-600') }}">
                                        {{ Fmt::decimal($post['score'], 0) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="py-12 text-center text-sm text-stone-500">Tidak ada postingan yang sesuai dengan filter saat ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($posts->hasPages())
                <div class="px-4 py-3 border-t border-stone-border bg-stone-50/40">{{ $posts->links() }}</div>
            @endif
        </div>
    @endif
</div>
