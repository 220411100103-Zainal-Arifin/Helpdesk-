<x-layout>
    <h1 class="title mb-4">Dashboard</h1>
    <a href="{{ route('reports.index') }}" class="btn mb-4">Laporan</a>
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach (\App\Enums\TicketStatus::cases() as $status)
            <a href="{{ route('tickets.index', ['status' => $status->value]) }}" style="--i: {{ $loop->index }}" class="card rise block border-t-4 !border-t-indigo-500 transition active:scale-95">
                <p class="text-sm text-slate-500">{{ $status->label() }}</p>
                <p data-count="{{ $counts[$status->value] ?? 0 }}" class="text-3xl font-bold text-indigo-900">{{ $counts[$status->value] ?? 0 }}</p>
            </a>
        @endforeach
        <div class="card border-t-4 !border-t-red-500">
            <p class="text-sm text-slate-500">Terlambat</p>
            <p class="text-3xl font-bold text-red-600">{{ $overdue }}</p>
        </div>
        <div class="card">
            <p class="text-sm text-slate-500">Rata-rata penyelesaian</p>
            <p class="text-3xl font-bold text-indigo-900">{{ $average === null ? '-' : round($average).' mnt' }}</p>
        </div>
    </div>

    <div class="card mt-4">
        <h2 class="mb-3 font-bold">Tiket per kategori</h2>
        @php $max = max(1, $categories->max('tickets_count')); @endphp
        @foreach ($categories as $category)
            <div class="mb-3">
                <div class="flex justify-between text-sm"><span>{{ $category->name }}</span><b>{{ $category->tickets_count }}</b></div>
                <div class="h-3 rounded-full bg-slate-100">
                    <div class="grow-bar h-3 rounded-full bg-gradient-to-r from-indigo-600 to-cyan-400" style="width: {{ $category->tickets_count / $max * 100 }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
</x-layout>
