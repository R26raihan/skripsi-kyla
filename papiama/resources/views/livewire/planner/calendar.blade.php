@php
    use App\Support\IndonesianFormatter as Fmt;
    $dayHeads = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
@endphp

<div class="space-y-6">
    @if($toastMessage)
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 flex items-center justify-between gap-3 text-xs text-emerald-800">
            <span>{{ $toastMessage }}</span>
            <button type="button" wire:click="$set('toastMessage', null)" class="font-semibold hover:underline cursor-pointer">Tutup</button>
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-stone-500 max-w-2xl">
            Jadwal tayang seluruh rencana konten. Klik tanggal untuk melihat detail, atau klik
            <strong class="text-stone-800">+</strong> pada sebuah tanggal untuk menjadwalkan konten baru di hari itu.
        </p>
        <a href="{{ route('planner.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-stone-border bg-white hover:bg-stone-50 text-xs font-semibold text-stone-800 transition shrink-0">
            <svg class="w-4 h-4 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5m-16.5 4.5h16.5m-16.5 4.5h16.5m-16.5 4.5h16.5" />
            </svg>
            Daftar Perencana
        </a>
    </div>

    <!-- Navigasi bulan & filter -->
    <div class="bg-white rounded-2xl border border-stone-border shadow-2xs p-4 flex flex-col lg:flex-row lg:items-center gap-3">
        <div class="flex items-center gap-2">
            <button type="button" wire:click="previousMonth" aria-label="Bulan sebelumnya"
                    class="p-2 rounded-xl border border-stone-border text-stone-600 hover:bg-stone-50 cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                </svg>
            </button>
            <h2 class="text-base font-bold text-stone-900 min-w-[11rem] text-center tabular-nums">{{ Fmt::monthYear($monthStart) }}</h2>
            <button type="button" wire:click="nextMonth" aria-label="Bulan berikutnya"
                    class="p-2 rounded-xl border border-stone-border text-stone-600 hover:bg-stone-50 cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
            </button>
            <button type="button" wire:click="goToToday" class="ml-1 px-3 py-2 rounded-xl border border-stone-border text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer">Hari ini</button>
        </div>

        <div class="flex-1"></div>

        <div class="flex items-center gap-2">
            <select wire:model.live="filterStatus" class="rounded-xl border border-stone-border px-3 py-2 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 cursor-pointer">
                <option value="">Semua status</option>
                @foreach($statuses as $key => $meta)
                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterFormat" class="rounded-xl border border-stone-border px-3 py-2 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 cursor-pointer">
                <option value="">Semua format</option>
                @foreach($formats as $key => $meta)
                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Legenda status -->
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] text-stone-500">
        @foreach($statuses as $meta)
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $meta['dot'] }}"></span>
                {{ $meta['label'] }}
            </span>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Grid kalender -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-border shadow-2xs overflow-hidden">
            <div class="grid grid-cols-7 border-b border-stone-border bg-stone-50/70">
                @foreach($dayHeads as $d)
                    <div class="py-2.5 text-center text-[11px] font-semibold uppercase tracking-wider {{ $loop->index >= 5 ? 'text-brand-600' : 'text-stone-500' }}">{{ $d }}</div>
                @endforeach
            </div>

            <div class="divide-y divide-stone-100">
                @foreach($weeks as $week)
                    <div class="grid grid-cols-7 divide-x divide-stone-100">
                        @foreach($week as $day)
                            @php $key = $day['date']->toDateString(); @endphp
                            <div wire:key="day-{{ $key }}"
                                 class="min-h-[6.5rem] p-1.5 group relative {{ $day['in_month'] ? 'bg-white' : 'bg-stone-50/60' }} {{ $selectedDate === $key ? 'ring-2 ring-inset ring-brand-400' : '' }}">
                                <div class="flex items-center justify-between">
                                    <button type="button" wire:click="selectDate('{{ $key }}')"
                                            class="w-6 h-6 rounded-lg text-[11px] font-semibold tabular-nums cursor-pointer transition
                                                {{ $day['is_today'] ? 'bg-brand-500 text-white' : ($day['in_month'] ? 'text-stone-700 hover:bg-stone-100' : 'text-stone-300') }}">
                                        {{ $day['date']->day }}
                                    </button>
                                    <a href="{{ route('planner.index', ['date' => $key]) }}"
                                       title="Jadwalkan konten pada tanggal ini"
                                       class="opacity-0 group-hover:opacity-100 focus:opacity-100 w-5 h-5 rounded-md text-stone-400 hover:bg-brand-50 hover:text-brand-600 text-sm leading-none text-center cursor-pointer transition">+</a>
                                </div>

                                <div class="mt-1 space-y-1">
                                    @foreach($day['plans']->take(3) as $plan)
                                        <button type="button" wire:click="selectDate('{{ $key }}')"
                                                class="w-full text-left px-1.5 py-1 rounded-md text-[11px] leading-tight truncate cursor-pointer hover:brightness-95 {{ $statuses[$plan->status]['class'] ?? 'bg-stone-100 text-stone-600' }}"
                                                title="{{ $plan->scheduled_for->timezone('Asia/Jakarta')->format('H:i') }} — {{ $plan->title }}">
                                            <span class="tabular-nums opacity-70">{{ $plan->scheduled_for->timezone('Asia/Jakarta')->format('H:i') }}</span>
                                            {{ $plan->title }}
                                        </button>
                                    @endforeach
                                    @if($day['plans']->count() > 3)
                                        <button type="button" wire:click="selectDate('{{ $key }}')" class="w-full text-left px-1.5 text-[11px] text-stone-400 hover:text-stone-600 cursor-pointer">
                                            +{{ $day['plans']->count() - 3 }} lagi
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Panel samping -->
        <div class="space-y-6">
            @if($selectedDate)
                <div class="bg-white rounded-2xl border border-stone-border shadow-2xs overflow-hidden">
                    <div class="px-5 py-3 border-b border-stone-border bg-stone-50/70 flex items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold text-stone-900">{{ Fmt::dayName($selectedDateCarbon->isoWeekday()) }}, {{ Fmt::dateShort($selectedDate) }}</p>
                            <p class="text-[11px] text-stone-500">{{ $selectedPlans->count() }} konten terjadwal</p>
                        </div>
                        <button type="button" wire:click="$set('selectedDate', null)" class="text-stone-400 hover:text-stone-700 text-sm cursor-pointer">✕</button>
                    </div>

                    <div class="divide-y divide-stone-100">
                        @forelse($selectedPlans as $plan)
                            <div class="p-4 space-y-2" wire:key="sel-{{ $plan->id }}">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-xs font-semibold text-stone-900 leading-snug">{{ $plan->title }}</p>
                                    <span class="shrink-0 px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $statuses[$plan->status]['class'] ?? '' }}">{{ $plan->statusLabel() }}</span>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-[11px] text-stone-500">
                                    <span class="tabular-nums font-medium text-stone-700">{{ $plan->scheduled_for->timezone('Asia/Jakarta')->format('H:i') }} WIB</span>
                                    <x-format-badge :format="$plan->format" />
                                    @if($plan->category)
                                        <span class="inline-flex items-center gap-1">
                                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $plan->category->color }}"></span>
                                            {{ $plan->category->name }}
                                        </span>
                                    @endif
                                    @if($plan->pic)
                                        <span>PIC: <strong class="text-stone-700">{{ $plan->pic }}</strong></span>
                                    @endif
                                </div>

                                @if($plan->brief)
                                    <p class="text-[11px] text-stone-500 leading-relaxed">{{ $plan->brief }}</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <select wire:change="setStatus({{ $plan->id }}, $event.target.value)"
                                            class="rounded-lg border border-stone-border px-2 py-1 text-[11px] font-semibold bg-white cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                        @foreach($statuses as $skey => $meta)
                                            <option value="{{ $skey }}" @selected($plan->status === $skey)>{{ $meta['label'] }}</option>
                                        @endforeach
                                    </select>
                                    <input type="date" value="{{ $plan->scheduled_for->timezone('Asia/Jakarta')->toDateString() }}"
                                           wire:change="reschedule({{ $plan->id }}, $event.target.value)"
                                           title="Geser tanggal tayang"
                                           class="rounded-lg border border-stone-border px-2 py-1 text-[11px] cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center">
                                <p class="text-xs text-stone-500">Belum ada konten terjadwal di tanggal ini.</p>
                                <a href="{{ route('planner.index') }}" class="inline-block mt-2 text-[11px] font-semibold text-brand-600 hover:underline">Tambah rencana konten →</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            @endif

            <!-- Antrean tayang -->
            <div class="bg-white rounded-2xl border border-stone-border shadow-2xs overflow-hidden">
                <div class="px-5 py-3 border-b border-stone-border bg-stone-50/70">
                    <p class="text-xs font-bold text-stone-900">Antrean Tayang Terdekat</p>
                    <p class="text-[11px] text-stone-500">Konten yang belum tayang, diurut dari tanggal terdekat</p>
                </div>
                <div class="divide-y divide-stone-100">
                    @forelse($upcoming as $plan)
                        <div class="px-5 py-3 flex items-start gap-3" wire:key="up-{{ $plan->id }}">
                            <span class="mt-1 w-2 h-2 rounded-full shrink-0" style="background-color: {{ $statuses[$plan->status]['dot'] ?? '#a8a29e' }}"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-stone-900 truncate">{{ $plan->title }}</p>
                                <p class="text-[11px] text-stone-500 tabular-nums">{{ Fmt::dateTimeShort($plan->scheduled_for) }} WIB</p>
                            </div>
                            <span class="shrink-0 px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $statuses[$plan->status]['class'] ?? '' }}">{{ $plan->statusLabel() }}</span>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-center text-xs text-stone-500">Tidak ada konten yang menunggu tayang.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
