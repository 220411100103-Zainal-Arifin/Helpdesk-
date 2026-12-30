<x-layout>
    <div class="mb-4 flex items-center justify-between gap-3">
        <h1 class="title">
            {{ request()->boolean('arsip') ? 'Arsip Tiket' : match (auth()->user()->role->value) { 'admin' => 'Semua Tiket', 'technician' => 'Antrean Saya', default => 'Tiket Saya' } }}
        </h1>
        <div class="flex shrink-0 gap-2">
            <a href="{{ route('tickets.index', request()->boolean('arsip') ? [] : ['arsip' => 1]) }}" class="btn btn-light">
                {{ request()->boolean('arsip') ? '← Tiket aktif' : 'Lihat arsip' }}
            </a>
            <a href="{{ route('tickets.create') }}" class="btn hidden md:inline-flex">+ Buat tiket</a>
        </div>
    </div>

    <div class="mb-4 space-y-3">
        <form method="GET" class="relative">
            <input type="hidden" name="arsip" value="{{ request('arsip') }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="hidden" name="priority" value="{{ request('priority') }}">
            <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" value="{{ request('q') }}" data-search placeholder="Cari judul atau lokasi..." class="input !rounded-full !py-3 !pl-12 shadow-sm">
        </form>

        <div data-live="counts"  class="grid grid-cols-4 gap-2 sm:flex sm:flex-wrap">
            <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}" class="chip {{ request('status') ? 'chip-off' : 'chip-on' }}">Semua <span class="opacity-60">{{ $counts->sum() }}</span></a>
            @foreach (\App\Enums\TicketStatus::cases() as $status)
                <a href="{{ request()->fullUrlWithQuery(['status' => $status->value, 'page' => null]) }}" class="chip {{ request('status') === $status->value ? 'chip-on' : 'chip-off' }}">{{ $status->label() }} <span class="opacity-60">{{ $counts[$status->value] ?? 0 }}</span></a>
            @endforeach
        </div>

        <div class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap sm:items-center">
            @foreach (['high' => ['Tinggi', 'bg-red-500'], 'medium' => ['Sedang', 'bg-orange-400'], 'low' => ['Rendah', 'bg-green-500']] as $value => [$label, $dot])
                <a href="{{ request()->fullUrlWithQuery(['priority' => request('priority') === $value ? null : $value, 'page' => null]) }}" class="chip !flex-row gap-1.5 {{ request('priority') === $value ? 'chip-on' : 'chip-off' }}"><span class="h-2 w-2 rounded-full {{ $dot }}"></span>{{ $label }}</a>
            @endforeach
            @if (request()->hasAny(['q', 'status', 'priority']))
                <a href="{{ route('tickets.index') }}" class="col-span-3 px-2 text-center text-sm text-indigo-700 underline">Reset</a>
            @endif
        </div>
    </div>

    <div data-live="list" class="grid gap-3 md:grid-cols-2">
        @forelse ($tickets as $ticket)
            <a href="{{ route('tickets.show', $ticket) }}" style="--i: {{ $loop->index }}" class="card rise relative block overflow-hidden !pl-6 transition active:scale-[.97]">
                <span class="absolute inset-y-0 left-0 w-1.5 {{ ['high' => 'bg-red-500', 'medium' => 'bg-orange-400'][$ticket->priority] ?? 'bg-emerald-500' }}"></span>
                <div class="flex flex-wrap gap-2">
                    <x-badge :value="$ticket->status->value" />
                    <x-badge :value="$ticket->priority" />
                    @if ($ticket->isOverdue()) <span class="rounded-full bg-red-600 px-2.5 py-1 text-xs font-bold text-white">Terlambat</span> @endif
                </div>
                <h2 class="mt-2 break-words font-bold">#{{ $ticket->id }} {{ $ticket->title }}</h2>
                <p class="text-sm text-slate-500">{{ $ticket->category->name }} · {{ $ticket->location }} · {{ $ticket->reporter->name }}</p>
                <p class="text-xs text-slate-400">{{ $ticket->created_at->format('d/m/Y H:i') }}</p>
            </a>
        @empty
            <p class="card text-center text-slate-500 md:col-span-2">Tidak ada tiket.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $tickets->links() }}</div>
</x-layout>
