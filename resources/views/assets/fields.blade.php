<input name="name" value="{{ old('name', $asset?->name) }}" placeholder="Nama, mis. PC Kasir 1" required class="input">
<select name="type" class="input">
    @foreach (['PC', 'Printer', 'Access Point', 'Switch', 'CCTV', 'Lainnya'] as $type)
        <option @selected(old('type', $asset?->type) === $type)>{{ $type }}</option>
    @endforeach
</select>
<input name="location" value="{{ old('location', $asset?->location) }}" placeholder="Lokasi" required class="input">
<input name="ip_address" value="{{ old('ip_address', $asset?->ip_address) }}" placeholder="Alamat IP (opsional, untuk monitoring)" class="input">
