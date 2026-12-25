<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PoE 倉庫計價器')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased">
    <header class="border-b border-white/10 bg-black/30">
        <div class="mx-auto max-w-7xl px-4 py-3 flex items-center justify-between">
            <a href="{{ route('home') }}" class="text-lg font-semibold tracking-wide text-amber-300">
                PoE 倉庫計價器
            </a>
            <span class="text-xs text-white/40">價格資料來源 poe.ninja</span>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded border border-emerald-600/40 bg-emerald-600/10 px-4 py-2 text-sm text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded border border-rose-600/40 bg-rose-600/10 px-4 py-2 text-sm text-rose-300">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
