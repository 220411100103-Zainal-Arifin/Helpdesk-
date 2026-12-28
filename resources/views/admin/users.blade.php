<x-layout>
    <h1 class="title mb-4">Pengguna</h1>

    <form method="POST" action="{{ route('users.store') }}" class="card mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @csrf
        <input name="name" value="{{ old('name') }}" placeholder="Nama" required class="input">
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required class="input">
        <input type="password" name="password" placeholder="Password (8+, huruf & angka)" required class="input">
        <select name="role" class="input">
            @foreach (\App\Enums\Role::cases() as $role)
                <option value="{{ $role->value }}">{{ ucfirst($role->value) }}</option>
            @endforeach
        </select>
        <button class="btn">Tambah</button>
    </form>

    <div class="space-y-2">
        @foreach ($users as $user)
            <div class="card flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="font-bold">{{ $user->name }}
                        @unless ($user->is_active) <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700">Nonaktif</span> @endunless
                    </p>
                    <p class="break-words text-sm text-slate-500">{{ $user->email }}</p>
                </div>
                @if ($user->is(auth()->user()))
                    <span class="text-sm text-slate-500">Akun Anda</span>
                @else
                    <form method="POST" action="{{ route('users.update', $user) }}" class="flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="role" class="input">
                            @foreach (\App\Enums\Role::cases() as $role)
                                <option value="{{ $role->value }}" @selected($user->role === $role)>{{ ucfirst($role->value) }}</option>
                            @endforeach
                        </select>
                        <button class="btn">Simpan</button>
                    </form>
                    <form method="POST" action="{{ route('users.toggle', $user) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-light w-full">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layout>
