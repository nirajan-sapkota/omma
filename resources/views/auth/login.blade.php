@php
    $company = app(\App\Services\SettingsService::class)->company();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in &middot; {{ $company->name }}</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🧪</text></svg>">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @keyframes login-rise {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: none; }
        }

        .login-rise {
            animation: login-rise 0.65s cubic-bezier(0.22, 0.61, 0.36, 1) both;
        }

        .login-grid {
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.045) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.045) 1px, transparent 1px);
            background-size: 54px 54px;
            mask-image: radial-gradient(ellipse 80% 70% at 30% 40%, #000 40%, transparent 100%);
        }

        @media (prefers-reduced-motion: reduce) {
            .login-rise { animation: none; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-950 antialiased">
    <div class="flex min-h-screen">
        {{-- Brand story --}}
        <aside class="relative hidden overflow-hidden bg-ink-900 lg:flex lg:w-1/2 lg:flex-col">
            <div class="absolute inset-0 login-grid" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-brand-600/30 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-32 right-0 h-96 w-96 rounded-full bg-sky-700/25 blur-3xl" aria-hidden="true"></div>

            <div class="relative flex flex-1 flex-col justify-between gap-12 p-12 xl:p-16">
                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-800 shadow-lg shadow-brand-900/50 ring-1 ring-white/15">
                        <x-icon name="beaker" class="h-6 w-6 text-white" />
                    </div>
                    <div>
                        <p class="text-lg font-bold leading-tight text-white">{{ $company->name }}</p>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-brand-200/80">Laboratory POS</p>
                    </div>
                </div>

                <div class="max-w-lg">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-100 backdrop-blur">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand-200"></span>
                        Billing, simplified
                    </span>

                    <h1 class="mt-6 text-[2.75rem] font-black leading-[1.08] tracking-tight text-white xl:text-5xl">
                        Every bill,<br>
                        <span class="bg-gradient-to-r from-brand-200 to-sky-300 bg-clip-text text-transparent">printed in seconds.</span>
                    </h1>

                    <p class="mt-5 max-w-md text-sm leading-relaxed text-slate-300">
                        Enter the patient, tick the tests and print. Prices, totals, audit reports and thermal receipts are handled for you.
                    </p>

                    <ul class="mt-9 space-y-4">
                        <li class="flex items-start gap-3.5">
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-brand-200">
                                <x-icon name="receipt" class="h-4.5 w-4.5" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-white">Thermal receipts &amp; reprints</p>
                                <p class="mt-0.5 text-xs leading-relaxed text-slate-400">ESC/POS printing straight from the counter, with browser fallback.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3.5">
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-brand-200">
                                <x-icon name="check" class="h-4.5 w-4.5" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-white">Performed &amp; verified tracking</p>
                                <p class="mt-0.5 text-xs leading-relaxed text-slate-400">Two clear ticks per test so nothing slips through the lab.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3.5">
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-brand-200">
                                <x-icon name="shield" class="h-4.5 w-4.5" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-white">Audit trail emailed on logout</p>
                                <p class="mt-0.5 text-xs leading-relaxed text-slate-400">Every session is logged and exported to an Excel workbook for the administrator.</p>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-[11px] font-medium text-slate-500">
                    <span>Offline-first</span>
                    <span class="h-1 w-1 rounded-full bg-slate-600"></span>
                    <span>SQLite storage</span>
                    <span class="h-1 w-1 rounded-full bg-slate-600"></span>
                    <span>ESC/POS thermal printing</span>
                </div>
            </div>
        </aside>

        {{-- Sign in form --}}
        <main class="flex w-full flex-col bg-slate-50 lg:w-1/2">
            <div class="flex items-center gap-3 px-6 pb-2 pt-6 lg:hidden">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-800 shadow-lg shadow-brand-900/20 ring-1 ring-brand-700/20">
                    <x-icon name="beaker" class="h-5.5 w-5.5 text-white" />
                </div>
                <div>
                    <p class="font-bold leading-tight text-slate-900">{{ $company->name }}</p>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-slate-500">Laboratory POS</p>
                </div>
            </div>

            <div class="flex flex-1 items-center justify-center px-5 py-10 sm:px-8">
                <div class="w-full max-w-md">
                    <div class="login-rise rounded-3xl border border-slate-200/80 bg-white p-7 shadow-xl shadow-slate-200/60 sm:p-9">
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-brand-700">Welcome back</p>
                        <h2 class="mt-2 text-2xl font-black tracking-tight text-slate-900">Sign in to continue</h2>
                        <p class="mt-1.5 text-sm text-slate-500">Use your operator or administrator account.</p>

                        @if (session('status'))
                            <div role="status" aria-live="polite" class="mt-6 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                                <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                                <x-icon name="warning" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                                <span>{{ $errors->first() }}</span>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-5">
                            @csrf

                            <div>
                                <label for="login" class="label">Username or email</label>
                                <div class="group relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-slate-400 transition group-focus-within:text-brand-600">
                                        <x-icon name="user" class="h-4.5 w-4.5" />
                                    </span>
                                    <input
                                        id="login"
                                        name="login"
                                        type="text"
                                        class="input pl-11"
                                        value="{{ old('login') }}"
                                        required
                                        autofocus
                                        autocomplete="username"
                                        placeholder="e.g. admin or admin@labpos.local"
                                        aria-describedby="login-hint"
                                    >
                                </div>
                                <p id="login-hint" class="mt-1.5 text-xs text-slate-400">Both your username and email address work.</p>
                            </div>

                            <div>
                                <label for="password" class="label">Password</label>
                                <div class="group relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-slate-400 transition group-focus-within:text-brand-600">
                                        <x-icon name="shield" class="h-4.5 w-4.5" />
                                    </span>
                                    <input
                                        id="password"
                                        name="password"
                                        type="password"
                                        class="input pl-11 pr-12"
                                        required
                                        autocomplete="current-password"
                                        placeholder="Enter your password"
                                    >
                                    <button
                                        type="button"
                                        data-password-toggle="password"
                                        class="absolute inset-y-1 right-1 flex w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600/40"
                                        aria-label="Show password"
                                        aria-pressed="false"
                                    >
                                        <svg data-eye-open class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <svg data-eye-closed class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600 select-none">
                                <input type="checkbox" name="remember" value="1" class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-brand-700 focus:ring-2 focus:ring-brand-600/30">
                                Keep me signed in on this computer
                            </label>

                            <button type="submit" class="btn-primary group w-full gap-2 py-3 text-base shadow-lg shadow-brand-900/15">
                                Sign in
                                <x-icon name="chevron-right" class="h-4.5 w-4.5 transition-transform group-hover:translate-x-0.5" />
                            </button>
                        </form>

                        <div class="mt-7 flex items-start gap-2.5 rounded-xl bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-500 ring-1 ring-slate-200/70">
                            <x-icon name="clipboard" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                            <span>On logout, an Excel audit workbook is generated and emailed to the administrator automatically.</span>
                        </div>
                    </div>

                    <p class="mt-6 text-center text-xs text-slate-400">
                        &copy; {{ now()->year }} {{ $company->name }} &middot; Laboratory POS
                    </p>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function (toggle) {
            var input = document.getElementById(toggle.getAttribute('data-password-toggle'));
            if (!input) {
                return;
            }

            var openIcon = toggle.querySelector('[data-eye-open]');
            var closedIcon = toggle.querySelector('[data-eye-closed]');

            toggle.addEventListener('click', function () {
                var revealed = input.getAttribute('type') === 'text';
                input.setAttribute('type', revealed ? 'password' : 'text');
                toggle.setAttribute('aria-pressed', revealed ? 'false' : 'true');
                toggle.setAttribute('aria-label', revealed ? 'Show password' : 'Hide password');
                openIcon.classList.toggle('hidden', !revealed);
                closedIcon.classList.toggle('hidden', revealed);
                input.focus();
            });
        });
    </script>
</body>
</html>
