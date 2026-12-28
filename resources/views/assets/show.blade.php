<x-layout>
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card text-center">
            {{-- label yang dicetak dan ditempel pada perangkat --}}
            <canvas data-qr="{{ route('tickets.create', ['asset' => $asset->code]) }}" class="mx-auto"></canvas>
            <p class="mt-2 text-lg font-bold">{{ $asset->name }}</p>
            <p class="text-sm text-slate-500">{{ $asset->location }}</p>
            <p class="text-sm">Pindai untuk lapor kerusakan</p>
            <div class="mt-2 flex justify-center print:hidden">
                @if ($asset->ip_address)
                    <p class="flex items-center gap-2 text-sm"><span class="h-2.5 w-2.5 rounded-full {{ $asset->is_online === null ? 'bg-slate-300' : ($asset->is_online ? 'bg-emerald-500' : 'animate-pulse bg-red-500') }}"></span>{{ $asset->is_online === null ? 'Belum dicek' : ($asset->is_online ? 'Online' : 'Offline') }} · {{ $asset->ip_address }}</p>
                @endif
            </div>
            <button type="button" data-print class="btn mt-3 print:hidden">Cetak label</button>
        </div>

        <div class="space-y-4 lg:col-span-2 print:hidden">
            <form method="POST" action="{{ route('assets.update', $asset) }}" class="card grid gap-3 sm:grid-cols-2">
                @csrf
                @method('PUT')
                @include('assets.fields')
                <button class="btn">Simpan</button>
            </form>

            @if ($asset->ip_address)
                @php
                    $report = $asset->uptimeReport();
                @endphp
                <div class="card">
                    <h2 class="font-bold">Uptime</h2>
                    <p class="text-3xl font-bold text-indigo-900">{{ $report['uptime'] }}%</p>
                    <p class="mb-3 text-xs text-slate-500">Sejak {{ $report['since']->format('d/m/Y H:i') }}</p>
                    <div class="mb-3 h-3 overflow-hidden rounded-full bg-red-400">
                        <div class="grow-bar h-3 bg-emerald-500" style="width: {{ $report['uptime'] }}%"></div>
                    </div>
                    @forelse ($report['outages']->take(10) as $outage)
                        <p class="border-b border-slate-100 py-1 text-sm">
                            Mati {{ $outage->started_at->format('d/m H:i') }} - {{ $outage->ended_at?->format('d/m H:i') ?? 'sekarang' }}
                            <span class="text-slate-500">({{ $outage->started_at->diffForHumans($outage->ended_at ?? now(), true) }})</span>
                        </p>
                    @empty
                        <p class="text-sm text-slate-500">Belum pernah mati.</p>
                    @endforelse
                </div>
            @endif

            <div class="card">
                <h2 class="mb-3 font-bold">Riwayat kerusakan</h2>
                @forelse ($tickets as $ticket)
                    <a href="{{ route('tickets.show', $ticket) }}" class="flex items-center justify-between gap-2 border-b border-slate-100 py-2 last:border-0">
                        <span class="min-w-0 break-words">#{{ $ticket->id }} {{ $ticket->title }}</span>
                        <x-badge :value="$ticket->status->value" />
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Belum ada tiket.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layout>
