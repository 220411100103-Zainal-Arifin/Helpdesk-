<x-layout>
    <h1 class="title mb-4">Laporan Tiket</h1>

    <form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-3 print:hidden">
        <label><span class="label">Dari</span>
            <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="input">
        </label>
        <label><span class="label">Sampai</span>
            <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="input">
        </label>
        <button class="btn self-end">Tampilkan</button>
    </form>

    <div class="mb-4 flex flex-wrap gap-2 print:hidden">
        <a href="{{ route('reports.csv', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="btn">Unduh CSV</a>
        <button type="button" data-print class="btn btn-light">Cetak / PDF</button>
    </div>

    <div class="card overflow-x-auto">
        <p class="mb-3 text-sm">Periode {{ $from->format('d/m/Y') }} - {{ $to->format('d/m/Y') }} · <b>{{ $tickets->count() }} tiket</b></p>
        <table class="w-full text-left text-sm">
            <thead class="border-b-2 border-slate-200">
                <tr>
                    @foreach (['No', 'Tanggal', 'Judul', 'Kategori', 'Teknisi', 'Status'] as $head)
                        <th class="p-2">{{ $head }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    <tr class="border-b border-slate-100">
                        <td class="p-2">{{ $ticket->id }}</td>
                        <td class="p-2">{{ $ticket->created_at->format('d/m/Y') }}</td>
                        <td class="p-2">{{ $ticket->title }}</td>
                        <td class="p-2">{{ $ticket->category->name }}</td>
                        <td class="p-2">{{ $ticket->technician?->name ?? '-' }}</td>
                        <td class="p-2">{{ $ticket->status->label() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-2 text-slate-500">Tidak ada tiket.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layout>