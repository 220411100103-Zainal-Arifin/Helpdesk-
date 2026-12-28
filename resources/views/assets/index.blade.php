<x-layout>
    <h1 class="title mb-4">Aset</h1>

    <form method="POST" action="{{ route('assets.store') }}" class="card mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @csrf
        @include('assets.fields', ['asset' => null])
        <button class="btn">Tambah aset</button>
    </form>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($assets as $asset)
            <a href="{{ route('assets.show', $asset) }}" style="--i: {{ $loop->index }}" class="card rise block transition active:scale-95">
                <p class="text-xs font-bold text-indigo-600">{{ $asset->type }}</p>
                <p class="font-bold">{{ $asset->name }}</p>
                <p class="text-sm text-slate-500">{{ $asset->location }} · {{ $asset->tickets_count }} tiket</p>
                @if ($asset->ip_address)
                    <p class="flex items-center gap-2 text-sm"><span class="h-2.5 w-2.5 rounded-full {{ $asset->is_online === null ? 'bg-slate-300' : ($asset->is_online ? 'bg-emerald-500' : 'animate-pulse bg-red-500') }}"></span>{{ $asset->is_online === null ? 'Belum dicek' : ($asset->is_online ? 'Online' : 'Offline') }} · {{ $asset->ip_address }}</p>
                @endif
            </a>
        @empty
            <p class="card text-slate-500">Belum ada aset.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $assets->links() }}</div>
</x-layout>
