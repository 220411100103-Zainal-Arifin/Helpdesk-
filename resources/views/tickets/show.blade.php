<x-layout>
    <a href="{{ route('tickets.index') }}" class="btn btn-light mb-3">← Kembali</a>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="card">
                <div class="flex flex-wrap gap-2">
                    <x-badge :value="$ticket->status->value" />
                    <x-badge :value="$ticket->priority" />
                    @if ($ticket->isOverdue()) <span class="rounded-full bg-red-600 px-2.5 py-1 text-xs font-bold text-white">Terlambat</span> @endif
                </div>
                <h1 class="mt-3 break-words text-2xl font-bold">#{{ $ticket->id }} {{ $ticket->title }}</h1>
                <p class="mt-3 whitespace-pre-line break-words">{{ $ticket->description }}</p>

                @if ($ticket->attachments->isNotEmpty())
                    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach ($ticket->attachments as $attachment)
                            <a href="{{ route('tickets.attachments.show', [$ticket, $attachment]) }}" target="_blank" class="active:scale-95">
                                <img src="{{ route('tickets.attachments.show', [$ticket, $attachment]) }}" alt="{{ $attachment->original_name }}" class="h-32 w-full rounded-lg border border-slate-200 object-cover">
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($ticket->status->next())
                <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="card space-y-3">
                    @csrf
                    @method('PATCH')
                    <textarea name="note" placeholder="Catatan (wajib untuk Menunggu dan Selesai)" class="input">{{ old('note') }}</textarea>
                    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                        @foreach ($ticket->status->next() as $to)
                            @can('changeStatus', [$ticket, $to])
                                <button name="status" value="{{ $to->value }}" class="btn {{ $to->value === 'cancelled' ? 'btn-light' : '' }}">{{ $to->label() }}</button>
                            @endcan
                        @endforeach
                    </div>
                </form>
            @endif
            <div class="card">
                <h2 class="mb-3 font-bold">Komentar</h2>
                <div class="space-y-3">
                    @forelse ($ticket->comments as $comment)
                        <div class="rounded-xl p-3 {{ $comment->user_id === auth()->id() ? 'ml-6 bg-indigo-50' : 'mr-6 bg-slate-100' }}">
                            <p class="text-xs font-bold text-slate-500">{{ $comment->user->name }} · {{ $comment->created_at->format('d/m H:i') }}</p>
                            <p class="whitespace-pre-line break-words">{{ $comment->body }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada komentar.</p>
                    @endforelse
                </div>
                @can('comment', $ticket)
                    <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" data-loading class="mt-3 flex flex-col gap-2 sm:flex-row">
                        @csrf
                        <textarea name="body" rows="2" required maxlength="1000" placeholder="Tulis komentar" class="input"></textarea>
                        <button type="submit" class="btn">Kirim</button>
                    </form>
                @endcan
            </div>
        </div>

        <aside class="space-y-4">
            <dl class="card space-y-3 text-sm">
                @foreach ([
                    'Kategori' => $ticket->category->name,
                    'Lokasi' => $ticket->location,
                    'Aset' => $ticket->asset?->name ?? '-',
                    'Pelapor' => $ticket->reporter->name,
                    'Teknisi' => $ticket->technician?->name ?? '-',
                    'Tenggat' => $ticket->due_at?->format('d/m/Y H:i') ?? '-',
                ] as $term => $value)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $term }}</dt><dd class="text-right font-bold">{{ $value }}</dd></div>
                @endforeach
            </dl>

            @can('assign', $ticket)
                <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="card space-y-3">
                    @csrf
                    @method('PATCH')
                    <label class="block"><span class="label">Tugaskan teknisi</span>
                        <select name="technician_id" class="input">
                            @foreach ($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected($ticket->technician_id === $technician->id)>{{ $technician->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn w-full">Tugaskan</button>
                </form>
            @endcan

            @can('archive', $ticket)
                <form method="POST" action="{{ route('tickets.archive', $ticket) }}" class="card">
                    @csrf @method('PATCH')
                    <button class="btn btn-light w-full">Arsipkan</button>
                </form>
            @endcan

            @can('restore', $ticket)
                <div class="card space-y-2">
                    <form method="POST" action="{{ route('tickets.restore', $ticket) }}">
                        @csrf @method('PATCH')
                        <button class="btn btn-light w-full">Pulihkan</button>
                    </form>
                    <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" data-confirm="Hapus permanen tiket ini? Tindakan ini tidak bisa dibatalkan.">
                        @csrf @method('DELETE')
                        <button class="btn w-full !bg-none !bg-red-600">Hapus permanen</button>
                    </form>
                </div>
            @endcan

            <div class="card">
                <h2 class="mb-3 font-bold">Riwayat</h2>
                <ol class="space-y-4 border-l-2 border-blue-200 pl-4">
                    @forelse ($ticket->logs as $log)
                        <li class="text-sm">
                            <p class="font-bold">{{ \App\Enums\TicketStatus::from($log->to_status)->label() }}</p>
                            <p class="text-slate-500">{{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->format('d/m H:i') }}</p>
                            @if ($log->note) <p class="break-words">{{ $log->note }}</p> @endif
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada riwayat.</li>
                    @endforelse
                </ol>
            </div>
        </aside>
    </div>
</x-layout>
