@php
    use App\Support\IndonesianFormatter as Fmt;

    $trendViews = $trend['views'] ?? [];
    $trendReach = $trend['reach'] ?? [];
    $trendLabels = $trend['labels'] ?? [];
    $followers = $trend['followers'] ?? [];
    $newFollowers = $trend['new_followers'] ?? [];
    $maxTrendViews = max(1, ! empty($trendViews) ? max($trendViews) : 1);
    $avgDailyViews = count($trendViews) > 0 ? round(array_sum($trendViews) / count($trendViews)) : 0;
    $peakIdx = ! empty($trendViews) ? array_search(max($trendViews), $trendViews, true) : 0;
    $maxFormatViews = max(1, $byFormat->max('views') ?? 1);

    // Garis followers (SVG polyline, skala 0–100 × 0–40)
    $fMin = ! empty($followers) ? min($followers) : 0;
    $fMax = ! empty($followers) ? max($followers) : 1;
    $fCount = max(1, count($followers) - 1);
    $followerPoints = collect($followers)->map(fn ($v, $i) => round($i / $fCount * 100, 2).','.round(38 - (($v - $fMin) / max(1, $fMax - $fMin)) * 34, 2))->implode(' ');

    $kpis = [
        ['label' => 'Views', 'value' => Fmt::compactNumber($summary['views']), 'delta' => $summary['views_delta_pct'], 'deltaText' => Fmt::percent(abs($summary['views_delta_pct'])), 'note' => 'vs '.$period.' hari sebelumnya', 'icon' => 'bg-brand-50 text-brand-600'],
        ['label' => 'Reach', 'value' => Fmt::compactNumber($summary['reach']), 'delta' => $summary['reach_delta_pct'], 'deltaText' => Fmt::percent(abs($summary['reach_delta_pct'])), 'note' => 'akun unik yang melihat', 'icon' => 'bg-sky-50 text-sky-700'],
        ['label' => 'Engagement Rate', 'value' => Fmt::percent($summary['engagement_rate']), 'delta' => $summary['er_delta'], 'deltaText' => Fmt::decimal(abs($summary['er_delta']), 1).'%', 'note' => 'interaksi ÷ reach', 'icon' => 'bg-amber-50 text-amber-600'],
        ['label' => 'Followers', 'value' => Fmt::number($summary['followers']), 'delta' => $summary['followers_delta'], 'deltaText' => ($summary['followers_delta'] >= 0 ? '+' : '−').Fmt::number(abs($summary['followers_delta'])), 'note' => 'pertumbuhan periode ini', 'icon' => 'bg-pink-50 text-pink-600'],
        ['label' => 'Postingan', 'value' => (string) $summary['posts_count'], 'delta' => $summary['posts_delta'], 'deltaText' => ($summary['posts_delta'] >= 0 ? '+' : '−').abs($summary['posts_delta']), 'note' => 'diposting dalam periode', 'icon' => 'bg-emerald-50 text-emerald-700'],
    ];
@endphp

<div class="space-y-6">
    <!-- Toolbar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            @if($account)
                <img src="{{ $account['profile_picture_url'] }}" alt="{{ '@'.$account['username'] }}" referrerpolicy="no-referrer" class="w-10 h-10 rounded-full object-cover ring-2 ring-offset-2 ring-pink-400">
            @endif
            <div>
                <p class="text-sm font-bold text-stone-900">{{ '@'.($account['username'] ?? 'papiama') }}</p>
                <p class="text-xs text-stone-500">
                    Periode <span class="font-medium text-stone-800">{{ Fmt::dateShort($summary['period_start']) }} – {{ Fmt::dateShort($summary['period_end']) }}</span>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <label for="period-select" class="text-xs font-medium text-stone-500">Periode:</label>
            <select id="period-select" wire:model.live="period"
                class="rounded-xl border border-stone-border bg-white px-3.5 py-2 text-xs font-semibold text-stone-800 shadow-2xs focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 cursor-pointer">
                <option value="7">7 hari terakhir</option>
                <option value="30">30 hari terakhir</option>
                <option value="90">90 hari terakhir</option>
            </select>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        @foreach($kpis as $kpi)
            <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-stone-500">{{ $kpi['label'] }}</span>
                    <span class="w-2.5 h-2.5 rounded-full {{ $kpi['icon'] }} ring-4 ring-current/10"></span>
                </div>
                <div class="mt-3 flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
                    <span class="text-2xl font-bold text-stone-900 tabular-nums">{{ $kpi['value'] }}</span>
                    <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums {{ $kpi['delta'] >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                        {{ $kpi['delta'] >= 0 ? '▲' : '▼' }} {{ $kpi['deltaText'] }}
                    </span>
                </div>
                <p class="text-[11px] text-stone-400 mt-1.5">{{ $kpi['note'] }}</p>
            </div>
        @endforeach
    </div>

    <!-- Row 2: Tren + Kategori -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-border p-5 shadow-2xs flex flex-col justify-between">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-sm font-bold text-stone-900">Tren Views &amp; Reach Harian</h2>
                    <p class="text-xs text-stone-500">Insight akun Instagram per hari — arahkan kursor ke batang untuk detail</p>
                </div>
                <div class="flex items-center gap-4 text-[11px]">
                    <span class="inline-flex items-center gap-1.5 text-stone-600"><span class="w-2.5 h-2.5 rounded-xs bg-brand-500"></span> Views</span>
                    <span class="inline-flex items-center gap-1.5 text-stone-600"><span class="w-2.5 h-2.5 rounded-xs bg-sky-600"></span> Reach</span>
                    <div>
                        <span class="text-stone-400">Rata-rata/hari:</span>
                        <span class="font-bold text-stone-800 tabular-nums ml-1">{{ Fmt::compactNumber($avgDailyViews) }}</span>
                    </div>
                </div>
            </div>

            <div class="relative pt-6">
                <div class="absolute inset-x-0 top-6 bottom-6 flex flex-col justify-between pointer-events-none">
                    @foreach([1, 0.5, 0] as $tick)
                        <div class="flex items-center gap-2">
                            <span class="w-10 text-[10px] text-stone-400 text-right tabular-nums">{{ $tick ? Fmt::compactNumber($maxTrendViews * $tick) : 0 }}</span>
                            <div class="flex-1 border-t {{ $tick ? 'border-dashed' : '' }} border-stone-200"></div>
                        </div>
                    @endforeach
                </div>

                <div class="relative pl-12 h-56 flex items-end gap-[2px] sm:gap-1 pb-6">
                    @foreach($trendViews as $i => $v)
                        @php
                            $vPct = max(2, round($v / $maxTrendViews * 100, 1));
                            $rPct = max(1, round(($trendReach[$i] ?? 0) / $maxTrendViews * 100, 1));
                        @endphp
                        <div class="group relative flex-1 h-full flex items-end justify-center">
                            <div class="hidden group-hover:block absolute bottom-full mb-2 left-1/2 -translate-x-1/2 z-20 whitespace-nowrap rounded-xl bg-stone-900 text-white px-2.5 py-1.5 text-[11px] shadow-lg pointer-events-none">
                                <p class="font-semibold">{{ $trendLabels[$i] ?? '' }}</p>
                                <p class="tabular-nums text-brand-200">{{ Fmt::number($v) }} views · {{ Fmt::number($trendReach[$i] ?? 0) }} reach</p>
                                <p class="tabular-nums text-stone-300">+{{ $newFollowers[$i] ?? 0 }} followers baru</p>
                            </div>
                            <div class="relative w-full h-full flex items-end">
                                <div class="absolute bottom-0 inset-x-0 rounded-t-sm sm:rounded-t-md transition-all duration-200 {{ $i === $peakIdx ? 'bg-brand-600' : 'bg-brand-400/85 group-hover:bg-brand-600' }}" style="height: {{ $vPct }}%;"></div>
                                <div class="absolute bottom-0 left-1/4 right-1/4 rounded-t-sm bg-sky-600/80" style="height: {{ $rPct }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @php $totalPts = count($trendLabels); @endphp
                <div class="pl-12 flex items-center justify-between text-[11px] text-stone-400 tabular-nums">
                    <span>{{ $trendLabels[0] ?? '' }}</span>
                    @if($totalPts > 4)
                        <span>{{ $trendLabels[(int) floor($totalPts / 2)] ?? '' }}</span>
                    @endif
                    <span>{{ $trendLabels[$totalPts - 1] ?? '' }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs">
            <h2 class="text-sm font-bold text-stone-900">Views per Kategori</h2>
            <p class="text-xs text-stone-500 mb-4">Views yang diterima postingan tiap kategori dalam periode</p>

            <div class="flex h-3.5 w-full rounded-full overflow-hidden gap-0.5 bg-stone-100 mb-5">
                @foreach($byCategory as $cat)
                    @if($cat['share_pct'] > 0)
                        <div class="h-full" style="width: {{ $cat['share_pct'] }}%; background-color: {{ $cat['color'] }};" title="{{ $cat['name'] }}: {{ Fmt::percent($cat['share_pct']) }}"></div>
                    @endif
                @endforeach
            </div>

            <div class="space-y-3">
                @foreach($byCategory as $cat)
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="flex items-center gap-2 font-medium text-stone-700 truncate">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $cat['color'] }}"></span>
                                <span class="truncate">{{ $cat['name'] }}</span>
                            </span>
                            <span class="font-semibold text-stone-900 tabular-nums shrink-0">
                                {{ Fmt::compactNumber($cat['views']) }}
                                <span class="text-stone-400 font-normal">({{ Fmt::percent($cat['share_pct'], 0) }})</span>
                            </span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-stone-100 overflow-hidden">
                            <div class="h-full rounded-full" style="width: {{ $cat['share_pct'] }}%; background-color: {{ $cat['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Row 3: Top Postingan + Format/Followers/Rekomendasi -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-border p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold text-stone-900">Top 5 Postingan Terpopuler</h2>
                    <p class="text-xs text-stone-500">Skor gabungan: views 7 hari pertama, engagement, reach, save &amp; share</p>
                </div>
                <a href="{{ route('posts.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Lihat semua →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-stone-border text-[11px] font-semibold uppercase tracking-wider text-stone-400">
                            <th class="py-2.5 pr-3 w-8">#</th>
                            <th class="py-2.5 px-3">Postingan</th>
                            <th class="py-2.5 px-3">Format</th>
                            <th class="py-2.5 px-3 text-right">Views</th>
                            <th class="py-2.5 px-3 text-right">ER</th>
                            <th class="py-2.5 pl-3 text-right">Skor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-sm">
                        @forelse($topPosts as $idx => $item)
                            <tr class="hover:bg-stone-50/80 transition">
                                <td class="py-3 pr-3 text-xs font-bold text-stone-400 tabular-nums">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3">
                                    <a href="{{ route('posts.show', $item['id']) }}" class="flex items-center gap-3 group">
                                        <img src="{{ $item['thumbnail_url'] }}" alt="" referrerpolicy="no-referrer" class="w-9 h-9 rounded-lg object-cover bg-stone-100 shrink-0">
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-stone-900 group-hover:text-brand-600 truncate max-w-[220px] sm:max-w-xs">{{ $item['title'] }}</p>
                                            <p class="text-[11px] text-stone-400">{{ $item['category']['name'] ?? 'Belum dikategorikan' }} · {{ Fmt::dateShort($item['posted_at']) }}</p>
                                        </div>
                                    </a>
                                </td>
                                <td class="py-3 px-3">
                                    <x-format-badge :format="$item['format']" />
                                </td>
                                <td class="py-3 px-3 text-right text-xs font-semibold text-stone-900 tabular-nums">{{ Fmt::compactNumber($item['views']) }}</td>
                                <td class="py-3 px-3 text-right text-xs text-stone-700 tabular-nums">{{ Fmt::percent($item['er']) }}</td>
                                <td class="py-3 pl-3 text-right">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold bg-brand-50 text-brand-700 tabular-nums">{{ Fmt::decimal($item['score'], 0) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-xs text-stone-500">Belum ada postingan dengan views pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-5">
            <!-- Views per Format -->
            <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs">
                <h2 class="text-sm font-bold text-stone-900">Views per Format</h2>
                <p class="text-xs text-stone-500 mb-4">Reels vs Carousel vs Foto</p>
                <div class="space-y-3.5">
                    @foreach($byFormat as $fmt)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-stone-800">{{ $fmt['name'] }} <span class="font-normal text-stone-400">· {{ $fmt['count'] }} post</span></span>
                                <span class="text-stone-600 tabular-nums">
                                    <strong class="text-stone-900">{{ Fmt::compactNumber($fmt['views']) }}</strong>
                                    <span class="text-[11px] text-stone-400 ml-1">ER {{ Fmt::percent($fmt['er']) }}</span>
                                </span>
                            </div>
                            <div class="h-3 w-full rounded-full bg-stone-100 overflow-hidden">
                                <div class="h-full rounded-full" style="width: {{ round($fmt['views'] / $maxFormatViews * 100, 1) }}%; background-color: {{ $fmt['color'] }};"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Followers -->
            <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-stone-900">Pertumbuhan Followers</h2>
                    <span class="text-xs font-semibold text-emerald-700 tabular-nums">{{ $summary['followers_delta'] >= 0 ? '+' : '−' }}{{ Fmt::number(abs($summary['followers_delta'])) }}</span>
                </div>
                <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="w-full h-20 mt-3">
                    <polyline points="{{ $followerPoints }}" fill="none" stroke="#db2777" stroke-width="1.5" vector-effect="non-scaling-stroke" stroke-linejoin="round" />
                </svg>
                <div class="flex justify-between text-[11px] text-stone-400 tabular-nums mt-1">
                    <span>{{ Fmt::number($fMin) }}</span>
                    <span>{{ Fmt::number(end($followers) ?: 0) }}</span>
                </div>
            </div>

            <!-- Rekomendasi Terbaru -->
            <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-stone-900">Rekomendasi Terbaru</h2>
                    <a href="{{ route('recommendations') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">
                        {{ $summary['new_recommendations'] }} baru →
                    </a>
                </div>
                <div class="space-y-3">
                    @foreach($recommendations as $rec)
                        <a href="{{ route('recommendations') }}" class="block p-3 rounded-xl border border-stone-border hover:border-brand-300 hover:bg-brand-50/30 transition">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-[11px] font-bold text-brand-600 tabular-nums">★ {{ Fmt::decimal($rec['score'], 0) }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $rec['status'] === 'baru' ? 'bg-amber-100 text-amber-800' : ($rec['status'] === 'diterima' ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-stone-600') }}">
                                    {{ ucfirst($rec['status']) }}
                                </span>
                            </div>
                            <p class="text-xs font-semibold text-stone-900 line-clamp-2">{{ $rec['title'] }}</p>
                            <p class="text-[11px] text-stone-500 mt-1">
                                {{ $rec['format_label'] }} · {{ Fmt::dayName($rec['suggested_day']) }} {{ sprintf('%02d.00', $rec['suggested_hour']) }}
                            </p>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
