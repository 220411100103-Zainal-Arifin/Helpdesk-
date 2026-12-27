@props(['value'])
@php
    [$label, $color] = match ($value) {
        'new' => ['Baru', 'bg-sky-100 text-sky-800'],
        'in_progress' => ['Diproses', 'bg-indigo-100 text-indigo-800'],
        'waiting' => ['Menunggu', 'bg-amber-100 text-amber-800'],
        'resolved' => ['Selesai', 'bg-emerald-100 text-emerald-800'],
        'closed' => ['Ditutup', 'bg-slate-200 text-slate-700'],
        'cancelled' => ['Dibatalkan', 'bg-slate-100 text-slate-500'],
        'high' => ['Prioritas tinggi', 'bg-red-100 text-red-800'],
        'medium' => ['Prioritas sedang', 'bg-orange-100 text-orange-800'],
        default => ['Prioritas rendah', 'bg-green-100 text-green-800'],
    };
@endphp
<span class="inline-block rounded-full px-2.5 py-1 text-xs font-bold {{ $color }}">{{ $label }}</span>
