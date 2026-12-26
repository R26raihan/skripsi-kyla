@php
    $currentUser = session('papiama_user', ['name' => 'Admin Papiama', 'email' => 'admin@papiama.test', 'role' => 'admin']);
    $isAdmin = ($currentUser['role'] ?? 'analis') === 'admin';
    $newRecCount = app(\App\Services\DummyAnalyticsService::class)->getRecommendations()->where('status', 'baru')->count();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ($title ?? 'Dashboard') . ' — Papiama Instagram Analytics' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-cream text-stone-900 antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex">
        <!-- Mobile backdrop -->
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-stone-900/40 backdrop-blur-xs lg:hidden"
            style="display: none;"
        ></div>

        <!-- Sidebar -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-stone-border flex flex-col transition-transform duration-200 ease-out lg:static lg:shrink-0"
        >
            <!-- Brand -->
            <div class="h-16 px-5 flex items-center justify-between border-b border-stone-border">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center shadow-xs">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                    </div>
                    <div>
                        <span class="block text-sm font-bold tracking-tight text-stone-900 leading-none">PAPIAMA</span>
                        <span class="block text-[11px] font-medium text-brand-600 mt-0.5">Instagram Analytics</span>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-stone-500 hover:bg-stone-100">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-brand-600' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('posts.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('posts.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('posts.*') ? 'text-brand-600' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 3.375h7.5v7.5h-7.5zM13.125 3.375h7.5v7.5h-7.5zM3.375 13.125h7.5v7.5h-7.5zM13.125 13.125h7.5v7.5h-7.5z" />
                    </svg>
                    <span>Postingan</span>
                </a>

                <a href="{{ route('analysis') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('analysis') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('analysis') ? 'text-brand-600' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0013.5 3v7.5z" />
                    </svg>
                    <span>Analisis</span>
                </a>

                <a href="{{ route('recommendations') }}"
                   class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('recommendations') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('recommendations') ? 'text-brand-600' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                        </svg>
                        <span>Rekomendasi</span>
                    </span>
                    @if($newRecCount > 0)
                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-semibold rounded-full bg-brand-500 text-white tabular-nums">
                            {{ $newRecCount }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('planner.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('planner.index') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('planner.index') ? 'text-brand-600' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0A2.25 2.25 0 1013.5 4.151M6.75 3.828a2.25 2.25 0 00-1.976 2.192v10.5A2.25 2.25 0 007.5 18.75h.75" />
                    </svg>
                    <span>Perencana Konten</span>
                </a>

                <a href="{{ route('planner.calendar') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('planner.calendar') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('planner.calendar') ? 'text-brand-600' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0V11.25A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                    </svg>
                    <span>Kalender Konten</span>
                </a>

                @if($isAdmin)
                    <div class="pt-4 pb-1 px-3">
                        <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-stone-400">
                            <span>Admin</span>
                            <span class="flex-1 h-px bg-stone-border"></span>
                        </div>
                    </div>

                    <a href="{{ route('accounts.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('accounts.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('accounts.*') ? 'text-brand-600' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="3" width="18" height="18" rx="5" />
                            <circle cx="12" cy="12" r="4" />
                            <circle cx="17.5" cy="6.5" r="0.75" fill="currentColor" />
                        </svg>
                        <span>Akun Instagram</span>
                    </a>

                    <a href="{{ route('categories.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('categories.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('categories.*') ? 'text-brand-600' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
                        </svg>
                        <span>Kategori</span>
                    </a>

                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('users.*') ? 'text-brand-600' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                        <span>Pengguna</span>
                    </a>
                @endif
            </nav>

            <!-- Demo Phase Banner -->
            <div class="p-3 m-3 rounded-xl bg-amber-50/70 border border-amber-200/70 text-xs text-stone-700">
                <div class="flex items-center gap-1.5 font-semibold text-amber-800 mb-1">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    Prototipe Fase 2
                </div>
                <p class="text-[11px] text-stone-600 leading-relaxed">
                    Data dummy akun <span class="font-medium">@papiama</span> (7 Sep – 5 Des 2026).
                </p>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Header -->
            <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-stone-border px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = true" class="lg:hidden p-2 -ml-2 rounded-xl text-stone-600 hover:bg-stone-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <h1 class="text-lg font-bold text-stone-900 truncate">{{ $title ?? 'Dashboard' }}</h1>
                </div>

                <div class="flex items-center gap-3">
                    <!-- User Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" @click.away="open = false"
                                class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-xl border border-stone-border bg-white hover:bg-stone-50 transition text-left">
                            <div class="w-7 h-7 rounded-lg bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center">
                                {{ strtoupper(substr($currentUser['name'], 0, 1)) }}
                            </div>
                            <div class="hidden sm:block leading-tight">
                                <span class="block text-xs font-semibold text-stone-900">{{ $currentUser['name'] }}</span>
                                <span class="block text-[10px] font-medium {{ $isAdmin ? 'text-brand-600' : 'text-sky-700' }}">
                                    {{ $isAdmin ? 'Admin' : 'Analis / Marketing' }}
                                </span>
                            </div>
                            <svg class="w-4 h-4 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div x-show="open" x-transition
                             class="absolute right-0 mt-2 w-60 bg-white rounded-2xl border border-stone-border shadow-lg py-2 z-50"
                             style="display: none;">
                            <div class="px-4 py-2 border-b border-stone-100">
                                <p class="text-xs font-semibold text-stone-900">{{ $currentUser['name'] }}</p>
                                <p class="text-[11px] text-stone-500">{{ $currentUser['email'] }}</p>
                            </div>
                            <form method="POST" action="{{ route('demo.switch-role') }}">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2 text-left text-xs font-medium text-stone-700 hover:bg-stone-50 flex items-center justify-between">
                                    <span>Ganti ke {{ $isAdmin ? 'Analis' : 'Admin' }} (Demo)</span>
                                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-stone-100 text-stone-600">Preview</span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2 text-left text-xs font-medium text-red-600 hover:bg-red-50 flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                                    </svg>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
