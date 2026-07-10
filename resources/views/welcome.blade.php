<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gacha Event</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-950 via-purple-900 to-slate-900 flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl shadow-2xl p-8">
        <div class="text-center mb-6">
            <div class="text-5xl mb-2">🎰</div>
            <h1 class="text-2xl font-bold text-white">Gacha Event</h1>
            <p class="text-indigo-200 text-sm mt-1">Coba keberuntunganmu dengan koin!</p>
        </div>

        <div class="flex mb-6 bg-white/10 rounded-lg p-1">
            <button id="tab-login" class="flex-1 py-2 rounded-md text-sm font-semibold text-white bg-indigo-600">Masuk</button>
            <button id="tab-register" class="flex-1 py-2 rounded-md text-sm font-semibold text-indigo-200">Daftar</button>
        </div>

        <p id="alert-box" class="hidden text-sm rounded-lg p-3 mb-4"></p>

        <form id="form-login" class="space-y-4">
            @csrf
            <div>
                <label class="text-xs text-indigo-200">Email</label>
                <input required type="email" name="email" class="w-full mt-1 rounded-lg bg-white/90 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-400" placeholder="email@example.com">
            </div>
            <div>
                <label class="text-xs text-indigo-200">Password</label>
                <input required type="password" name="password" class="w-full mt-1 rounded-lg bg-white/90 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-400" placeholder="••••••••">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm transition">Masuk</button>
            <p class="text-xs text-center text-indigo-300">Demo: user@gacha.test / password &middot; admin@gacha.test / password</p>
        </form>

        <form id="form-register" class="space-y-4 hidden">
            @csrf
            <div>
                <label class="text-xs text-indigo-200">Nama</label>
                <input required type="text" name="name" class="w-full mt-1 rounded-lg bg-white/90 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-400" placeholder="Nama Anda">
            </div>
            <div>
                <label class="text-xs text-indigo-200">Email</label>
                <input required type="email" name="email" class="w-full mt-1 rounded-lg bg-white/90 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-400" placeholder="email@example.com">
            </div>
            <div>
                <label class="text-xs text-indigo-200">Password</label>
                <input required type="password" name="password" minlength="8" class="w-full mt-1 rounded-lg bg-white/90 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-400" placeholder="Min. 8 karakter">
            </div>
            <div>
                <label class="text-xs text-indigo-200">Konfirmasi Password</label>
                <input required type="password" name="password_confirmation" class="w-full mt-1 rounded-lg bg-white/90 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-400" placeholder="Ulangi password">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm transition">Daftar &amp; Dapatkan 500 Koin</button>
        </form>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
    <script>const csrfToken = "{{ csrf_token() }}";</script>
    <script>GachaApp.initAuthPage();</script>
</body>
</html>
