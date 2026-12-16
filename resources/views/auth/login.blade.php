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
    @if ($company->favicon_path)
        <link rel="icon" href="{{ route('company.favicon') }}?v={{ md5($company->favicon_path) }}">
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
    <style>
        @keyframes login-rise {
            from { opacity: 0; transform: translateY(10px) scale(0.98); }
            to { opacity: 1; transform: none; }
        }

        .login-rise {
            animation: login-rise 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @media (prefers-reduced-motion: reduce) {
            .login-rise { animation: none; }
        }
    </style>
</head>
<body class="mac-wallpaper min-h-screen antialiased">
    {{-- macOS menu bar --}}
    <div class="mac-menubar fixed inset-x-0 top-0 z-20 flex h-8 items-center gap-2 border-b border-black/[0.06] px-4 text-[12.5px] text-[#1d1d1f] dark:border-white/10 dark:text-[#f5f5f7]">
        <span class="font-semibold tracking-tight">{{ $company->name }}</span>
        <span class="hidden text-[#6e6e73] dark:text-[#a1a1a6] sm:inline">Laboratory POS</span>
        <span class="ml-auto flex items-center gap-3 text-[#3a3a3c] dark:text-[#d6d6db]">
            <x-theme-toggle class="theme-toggle-sm" />
            <x-icon name="wifi" class="h-4 w-4" />
            <span id="login-clock" class="font-medium tabular-nums"></span>
        </span>
    </div>

    <main class="flex min-h-screen flex-col items-center justify-center px-4 pb-10 pt-16">
        <div class="login-rise w-full max-w-[420px]">
            {{-- Sign-in window --}}
            <div class="mac-window overflow-hidden">
                <div class="relative flex h-11 items-center border-b border-black/[0.07] bg-white/40 px-4 dark:border-white/10 dark:bg-white/[0.05]">
                    <span class="traffic-lights" aria-hidden="true">
                        <span class="traffic-light bg-[#ff5f57]"></span>
                        <span class="traffic-light bg-[#febc2e]"></span>
                        <span class="traffic-light bg-[#28c840]"></span>
                    </span>
                    <span class="pointer-events-none absolute inset-x-0 text-center text-[13px] font-semibold text-[#3a3a3c] dark:text-[#d6d6db]">Sign In</span>
                </div>

                <div class="p-7 sm:p-8" style="padding-top: 1.75rem;">
                    <div class="flex flex-col items-center text-center">
                        <div class="flex h-16 w-16 items-center justify-center rounded-[16px] bg-gradient-to-b from-[#4aa3ff] to-[#0071e3] text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.45),0_8px_20px_rgb(0_90_180/0.35)]">
                            <x-icon name="beaker" class="h-8 w-8" />
                        </div>
                        <h1 class="mt-4 text-[19px] font-semibold leading-tight tracking-tight text-[#1d1d1f] dark:text-[#f5f5f7]">{{ $company->name }}</h1>
                        <p class="mt-1 text-[13px] text-[#6e6e73] dark:text-[#a1a1a6]">Welcome back. Sign in to continue.</p>
                    </div>

                    @if (session('status'))
                        <div role="status" aria-live="polite" class="mt-6 flex items-start gap-2.5 rounded-[10px] border border-[#30d158]/40 bg-[#dcf7e3]/80 px-4 py-3 text-[13px] font-medium text-[#146c2e] dark:border-[#30d158]/35 dark:bg-[#30d158]/[0.14] dark:text-[#7ee2a3]">
                            <x-icon name="check" class="mt-px h-4 w-4 shrink-0" />
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-[10px] border border-[#ff3b30]/35 bg-[#ffe4e1]/80 px-4 py-3 text-[13px] font-medium text-[#b91c1c] dark:border-[#ff453a]/35 dark:bg-[#ff453a]/[0.14] dark:text-[#ffb3ad]">
                            <x-icon name="warning" class="mt-px h-4 w-4 shrink-0" />
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                        @csrf

                        <div>
                            <label for="login" class="label">Username or email</label>
                            <div class="group relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-[#86868b] transition group-focus-within:text-[#0071e3]">
                                    <x-icon name="user" class="h-[18px] w-[18px]" />
                                </span>
                                <input
                                    id="login"
                                    name="login"
                                    type="text"
                                    class="input pl-10"
                                    value="{{ old('login') }}"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="e.g. admin or admin@labpos.local"
                                    aria-describedby="login-hint"
                                >
                            </div>
                            <p id="login-hint" class="mt-1.5 text-[11.5px] text-[#86868b]">Both your username and email address work.</p>
                        </div>

                        <div>
                            <label for="password" class="label">Password</label>
                            <div class="group relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-[#86868b] transition group-focus-within:text-[#0071e3]">
                                    <x-icon name="shield" class="h-[18px] w-[18px]" />
                                </span>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    class="input pl-10 pr-11"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                >
                                <button
                                    type="button"
                                    data-password-toggle="password"
                                    class="absolute inset-y-1 right-1 flex w-9 items-center justify-center rounded-lg text-[#86868b] transition hover:bg-black/[0.05] hover:text-[#0071e3] dark:hover:bg-white/10 dark:hover:text-[#409cff]"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >
                                    <svg data-eye-open class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573 3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg data-eye-closed class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <label class="flex cursor-pointer select-none items-center gap-2.5 text-[13px] text-[#3a3a3c] dark:text-[#d6d6db]">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 cursor-pointer rounded accent-[#0071e3]">
                            Keep me signed in on this computer
                        </label>

                        <button type="submit" class="btn-primary group w-full py-2.5 text-[14px]">
                            Sign in
                            <x-icon name="chevron-right" class="h-[18px] w-[18px] transition-transform group-hover:translate-x-0.5" />
                        </button>
                    </form>

                    <div class="mt-6 flex items-start gap-2.5 rounded-[10px] bg-[rgb(120_120_128/0.10)] px-3.5 py-2.5 text-[12px] leading-relaxed text-[#6e6e73] dark:text-[#a1a1a6]">
                        <x-icon name="clipboard" class="mt-px h-4 w-4 shrink-0 text-[#86868b]" />
                        <span>On logout, an Excel audit workbook is generated and emailed to the administrator automatically.</span>
                    </div>
                </div>
            </div>

            {{-- Widget-style feature pills --}}
            <div class="mt-5 hidden flex-wrap justify-center gap-2 sm:flex">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/50 bg-white/45 px-3.5 py-2 text-[12px] font-medium text-[#3a3a3c] shadow-[0_2px_8px_rgb(31_38_71/0.08)] backdrop-blur-xl dark:border-white/10 dark:bg-white/[0.08] dark:text-[#e8e8ed] dark:shadow-[0_2px_8px_rgb(0_0_0/0.25)]">
                    <x-icon name="receipt" class="h-4 w-4 text-[#0071e3]" /> Thermal receipts &amp; reprints
                </span>
                <span class="inline-flex items-center gap-2 rounded-full border border-white/50 bg-white/45 px-3.5 py-2 text-[12px] font-medium text-[#3a3a3c] shadow-[0_2px_8px_rgb(31_38_71/0.08)] backdrop-blur-xl dark:border-white/10 dark:bg-white/[0.08] dark:text-[#e8e8ed] dark:shadow-[0_2px_8px_rgb(0_0_0/0.25)]">
                    <x-icon name="check" class="h-4 w-4 text-[#28a745]" /> Performed tracking
                </span>
                <span class="inline-flex items-center gap-2 rounded-full border border-white/50 bg-white/45 px-3.5 py-2 text-[12px] font-medium text-[#3a3a3c] shadow-[0_2px_8px_rgb(31_38_71/0.08)] backdrop-blur-xl dark:border-white/10 dark:bg-white/[0.08] dark:text-[#e8e8ed] dark:shadow-[0_2px_8px_rgb(0_0_0/0.25)]">
                    <x-icon name="shield" class="h-4 w-4 text-[#bf5af2]" /> Audit trail on logout
                </span>
            </div>

            <p class="mt-5 text-center text-[11.5px] text-[#86868b]">
                &copy; {{ now()->year }} {{ $company->name }} &middot; Laboratory POS
            </p>
        </div>
    </main>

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

        var clock = document.getElementById('login-clock');
        if (clock) {
            var tickClock = function () {
                clock.textContent = new Date().toLocaleDateString([], { weekday: 'short', month: 'short', day: 'numeric' })
                    + '  ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            };
            tickClock();
            setInterval(tickClock, 30000);
        }
    </script>
</body>
</html>
