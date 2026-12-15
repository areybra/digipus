<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Perpustakaan Digital')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
          media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    </noscript>

    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        /* Tailwind preflight resets buttons to the arrow cursor. */
        a[href], button:not(:disabled), summary, select,
        label[for], input[type="checkbox"], input[type="radio"] {
            cursor: pointer;
        }

        button:disabled, [aria-disabled="true"] {
            cursor: not-allowed;
        }

        a:focus-visible, button:focus-visible, summary:focus-visible {
            outline: 2px solid rgb(5 150 105);
            outline-offset: 2px;
        }

        .th-scroll {
            scrollbar-width: thin;
            scrollbar-color: rgb(203 213 225) transparent;
        }

        .th-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
        .th-scroll::-webkit-scrollbar-thumb {
            background-color: rgb(203 213 225);
            border-radius: 9999px;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.001ms !important;
                transition-duration: 0.001ms !important;
            }
        }
    </style>
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased">
<a href="#main-content"
   class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-lg focus:bg-emerald-700 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
    Lewati ke konten utama
</a>

@auth
    @php
        $user = auth()->user();
        $groups = \App\Support\Navigation::for($user);
        $activeGroup = \App\Support\Navigation::activeGroup($user);
        $initials = \App\Support\Navigation::initials($user);
    @endphp

    <div id="sidebar-backdrop" data-sidebar-close
         class="fixed inset-0 z-40 hidden bg-slate-900/40 lg:hidden"></div>

    <aside id="sidebar"
           class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-out lg:translate-x-0">
        <div class="flex h-16 items-center justify-between gap-3 border-b border-slate-100 px-4">
            <a href="{{ url('/') }}" class="flex min-h-11 min-w-0 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-base font-bold text-white shadow-sm shadow-emerald-900/20">
                    P
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold tracking-tight text-slate-900">Perpustakaan Digital</span>
                    <span class="block truncate text-xs text-slate-500">Sekolah</span>
                </span>
            </a>

            <button type="button" data-sidebar-close
                    class="grid h-11 w-11 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 lg:hidden"
                    aria-label="Tutup menu navigasi">
                <x-icon name="close" class="h-5 w-5" />
            </button>
        </div>

        <nav aria-label="Navigasi utama" class="th-scroll flex-1 overflow-y-auto px-3 py-5">
            @foreach ($groups as $group)
                <div class="{{ $loop->first ? '' : 'mt-6' }}">
                    <p class="px-3 pb-2 text-xs font-semibold text-slate-500">{{ $group['label'] }}</p>
                    <ul class="space-y-1">
                        @foreach ($group['items'] as $item)
                            @php($isActive = request()->is($item['path'].'*'))
                            <li>
                                <a href="{{ url($item['path']) }}"
                                   @if ($isActive) aria-current="page" @endif
                                   class="group flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 {{ $isActive
                                       ? 'bg-emerald-50 font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-100'
                                       : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                    <x-icon :name="$item['icon']"
                                            class="h-5 w-5 shrink-0 {{ $isActive ? 'text-emerald-600' : 'text-slate-400 group-hover:text-slate-600' }}" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-slate-100 p-3">
            <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-inset ring-slate-200/70">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-emerald-100 text-sm font-semibold text-emerald-800">
                        {{ $initials }}
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold text-slate-900">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ $user->role->label() }}</span>
                    </span>
                </div>

                <form method="POST" action="{{ url('/logout') }}" class="mt-3">
                    @csrf
                    <button type="submit"
                            class="flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                        <x-icon name="logout" class="h-4 w-4 text-slate-500" />
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-h-screen flex-col lg:pl-72">
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/85 backdrop-blur">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                <button type="button" data-sidebar-open
                        class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 lg:hidden"
                        aria-controls="sidebar" aria-expanded="false">
                    <x-icon name="menu" class="h-5 w-5 text-slate-500" />
                    Menu
                </button>

                <div class="min-w-0">
                    <p class="truncate text-xs font-medium text-slate-500">{{ $user->role->label() }}</p>
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $activeGroup ?? 'Perpustakaan' }}</p>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <p class="hidden text-xs font-medium text-slate-500 md:block">
                        {{ now()->locale('id')->translatedFormat('l, j F Y') }}
                    </p>
                    <div class="flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-emerald-100 text-xs font-semibold text-emerald-800">
                            {{ $initials }}
                        </span>
                        <span class="hidden max-w-[10rem] truncate text-sm font-medium text-slate-700 sm:block">{{ $user->name }}</span>
                    </div>
                </div>
            </div>
        </header>

        <main id="main-content" class="mx-auto w-full max-w-[88rem] flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            @if (session('status'))
                <div role="status" class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                    <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                    <p>{{ session('status') }}</p>
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                    <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
                    <p>{{ session('error') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                    <p class="flex items-center gap-2 font-semibold">
                        <x-icon name="alert" class="h-5 w-5 shrink-0 text-rose-600" />
                        Periksa kembali isian Anda
                    </p>
                    <ul class="mt-2 list-inside list-disc space-y-1 pl-7">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="mx-auto w-full max-w-[88rem] px-4 pb-8 sm:px-6 lg:px-8">
            <p class="border-t border-slate-200 pt-5 text-xs text-slate-500">
                Sistem Informasi &amp; Perpustakaan Digital Sekolah
            </p>
        </footer>
    </div>

    <script>
        (function () {
            var sidebar = document.getElementById('sidebar');
            var backdrop = document.getElementById('sidebar-backdrop');
            var openButton = document.querySelector('[data-sidebar-open]');
            var closeButtons = document.querySelectorAll('[data-sidebar-close]');

            if (!sidebar || !backdrop || !openButton) {
                return;
            }

            var lastFocused = null;

            function isOpen() {
                return !backdrop.classList.contains('hidden');
            }

            function focusableItems() {
                return Array.prototype.filter.call(
                    sidebar.querySelectorAll('a[href], button:not([disabled])'),
                    function (element) { return element.offsetParent !== null; }
                );
            }

            function openSidebar() {
                if (window.matchMedia('(min-width: 1024px)').matches) {
                    return;
                }

                lastFocused = (document.activeElement && document.activeElement !== document.body)
                    ? document.activeElement
                    : openButton;
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                openButton.setAttribute('aria-expanded', 'true');

                var closeTarget = sidebar.querySelector('[data-sidebar-close]');
                if (closeTarget) {
                    closeTarget.focus();
                }
            }

            function closeSidebar() {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                openButton.setAttribute('aria-expanded', 'false');

                if (lastFocused && typeof lastFocused.focus === 'function') {
                    lastFocused.focus();
                }
            }

            openButton.addEventListener('click', openSidebar);
            closeButtons.forEach(function (button) {
                button.addEventListener('click', closeSidebar);
            });

            document.addEventListener('keydown', function (event) {
                if (!isOpen()) {
                    return;
                }

                if (event.key === 'Escape') {
                    closeSidebar();
                    return;
                }

                if (event.key !== 'Tab') {
                    return;
                }

                var items = focusableItems();
                if (!items.length) {
                    return;
                }

                var first = items[0];
                var last = items[items.length - 1];

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            });

            window.addEventListener('resize', function () {
                if (isOpen() && window.matchMedia('(min-width: 1024px)').matches) {
                    closeSidebar();
                }
            });
        })();
    </script>

    <script>
        (function () {
            var modalSelector = 'dialog[data-modal]';

            function openModal(target) {
                var dialog = target instanceof Element
                    ? target
                    : document.getElementById(String(target).replace(/^#/, ''));

                if (!dialog || typeof dialog.showModal !== 'function' || dialog.open) {
                    return;
                }

                dialog.showModal();
                document.documentElement.classList.add('overflow-hidden');
            }

            function closeModal(dialog) {
                if (dialog && dialog.open) {
                    dialog.close();
                }
            }

            document.addEventListener('click', function (event) {
                var opener = event.target.closest('[data-modal-open]');
                if (opener) {
                    event.preventDefault();
                    openModal(opener.getAttribute('data-modal-open'));
                    return;
                }

                var closer = event.target.closest('[data-modal-close]');
                if (closer) {
                    event.preventDefault();
                    closeModal(closer.closest(modalSelector));
                }
            });

            document.querySelectorAll(modalSelector).forEach(function (dialog) {
                // A click that lands on the dialog element itself is a backdrop click,
                // because the inner panel covers the rest of the box.
                dialog.addEventListener('click', function (event) {
                    if (event.target === dialog) {
                        closeModal(dialog);
                    }
                });

                dialog.addEventListener('close', function () {
                    if (!document.querySelector(modalSelector + '[open]')) {
                        document.documentElement.classList.remove('overflow-hidden');
                    }
                });

                if (dialog.hasAttribute('data-modal-auto-open')) {
                    openModal(dialog);
                }
            });

            window.openModal = openModal;
        })();
    </script>
@else
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex h-16 w-full max-w-[88rem] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/login') }}" class="flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-base font-bold text-white shadow-sm shadow-emerald-900/20">P</span>
                <span>
                    <span class="block text-sm font-semibold tracking-tight text-slate-900">Perpustakaan Digital</span>
                    <span class="block text-xs text-slate-500">Sekolah</span>
                </span>
            </a>
            <a href="{{ url('/login') }}"
               class="inline-flex min-h-11 items-center justify-center rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                Masuk
            </a>
        </div>
    </header>

    <main id="main-content" class="mx-auto w-full max-w-[88rem] flex-1 px-4 py-8 sm:px-6 lg:px-8">
        @yield('content')
    </main>
@endauth
</body>
</html>
