@php
    use App\Support\IndonesianFormatter as Fmt;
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
            Rencanakan konten yang akan dibuat beserta <strong class="text-stone-800">tanggal &amp; jam tayangnya</strong>.
            Modul Rekomendasi menjawab <em>konten apa</em> yang sebaiknya dibuat — halaman ini menjawab
            <em>siapa yang membuat</em> dan <em>kapan tayang</em>.
        </p>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('planner.calendar') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-stone-border bg-white hover:bg-stone-50 text-xs font-semibold text-stone-800 transition">
                <svg class="w-4 h-4 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0V11.25A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
                Lihat Kalender
            </a>
            <button type="button" wire:click="openCreate" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">+ Rencana Konten</button>
        </div>
    </div>

    <!-- Ringkasan status -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach($statuses as $key => $meta)
            <button type="button" wire:click="$set('filterStatus', '{{ $filterStatus === $key ? '' : $key }}')"
                    class="text-left bg-white rounded-2xl border {{ $filterStatus === $key ? 'border-brand-400 ring-2 ring-brand-500/20' : 'border-stone-border' }} shadow-2xs px-4 py-3 hover:border-brand-300 transition cursor-pointer">
                <span class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $meta['dot'] }}"></span>
                    {{ $meta['label'] }}
                </span>
                <span class="block mt-1 text-xl font-bold text-stone-900 tabular-nums">{{ $statusCounts[$key] ?? 0 }}</span>
            </button>
        @endforeach

        <div class="bg-white rounded-2xl border {{ $overdueCount > 0 ? 'border-red-200' : 'border-stone-border' }} shadow-2xs px-4 py-3">
            <span class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider {{ $overdueCount > 0 ? 'text-red-600' : 'text-stone-500' }}">
                <span class="w-2 h-2 rounded-full {{ $overdueCount > 0 ? 'bg-red-500' : 'bg-stone-300' }}"></span>
                Lewat Jadwal
            </span>
            <span class="block mt-1 text-xl font-bold {{ $overdueCount > 0 ? 'text-red-700' : 'text-stone-900' }} tabular-nums">{{ $overdueCount }}</span>
        </div>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl border border-stone-border shadow-2xs p-4 flex flex-col lg:flex-row lg:items-end gap-3">
        <div class="flex-1 min-w-0">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">Cari</label>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Judul, brief, caption, atau PIC…"
                   class="w-full rounded-xl border border-stone-border px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
        </div>
        <div class="w-full lg:w-44">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">Status</label>
            <select wire:model.live="filterStatus" class="w-full rounded-xl border border-stone-border px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 cursor-pointer">
                <option value="">Semua status</option>
                @foreach($statuses as $key => $meta)
                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full lg:w-40">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">Format</label>
            <select wire:model.live="filterFormat" class="w-full rounded-xl border border-stone-border px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 cursor-pointer">
                <option value="">Semua format</option>
                @foreach($formats as $key => $meta)
                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full lg:w-44">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">Kategori</label>
            <select wire:model.live="filterCategory" class="w-full rounded-xl border border-stone-border px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 cursor-pointer">
                <option value="">Semua kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="button" wire:click="resetFilters" class="px-3.5 py-2 rounded-xl border border-stone-border text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer shrink-0">Reset</button>
    </div>

    <!-- Daftar rencana -->
    <div class="bg-white rounded-2xl border border-stone-border shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-stone-border bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                        <th class="py-3 px-5">Konten</th>
                        <th class="py-3 px-4">Format</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4">PIC</th>
                        <th class="py-3 px-4">Jadwal Tayang</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-xs">
                    @forelse($plans as $plan)
                        <tr class="hover:bg-stone-50/80 align-top" wire:key="plan-{{ $plan->id }}">
                            <td class="py-3.5 px-5 max-w-xs">
                                <p class="font-semibold text-stone-900">{{ $plan->title }}</p>
                                @if($plan->brief)
                                    <p class="text-stone-500 mt-0.5 line-clamp-2">{{ $plan->brief }}</p>
                                @endif
                                @if($plan->hashtags)
                                    <div class="flex flex-wrap gap-1 mt-1.5">
                                        @foreach(array_slice($plan->hashtags, 0, 4) as $tag)
                                            <span class="px-1.5 py-0.5 rounded bg-stone-100 text-stone-600 text-[11px]">#{{ $tag }}</span>
                                        @endforeach
                                        @if(count($plan->hashtags) > 4)
                                            <span class="px-1.5 py-0.5 text-[11px] text-stone-400">+{{ count($plan->hashtags) - 4 }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4"><x-format-badge :format="$plan->format" /></td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($plan->category)
                                    <span class="inline-flex items-center gap-1.5 text-stone-700">
                                        <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $plan->category->color }}"></span>
                                        {{ $plan->category->name }}
                                    </span>
                                @else
                                    <span class="text-stone-400 italic">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-stone-700 whitespace-nowrap">{{ $plan->pic ?: '—' }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($plan->scheduled_for)
                                    <span class="{{ $plan->isOverdue() ? 'text-red-700 font-semibold' : 'text-stone-700' }}">
                                        {{ Fmt::dateTimeShort($plan->scheduled_for) }}
                                    </span>
                                    @if($plan->isOverdue())
                                        <span class="block text-[11px] text-red-600">Lewat jadwal</span>
                                    @endif
                                @else
                                    <span class="text-stone-400 italic">Belum dijadwalkan</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <select wire:change="setStatus({{ $plan->id }}, $event.target.value)"
                                        class="rounded-lg border-0 px-2 py-1 text-[11px] font-semibold cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-500/30 {{ $statuses[$plan->status]['class'] ?? '' }}">
                                    @foreach($statuses as $key => $meta)
                                        <option value="{{ $key }}" @selected($plan->status === $key)>{{ $meta['label'] }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <button type="button" wire:click="openEdit({{ $plan->id }})" class="px-3 py-1.5 rounded-lg border border-stone-border hover:bg-stone-50 text-xs font-semibold text-stone-700 cursor-pointer">Edit</button>
                                <button type="button" wire:click="confirmDelete({{ $plan->id }})" class="ml-1 px-3 py-1.5 rounded-lg border border-stone-border hover:bg-red-50 hover:border-red-200 hover:text-red-700 text-xs font-semibold text-stone-500 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-5 text-center">
                                <p class="text-sm font-semibold text-stone-700">Belum ada rencana konten.</p>
                                <p class="text-xs text-stone-500 mt-1">Klik <strong>+ Rencana Konten</strong> untuk menambahkan konten pertama yang ingin dibuat.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal tambah / edit -->
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-start justify-center p-4 overflow-y-auto bg-stone-900/45 backdrop-blur-xs">
            <div class="bg-white rounded-2xl border border-stone-border shadow-xl max-w-2xl w-full p-6 my-8">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-stone-900">{{ $editingId ? 'Edit Rencana Konten' : 'Rencana Konten Baru' }}</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="text-stone-400 hover:text-stone-700 cursor-pointer">✕</button>
                </div>

                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Judul konten <span class="text-brand-600">*</span></label>
                        <input type="text" wire:model="title" placeholder="mis. Reels behind the scene dapur Papiama"
                               class="w-full rounded-xl border border-stone-border px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Format</label>
                            <select wire:model="format" class="w-full rounded-xl border border-stone-border px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 cursor-pointer">
                                @foreach($formats as $key => $meta)
                                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                            @error('format') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Status</label>
                            <select wire:model="status" class="w-full rounded-xl border border-stone-border px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 cursor-pointer">
                                @foreach($statuses as $key => $meta)
                                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Kategori</label>
                            <select wire:model="categoryId" class="w-full rounded-xl border border-stone-border px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/30 cursor-pointer">
                                <option value="">— Tanpa kategori —</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Tanggal tayang</label>
                            <input type="date" wire:model="scheduledDate" class="w-full rounded-xl border border-stone-border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            @error('scheduledDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Jam tayang</label>
                            <input type="time" wire:model="scheduledTime" class="w-full rounded-xl border border-stone-border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            @error('scheduledTime') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">PIC / pembuat</label>
                            <input type="text" wire:model="pic" placeholder="mis. Kayla" class="w-full rounded-xl border border-stone-border px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            @error('pic') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 -mt-2">Kosongkan tanggal bila konten masih sebatas ide dan belum punya jadwal tayang.</p>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Brief / konsep konten</label>
                        <textarea wire:model="brief" rows="3" placeholder="Apa yang ingin dibuat, angle-nya, kebutuhan syuting, properti…"
                                  class="w-full rounded-xl border border-stone-border px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                        @error('brief') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Draf caption</label>
                        <textarea wire:model="caption" rows="3" placeholder="Caption yang akan dipakai saat publish…"
                                  class="w-full rounded-xl border border-stone-border px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                        @error('caption') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        <p class="text-[11px] text-stone-400 mt-1">Maksimal 2.200 karakter, mengikuti batas caption Instagram.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Hashtag (pisahkan dengan koma)</label>
                        <input type="text" wire:model="hashtags" placeholder="papiama, kulinerjakarta, promo"
                               class="w-full rounded-xl border border-stone-border px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Catatan internal</label>
                        <textarea wire:model="notes" rows="2" placeholder="Catatan revisi, approval, dll."
                                  class="w-full rounded-xl border border-stone-border px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                        @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-xl border border-stone-border text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Konfirmasi hapus -->
    @if($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-900/45 backdrop-blur-xs">
            <div class="bg-white rounded-2xl border border-stone-border shadow-xl max-w-sm w-full p-6">
                <h3 class="text-base font-bold text-stone-900">Hapus rencana konten?</h3>
                <p class="text-xs text-stone-500 mt-2">Rencana ini akan dihapus permanen dan hilang dari kalender konten.</p>
                <div class="flex items-center justify-end gap-2 pt-5">
                    <button type="button" wire:click="$set('confirmingDeleteId', null)" class="px-4 py-2 rounded-xl border border-stone-border text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold cursor-pointer">Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
