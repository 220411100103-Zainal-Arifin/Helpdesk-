<x-layout>
    <h1 class="title mb-4">Kategori</h1>

    <form method="POST" action="{{ route('categories.store') }}" class="card mb-4 flex gap-2">
        @csrf
        <input name="name" placeholder="Nama kategori" required maxlength="50" class="input">
        <button class="btn">Tambah</button>
    </form>

    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($categories as $category)
            <div class="card flex items-center justify-between gap-2">
                <div>
                    <p class="font-bold">{{ $category->name }}</p>
                    <p class="text-sm text-slate-500">{{ $category->tickets_count }} tiket</p>
                </div>
                @if ($category->tickets_count === 0)
                    <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-light">Hapus</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</x-layout>
