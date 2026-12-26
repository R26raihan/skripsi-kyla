@php
    use App\Support\IndonesianFormatter as Fmt;
@endphp

<div class="space-y-6">
    @if($toastMessage)
        <div class="rounded-2xl px-4 py-3 flex items-center justify-between gap-3 text-xs {{ $toastType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-800' }}">
            <span>{{ $toastMessage }}</span>
            <button type="button" wire:click="$set('toastMessage', null)" class="font-semibold hover:underline cursor-pointer">Tutup</button>
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-stone-500 max-w-2xl">
            Hubungkan akun Instagram <strong class="text-stone-800">Business/Creator</strong> lewat Instagram Graph API.
            Postingan &amp; insight disinkronkan otomatis setiap hari pukul <strong class="text-stone-800">02.00 WIB</strong>.
        </p>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button
                type="button"
                wire:click="resetAnalyticsData"
                wire:confirm="Kosongkan semua data postingan, metrik, hashtag, rekomendasi, dan log sinkronisasi? Akun Instagram, pengguna, dan kategori TIDAK akan dihapus."
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-red-200 bg-red-50/70 hover:bg-red-100 text-xs font-semibold text-red-700 transition cursor-pointer"
            >
                Kosongkan Data Analitik
            </button>
            <a href="{{ route('accounts.logs') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-stone-border bg-white hover:bg-stone-50 text-xs font-semibold text-stone-800 transition">Log Sinkronisasi</a>
            <button type="button" wire:click="openCreate" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">+ Hubungkan Akun</button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        @foreach($accounts as $acc)
            @php
                $days = $acc['token_days_left'];
                [$tokenClass, $tokenText] = match (true) {
                    $days === null => ['bg-stone-100 text-stone-600', 'Tidak diketahui'],
                    $days < 0 => ['bg-red-50 text-red-700', 'Kedaluwarsa'],
                    $days < 7 => ['bg-amber-50 text-amber-800', "Sisa {$days} hari — segera perpanjang"],
                    default => ['bg-emerald-50 text-emerald-700', "Aktif · sisa {$days} hari"],
                };
            @endphp
            <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs" wire:key="acc-{{ $acc['id'] }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3.5">
                        <div class="p-0.5 rounded-full bg-gradient-to-tr from-amber-400 via-pink-500 to-purple-600">
                            <img src="{{ $acc['profile_picture_url'] }}" alt="" referrerpolicy="no-referrer" class="w-14 h-14 rounded-full object-cover border-2 border-white">
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-stone-900">{{ '@'.$acc['username'] }}</h2>
                            <p class="text-xs text-stone-500">{{ $acc['name'] }}</p>
                            @if($acc['followers_count'])
                                <p class="text-xs text-stone-700 mt-0.5"><strong class="tabular-nums">{{ Fmt::number($acc['followers_count']) }}</strong> followers</p>
                            @endif
                        </div>
                    </div>
                    <button type="button" wire:click="toggleActive({{ $acc['id'] }})"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition {{ $acc['is_active'] ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-stone-100 text-stone-500 hover:bg-stone-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $acc['is_active'] ? 'bg-emerald-500' : 'bg-stone-400' }}"></span>
                        {{ $acc['is_active'] ? 'Sinkron aktif' : 'Nonaktif' }}
                    </button>
                </div>

                <div class="mt-4 space-y-2 pt-3 border-t border-stone-100 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-stone-500">IG User ID</span>
                        <code class="font-mono text-stone-700">{{ $acc['ig_user_id'] }}</code>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-stone-500">Access token</span>
                        <code class="font-mono text-stone-700 bg-stone-100 px-2 py-0.5 rounded">{{ $acc['token_masked'] ?? '—' }}</code>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-stone-500">Status token</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $tokenClass }}">{{ $tokenText }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-stone-500">Sinkron terakhir</span>
                        <span class="font-medium text-stone-800">{{ Fmt::dateTimeShort($acc['last_synced_at']) }}</span>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-stone-100 flex flex-wrap gap-2">
                    <button type="button" wire:click="syncNow({{ $acc['id'] }})" wire:loading.attr="disabled" wire:target="syncNow({{ $acc['id'] }})" class="flex-1 px-3 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 disabled:opacity-60 text-white text-xs font-semibold transition cursor-pointer">
                        <span wire:loading.remove wire:target="syncNow({{ $acc['id'] }})">Sinkron Sekarang</span>
                        <span wire:loading wire:target="syncNow({{ $acc['id'] }})">Menyinkronkan...</span>
                    </button>
                    <button type="button" wire:click="testConnection({{ $acc['id'] }})" wire:loading.attr="disabled" wire:target="testConnection({{ $acc['id'] }})" class="px-3 py-2 rounded-xl border border-stone-border hover:bg-stone-50 disabled:opacity-60 text-xs font-semibold text-stone-700 transition cursor-pointer">
                        <span wire:loading.remove wire:target="testConnection({{ $acc['id'] }})">Tes Koneksi</span>
                        <span wire:loading wire:target="testConnection({{ $acc['id'] }})">Mengecek...</span>
                    </button>
                    <button type="button" wire:click="openEdit({{ $acc['id'] }})" class="px-3 py-2 rounded-xl border border-stone-border hover:bg-stone-50 text-xs font-semibold text-stone-700 transition cursor-pointer">Edit</button>
                </div>
            </div>
        @endforeach

        <div class="bg-stone-50 rounded-2xl border border-dashed border-stone-300 p-5 text-xs text-stone-600 space-y-2">
            <p class="font-semibold text-stone-800">Yang disinkronkan setiap hari</p>
            <ul class="list-disc pl-4 space-y-1">
                <li>Daftar postingan (foto, carousel, reels) + caption &amp; hashtag</li>
                <li>Snapshot insight postingan: views, reach, likes, komentar, share, saves</li>
                <li>Insight akun harian: followers, reach, views, kunjungan profil</li>
                <li>Kategori otomatis dari hashtag/kata kunci (lihat menu Kategori)</li>
            </ul>
            @if($recentLogs->isNotEmpty())
                <p class="font-semibold text-stone-800 pt-2">Sinkronisasi terakhir</p>
                @foreach($recentLogs as $log)
                    <p class="flex justify-between gap-2">
                        <span>{{ Fmt::dateTimeShort($log['started_at']) }}</span>
                        <span class="font-semibold {{ $log['status'] === 'berhasil' ? 'text-emerald-700' : 'text-red-700' }}">{{ ucfirst($log['status']) }}</span>
                    </p>
                @endforeach
            @endif
        </div>
    </div>

    @if($lastSyncDetail)
        <div class="bg-white rounded-2xl border border-stone-border p-5 shadow-2xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Detail Log Sinkronisasi Langsung</p>
                    <h3 class="text-sm font-bold text-stone-900">
                        {{ '@'.$lastSyncDetail['username'] }} · {{ $lastSyncDetail['synced_at'] ?? '' }}
                    </h3>
                </div>
                <button type="button" wire:click="$set('lastSyncDetail', null)" class="text-xs text-stone-400 hover:text-stone-700 font-semibold cursor-pointer">
                    Tutup
                </button>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                <div class="rounded-xl bg-stone-50 border border-stone-200/70 p-3">
                    <p class="text-stone-500">Postingan</p>
                    <p class="text-base font-bold text-stone-900 tabular-nums mt-0.5">{{ $lastSyncDetail['posts_synced'] ?? 0 }}</p>
                </div>
                <div class="rounded-xl bg-stone-50 border border-stone-200/70 p-3">
                    <p class="text-stone-500">Insight Terbaca</p>
                    <p class="text-base font-bold {{ ($lastSyncDetail['insights_available'] ?? 0) > 0 ? 'text-emerald-700' : 'text-amber-700' }} tabular-nums mt-0.5">
                        {{ $lastSyncDetail['insights_available'] ?? 0 }}/{{ $lastSyncDetail['posts_synced'] ?? 0 }}
                    </p>
                </div>
                <div class="rounded-xl bg-stone-50 border border-stone-200/70 p-3">
                    <p class="text-stone-500">Followers</p>
                    <p class="text-base font-bold text-stone-900 tabular-nums mt-0.5">{{ Fmt::number($lastSyncDetail['followers_count'] ?? 0) }}</p>
                </div>
                <div class="rounded-xl bg-stone-50 border border-stone-200/70 p-3">
                    <p class="text-stone-500">Views Akun (28h)</p>
                    <p class="text-base font-bold text-stone-900 tabular-nums mt-0.5">{{ Fmt::number($lastSyncDetail['account_totals']['views'] ?? 0) }}</p>
                </div>
                <div class="rounded-xl bg-stone-50 border border-stone-200/70 p-3">
                    <p class="text-stone-500">Kunjungan Profil</p>
                    <p class="text-base font-bold text-stone-900 tabular-nums mt-0.5">{{ Fmt::number($lastSyncDetail['account_totals']['profile_views'] ?? 0) }}</p>
                </div>
            </div>

            @if(! empty($lastSyncDetail['insight_error']))
                <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800">
                    <strong>Error Insight Postingan (Meta API):</strong> {{ $lastSyncDetail['insight_error'] }}
                </div>
            @endif

            @if(! empty($lastSyncDetail['account_insight_error']))
                <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800">
                    <strong>Error Insight Akun (Meta API):</strong> {{ $lastSyncDetail['account_insight_error'] }}
                </div>
            @endif

            @if(! empty($lastSyncDetail['items']))
                <div class="overflow-x-auto border border-stone-200/80 rounded-xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-stone-50 border-b border-stone-200 text-[11px] font-semibold uppercase text-stone-500">
                                <th class="py-2.5 px-3">Postingan</th>
                                <th class="py-2.5 px-3">Format</th>
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3 text-right">Views</th>
                                <th class="py-2.5 px-3 text-right">Reach</th>
                                <th class="py-2.5 px-3 text-right">Likes</th>
                                <th class="py-2.5 px-3 text-right">Komen</th>
                                <th class="py-2.5 px-3 text-right">Share</th>
                                <th class="py-2.5 px-3 text-right">Save</th>
                                <th class="py-2.5 px-3 text-right">ER</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach($lastSyncDetail['items'] as $row)
                                <tr class="hover:bg-stone-50/70">
                                    <td class="py-2 px-3 font-medium text-stone-900 max-w-[240px] truncate">{{ $row['title'] }}</td>
                                    <td class="py-2 px-3 text-stone-600 uppercase text-[10px] font-semibold">{{ $row['format'] }}</td>
                                    <td class="py-2 px-3 text-stone-500 whitespace-nowrap">{{ $row['posted_at'] }}</td>
                                    <td class="py-2 px-3 text-right font-semibold tabular-nums {{ $row['views'] > 0 ? 'text-stone-900' : 'text-stone-400' }}">{{ Fmt::number($row['views']) }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums text-stone-700">{{ Fmt::number($row['reach']) }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums text-stone-700">{{ Fmt::number($row['likes']) }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums text-stone-700">{{ Fmt::number($row['comments']) }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums text-stone-700">{{ Fmt::number($row['shares']) }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums text-stone-700">{{ Fmt::number($row['saves']) }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums text-stone-700">{{ Fmt::percent($row['er']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-900/45 backdrop-blur-xs">
            <div class="bg-white rounded-2xl border border-stone-border shadow-xl max-w-md w-full p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-stone-900">{{ $editingId ? 'Edit Akun Instagram' : 'Hubungkan Akun Instagram' }}</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="text-stone-400 hover:text-stone-700 cursor-pointer">✕</button>
                </div>

                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Username Instagram</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-stone-400">@</span>
                            <input type="text" wire:model="username" placeholder="papiama" class="w-full rounded-xl border border-stone-border pl-8 pr-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        </div>
                        @error('username') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">IG User ID</label>
                        <input type="text" wire:model="igUserId" placeholder="17841400000000001" class="w-full rounded-xl border border-stone-border px-3.5 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        @error('igUserId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Access Token {{ $editingId ? '(kosongkan jika tidak diubah)' : '' }}</label>
                        <input type="password" wire:model="accessToken" placeholder="••••••••" autocomplete="off" class="w-full rounded-xl border border-stone-border px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        @error('accessToken') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        <p class="text-[11px] text-stone-400 mt-1">Long-lived token (±60 hari). Disimpan terenkripsi dan tidak pernah ditampilkan utuh.</p>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-stone-700 cursor-pointer">
                        <input type="checkbox" wire:model="isActive" class="rounded border-stone-300 text-brand-500">
                        <span>Aktifkan sinkronisasi otomatis harian</span>
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-xl border border-stone-border text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
