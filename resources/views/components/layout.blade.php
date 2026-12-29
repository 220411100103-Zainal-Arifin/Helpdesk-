<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Helpdesk IT</title>
    <link rel="icon" href="{{ asset('images/favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen pb-24 md:pb-0">
    @php
        $items = [
            ['tickets.index', 'Tiket', ['tickets.index', 'tickets.show'], 'ticket'],
            ['tickets.create', 'Buat', ['tickets.create'], 'plus'],
        ];
        if (auth()->user()->isStaff()) {
            $items[] = ['assets.index', 'Aset', ['assets.*'], 'box'];
        }
        if (auth()->user()->isAdmin()) {
            $items[] = ['dashboard', 'Dashboard', ['dashboard'], 'chart'];
            $items[] = ['users.index', 'Pengguna', ['users.*'], 'users'];
            $items[] = ['categories.index', 'Kategori', ['categories.*'], 'tag'];
        }
        $icons = [
            'box' => '<path d="m12 3 9 5v8l-9 5-9-5V8ZM3 8l9 5 9-5M12 13v8"/>',
            'ticket' => '<path d="M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4Z"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
            'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M18 14a7 7 0 0 1 4 7"/>',
            'tag' => '<path d="M3 12V4h8l10 10-8 8Z"/><circle cx="7.5" cy="8.5" r="1"/>',
        ];
    @endphp

    <header class="print:hidden sticky top-0 z-20 bg-gradient-to-r from-slate-950 via-indigo-950 to-slate-900 text-white shadow-lg">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3">
            <a href="{{ route('tickets.index') }}" class="flex shrink-0 items-center gap-2 font-bold transition active:scale-95">
                <span class="rounded-xl bg-white p-1.5"><img src="{{ asset('images/logo.png') }}" alt="" class="h-6 w-auto"></span>
                Helpdesk IT
            </a>

            <nav class="ml-4 hidden gap-1 md:flex">
                @foreach ($items as [$route, $label, $active])
                    <a href="{{ route($route) }}" class="navlink {{ request()->routeIs(...$active) ? 'navlink-on' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex min-w-0 items-center gap-2">
                @if (auth()->user()->isStaff())
                    @php
                        $unread = auth()->user()->unreadNotifications()->count();
                    @endphp
                    <a href="{{ route('notifications.index') }}" data-poll="{{ route('notifications.unread') }}" data-user="{{ auth()->id() }}" aria-label="Notifikasi" class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 transition active:scale-75">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M10 21h4"/></svg>
                        <span data-badge class="absolute -right-1 -top-1 rounded-full bg-red-500 px-1.5 text-[10px] font-bold {{ $unread ? '' : 'hidden' }}">{{ $unread }}</span>
                    </a>
                    <div data-panel class="pop fixed z-50 hidden w-[calc(100vw-1.5rem)] rounded-2xl bg-white text-slate-800 shadow-2xl ring-1 ring-slate-200 sm:w-96"></div>
                @endif
                <a href="{{ route('password.edit') }}" title="Ganti password" aria-label="Ganti password" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-cyan-400 to-indigo-500 font-bold transition active:scale-75">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</a>
                <span class="hidden min-w-0 text-xs leading-tight sm:block">
                    <b class="block truncate">{{ auth()->user()->name }}</b>
                    <span class="text-cyan-300">{{ ucfirst(auth()->user()->role->value) }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button aria-label="Keluar" title="Keluar" class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full bg-white/10 transition active:scale-75">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3M15 3h5v18h-5"/></svg>
                    </button>
                </form>
            </div>
        </div>
        <div class="h-0.5 bg-gradient-to-r from-cyan-400 via-indigo-500 to-fuchsia-500"></div>
    </header>

    <main class="mx-auto max-w-6xl p-4 md:p-6">
        @if (session('success'))
            <p class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-800">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                @foreach ($errors->all() as $error) <p>{{ $error }}</p> @endforeach
            </div>
        @endif
        {{ $slot }}
    </main>

    <nav class="print:hidden fixed inset-x-0 bottom-0 z-20 flex gap-1 border-t border-slate-200 bg-white/95 p-2 pb-[max(.5rem,env(safe-area-inset-bottom))] backdrop-blur md:hidden">
        @foreach ($items as [$route, $label, $active, $icon])
            <a href="{{ route($route) }}" class="tab {{ request()->routeIs(...$active) ? 'tab-on' : '' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$icon] !!}</svg>
                {{ $label }}
            </a>
        @endforeach
    </nav>
</body>
</html>
