@php
    use App\Support\IndonesianFormatter as Fmt;
    $statusOptions = [
        '' => 'Semua',
        'baru' => 'Baru',
        'diterima' => 'Diterima',
        'dibuat' => 'Sudah dibuat',
        'ditolak' => 'Ditolak',
    ];
@endphp

<div class="space-y-6">
    @if($toastMessage)
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 flex items-center justify-between gap-3 text-xs text-emerald-800">
            <span>{{ $toastMessage }}</span>
            <button type="button" wire:click="$set('toastMessage', null)" class="font-semibold hover:underline cursor-pointer">Tutup</button>
        </div>
    @endif

    <!-- Top Filter Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white rounded-2xl border border-stone-border p-3 sm:px-4 shadow-2xs">
        <div class="flex flex-wrap gap-1.5">
            @foreach($statusOptions as $val => $label)
                @php $countKey = $val === '' ? 'all' : $val; @endphp
                <button
                    type="button"
                    wire:click="$set('statusFilter', '{{ $val }}')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer {{ $statusFilter === $val ? 'bg-brand-500 text-white' : 'text-stone-600 hover:bg-stone-100' }}"
                >
                    <span>{{ $label }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $statusFilter === $val ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-600' }}">
                        {{ $counts[$countKey] ?? 0 }}
                    </span>
                </button>
            @endforeach
        </div>

        <button
            type="button"
            wire:click="generateDemo"
            wire:loading.attr="disabled"
            wire:target="generateDemo"
            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-stone-border bg-white hover:bg-stone-50 disabled:opacity-60 text-xs font-semibold text-stone-800 transition cursor-pointer shrink-0"
        >
            <svg class="w-4 h-4 text-brand-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
            </svg>
            <span wire:loading.remove wire:target="generateDemo">Hitung Rekomendasi dari Data Ada</span>
            <span wire:loading wire:target="generateDemo">Menghitung...</span>
        </button>
    </div>

    <!-- Recommendation Cards -->
    <div class="space-y-4">
        @forelse($recommendations as $rec)
            @php
                $statusClasses = match ($rec['status']) {
                    'baru' => 'bg-amber-100 text-amber-800',
                    'diterima' => 'bg-sky-100 text-sky-800',
                    'dibuat' => 'bg-emerald-100 text-emerald-800',
                    'ditolak' => 'bg-stone-200 text-stone-600',
                    default => 'bg-stone-100 text-stone-700',
                };
                $statusLabel = $rec['status'] === 'dibuat' ? 'Sudah dibuat' : ucfirst($rec['status']);
            @endphp
            <div class="bg-white rounded-2xl border border-stone-border p-5 sm:p-6 shadow-2xs" x-data="{ openRefs: false }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-brand-50 text-brand-700 text-xs font-bold tabular-nums">
                            ★ {{ Fmt::decimal($rec['score'], 1) }}
                        </span>
                        <span class="text-xs font-semibold text-stone-800">
                            {{ $rec['format_label'] }} · {{ $rec['category']['name'] ?? '—' }}
                        </span>
                        @foreach($rec['hashtags'] as $t)
                            <span class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-600 text-[11px] font-medium">#{{ $t['name'] }}</span>
                        @endforeach
                    </div>

                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusClasses }}">
                        {{ $statusLabel }}
                    </span>
                </div>

                <h2 class="text-lg font-bold text-stone-900 mt-3">
                    “{{ $rec['title'] }}”
                </h2>

                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-stone-600">
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-brand-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Posting: <strong class="text-stone-900">{{ Fmt::dayName($rec['suggested_day']) }}, {{ sprintf('%02d.00', $rec['suggested_hour']) }}–{{ sprintf('%02d.00', ($rec['suggested_hour'] + 2) % 24) }}</strong>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0" />
                        </svg>
                        Akun: <strong class="text-stone-900">{{ '@'.($rec['account']['username'] ?? '—') }}</strong>
                    </span>
                    <span class="text-stone-400">
                        Analisis data {{ Fmt::dateShort($rec['period_start']) }} – {{ Fmt::dateShort($rec['period_end']) }}
                    </span>
                </div>

                <div class="mt-3 p-3.5 rounded-xl bg-stone-50 border border-stone-border/70 text-xs text-stone-700 leading-relaxed">
                    <strong class="text-stone-900">Alasan berbasis data:</strong> {{ $rec['reason'] }}
                </div>

                <!-- Reference Contents Collapsible -->
                <div class="mt-3">
                    <button type="button" @click="openRefs = !openRefs" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700 cursor-pointer">
                        <span>Dasar: {{ count($rec['reference_posts']) }} postingan referensi</span>
                        <span x-text="openRefs ? '▾' : '▸'"></span>
                    </button>

                    <div x-show="openRefs" x-collapse class="mt-2.5 grid grid-cols-1 md:grid-cols-3 gap-2.5" style="display: none;">
                        @foreach($rec['reference_posts'] as $ref)
                            <a href="{{ route('posts.show', $ref['id']) }}" class="flex items-center gap-2.5 p-2.5 rounded-xl border border-stone-border hover:border-brand-300 hover:bg-brand-50/30 transition">
                                <img src="{{ $ref['thumbnail_url'] }}" alt="" referrerpolicy="no-referrer" class="w-10 h-10 rounded-lg object-cover shrink-0">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-stone-900 truncate">{{ $ref['title'] }}</p>
                                    <p class="text-[11px] text-stone-500 tabular-nums">
                                        {{ $ref['format_label'] }} · {{ Fmt::compactNumber($ref['views']) }} views · ER {{ Fmt::percent($ref['er']) }}
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-4 pt-4 border-t border-stone-100 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            wire:click="updateStatus({{ $rec['id'] }}, 'diterima')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer
                                {{ $rec['status'] === 'diterima' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-stone-700 border-stone-border hover:border-sky-400 hover:text-sky-700' }}"
                        >
                            ✓ Terima
                        </button>
                        <button
                            type="button"
                            wire:click="updateStatus({{ $rec['id'] }}, 'ditolak')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer
                                {{ $rec['status'] === 'ditolak' ? 'bg-stone-700 text-white border-stone-700' : 'bg-white text-stone-700 border-stone-border hover:border-red-400 hover:text-red-700' }}"
                        >
                            ✗ Tolak
                        </button>
                        <button
                            type="button"
                            wire:click="updateStatus({{ $rec['id'] }}, 'dibuat')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer
                                {{ $rec['status'] === 'dibuat' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-stone-700 border-stone-border hover:border-emerald-400 hover:text-emerald-700' }}"
                        >
                            ✔ Sudah dibuat
                        </button>
                    </div>

                    @if(! empty($rec['reviewed_by_name']))
                        <span class="text-[11px] text-stone-400">
                            Ditinjau oleh <strong class="text-stone-600">{{ $rec['reviewed_by_name'] }}</strong>
                        </span>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-stone-border p-10 text-center text-sm text-stone-500">
                Tidak ada rekomendasi pada status ini.
            </div>
        @endforelse
    </div>
</div>
