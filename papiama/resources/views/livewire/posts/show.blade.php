@php
    use App\Support\IndonesianFormatter as Fmt;

    $labels = $chartData['labels'];
    $cumViews = $chartData['views'];
    $cumReach = $chartData['reach'];
    $dailyViews = $chartData['daily_views'];
    $maxCum = max(1, ! empty($cumViews) ? max($cumViews) : 1);
    $n = max(1, count($cumViews) - 1);
    $line = fn (array $vals) => collect($vals)->map(fn ($v, $i) => round($i / $n * 100, 2).','.round(100 - $v / $maxCum * 95, 2))->implode(' ');

    $stats = [
        ['Skor Popularitas', Fmt::decimal($post['score'], 1), 'text-brand-600'],
        ['Views', Fmt::number($post['views']), ''],
        ['Reach', Fmt::number($post['reach']), ''],
        ['Engagement Rate', Fmt::percent($post['er'], 2), ''],
        ['Likes', Fmt::number($post['likes']), ''],
        ['Komentar', Fmt::number($post['comments']), ''],
        ['Dibagikan', Fmt::number($post['shares']), ''],
        ['Disimpan', Fmt::number($post['saves']), ''],
    ];
@endphp

<div class="space-y-6">
    @if($toastMessage)
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 flex items-center justify-between gap-3 text-xs text-emerald-800">
            <span>{{ $toastMessage }}</span>
            <button type="button" wire:click="$set('toastMessage', null)" class="font-semibold hover:underline cursor-pointer">Tutup</button>
        </div>
    @endif

    <div class="flex items-center justify-between gap-4">
        <a href="{{ route('posts.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-600 hover:text-brand-600 transition">← Kembali ke Postingan</a>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-50 text-brand-700 text-xs font-bold tabular-nums">
            Peringkat #{{ $rank }} dari {{ $totalRanked }} postingan
        </span>
    </div>

    <!-- Header -->
    <div class="bg-white rounded-2xl border border-stone-border p-5 sm:p-6 shadow-2xs">
        <div class="flex flex-col md:flex-row gap-6">
            <div class="relative w-full md:w-60 shrink-0">
                <img src="{{ $post['thumbnail_url'] }}" alt="" referrerpolicy="no-referrer" class="w-full aspect-square rounded-2xl object-cover bg-stone-100">
                <x-format-badge :format="$post['format']" class="absolute top-2.5 left-2.5 shadow-xs" />
            </div>

            <div class="flex-1 min-w-0 flex flex-col">
                <div class="flex flex-wrap items-center gap-2 mb-3 text-xs text-stone-500">
                    <span>Diposting {{ Fmt::dayName((int) \Carbon\Carbon::parse($post['posted_at'])->format('N')) }}, {{ Fmt::dateTimeShort($post['posted_at']) }} WIB</span>
                    <span>·</span>
                    <span>{{ $post['age_days'] }} hari lalu</span>
                    @if($post['is_new'])
                        <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-semibold">Baru (&lt; 7 hari)</span>
                    @endif
                </div>

                <p class="text-sm text-stone-800 whitespace-pre-line leading-relaxed">{{ $post['caption'] }}</p>

                <div class="mt-4 pt-4 border-t border-stone-100 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-semibold text-stone-500 mb-1">
                            Kategori
                            @if($post['category_locked'])
                                <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-stone-100 text-stone-600">🔒 manual</span>
                            @else
                                <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-stone-100 text-stone-600">otomatis</span>
                            @endif
                        </label>
                        <select wire:model.live="categoryId" class="w-full rounded-xl border border-stone-border px-3 py-2 text-xs text-stone-800 bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            <option value="">Belum dikategorikan</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat['id'] }}">{{ $cat['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5 text-stone-500">
                        <p>Media ID: <code class="font-mono text-stone-700">{{ $post['ig_media_id'] }}</code></p>
                        <p>Panjang caption: <strong class="text-stone-800">{{ $post['caption_length'] }} karakter</strong></p>
                        @if($post['avg_watch_seconds'])
                            <p>Rata-rata ditonton: <strong class="text-stone-800">{{ $post['avg_watch_seconds'] }} detik</strong></p>
                        @endif
                        <a href="{{ $post['permalink'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-brand-600 hover:underline">Buka di Instagram ↗</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
        @foreach($stats as [$label, $value, $class])
            <div class="bg-white rounded-2xl border border-stone-border p-4">
                <p class="text-[11px] font-semibold text-stone-500">{{ $label }}</p>
                <p class="text-lg font-bold mt-1 tabular-nums {{ $class ?: 'text-stone-900' }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
        <div class="bg-white rounded-2xl border border-stone-border p-4">
            <p class="font-semibold text-stone-500">Views 7 hari pertama</p>
            <p class="text-lg font-bold text-stone-900 mt-1 tabular-nums">{{ Fmt::number($post['views_7d']) }}</p>
            <p class="text-[11px] text-stone-400">dipakai untuk membandingkan postingan secara adil</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-border p-4">
            <p class="font-semibold text-stone-500">Save rate</p>
            <p class="text-lg font-bold text-stone-900 mt-1 tabular-nums">{{ Fmt::percent($post['save_rate'], 2) }}</p>
            <p class="text-[11px] text-stone-400">disimpan ÷ reach — konten "layak disimpan"</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-border p-4">
            <p class="font-semibold text-stone-500">Share rate</p>
            <p class="text-lg font-bold text-stone-900 mt-1 tabular-nums">{{ Fmt::percent($post['share_rate'], 2) }}</p>
            <p class="text-[11px] text-stone-400">dibagikan ÷ reach — konten "layak dibagikan"</p>
        </div>
    </div>

    <!-- Chart: pertumbuhan kumulatif -->
    <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-sm font-bold text-stone-900">Pertumbuhan Insight Sejak Diposting</h3>
                <p class="text-xs text-stone-500">Total kumulatif views &amp; reach (snapshot harian Instagram API)</p>
            </div>
            <div class="flex items-center gap-3 text-[11px] text-stone-600">
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-0.5 bg-brand-500"></span> Views</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-0.5 bg-sky-600"></span> Reach</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-amber-warm/60"></span> Views harian</span>
            </div>
        </div>

        <div class="flex gap-2">
            <div class="w-10 h-52 flex flex-col justify-between text-[10px] text-stone-400 text-right tabular-nums">
                <span>{{ Fmt::compactNumber($maxCum) }}</span>
                <span>{{ Fmt::compactNumber($maxCum / 2) }}</span>
                <span>0</span>
            </div>
            <div class="relative flex-1 h-52 border-l border-b border-stone-200">
                <div class="absolute inset-0 flex items-end gap-[2px]">
                    @foreach($dailyViews as $i => $dv)
                        <div class="group relative flex-1 h-full flex items-end">
                            <div class="w-full bg-amber-warm/40 group-hover:bg-amber-warm rounded-t-sm" style="height: {{ max(1, round($dv / $maxCum * 95, 1)) }}%;"></div>
                            <div class="hidden group-hover:block absolute bottom-full mb-1 left-1/2 -translate-x-1/2 z-20 whitespace-nowrap rounded-lg bg-stone-900 text-white px-2.5 py-1.5 text-[11px] shadow-lg pointer-events-none">
                                <p class="font-semibold">{{ $labels[$i] }} (hari ke-{{ $i + 1 }})</p>
                                <p class="tabular-nums">+{{ Fmt::number($dv) }} views · total {{ Fmt::number($cumViews[$i]) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 w-full h-full pointer-events-none">
                    <polyline points="{{ $line($cumViews) }}" fill="none" stroke="#e4572e" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" />
                    <polyline points="{{ $line($cumReach) }}" fill="none" stroke="#0284c7" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" />
                </svg>
            </div>
        </div>
        <div class="pl-12 mt-1 flex justify-between text-[11px] text-stone-400 tabular-nums">
            <span>{{ $labels[0] ?? '' }}</span>
            <span>{{ end($labels) ?: '' }}</span>
        </div>
    </div>

    <!-- Tabel snapshot -->
    <div class="bg-white rounded-2xl border border-stone-border shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-border">
            <h3 class="text-sm font-bold text-stone-900">Riwayat Snapshot Insight ({{ $metrics->count() }} hari)</h3>
            <p class="text-xs text-stone-500">Angka total per hari sinkron; kolom "+ harian" = selisih dengan hari sebelumnya</p>
        </div>
        <div class="overflow-x-auto max-h-96">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 bg-stone-50 border-b border-stone-border text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                    <tr>
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-3 text-right">Views</th>
                        <th class="py-2.5 px-3 text-right">+ harian</th>
                        <th class="py-2.5 px-3 text-right">Reach</th>
                        <th class="py-2.5 px-3 text-right">Likes</th>
                        <th class="py-2.5 px-3 text-right">Komentar</th>
                        <th class="py-2.5 px-3 text-right">Share</th>
                        <th class="py-2.5 px-4 text-right">Saves</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-xs">
                    @foreach($metrics as $m)
                        <tr class="hover:bg-stone-50">
                            <td class="py-2.5 px-4 font-medium text-stone-800">{{ Fmt::dateShort($m['date']) }}</td>
                            <td class="py-2.5 px-3 text-right font-semibold text-stone-900 tabular-nums">{{ Fmt::number($m['views']) }}</td>
                            <td class="py-2.5 px-3 text-right text-emerald-700 tabular-nums">+{{ Fmt::number($m['d_views']) }}</td>
                            <td class="py-2.5 px-3 text-right text-stone-600 tabular-nums">{{ Fmt::number($m['reach']) }}</td>
                            <td class="py-2.5 px-3 text-right text-stone-600 tabular-nums">{{ Fmt::number($m['likes']) }}</td>
                            <td class="py-2.5 px-3 text-right text-stone-600 tabular-nums">{{ Fmt::number($m['comments']) }}</td>
                            <td class="py-2.5 px-3 text-right text-stone-600 tabular-nums">{{ Fmt::number($m['shares']) }}</td>
                            <td class="py-2.5 px-4 text-right text-stone-600 tabular-nums">{{ Fmt::number($m['saves']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
