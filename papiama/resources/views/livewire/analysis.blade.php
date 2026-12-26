@php
    use App\Support\IndonesianFormatter as Fmt;
@endphp

<div class="space-y-6">
    <!-- Top Tabs & Period -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white rounded-2xl border border-stone-border p-3 sm:px-4 shadow-2xs">
        <div class="flex flex-wrap gap-1.5">
            @foreach($tabs as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold transition cursor-pointer {{ $tab === $key ? 'bg-brand-500 text-white shadow-2xs' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-3 self-end md:self-auto">
            @if($tab === 'timing')
                <select wire:model.live="heatmapFormat" class="rounded-xl border border-stone-border bg-white px-3 py-2 text-xs font-medium text-stone-800 focus:outline-none">
                    <option value="">Semua format</option>
                    @foreach($formats as $key => $meta)
                        <option value="{{ $key }}">{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            @endif
            <select wire:model.live="period" class="rounded-xl border border-stone-border bg-white px-3 py-2 text-xs font-semibold text-stone-800 focus:outline-none">
                <option value="30">Diposting 30 hari terakhir</option>
                <option value="90">Diposting 90 hari terakhir</option>
            </select>
        </div>
    </div>

    <!-- AI Insight Panel (Google AI Studio / Gemini) -->
    <div class="bg-white rounded-2xl border border-stone-border p-4 sm:p-5 shadow-2xs space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-brand-50 text-brand-700 border border-brand-200/70">
                        AI Assistant · Gemini
                    </span>
                    <span class="text-[11px] text-stone-400 font-mono">{{ $aiModel }}</span>
                </div>
                <h2 class="text-sm font-bold text-stone-900 mt-1">Analisis Otomatis — {{ $tabs[$tab] }} ({{ $period }} Hari)</h2>
                <p class="text-xs text-stone-500">Minta AI merangkum pola performa dan saran aksi langsung dari data tab yang sedang dibuka.</p>
            </div>

            <form wire:submit="generateAiInsight" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 lg:min-w-[420px]">
                <input
                    type="text"
                    wire:model="aiQuestion"
                    placeholder="Pertanyaan opsional (mis. fokus ide konten akhir pekan)"
                    class="flex-1 rounded-xl border border-stone-border bg-stone-50/70 px-3 py-2 text-xs text-stone-800 placeholder:text-stone-400 focus:bg-white focus:border-brand-400 focus:outline-none"
                >
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="generateAiInsight"
                    @disabled(! $aiConfigured)
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-stone-900 hover:bg-stone-800 disabled:opacity-50 text-white text-xs font-semibold transition cursor-pointer shrink-0"
                >
                    <span wire:loading.remove wire:target="generateAiInsight">✦ Analisis dengan AI</span>
                    <span wire:loading wire:target="generateAiInsight">Menganalisis...</span>
                </button>
            </form>
        </div>

        @if(! $aiConfigured)
            <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800">
                <strong>GEMINI_API_KEY</strong> belum diatur pada file <code class="font-mono">.env</code>. Tambahkan API key Google AI Studio untuk mengaktifkan fitur ini.
            </div>
        @endif

        @if($aiError)
            <div class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs text-red-700">
                {{ $aiError }}
            </div>
        @endif

        @if($aiInsight)
            <div class="rounded-xl bg-stone-50/80 border border-stone-200/80 p-4 space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-stone-500">
                    <span>Dihasilkan pada <strong class="text-stone-700">{{ $aiInsight['generated_at'] }}</strong></span>
                    <button type="button" wire:click="resetAiState" class="text-stone-400 hover:text-stone-700 font-medium cursor-pointer">
                        Tutup
                    </button>
                </div>

                <p class="text-xs sm:text-sm text-stone-800 leading-relaxed">{{ $aiInsight['ringkasan'] }}</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="bg-white rounded-xl border border-stone-border p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-2">Temuan Utama</p>
                        <ul class="space-y-1.5 text-xs text-stone-700 list-disc pl-4">
                            @foreach($aiInsight['temuan_utama'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="bg-white rounded-xl border border-stone-border p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-brand-700 mb-2">Rekomendasi Aksi</p>
                        <ul class="space-y-1.5 text-xs text-stone-700 list-disc pl-4">
                            @foreach($aiInsight['rekomendasi_aksi'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                @if(! empty($aiInsight['peringatan']))
                    <div class="rounded-lg bg-amber-50/90 border border-amber-200/80 px-3 py-2 text-[11px] text-amber-800">
                        <strong>Catatan Data:</strong> {{ $aiInsight['peringatan'] }}
                    </div>
                @endif
            </div>
        @endif
    </div>

    @if($tab !== 'timing' && $groupData)
        @php
            $rows = $groupData['rows'];
            $overallAvg = $groupData['overall_avg_views'];
            $maxAvgViews = max(1, $rows->max('avg_views') ?? 1);
            $leader = $rows->first();
        @endphp

        <!-- Summary Callout -->
        @if($leader)
            <div class="bg-gradient-to-r from-brand-50 to-amber-50/60 border border-brand-200/70 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Performa Terbaik ({{ $tabs[$tab] }})</p>
                    <p class="text-base font-bold text-stone-900 mt-0.5">
                        {{ $leader['label'] }}
                        <span class="text-sm font-semibold text-brand-600 ml-1">
                            ({{ Fmt::decimal($leader['performance_index']) }}× rata-rata semua postingan)
                        </span>
                    </p>
                    <p class="text-xs text-stone-600 mt-0.5">
                        Rata-rata {{ Fmt::compactNumber($leader['avg_views']) }} views dalam 7 hari pertama per postingan, ER {{ Fmt::percent($leader['avg_er']) }} (rata-rata umum: {{ Fmt::compactNumber($overallAvg) }} views; {{ $groupData['post_count'] }} postingan dianalisis).
                    </p>
                </div>
                <span class="text-xs text-stone-500 shrink-0">
                    Kelompok dengan &lt; 3 postingan ditandai <strong>Data sedikit</strong>
                </span>
            </div>
        @endif

        <!-- Pure Tailwind Horizontal Bar Comparison -->
        <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-stone-900">Perbandingan Rata-rata Views per {{ $tabs[$tab] }}</h2>
                <p class="text-xs text-stone-500">Memakai rata-rata views 7 hari pertama per postingan agar adil antara postingan lama &amp; baru serta kelompok yang jumlahnya berbeda</p>
            </div>

            <div class="space-y-3.5">
                @foreach($rows as $row)
                    @php
                        $widthPct = max(2, round(($row['avg_views'] / $maxAvgViews) * 100, 1));
                    @endphp
                    <div class="grid grid-cols-12 items-center gap-3">
                        <div class="col-span-4 sm:col-span-3 flex items-center gap-2 min-w-0">
                            @if($tab !== 'hashtag')
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $row['color'] }}"></span>
                            @endif
                            <span class="text-xs font-semibold text-stone-800 truncate">{{ $row['label'] }}</span>
                        </div>
                        <div class="col-span-5 sm:col-span-7">
                            <div class="h-6 w-full rounded-lg bg-stone-100 overflow-hidden flex items-center">
                                <div
                                    class="h-full rounded-lg transition-all duration-300 flex items-center justify-end px-2"
                                    style="width: {{ $widthPct }}%; background-color: {{ $tab === 'hashtag' ? '#e4572e' : $row['color'] }};"
                                >
                                    @if($widthPct >= 20)
                                        <span class="text-[11px] font-bold text-white tabular-nums">{{ Fmt::compactNumber($row['avg_views']) }}</span>
                                    @endif
                                </div>
                                @if($widthPct < 20)
                                    <span class="text-[11px] font-semibold text-stone-700 tabular-nums ml-2">{{ Fmt::compactNumber($row['avg_views']) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-span-3 sm:col-span-2 text-right">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold tabular-nums {{ $row['performance_index'] >= 1.15 ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-700' }}">
                                {{ Fmt::decimal($row['performance_index']) }}×
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Breakdown Table -->
        <div class="bg-white rounded-2xl border border-stone-border shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-stone-border bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="py-3 px-5">{{ $tabs[$tab] }}</th>
                            <th class="py-3 px-4 text-right">Postingan</th>
                            <th class="py-3 px-4 text-right">Total Views</th>
                            <th class="py-3 px-4 text-right">Rata-rata Views 7 Hari</th>
                            <th class="py-3 px-4 text-right">ER</th>
                            <th class="py-3 px-4 text-right">Save Rate</th>
                            <th class="py-3 px-4 text-right">Share Rate</th>
                            <th class="py-3 px-5 text-right">Indeks Performa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-xs">
                        @foreach($rows as $row)
                            <tr class="hover:bg-stone-50/80 transition">
                                <td class="py-3.5 px-5 font-semibold text-stone-900">
                                    <div class="flex items-center gap-2.5">
                                        @if($tab !== 'hashtag')
                                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $row['color'] }}"></span>
                                        @endif
                                        <span>{{ $row['label'] }}</span>
                                        @if($row['is_low_data'])
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">
                                                Data sedikit
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right text-stone-700 tabular-nums">{{ $row['count'] }}</td>
                                <td class="py-3.5 px-4 text-right text-stone-700 tabular-nums">{{ Fmt::compactNumber($row['total_views']) }}</td>
                                <td class="py-3.5 px-4 text-right font-semibold text-stone-900 tabular-nums">{{ Fmt::compactNumber($row['avg_views']) }}</td>
                                <td class="py-3.5 px-4 text-right text-stone-700 tabular-nums">{{ Fmt::percent($row['avg_er']) }}</td>
                                <td class="py-3.5 px-4 text-right text-stone-700 tabular-nums">{{ Fmt::percent($row['save_rate'], 2) }}</td>
                                <td class="py-3.5 px-4 text-right text-stone-700 tabular-nums">{{ Fmt::percent($row['share_rate'], 2) }}</td>
                                <td class="py-3.5 px-5 text-right">
                                    @php $idx = $row['performance_index']; @endphp
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold tabular-nums
                                        {{ $idx >= 1.15 ? 'bg-emerald-50 text-emerald-700' : ($idx >= 0.9 ? 'bg-stone-100 text-stone-700' : 'bg-red-50 text-red-700') }}">
                                        {{ Fmt::decimal($idx) }}×
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'timing' && $heatmapData)
        @php
            $best = $heatmapData['best_slot'];
            $maxAvg = max(1, $heatmapData['max_avg']);
            $hourHeaders = $heatmapData['hours'];
        @endphp

        <!-- Best Timing Callout -->
        <div class="bg-gradient-to-r from-brand-50 to-amber-50/60 border border-brand-200/70 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Slot Waktu Posting Terbaik</p>
                <p class="text-base font-bold text-stone-900 mt-0.5">
                    {{ $best['day'] }}, pukul {{ Fmt::hourWindow($best['hour']) }}
                </p>
                <p class="text-xs text-stone-600 mt-0.5">
                    Rata-rata <strong class="text-stone-900">{{ Fmt::compactNumber($best['avg_views']) }} views</strong> dalam 7 hari pertama (dari {{ $best['count'] }} postingan pada slot ini).
                </p>
            </div>
            <a href="{{ route('recommendations') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold transition shrink-0">
                Lihat Rekomendasi →
            </a>
        </div>

        <!-- Pure Tailwind CSS Heatmap Grid -->
        <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
                <div>
                    <h2 class="text-sm font-bold text-stone-900">Heatmap Waktu Posting (Hari × Jam)</h2>
                    <p class="text-xs text-stone-500">Warna lebih gelap = rata-rata views 7 hari pertama lebih tinggi untuk postingan yang diposting pada rentang jam tersebut (WIB)</p>
                </div>
                <div class="flex items-center gap-2 text-[11px] text-stone-500">
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-stone-100 border border-stone-200"></span> Kosong</span>
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-brand-100"></span> Rendah</span>
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-brand-200"></span> Sedang</span>
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-brand-400"></span> Tinggi</span>
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-brand-600"></span> Puncak</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <div class="min-w-[600px] space-y-2">
                    <!-- Column Headers -->
                    <div class="grid grid-cols-7 gap-2 text-center text-[11px] font-semibold text-stone-500">
                        <div class="text-left pl-1">Hari / Jam</div>
                        @foreach($hourHeaders as $hh)
                            <div>{{ sprintf('%02d', $hh) }}.00</div>
                        @endforeach
                    </div>

                    <!-- Rows -->
                    @foreach($heatmapData['series'] as $row)
                        <div class="grid grid-cols-7 gap-2 items-center">
                            <div class="text-xs font-semibold text-stone-800 pl-1">{{ $row['name'] }}</div>
                            @foreach($row['data'] as $cell)
                                @php
                                    $ratio = $cell['y'] / $maxAvg;
                                    $cellClass = match (true) {
                                        $cell['count'] === 0 => 'bg-stone-100 text-stone-400',
                                        $ratio <= 0.25 => 'bg-brand-100 text-brand-900',
                                        $ratio <= 0.50 => 'bg-brand-200 text-brand-900',
                                        $ratio <= 0.75 => 'bg-brand-400 text-white',
                                        default => 'bg-brand-600 text-white shadow-2xs',
                                    };
                                @endphp
                                <div class="group relative">
                                    <div class="h-11 rounded-xl flex flex-col items-center justify-center text-[11px] font-bold tabular-nums transition {{ $cellClass }}">
                                        <span>{{ $cell['count'] > 0 ? Fmt::compactNumber($cell['y']) : '—' }}</span>
                                    </div>
                                    @if($cell['count'] > 0)
                                        <div class="hidden group-hover:block absolute bottom-full mb-1.5 left-1/2 -translate-x-1/2 z-20 whitespace-nowrap rounded-lg bg-stone-900 text-white px-2.5 py-1 text-[11px] shadow-lg pointer-events-none">
                                            {{ $row['name'] }} {{ $cell['x'] }} · {{ Fmt::number($cell['y']) }} rata-rata views ({{ $cell['count'] }} postingan)
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
