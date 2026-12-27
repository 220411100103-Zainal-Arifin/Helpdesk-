<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Helpdesk IT</title>
    <link rel="icon" href="{{ asset('images/favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen lg:grid-cols-2">
    <section class="relative hidden flex-col justify-center overflow-hidden bg-gradient-to-br from-slate-950 via-indigo-950 to-indigo-700 p-16 text-white lg:flex">
        <div class="drift absolute -left-20 top-10 h-72 w-72 rounded-full bg-cyan-400/30 blur-3xl"></div>
        <div class="drift absolute -right-16 bottom-0 h-80 w-80 rounded-full bg-fuchsia-500/30 blur-3xl" style="animation-delay: -4s"></div>
        <div class="rise relative">
            <h2 class="text-4xl font-bold leading-tight">Laporkan kendala IT,<br><span class="bg-gradient-to-r from-cyan-300 to-fuchsia-300 bg-clip-text text-transparent">pantau sampai selesai.</span></h2>
            <p class="mt-4 text-indigo-100">Tiket, tenggat SLA, dan riwayat penanganan dalam satu tempat.</p>
        </div>
    </section>

    <section class="flex items-center justify-center p-4 sm:p-8">
        <div class="card rise w-full max-w-md border-t-4 !border-t-indigo-500">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Helpdesk IT" class="float mx-auto h-20 w-auto">
            <h1 class="mt-3 text-center text-2xl font-bold text-indigo-950">Helpdesk IT</h1>
            <p class="mb-6 text-center text-sm text-slate-500">Masuk untuk melanjutkan</p>

            @error('email') <p class="mb-3 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror

            <form method="POST" action="{{ url('/login') }}" data-loading class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="input">
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" required class="input !pr-12">
                        <button type="button" data-toggle-password aria-label="Tampilkan password" class="absolute inset-y-0 right-0 cursor-pointer px-3 text-slate-500 transition active:scale-75">
                            <svg data-eye class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg data-eye-off class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.9M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6M3 3l18 18M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn w-full">Masuk</button>
            </form>

            @env(['local', 'demo'])
                <p class="mb-2 mt-6 text-center text-xs text-slate-500">Coba akun demo</p>
                <div class="grid grid-cols-3 gap-2 text-sm">
                    @foreach (['reporter', 'technician', 'admin'] as $role)
                        <button type="button" data-demo="{{ $role }}@demo.test" class="btn btn-light !px-1">{{ ucfirst($role) }}</button>
                    @endforeach
                </div>
            @endenv
        </div>
    </section>
</body>
</html>
