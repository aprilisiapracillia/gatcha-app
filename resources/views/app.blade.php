<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gacha Event - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">

    <nav class="sticky top-0 z-20 bg-slate-900/90 backdrop-blur border-b border-slate-800">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-2xl">🎰</span>
                <span class="font-bold">Gacha Event</span>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-1.5 bg-amber-500/10 text-amber-400 border border-amber-500/30 rounded-full px-3 py-1 text-sm font-semibold">
                    <span>🪙</span> <span id="nav-coins">--</span>
                </div>
                <span id="nav-name" class="hidden sm:inline text-sm text-slate-400"></span>
                <button id="btn-logout" class="text-sm text-slate-400 hover:text-red-400 transition">Keluar</button>
            </div>
        </div>
        <div class="max-w-5xl mx-auto px-4 flex gap-1 overflow-x-auto">
            <button data-tab="gacha" class="tab-btn px-4 py-2 text-sm font-medium border-b-2 border-indigo-500 text-white">Gacha</button>
            <button data-tab="profile" class="tab-btn px-4 py-2 text-sm font-medium border-b-2 border-transparent text-slate-400">Profil &amp; Riwayat</button>
            <button data-tab="admin-events" data-admin-only class="tab-btn hidden px-4 py-2 text-sm font-medium border-b-2 border-transparent text-slate-400">Kelola Event</button>
            <button data-tab="admin-history" data-admin-only class="tab-btn hidden px-4 py-2 text-sm font-medium border-b-2 border-transparent text-slate-400">Riwayat Semua User</button>
        </div>
    </nav>

    <main class="max-w-5xl mx-auto px-4 py-6">

        <!-- GACHA TAB -->
        <section id="tab-gacha" class="tab-panel space-y-6"></section>

        <!-- PROFILE TAB -->
        <section id="tab-profile" class="tab-panel hidden space-y-6"></section>

        <!-- ADMIN: EVENTS TAB -->
        <section id="tab-admin-events" class="tab-panel hidden space-y-6"></section>

        <!-- ADMIN: HISTORY TAB -->
        <section id="tab-admin-history" class="tab-panel hidden space-y-6"></section>

    </main>

    <!-- Gacha result modal -->
    <div id="result-modal" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-700 rounded-2xl max-w-sm w-full p-6 text-center gacha-pop">
            <div id="result-emoji" class="text-6xl mb-3">🎁</div>
            <p class="text-xs uppercase tracking-wide text-slate-400" id="result-rarity">Rarity</p>
            <h3 class="text-xl font-bold mt-1" id="result-name">Item Name</h3>
            <p class="text-sm text-slate-400 mt-2" id="result-balance">Sisa koin: --</p>
            <button id="result-close" class="mt-5 w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 font-semibold text-sm">Tutup</button>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
    <script>const csrfToken = "{{ csrf_token() }}";</script>
    <script>GachaApp.initDashboard();</script>
</body>
</html>
