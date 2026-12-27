<div class="min-h-screen flex flex-col lg:flex-row">
    <!-- Left Brand Showcase -->
    <div class="lg:w-1/2 bg-gradient-to-br from-brand-700 via-brand-600 to-brand-500 text-white p-8 sm:p-12 lg:p-16 flex flex-col justify-between relative overflow-hidden">
        <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
        <div class="absolute -left-24 -bottom-24 w-80 h-80 rounded-full bg-amber-warm/20 blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/15 backdrop-blur-xs border border-white/20 flex items-center justify-center">
                <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
            </div>
            <div>
                <span class="block text-lg font-bold tracking-tight leading-none">PAPIAMA</span>
                <span class="block text-xs text-brand-100 mt-0.5">Instagram Analytics</span>
            </div>
        </div>

        <div class="relative z-10 my-10 lg:my-0 max-w-lg">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 border border-white/20 text-xs font-medium mb-4">
                Restoran Papiama · Marketing Intelligence
            </span>
            <h1 class="text-3xl sm:text-4xl font-bold tracking-tight leading-tight mb-4">
                Ukur performa Instagram, temukan menu & promo paling diminati.
            </h1>
            <p class="text-sm sm:text-base text-brand-50/90 leading-relaxed mb-8">
                Pantau views, reach, engagement, dan followers akun Instagram Papiama — lengkap dengan analisis format, hashtag, waktu posting, serta rekomendasi postingan berbasis data.
            </p>

            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-xl bg-white/10 border border-white/15 p-3.5 backdrop-blur-xs">
                    <p class="text-xs text-brand-100">Integrasi</p>
                    <p class="text-lg font-bold mt-0.5">Meta v22</p>
                </div>
                <div class="rounded-xl bg-white/10 border border-white/15 p-3.5 backdrop-blur-xs">
                    <p class="text-xs text-brand-100">Insight</p>
                    <p class="text-lg font-bold mt-0.5">AI Gemini</p>
                </div>
                <div class="rounded-xl bg-white/10 border border-white/15 p-3.5 backdrop-blur-xs">
                    <p class="text-xs text-brand-100">Workflow</p>
                    <p class="text-lg font-bold mt-0.5">Planner</p>
                </div>
            </div>
        </div>

        <p class="relative z-10 text-xs text-brand-100/80">
            Papiama Instagram Analytics · Meta Graph API v22 &amp; Google Gemini AI
        </p>
    </div>

    <!-- Right Form Panel -->
    <div class="lg:w-1/2 flex items-center justify-center p-6 sm:p-12 bg-cream">
        <div class="w-full max-w-md bg-white rounded-2xl border border-stone-border shadow-sm p-7 sm:p-8">
            @if(! $showForgot)
                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-stone-900">Masuk ke Dashboard</h2>
                    <p class="text-sm text-stone-500 mt-1">Gunakan akun tim Papiama untuk mengakses analitik Instagram.</p>
                </div>

                @if($errorMessage)
                    <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700">
                        {{ $errorMessage }}
                    </div>
                @endif

                <form wire:submit="login" class="space-y-4">
                    <div>
                        <label for="email" class="block text-xs font-semibold text-stone-700 mb-1.5">Email</label>
                        <input
                            id="email"
                            type="email"
                            wire:model="email"
                            placeholder="nama@papiama.test"
                            class="w-full rounded-xl border border-stone-border px-3.5 py-2.5 text-sm text-stone-900 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500"
                        >
                        @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-semibold text-stone-700">Kata Sandi</label>
                            <button type="button" wire:click="$set('showForgot', true)" class="text-xs font-medium text-brand-600 hover:text-brand-700">
                                Lupa password?
                            </button>
                        </div>
                        <input
                            id="password"
                            type="password"
                            wire:model="password"
                            placeholder="••••••••"
                            class="w-full rounded-xl border border-stone-border px-3.5 py-2.5 text-sm text-stone-900 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500"
                        >
                        @error('password') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-center gap-2 text-xs text-stone-600 cursor-pointer">
                        <input type="checkbox" wire:model="remember" class="rounded border-stone-300 text-brand-500 focus:ring-brand-500">
                        <span>Ingat sesi saya di perangkat ini</span>
                    </label>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold shadow-xs transition cursor-pointer">
                        Masuk
                    </button>
                </form>

                <!-- Quick Demo Switcher -->
                <div class="mt-6 pt-6 border-t border-stone-border">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-3">Akses Cepat Demo (password: password)</p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" wire:click="quickLogin('admin')" class="p-2.5 rounded-xl border border-stone-border hover:border-brand-400 hover:bg-brand-50/50 text-left transition cursor-pointer">
                            <span class="block text-xs font-semibold text-stone-900">Admin Papiama</span>
                            <span class="block text-[11px] text-stone-500 truncate">admin@papiama.test</span>
                        </button>
                        <button type="button" wire:click="quickLogin('analis')" class="p-2.5 rounded-xl border border-stone-border hover:border-brand-400 hover:bg-brand-50/50 text-left transition cursor-pointer">
                            <span class="block text-xs font-semibold text-stone-900">Tim Marketing</span>
                            <span class="block text-[11px] text-stone-500 truncate">marketing@papiama.test</span>
                        </button>
                    </div>
                </div>
            @else
                <div class="mb-6">
                    <button type="button" wire:click="$set('showForgot', false)" class="inline-flex items-center gap-1 text-xs font-medium text-stone-500 hover:text-stone-800 mb-3 cursor-pointer">
                        ← Kembali ke Login
                    </button>
                    <h2 class="text-2xl font-bold text-stone-900">Lupa Kata Sandi</h2>
                    <p class="text-sm text-stone-500 mt-1">Masukkan email terdaftar untuk menerima tautan atur ulang kata sandi.</p>
                </div>

                @if($resetSentMessage)
                    <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-800">
                        {{ $resetSentMessage }}
                    </div>
                @endif

                <form wire:submit="sendResetLink" class="space-y-4">
                    <div>
                        <label for="resetEmail" class="block text-xs font-semibold text-stone-700 mb-1.5">Email Terdaftar</label>
                        <input
                            id="resetEmail"
                            type="email"
                            wire:model="resetEmail"
                            placeholder="nama@papiama.test"
                            class="w-full rounded-xl border border-stone-border px-3.5 py-2.5 text-sm text-stone-900 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500"
                        >
                        @error('resetEmail') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold transition cursor-pointer">
                        Kirim Tautan Reset
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
