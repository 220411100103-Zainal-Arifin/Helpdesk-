<x-layout>
    <h1 class="title mb-4">Buat Tiket</h1>
    <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" data-loading class="card mx-auto max-w-3xl space-y-4">
        @csrf
        <label class="block"><span class="label">Aset (opsional)</span>
            <select name="asset_id" class="input">
                <option value="">Tidak terkait aset</option>
                @foreach ($assets as $asset)
                    <option value="{{ $asset->id }}" @selected(old('asset_id', $selected?->id) == $asset->id)>{{ $asset->name }} · {{ $asset->location }}</option>
                @endforeach
            </select>
        </label>
        <label class="block"><span class="label">Judul</span>
            <input name="title" value="{{ old('title') }}" required maxlength="150" class="input">
        </label>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block"><span class="label">Kategori</span>
                <select name="category_id" data-classify="{{ route('tickets.classify') }}" class="input">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <span data-suggestion class="mt-1 block text-xs font-bold text-indigo-600"></span>
            </label>
            <label class="block"><span class="label">Lokasi</span>
                <input name="location" value="{{ old('location', $selected?->location) }}" required maxlength="100" class="input">
            </label>
            <label class="block"><span class="label">Dampak</span>
                <select name="impact" class="input">
                    @foreach ([1 => 'Satu orang', 2 => 'Satu divisi', 3 => 'Seluruh operasional'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('impact') == $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block"><span class="label">Urgensi</span>
                <select name="urgency" class="input">
                    @foreach ([1 => 'Bisa menunggu', 2 => 'Mengganggu pekerjaan', 3 => 'Pekerjaan berhenti'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('urgency') == $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <label class="block"><span class="label">Deskripsi masalah</span>
            <textarea name="description" rows="5" required maxlength="2000" class="input">{{ old('description') }}</textarea>
        </label>

        <div>
            <span class="label">Foto (maks 5, masing-masing 2 MB)</span>
            <label data-drop class="block cursor-pointer rounded-xl border-2 border-dashed border-slate-300 p-6 text-center text-sm text-slate-500 focus-within:border-blue-600">
                Seret foto ke sini atau klik untuk memilih
                <input type="file" name="attachments[]" accept="image/*" multiple data-files class="sr-only">
            </label>
            <p data-info class="mt-1 text-sm text-red-600"></p>
            <div data-preview class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5"></div>
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('tickets.index') }}" class="btn btn-light">Batal</a>
            <button type="submit" class="btn">Kirim tiket</button>
        </div>
    </form>
</x-layout>
