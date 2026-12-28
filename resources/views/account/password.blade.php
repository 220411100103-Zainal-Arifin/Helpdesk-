<x-layout>
    <h1 class="title mb-4">Ganti Password</h1>
    <form method="POST" action="{{ route('password.update') }}" data-loading class="card mx-auto max-w-md space-y-4">
        @csrf
        @method('PUT')
        <label class="block"><span class="label">Password saat ini</span>
            <input type="password" name="current_password" required autocomplete="current-password" class="input">
        </label>
        <label class="block"><span class="label">Password baru (8+, huruf dan angka)</span>
            <input type="password" name="password" required autocomplete="new-password" class="input">
        </label>
        <label class="block"><span class="label">Ulangi password baru</span>
            <input type="password" name="password_confirmation" required autocomplete="new-password" class="input">
        </label>
        <button type="submit" class="btn w-full">Simpan</button>
    </form>
</x-layout>
