<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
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

        a[href], button:not(:disabled), select,
        label[for], input[type="checkbox"], input[type="radio"] {
            cursor: pointer;
        }

        button:disabled, [aria-disabled="true"] {
            cursor: not-allowed;
        }

        a:focus-visible, button:focus-visible {
            outline: 2px solid rgb(5 150 105);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.001ms !important;
                transition-duration: 0.001ms !important;
            }
        }
    </style>
</head>
<body class="flex min-h-full flex-col justify-center bg-gradient-to-b from-emerald-50/70 via-slate-50 to-slate-100 px-4 py-10 text-slate-800 antialiased">
    <main class="mx-auto w-full max-w-md">
        @if (session('status'))
            <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>

    <p class="mt-8 text-center text-xs text-slate-500">Sistem Informasi &amp; Perpustakaan Digital Sekolah</p>
</body>
</html>
