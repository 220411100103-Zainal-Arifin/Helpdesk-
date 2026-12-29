<div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
    <b>Notifikasi</b>
    <form method="POST" action="{{ route('notifications.read') }}" data-read-all>
        @csrf
        <button class="cursor-pointer text-xs font-bold text-indigo-600 active:scale-90">Tandai semua dibaca</button>
    </form>
</div>
<div class="max-h-[60vh] overflow-y-auto">
    @forelse ($notifications as $notification)
        <a href="{{ route('notifications.open', $notification->id) }}" class="block border-b border-slate-100 px-4 py-3 transition active:scale-[.98] {{ $notification->read_at ? 'opacity-60' : 'bg-indigo-50' }}">
            <p class="break-words text-sm font-bold">{{ $notification->data['message'] }}</p>
            <p class="text-xs text-slate-500">{{ $notification->created_at->diffForHumans() }}</p>
        </a>
    @empty
        <p class="p-4 text-sm text-slate-500">Belum ada notifikasi.</p>
    @endforelse
</div>