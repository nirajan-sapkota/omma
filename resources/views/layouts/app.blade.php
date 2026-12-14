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
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🧪</text></svg>">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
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
        <div x-cloak x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-30 bg-slate-900/60 lg:hidden" x-on:click="sidebarOpen = false"></div>

        <aside
            x-cloak
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-ink-900 text-white transition-transform duration-200 lg:static lg:translate-x-0"
        >
            <div class="flex items-center gap-3 border-b border-white/10 px-5 py-5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-lg font-black shadow-lg">L</div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold leading-tight">{{ $shellCompany->name }}</p>
                    <p class="text-[11px] uppercase tracking-widest text-slate-400">Laboratory POS</p>
                </div>
                <button class="ml-auto rounded p-1 text-slate-400 hover:text-white lg:hidden" x-on:click="sidebarOpen = false" aria-label="Close menu">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <a href="{{ route('billing') }}" class="mb-3 flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-brand-900/40 transition hover:bg-brand-500">
                    <x-icon name="plus" class="h-5 w-5" />
                    New Bill
                    <span class="ml-auto rounded bg-white/15 px-1.5 py-0.5 text-[10px] font-bold">ALT+N</span>
                </a>

                <p class="px-3 pb-1 pt-2 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">Workspace</p>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}">
                    <x-icon name="dashboard" /> Dashboard
                </a>
                <a href="{{ route('billing') }}" class="nav-link {{ request()->routeIs('billing') ? 'nav-link-active' : '' }}">
                    <x-icon name="beaker" /> Billing Counter
                </a>
                <a href="{{ route('bills.index') }}" class="nav-link {{ request()->routeIs('bills.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="receipt" /> Bills &amp; Transactions
                </a>

                @if ($shellUser?->isAdmin())
                    <p class="px-3 pb-1 pt-5 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">Administration</p>
                    <a href="{{ route('admin.tests') }}" class="nav-link {{ request()->routeIs('admin.tests') ? 'nav-link-active' : '' }}">
                        <x-icon name="beaker" /> Tests &amp; Prices
                    </a>
                    <a href="{{ route('admin.categories') }}" class="nav-link {{ request()->routeIs('admin.categories') ? 'nav-link-active' : '' }}">
                        <x-icon name="tags" /> Test Categories
                    </a>
                    <a href="{{ route('admin.users') }}" class="nav-link {{ request()->routeIs('admin.users') ? 'nav-link-active' : '' }}">
                        <x-icon name="users" /> Users &amp; Roles
                    </a>
                    <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'nav-link-active' : '' }}">
                        <x-icon name="chart" /> Reports &amp; Analytics
                    </a>
                    <a href="{{ route('admin.audit') }}" class="nav-link {{ request()->routeIs('admin.audit') ? 'nav-link-active' : '' }}">
                        <x-icon name="clipboard" /> Audit Logs
                    </a>

                    <p class="px-3 pb-1 pt-5 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">Configuration</p>
                    <a href="{{ route('admin.company') }}" class="nav-link {{ request()->routeIs('admin.company') ? 'nav-link-active' : '' }}">
                        <x-icon name="building" /> Company &amp; Receipt
                    </a>
                    <a href="{{ route('admin.printer') }}" class="nav-link {{ request()->routeIs('admin.printer') ? 'nav-link-active' : '' }}">
                        <x-icon name="printer" /> Thermal Printer
                    </a>
                    <a href="{{ route('admin.email') }}" class="nav-link {{ request()->routeIs('admin.email') ? 'nav-link-active' : '' }}">
                        <x-icon name="mail" /> Email &amp; SMTP
                    </a>
                @endif
            </nav>

            <div class="border-t border-white/10 p-3">
                <div class="flex items-center gap-3 rounded-lg px-2 py-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-sm font-bold">
                        {{ strtoupper(substr($shellUser?->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ $shellUser?->name }}</p>
                        <p class="text-[11px] text-slate-400">{{ $shellUser?->role_label }}</p>
                    </div>
                    <a href="{{ route('profile') }}" class="rounded p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" title="My profile">
                        <x-icon name="user" class="h-4 w-4" />
                    </a>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-rose-500/15 hover:text-rose-300" title="Logout generates and emails your audit report">
                        <x-icon name="logout" class="h-4 w-4" /> Logout &amp; send audit
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/95 px-4 shadow-sm backdrop-blur lg:px-6">
                <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" x-on:click="sidebarOpen = true" aria-label="Open menu">
                    <x-icon name="dashboard" class="h-6 w-6" />
                </button>

                <div class="min-w-0">
                    <h1 class="truncate text-lg font-bold text-slate-900">{{ $title ?? 'Dashboard' }}</h1>
                    <p class="hidden text-xs text-slate-500 sm:block">{{ $shellCompany->name }} &middot; {{ now()->format('D, d M Y') }}</p>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <span class="hidden items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600 md:inline-flex">
                        <x-icon name="clock" class="h-4 w-4" />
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
                    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        Please review the highlighted fields.
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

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
        class="pointer-events-none fixed bottom-5 right-5 z-[100] flex w-80 flex-col gap-2"
    >
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-transition
                class="pointer-events-auto rounded-xl border-l-4 bg-white px-4 py-3 shadow-xl ring-1 ring-slate-200"
                :class="toast.type === 'error' ? 'border-rose-500' : (toast.type === 'info' ? 'border-sky-500' : 'border-emerald-500')"
            >
                <div class="flex items-start gap-2">
                    <p class="flex-1 text-sm font-medium text-slate-700" x-text="toast.message"></p>
                    <button class="text-slate-400 hover:text-slate-600" x-on:click="toasts = toasts.filter((t) => t.id !== toast.id)">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>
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
