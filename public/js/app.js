const GachaApp = (() => {
    const API = '/api';
    const TOKEN_KEY = 'gacha_token';

    const getToken = () => localStorage.getItem(TOKEN_KEY);
    const setToken = (t) => localStorage.setItem(TOKEN_KEY, t);
    const clearToken = () => localStorage.removeItem(TOKEN_KEY);

    async function apiFetch(path, options = {}) {
        const headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
            ...(options.headers || {}),
        };

        const token = getToken();
        if (token) headers['Authorization'] = `Bearer ${token}`;

        const res = await fetch(`${API}${path}`, { ...options, headers });

        if (res.status === 401) {
            clearToken();
            window.location.href = '/';
            return Promise.reject(new Error('Unauthorized'));
        }

        const data = await res.json().catch(() => ({}));

        if (!res.ok) {
            const message = data.message
                || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Terjadi kesalahan.');
            const error = new Error(message);
            error.status = res.status;
            throw error;
        }

        return data;
    }

    function showAlert(text, type = 'error') {
        const box = document.getElementById('alert-box');
        if (!box) return;
        box.textContent = text;
        box.className = `text-sm rounded-lg p-3 mb-4 ${
            type === 'error'
                ? 'bg-red-500/20 text-red-300 border border-red-500/30'
                : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
        }`;
        box.classList.remove('hidden');
    }

    function fmtDate(iso) {
        try {
            return new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
        } catch {
            return iso;
        }
    }

    function rarityEmoji(rarity) {
        const map = { legendary: '⭐', rare: '💎', common: '📦' };
        return map[(rarity || '').toLowerCase()] || '🎁';
    }

    // ---------------------------------------------------------------
    // AUTH PAGE (welcome.blade.php)
    // ---------------------------------------------------------------
    function initAuthPage() {
        if (getToken()) {
            window.location.href = '/app';
            return;
        }

        const tabLogin = document.getElementById('tab-login');
        const tabRegister = document.getElementById('tab-register');
        const formLogin = document.getElementById('form-login');
        const formRegister = document.getElementById('form-register');

        tabLogin.addEventListener('click', () => {
            tabLogin.classList.add('bg-indigo-600', 'text-white');
            tabLogin.classList.remove('text-indigo-200');
            tabRegister.classList.remove('bg-indigo-600', 'text-white');
            tabRegister.classList.add('text-indigo-200');
            formLogin.classList.remove('hidden');
            formRegister.classList.add('hidden');
        });

        tabRegister.addEventListener('click', () => {
            tabRegister.classList.add('bg-indigo-600', 'text-white');
            tabRegister.classList.remove('text-indigo-200');
            tabLogin.classList.remove('bg-indigo-600', 'text-white');
            tabLogin.classList.add('text-indigo-200');
            formRegister.classList.remove('hidden');
            formLogin.classList.add('hidden');
        });

        formLogin.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(formLogin);
            try {
                const data = await apiFetch('/login', {
                    method: 'POST',
                    body: JSON.stringify(Object.fromEntries(fd)),
                });
                setToken(data.token);
                window.location.href = '/app';
            } catch (err) {
                showAlert(err.message);
            }
        });

        formRegister.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(formRegister);
            try {
                const data = await apiFetch('/register', {
                    method: 'POST',
                    body: JSON.stringify(Object.fromEntries(fd)),
                });
                setToken(data.token);
                window.location.href = '/app';
            } catch (err) {
                showAlert(err.message);
            }
        });
    }

    // ---------------------------------------------------------------
    // DASHBOARD (app.blade.php)
    // ---------------------------------------------------------------
    let currentUser = null;

    function initDashboard() {
        if (!getToken()) {
            window.location.href = '/';
            return;
        }

        document.getElementById('btn-logout').addEventListener('click', async () => {
            try { await apiFetch('/logout', { method: 'POST' }); } catch {}
            clearToken();
            window.location.href = '/';
        });

        document.querySelectorAll('.tab-btn').forEach((btn) => {
            btn.addEventListener('click', () => switchTab(btn.dataset.tab));
        });

        document.getElementById('result-close').addEventListener('click', () => {
            document.getElementById('result-modal').classList.add('hidden');
        });

        bootstrap();
    }

    async function bootstrap() {
        try {
            const { user } = await apiFetch('/me');
            currentUser = user;
            document.getElementById('nav-name').textContent = user.name;
            document.getElementById('nav-coins').textContent = user.coins;

            if (user.role === 'admin') {
                document.querySelectorAll('[data-admin-only]').forEach((el) => el.classList.remove('hidden'));
            }

            switchTab('gacha');
        } catch (err) {
            console.error(err);
        }
    }

    function switchTab(tab) {
        document.querySelectorAll('.tab-btn').forEach((btn) => {
            const active = btn.dataset.tab === tab;
            btn.classList.toggle('border-indigo-500', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('border-transparent', !active);
            btn.classList.toggle('text-slate-400', !active);
        });

        document.querySelectorAll('.tab-panel').forEach((panel) => {
            panel.classList.toggle('hidden', panel.id !== `tab-${tab}`);
        });

        if (tab === 'gacha') renderGachaTab();
        if (tab === 'profile') renderProfileTab();
        if (tab === 'admin-events') renderAdminEventsTab();
        if (tab === 'admin-history') renderAdminHistoryTab(1);
    }

    async function refreshCoins() {
        const { user } = await apiFetch('/me');
        currentUser = user;
        document.getElementById('nav-coins').textContent = user.coins;
    }

    // ---- GACHA TAB ----
    async function renderGachaTab() {
        const el = document.getElementById('tab-gacha');
        el.innerHTML = '<p class="text-slate-400 text-sm">Memuat event...</p>';

        try {
            const { data: events } = await apiFetch('/gacha');

            if (events.length === 0) {
                el.innerHTML = '<p class="text-slate-400 text-sm">Belum ada event gacha yang aktif saat ini.</p>';
                return;
            }

            el.innerHTML = events.map((ev) => `
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
                    <div class="flex items-start justify-between gap-4 flex-wrap">
                        <div>
                            <h2 class="text-lg font-bold">${ev.name}</h2>
                            <p class="text-sm text-slate-400 mt-1">${ev.description ?? ''}</p>
                        </div>
                        <button data-pull="${ev.id}" class="shrink-0 px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 font-semibold text-sm">
                            🎲 Tarik Gacha (${ev.cost_per_pull} koin)
                        </button>
                    </div>
                    <table class="w-full mt-4 text-sm">
                        <thead class="text-slate-500 text-xs uppercase">
                            <tr><th class="text-left py-1">Item</th><th class="text-left py-1">Rarity</th><th class="text-right py-1">Drop Rate</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            ${ev.items.map((it) => `
                                <tr>
                                    <td class="py-1.5">${rarityEmoji(it.rarity)} ${it.name}</td>
                                    <td class="py-1.5 capitalize text-slate-400">${it.rarity}</td>
                                    <td class="py-1.5 text-right font-mono">${Number(it.drop_rate)}%</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `).join('');

            el.querySelectorAll('[data-pull]').forEach((btn) => {
                btn.addEventListener('click', () => pullGacha(btn.dataset.pull, btn));
            });
        } catch (err) {
            el.innerHTML = `<p class="text-red-400 text-sm">${err.message}</p>`;
        }
    }

    async function doPull(eventId) {
        return apiFetch(`/gacha/${eventId}/pull`, {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrfToken },
        });
    }

    async function pullGacha(eventId, btn) {
        btn.disabled = true;
        btn.classList.add('opacity-60');

        try {
            let response;
            try {
                response = await doPull(eventId);
            } catch (err) {
                throw err;
            }

            const { result } = response;

            document.getElementById('result-emoji').textContent = rarityEmoji(result.item.rarity);
            document.getElementById('result-rarity').textContent = result.item.rarity.toUpperCase();
            document.getElementById('result-name').textContent = result.item.name;
            document.getElementById('result-balance').textContent = `Sisa koin: ${result.coins_balance_after}`;
            document.getElementById('result-modal').classList.remove('hidden');

            document.getElementById('nav-coins').textContent = result.coins_balance_after;
        } catch (err) {
            alert(err.message);
        } finally {
            btn.disabled = false;
            btn.classList.remove('opacity-60');
        }
    }

    // ---- PROFILE TAB ----
    async function renderProfileTab(page = 1) {
        const el = document.getElementById('tab-profile');
        el.innerHTML = '<p class="text-slate-400 text-sm">Memuat profil...</p>';

        try {
            const [{ user }, history] = await Promise.all([
                apiFetch('/user/profile'),
                apiFetch(`/user/history?page=${page}`),
            ]);

            el.innerHTML = `
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 flex items-center gap-4">
                    <div class="text-4xl">👤</div>
                    <div>
                        <p class="font-bold">${user.name}</p>
                        <p class="text-sm text-slate-400">${user.email}</p>
                        <p class="text-amber-400 font-semibold mt-1">🪙 ${user.coins} koin</p>
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
                    <h3 class="font-bold mb-3">Riwayat Gacha Saya</h3>
                    ${renderHistoryTable(history.data)}
                    <div id="profile-pagination" class="mt-3"></div>
                </div>
            `;

            renderPagination('profile-pagination', history, (p) => renderProfileTab(p));
        } catch (err) {
            el.innerHTML = `<p class="text-red-400 text-sm">${err.message}</p>`;
        }
    }

    function renderHistoryTable(rows, showUser = false) {
        if (!rows || rows.length === 0) {
            return '<p class="text-slate-500 text-sm">Belum ada riwayat.</p>';
        }

        return `
            <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-slate-500 text-xs uppercase">
                    <tr>
                        ${showUser ? '<th class="text-left py-1 pr-3">User</th>' : ''}
                        <th class="text-left py-1 pr-3">Event</th>
                        <th class="text-left py-1 pr-3">Item</th>
                        <th class="text-right py-1 pr-3">Biaya</th>
                        <th class="text-right py-1 pr-3">Sisa Koin</th>
                        <th class="text-right py-1">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    ${rows.map((r) => `
                        <tr>
                            ${showUser ? `<td class="py-1.5 pr-3">${r.user?.name ?? '-'}</td>` : ''}
                            <td class="py-1.5 pr-3">${r.event?.name ?? '-'}</td>
                            <td class="py-1.5 pr-3">${rarityEmoji(r.item?.rarity)} ${r.item?.name ?? '-'}</td>
                            <td class="py-1.5 pr-3 text-right font-mono">-${r.coins_spent}</td>
                            <td class="py-1.5 pr-3 text-right font-mono">${r.coins_balance_after}</td>
                            <td class="py-1.5 text-right text-slate-400">${fmtDate(r.created_at)}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
            </div>
        `;
    }

    function renderPagination(containerId, page, onPage) {
        const container = document.getElementById(containerId);
        if (!container) return;

        if (!page.last_page || page.last_page <= 1) {
            container.innerHTML = '';
            return;
        }

        const buttons = [];
        for (let i = 1; i <= page.last_page; i++) {
            buttons.push(`<button data-page="${i}" class="page-btn px-3 py-1 rounded-lg text-xs ${i === page.current_page ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400'}">${i}</button>`);
        }

        container.innerHTML = `<div class="flex gap-1.5 flex-wrap">${buttons.join('')}</div>`;
        container.querySelectorAll('.page-btn').forEach((btn) => {
            btn.addEventListener('click', () => onPage(Number(btn.dataset.page)));
        });
    }

    // ---- ADMIN: EVENTS TAB ----
    async function renderAdminEventsTab() {
        const el = document.getElementById('tab-admin-events');
        el.innerHTML = '<p class="text-slate-400 text-sm">Memuat event...</p>';

        try {
            const { data: events } = await apiFetch('/admin/events');

            el.innerHTML = `
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
                    <h3 class="font-bold mb-3">Buat Event Baru</h3>
                    <form id="form-new-event" class="grid sm:grid-cols-2 gap-3">
                        <input required name="name" placeholder="Nama Event" class="rounded-lg bg-slate-800 border border-slate-700 px-3 py-2 text-sm">
                        <input required type="number" name="cost_per_pull" placeholder="Biaya per tarik (koin)" value="10" class="rounded-lg bg-slate-800 border border-slate-700 px-3 py-2 text-sm">
                        <textarea name="description" placeholder="Deskripsi (opsional)" class="sm:col-span-2 rounded-lg bg-slate-800 border border-slate-700 px-3 py-2 text-sm"></textarea>
                        <button class="sm:col-span-2 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 font-semibold text-sm">+ Buat Event</button>
                    </form>
                </div>

                <div id="events-list" class="space-y-4"></div>
            `;

            document.getElementById('form-new-event').addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = Object.fromEntries(new FormData(e.target));
                try {
                    await apiFetch('/admin/events', { method: 'POST', body: JSON.stringify(fd) });
                    renderAdminEventsTab();
                } catch (err) {
                    alert(err.message);
                }
            });

            renderEventsList(events);
        } catch (err) {
            el.innerHTML = `<p class="text-red-400 text-sm">${err.message}</p>`;
        }
    }

    function renderEventsList(events) {
        const list = document.getElementById('events-list');

        list.innerHTML = events.map((ev) => {
            const total = Number(ev.total_drop_rate);
            const ready = Math.abs(total - 100) < 0.01;

            return `
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5" data-event-card="${ev.id}">
                <div class="flex items-start justify-between gap-3 flex-wrap">
                    <div>
                        <h4 class="font-bold">${ev.name} ${ev.is_active ? '<span class=\"ml-1 text-xs px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400\">AKTIF</span>' : '<span class="ml-1 text-xs px-2 py-0.5 rounded-full bg-slate-700 text-slate-400">NONAKTIF</span>'}</h4>
                        <p class="text-xs text-slate-400 mt-0.5">Biaya: ${ev.cost_per_pull} koin &middot; Total drop rate: <span class="${ready ? 'text-emerald-400' : 'text-amber-400'}">${total}%</span></p>
                    </div>
                    <div class="flex gap-2">
                        <button data-toggle="${ev.id}" data-next="${!ev.is_active}" ${!ev.is_active && !ready ? 'disabled title="Total drop rate harus 100%"' : ''}
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold ${ev.is_active ? 'bg-red-500/20 text-red-400' : 'bg-emerald-500/20 text-emerald-400'} ${!ev.is_active && !ready ? 'opacity-40 cursor-not-allowed' : ''}">
                            ${ev.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                        </button>
                        <button data-delete-event="${ev.id}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 text-slate-400 hover:text-red-400">Hapus</button>
                    </div>
                </div>

                <table class="w-full mt-4 text-sm">
                    <thead class="text-slate-500 text-xs uppercase">
                        <tr><th class="text-left py-1">Item</th><th class="text-left py-1">Rarity</th><th class="text-right py-1">Drop Rate</th><th class="text-right py-1">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        ${ev.items.map((it) => `
                            <tr>
                                <td class="py-1.5">${it.name}</td>
                                <td class="py-1.5 text-slate-400 capitalize">${it.rarity}</td>
                                <td class="py-1.5 text-right font-mono">${Number(it.drop_rate)}%</td>
                                <td class="py-1.5 text-right">
                                    <button data-delete-item="${it.id}" data-event="${ev.id}" class="text-xs text-slate-500 hover:text-red-400">Hapus</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>

                <form data-new-item="${ev.id}" class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-3">
                    <input required name="name" placeholder="Nama item" class="rounded-lg bg-slate-800 border border-slate-700 px-2 py-1.5 text-xs col-span-2 sm:col-span-1">
                    <select name="rarity" class="rounded-lg bg-slate-800 border border-slate-700 px-2 py-1.5 text-xs">
                        <option value="legendary">legendary</option>
                        <option value="rare">rare</option>
                        <option value="common" selected>common</option>
                    </select>
                    <input required type="number" step="0.01" name="drop_rate" placeholder="Drop rate %" class="rounded-lg bg-slate-800 border border-slate-700 px-2 py-1.5 text-xs">
                    <button class="rounded-lg bg-indigo-600 hover:bg-indigo-500 text-xs font-semibold py-1.5">+ Item</button>
                </form>
            </div>
            `;
        }).join('');

        list.querySelectorAll('[data-toggle]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                try {
                    await apiFetch(`/admin/events/${btn.dataset.toggle}/toggle-active`, {
                        method: 'PATCH',
                        body: JSON.stringify({ is_active: btn.dataset.next === 'true' }),
                    });
                    renderAdminEventsTab();
                } catch (err) {
                    alert(err.message);
                }
            });
        });

        list.querySelectorAll('[data-delete-event]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (!confirm('Hapus event ini beserta seluruh item & riwayatnya?')) return;
                try {
                    await apiFetch(`/admin/events/${btn.dataset.deleteEvent}`, { method: 'DELETE' });
                    renderAdminEventsTab();
                } catch (err) {
                    alert(err.message);
                }
            });
        });

        list.querySelectorAll('[data-delete-item]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                try {
                    await apiFetch(`/admin/events/${btn.dataset.event}/items/${btn.dataset.deleteItem}`, { method: 'DELETE' });
                    renderAdminEventsTab();
                } catch (err) {
                    alert(err.message);
                }
            });
        });

        list.querySelectorAll('[data-new-item]').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = Object.fromEntries(new FormData(form));
                try {
                    await apiFetch(`/admin/events/${form.dataset.newItem}/items`, {
                        method: 'POST',
                        body: JSON.stringify(fd),
                    });
                    renderAdminEventsTab();
                } catch (err) {
                    alert(err.message);
                }
            });
        });
    }

    // ---- ADMIN: HISTORY TAB ----
    async function renderAdminHistoryTab(page = 1) {
        const el = document.getElementById('tab-admin-history');
        el.innerHTML = '<p class="text-slate-400 text-sm">Memuat riwayat...</p>';

        try {
            const history = await apiFetch(`/admin/history?page=${page}`);

            el.innerHTML = `
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
                    <h3 class="font-bold mb-3">Riwayat Gacha Seluruh User</h3>
                    ${renderHistoryTable(history.data, true)}
                    <div id="admin-history-pagination" class="mt-3"></div>
                </div>
            `;

            renderPagination('admin-history-pagination', history, (p) => renderAdminHistoryTab(p));
        } catch (err) {
            el.innerHTML = `<p class="text-red-400 text-sm">${err.message}</p>`;
        }
    }

    return { initAuthPage, initDashboard };
})();
