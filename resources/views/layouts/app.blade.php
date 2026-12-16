@props(['title' => null])

@php
    $shellCompany = app(\App\Services\SettingsService::class)->company();
    $shellUser = auth()->user();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($shellCompany->name ?: config('app.name')) }}</title>
    @if ($shellCompany->favicon_path)
        <link rel="icon" href="{{ route('company.favicon') }}?v={{ md5($shellCompany->favicon_path) }}">
    @else
        <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🧪</text></svg>">
    @endif
    <script>
        // Apply the saved (or OS) theme before first paint to avoid a flash.
        try {
            var savedTheme = localStorage.getItem('labpos-theme');
            if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script type="module" src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
    @livewireStyles
</head>
<body
    class="mac-wallpaper"
    x-data="{
        sidebarOpen: false,
        now: '',
        tick() {
            this.now = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
    }"
    x-init="tick(); setInterval(() => tick(), 1000)"
>
    <div class="min-h-screen lg:flex">
        <div x-cloak x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-30 bg-black/25 backdrop-blur-[2px] lg:hidden" x-on:click="sidebarOpen = false"></div>

        <aside
            x-cloak
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="mac-vibrancy fixed inset-y-0 left-0 z-40 flex w-[260px] shrink-0 -translate-x-full flex-col border-r border-black/[0.08] text-[#1d1d1f] shadow-[8px_0_32px_rgb(31_38_71/0.12)] transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] dark:border-white/10 dark:text-[#f5f5f7] dark:shadow-[8px_0_32px_rgb(0_0_0/0.40)] lg:static lg:translate-x-0 lg:shadow-none"
        >
            {{-- Window title bar: app identity, like a Finder window --}}
            <div class="flex items-center gap-3 px-5 pb-3 pt-4">
                <a href="{{ route('dashboard') }}" class="shrink-0 rounded-[10px] transition hover:opacity-85 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0071e3]" title="Dashboard" aria-label="Go to dashboard">
                    @if ($shellCompany->logo_path)
                        <img src="{{ route('company.logo') }}?v={{ md5($shellCompany->logo_path) }}" alt="{{ $shellCompany->name }} logo" class="h-9 w-9 rounded-[10px] bg-white object-contain p-0.5 shadow-[0_1px_3px_rgb(0_0_0/0.12)] ring-1 ring-black/[0.08] dark:ring-white/15">
                    @else
                        <div class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-gradient-to-b from-[#4aa3ff] to-[#0071e3] text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4),0_2px_6px_rgb(0_90_180/0.35)]">
                            <x-icon name="beaker" class="h-5 w-5" />
                        </div>
                    @endif
                </a>
                <div class="min-w-0">
                    <p class="truncate text-[13px] font-semibold leading-tight tracking-tight">{{ $shellCompany->name }}</p>
                    <p class="text-[11px] leading-tight text-[#86868b] dark:text-[#98989f]">Laboratory POS</p>
                </div>
                <button class="ml-auto rounded-md p-1.5 text-[#6e6e73] transition hover:bg-black/[0.06] hover:text-[#1d1d1f] dark:text-[#a1a1a6] dark:hover:bg-white/10 dark:hover:text-white lg:hidden" x-on:click="sidebarOpen = false" aria-label="Close menu">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 pb-4">
                <a href="{{ route('billing') }}" class="btn-primary mb-4 mt-1 w-full shadow-[0_4px_14px_rgb(0_113_227/0.35)]">
                    <x-icon name="plus" class="h-[18px] w-[18px]" />
                    New Bill
                    <span class="ml-auto rounded-md border border-white/30 bg-white/20 px-1.5 py-px font-mono text-[10px] font-medium leading-4">ALT+N</span>
                </a>

                <p class="px-2.5 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wide text-[#86868b] dark:text-[#98989f]">Workspace</p>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}">
                    <x-icon name="dashboard" class="h-[18px] w-[18px] shrink-0" /> Dashboard
                </a>
                <a href="{{ route('billing') }}" class="nav-link {{ request()->routeIs('billing') ? 'nav-link-active' : '' }}">
                    <x-icon name="beaker" class="h-[18px] w-[18px] shrink-0" /> Billing Counter
                </a>
                <a href="{{ route('bills.index') }}" class="nav-link {{ request()->routeIs('bills.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="receipt" class="h-[18px] w-[18px] shrink-0" /> Bills &amp; Transactions
                </a>

                @if ($shellUser?->isAdmin())
                    <p class="px-2.5 pb-1 pt-5 text-[11px] font-semibold uppercase tracking-wide text-[#86868b] dark:text-[#98989f]">Administration</p>
                    <a href="{{ route('admin.tests') }}" class="nav-link {{ request()->routeIs('admin.tests') ? 'nav-link-active' : '' }}">
                        <x-icon name="beaker" class="h-[18px] w-[18px] shrink-0" /> Tests &amp; Prices
                    </a>
                    <a href="{{ route('admin.categories') }}" class="nav-link {{ request()->routeIs('admin.categories') ? 'nav-link-active' : '' }}">
                        <x-icon name="tags" class="h-[18px] w-[18px] shrink-0" /> Test Categories
                    </a>
                    <a href="{{ route('admin.users') }}" class="nav-link {{ request()->routeIs('admin.users') ? 'nav-link-active' : '' }}">
                        <x-icon name="users" class="h-[18px] w-[18px] shrink-0" /> Users &amp; Roles
                    </a>
                    <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'nav-link-active' : '' }}">
                        <x-icon name="chart" class="h-[18px] w-[18px] shrink-0" /> Reports &amp; Analytics
                    </a>
                    <a href="{{ route('admin.audit') }}" class="nav-link {{ request()->routeIs('admin.audit') ? 'nav-link-active' : '' }}">
                        <x-icon name="clipboard" class="h-[18px] w-[18px] shrink-0" /> Audit Logs
                    </a>

                    <p class="px-2.5 pb-1 pt-5 text-[11px] font-semibold uppercase tracking-wide text-[#86868b] dark:text-[#98989f]">Configuration</p>
                    <a href="{{ route('admin.company') }}" class="nav-link {{ request()->routeIs('admin.company') ? 'nav-link-active' : '' }}">
                        <x-icon name="building" class="h-[18px] w-[18px] shrink-0" /> Company &amp; Receipt
                    </a>
                    <a href="{{ route('admin.printer') }}" class="nav-link {{ request()->routeIs('admin.printer') ? 'nav-link-active' : '' }}">
                        <x-icon name="printer" class="h-[18px] w-[18px] shrink-0" /> Thermal Printer
                    </a>
                    <a href="{{ route('admin.email') }}" class="nav-link {{ request()->routeIs('admin.email') ? 'nav-link-active' : '' }}">
                        <x-icon name="mail" class="h-[18px] w-[18px] shrink-0" /> Email &amp; SMTP
                    </a>
                @endif
            </nav>

            <div class="border-t border-black/[0.08] p-3 dark:border-white/10">
                <div class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 transition hover:bg-black/[0.04] dark:hover:bg-white/[0.06]">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-b from-[#a5a5ad] to-[#6e6e73] text-[12px] font-semibold text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.4)]">
                        {{ strtoupper(substr($shellUser?->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[13px] font-medium leading-tight">{{ $shellUser?->name }}</p>
                        <p class="text-[11.5px] leading-tight text-[#86868b] dark:text-[#98989f]">{{ $shellUser?->role_label }}</p>
                    </div>
                    <a href="{{ route('profile') }}" class="rounded-md p-1.5 text-[#6e6e73] transition hover:bg-black/[0.06] hover:text-[#1d1d1f] dark:text-[#a1a1a6] dark:hover:bg-white/10 dark:hover:text-white" title="My profile">
                        <x-icon name="user" class="h-4 w-4" />
                    </a>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-0.5">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-[7px] text-[13px] font-medium text-[#c81e1e] transition hover:bg-[#ff3b30]/10 dark:text-[#ff6961] dark:hover:bg-[#ff3b30]/15" title="Logout generates and emails your audit report">
                        <x-icon name="logout" class="h-[18px] w-[18px] shrink-0" /> Logout &amp; send audit
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Translucent window toolbar --}}
            <header class="mac-toolbar sticky top-0 z-20 flex h-[52px] shrink-0 items-center gap-3 border-b border-black/[0.08] px-4 dark:border-white/10 lg:px-6">
                <button class="rounded-lg p-2 text-[#3a3a3c] transition hover:bg-black/[0.06] dark:text-[#e8e8ed] dark:hover:bg-white/10 lg:hidden" x-on:click="sidebarOpen = true" aria-label="Open menu">
                    <x-icon name="dashboard" class="h-5 w-5" />
                </button>

                <div class="min-w-0">
                    <h1 class="truncate text-[15px] font-semibold leading-tight tracking-tight text-[#1d1d1f] dark:text-[#f5f5f7]">{{ $title ?? 'Dashboard' }}</h1>
                    <p class="hidden truncate text-[11.5px] leading-tight text-[#86868b] dark:text-[#98989f] sm:block">{{ $shellCompany->name }} &middot; {{ now()->format('D, d M Y') }}</p>
                </div>

                <div class="ml-auto flex items-center gap-2.5">
                    <x-theme-toggle />
                    <span class="hidden items-center gap-1.5 rounded-full bg-[rgb(120_120_128/0.14)] px-3 py-1 text-[12px] font-medium tabular-nums text-[#3a3a3c] shadow-[inset_0_1px_0_rgb(255_255_255/0.5)] dark:text-[#e8e8ed] dark:shadow-[inset_0_1px_0_rgb(255_255_255/0.15)] md:inline-flex">
                        <x-icon name="clock" class="h-3.5 w-3.5 opacity-70" />
                        <span x-text="now"></span>
                    </span>
                    @if ($shellUser?->isAdmin())
                        <a href="{{ route('reports.index') }}" class="btn-secondary btn-sm hidden sm:inline-flex">
                            <x-icon name="chart" class="h-4 w-4" /> Reports
                        </a>
                    @endif
                    <a href="{{ route('billing') }}" class="btn-primary btn-sm">
                        <x-icon name="plus" class="h-4 w-4" /> New Bill
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 lg:p-6">
                @if (session('status'))
                    <div class="mb-4 flex items-start gap-2.5 rounded-[10px] border border-[#30d158]/40 bg-[#dcf7e3]/80 px-4 py-3 text-[13px] font-medium text-[#146c2e] shadow-[0_1px_2px_rgb(0_0_0/0.04)] backdrop-blur-xl dark:border-[#30d158]/35 dark:bg-[#30d158]/[0.14] dark:text-[#7ee2a3]">
                        <x-icon name="check" class="mt-px h-4 w-4 shrink-0" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 flex items-start gap-2.5 rounded-[10px] border border-[#ff3b30]/35 bg-[#ffe4e1]/80 px-4 py-3 text-[13px] font-medium text-[#b91c1c] shadow-[0_1px_2px_rgb(0_0_0/0.04)] backdrop-blur-xl dark:border-[#ff453a]/35 dark:bg-[#ff453a]/[0.14] dark:text-[#ffb3ad]">
                        <x-icon name="warning" class="mt-px h-4 w-4 shrink-0" />
                        <span>Please review the highlighted fields.</span>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Notification Center style toasts (top-right, frosted) --}}
    <div
        x-data="{
            toasts: [],
            push(event) {
                const data = event.detail || {};
                if (!data.message) return;
                const id = Date.now() + Math.random();
                this.toasts.push({ id, message: data.message, type: data.type || 'success' });
                setTimeout(() => { this.toasts = this.toasts.filter((t) => t.id !== id); }, 5500);
            }
        }"
        x-on:notify.window="push($event)"
        class="pointer-events-none fixed right-4 top-[60px] z-[100] flex w-[340px] max-w-[calc(100vw-2rem)] flex-col gap-2"
    >
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-transition
                class="pointer-events-auto flex items-start gap-3 rounded-[14px] border border-white/60 bg-white/75 px-4 py-3 shadow-[0_0_0_0.5px_rgb(0_0_0/0.06),0_12px_32px_rgb(0_0_0/0.18)] backdrop-blur-xl backdrop-saturate-150 dark:border-white/10 dark:bg-[#2c2c2e]/85 dark:shadow-[0_0_0_0.5px_rgb(0_0_0/0.35),0_12px_32px_rgb(0_0_0/0.45)]"
            >
                <span
                    class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full"
                    :class="toast.type === 'error' ? 'bg-[#ff3b30]' : (toast.type === 'info' ? 'bg-[#0071e3]' : 'bg-[#30d158]')"
                ></span>
                <p class="flex-1 text-[13px] font-medium leading-snug text-[#1d1d1f] dark:text-[#f5f5f7]" x-text="toast.message"></p>
                <button class="-mr-1 -mt-0.5 shrink-0 rounded-full p-1 text-[#86868b] transition hover:bg-black/[0.06] hover:text-[#3a3a3c] dark:hover:bg-white/10 dark:hover:text-white" x-on:click="toasts = toasts.filter((t) => t.id !== toast.id)" aria-label="Dismiss notification">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
            </div>
        </template>
    </div>

    <script>
        document.addEventListener('keydown', function (event) {
            if (event.altKey && event.key.toLowerCase() === 'n') {
                event.preventDefault();
                window.location.href = @json(route('billing'));
            }
        });
    </script>

    @stack('scripts')
    @livewireScripts
</body>
</html>
