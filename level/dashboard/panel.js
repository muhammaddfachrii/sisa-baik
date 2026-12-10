/* ==========================================================================
   Sisa Baik - panel.js
   Builds the sidebar/topbar for each role and wires up demo interactions
   (filters, confirm dialogs, status changes, CSV export, forms).
   Requires bootstrap.bundle.js to be loaded first.
   NOTE: all data is sample data. Role checks and saving MUST be done on the
   server (PHP session + database) before this goes to production.
   ========================================================================== */
(function () {
    'use strict';

    /* ---------- Icons (24x24, stroke) ---------- */
    var ICONS = {
        home: '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/><path d="M16 4.5a3.5 3.5 0 010 7"/><path d="M18 14.5c2 .7 3.5 2.6 3.5 5.5"/>',
        shield: '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>',
        box: '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        clipboard: '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="M9 12h6M9 16h4"/>',
        tag: '<path d="M3 12V4h8l10 10-8 8L3 12z"/><circle cx="7.5" cy="8.5" r="1.2"/>',
        chart: '<path d="M3 21h18"/><rect x="5" y="11" width="3" height="8"/><rect x="10.5" y="5" width="3" height="14"/><rect x="16" y="14" width="3" height="5"/>',
        settings: '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        plus: '<path d="M12 5v14M5 12h14"/>',
        clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        heart: '<path d="M12 20s-8-5-8-11a4.5 4.5 0 018-2.7A4.5 4.5 0 0120 9c0 6-8 11-8 11z"/>',
        logout: '<path d="M9 4H5v16h4"/><path d="M16 8l4 4-4 4M20 12H9"/>',
        store: '<path d="M3 9l1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/>',
        search: '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
        x: '<path d="M6 6l12 12M18 6L6 18"/>',
        download: '<path d="M12 4v11M7 11l5 5 5-5"/><path d="M4 20h16"/>',
        leaf: '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        bag: '<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8a3 3 0 016 0"/>',
        coin: '<circle cx="12" cy="12" r="9"/><path d="M9 9.5c0-1 1.3-1.8 3-1.8s3 .8 3 1.8-1.3 1.6-3 2.3-3 1.2-3 2.3 1.3 1.9 3 1.9 3-.9 3-1.9"/>',
        check: '<path d="M5 12.5l4.5 4.5L19 7.5"/>'
    };

    function svg(name, size) {
        size = size || 20;
        return '<svg viewBox="0 0 24 24" width="' + size + '" height="' + size +
            '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            (ICONS[name] || '') + '</svg>';
    }

    /* ---------- Navigation per role ---------- */
    var NAV = {
        admin: {
            label: 'Admin',
            user: { name: 'Admin Sisa Baik', sub: 'Administrator', initials: 'AS' },
            profile: 'settings.html',
            items: [
                { group: 'Utama' },
                { key: 'index', label: 'Dashboard', href: 'admin.html', icon: 'home' },
                { group: 'Kelola' },
                { key: 'users', label: 'Pengguna', href: 'users.html', icon: 'users' },
                { key: 'donatur', label: 'Verifikasi Donatur', href: 'donatur.html', icon: 'shield', badge: '3' },
                { key: 'listings', label: 'Moderasi Menu', href: 'listings.html', icon: 'box' },
                { key: 'orders', label: 'Semua Pesanan', href: 'orders.html', icon: 'clipboard' },
                { key: 'categories', label: 'Kategori', href: 'categories.html', icon: 'tag' },
                { group: 'Analitik & sistem' },
                { key: 'reports', label: 'Laporan', href: 'reports.html', icon: 'chart' },
                { key: 'settings', label: 'Pengaturan', href: 'settings.html', icon: 'settings' }
            ]
        },
        donatur: {
            label: 'Donatur',
            user: { name: 'Geprek 77', sub: 'Pak Hendra', initials: 'G7' },
            profile: 'profile.html',
            items: [
                { group: 'Utama' },
                { key: 'index', label: 'Dashboard', href: 'donatur.html', icon: 'home' },
                { group: 'Menu' },
                { key: 'listings', label: 'Menu Saya', href: 'listings.php', icon: 'box' },
                { key: 'listing-form', label: 'Tambah Menu', href: 'listing-form.php', icon: 'plus' },
                { group: 'Pesanan' },
                { key: 'orders', label: 'Pesanan Masuk', href: 'orders.php', icon: 'clipboard', badge: '3' },
                { key: 'history', label: 'Riwayat', href: 'history.php', icon: 'clock' },
                { group: 'Akun' },
                { key: 'profile', label: 'Profil Toko', href: 'profile.html', icon: 'store' }
            ]
        },
        pembeli: {
            label: 'Pembeli',
            user: { name: 'Dewi Lestari', sub: 'Pembeli', initials: 'DL' },
            profile: 'profile.html',
            items: [
                { group: 'Akunku' },
                { key: 'index', label: 'Ringkasan', href: 'pembeli.php', icon: 'home' },
                { key: 'orders', label: 'Pesanan Saya', href: 'orders.php', icon: 'clipboard' },
                { key: 'favorites', label: 'Favorit', href: 'favorites.html', icon: 'heart' },
                { key: 'profile', label: 'Profil', href: 'profile.html', icon: 'user' },
                { group: 'Jelajah' },
                { key: 'browse', label: 'Cari makanan', href: '../index.html#menus', icon: 'search' }
            ]
        }
    };

    /* ---------- Helpers ---------- */
    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

       /* ---------- Shell (sidebar + topbar) ---------- */
    function initials(name) {
        return name.trim().split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0); }).join('').toUpperCase();
    }

    function logoutForm() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        var input = document.querySelector('input[name="csrf"]');
        var f = document.createElement('form');
        f.method = 'post';
        f.action = '../../login/logout.php';
        f.hidden = true;
        var t = document.createElement('input');
        t.type = 'hidden';
        t.name = 'csrf';
        t.value = meta ? meta.content : (input ? input.value : '');
        f.appendChild(t);
        document.body.appendChild(f);
        f.submit();
    }

    function renderShell(panel) {
        var role = panel.dataset.role;
        var page = panel.dataset.page;
        var cfg = NAV[role];
        if (!cfg) { return; }

        var name = panel.dataset.userName || cfg.user.name;
        var sub = panel.dataset.userSub || cfg.user.sub;
        var home = '../../index.php';

        var side = document.getElementById('sidebar');
        var html = '<div class="offcanvas-body"><div class="side-inner">' +
            '<div class="side-top">' +
            '<a class="navbar-brand" href="' + home + '">' +
            '<span class="brand-mark" aria-hidden="true">' + svg('leaf', 20) + '</span>' +
            '<span class="brand-text">Sisa Baik</span></a>' +
            '<button type="button" class="icon-btn d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu">' + svg('x', 18) + '</button>' +
            '</div>' +
            '<span class="side-role">' + esc(cfg.label) + '</span>' +
            '<nav class="side-nav" aria-label="Menu ' + esc(cfg.label) + '">';

        cfg.items.forEach(function (it) {
            if (it.group) {
                html += '<p class="side-group">' + esc(it.group) + '</p>';
                return;
            }
            var active = it.key === page;
            var href = it.key === 'browse' ? home + '#menus' : it.href;
            html += '<a class="side-link' + (active ? ' active' : '') + '" href="' + href + '"' +
                (active ? ' aria-current="page"' : '') + '>' + svg(it.icon) +
                '<span>' + esc(it.label) + '</span>' +
                (it.badge ? '<span class="side-badge">' + esc(it.badge) + '</span>' : '') + '</a>';
        });

        html += '</nav><div class="side-foot"><a class="side-link js-logout" href="#">' +
            svg('logout') + '<span>Keluar</span></a></div></div></div>';
        side.innerHTML = html;

        var top = document.getElementById('topbar');
        top.innerHTML =
            '<button type="button" class="icon-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">' + svg('menu', 20) + '</button>' +
            '<div class="topbar-title"><h1>' + esc(document.body.dataset.title || '') + '</h1></div>' +
            '<a class="btn btn-ghost btn-sm d-none d-md-inline-flex" href="' + home + '">Lihat situs</a>' +
            '<div class="dropdown">' +
            '<button type="button" class="user-btn" data-bs-toggle="dropdown" aria-expanded="false">' +
            '<span class="avatar">' + esc(initials(name)) + '</span>' +
            '<span class="user-meta d-none d-sm-flex"><strong>' + esc(name) + '</strong><small>' + esc(sub) + '</small></span></button>' +
            '<ul class="dropdown-menu dropdown-menu-end">' +
            '<li><a class="dropdown-item" href="' + cfg.profile + '">' + (role === 'admin' ? 'Pengaturan' : 'Profil saya') + '</a></li>' +
            '<li><a class="dropdown-item" href="' + home + '">Lihat situs</a></li>' +             '<li><hr class="dropdown-divider"></li>' +
            '<li><a class="dropdown-item js-logout" href="#">Keluar</a></li>' +
            '</ul></div>';

        document.querySelectorAll('.js-logout').forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                logoutForm();
            });
        });
    }

    /* ---------- Toast & confirm modal ---------- */
    var toastWrap;
    function toast(msg, kind) {
        if (!toastWrap) {
            toastWrap = document.createElement('div');
            toastWrap.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            document.body.appendChild(toastWrap);
        }
        var t = document.createElement('div');
        t.className = 'toast panel-toast' + (kind ? ' ' + kind : '');
        t.setAttribute('role', 'status');
        t.innerHTML = '<div class="toast-body">' + esc(msg) + '</div>';
        toastWrap.appendChild(t);
        t.addEventListener('hidden.bs.toast', function () { t.remove(); });
        new bootstrap.Toast(t, { delay: 3200 }).show();
    }

    var modalEl, modal, pending;
    function ensureModal() {
        if (modalEl) { return; }
        modalEl = document.createElement('div');
        modalEl.className = 'modal fade';
        modalEl.tabIndex = -1;
        modalEl.setAttribute('aria-labelledby', 'confirmTitle');
        modalEl.setAttribute('aria-hidden', 'true');
        modalEl.innerHTML =
            '<div class="modal-dialog modal-dialog-centered"><div class="modal-content panel-modal"><div class="modal-body p-4">' +
            '<h2 class="modal-title" id="confirmTitle">Konfirmasi</h2>' +
            '<p id="confirmText"></p>' +
            '<div class="d-flex justify-content-end gap-2">' +
            '<button type="button" class="btn btn-ghost btn-sm" data-bs-dismiss="modal">Batal</button>' +
            '<button type="button" class="btn btn-sm" id="confirmOk">Ya, lanjutkan</button>' +
            '</div></div></div></div>';
        document.body.appendChild(modalEl);
        modal = new bootstrap.Modal(modalEl);
        modalEl.querySelector('#confirmOk').addEventListener('click', function () {
            var fn = pending;
            pending = null;
            modal.hide();
            if (fn) { fn(); }
        });
    }
    function confirmThen(text, fn, danger) {
        ensureModal();
        modalEl.querySelector('#confirmText').textContent = text;
        modalEl.querySelector('#confirmOk').className = 'btn btn-sm ' + (danger ? 'btn-danger-solid' : 'btn-orange');
        pending = fn;
        modal.show();
    }

    /* ---------- Table filters (search + selects + chips) ---------- */
    function applyFilters(id) {
        var table = document.getElementById(id);
        if (!table) { return; }

        var search = document.querySelector('[data-search="' + id + '"]');
        var q = search ? search.value.trim().toLowerCase() : '';
        var rules = [];
        document.querySelectorAll('select[data-filter-table="' + id + '"]').forEach(function (s) {
            if (s.value) { rules.push([+s.dataset.col, s.value.toLowerCase()]); }
        });
        document.querySelectorAll('.chip[data-chip-table="' + id + '"].active').forEach(function (c) {
            if (c.dataset.value) { rules.push([+c.dataset.col, c.dataset.value.toLowerCase()]); }
        });

        var shown = 0;
        table.querySelectorAll('tbody tr').forEach(function (tr) {
            var ok = !q || tr.textContent.toLowerCase().indexOf(q) !== -1;
            rules.forEach(function (r) {
                var cell = tr.children[r[0]];
                if (!cell || cell.textContent.trim().toLowerCase() !== r[1]) { ok = false; }
            });
            tr.hidden = !ok;
            if (ok) { shown++; }
        });
        var empty = document.getElementById(id + '-empty');
        if (empty) { empty.hidden = shown > 0; }
    }

    function refreshAll() {
        document.querySelectorAll('table[id]').forEach(function (t) { applyFilters(t.id); });
    }

    /* ---------- Row actions ---------- */
    function setStatus(row, text, cls) {
        var s = row && row.querySelector('.status');
        if (!s) { return; }
        s.textContent = text;
        s.className = 'status ' + cls;
    }

    function perform(btn) {
        var action = btn.dataset.action;
        var row = btn.closest('tr');

        if (action === 'remove') {
            var target = btn.closest('[data-removable]') || row;
            if (target) { target.remove(); }
            toast(btn.dataset.toast || 'Data dihapus (mode demo).');
            var fav = document.getElementById('emptyFav');
            if (fav) { fav.hidden = document.querySelectorAll('[data-removable]').length > 0; }
            refreshAll();
            return;
        }

        if (action === 'status') {
            var cur = {
                label: btn.textContent.trim(),
                status: btn.dataset.status,
                cls: btn.dataset.cls,
                confirm: btn.dataset.confirm || '',
                btn: btn.className.replace('btn btn-sm ', '')
            };
            setStatus(row, cur.status, cur.cls);
            if (btn.dataset.lock === 'true') {
                row.querySelectorAll('[data-action]').forEach(function (b) { b.remove(); });
            } else if (btn.dataset.alt) {
                var alt = JSON.parse(btn.dataset.alt);
                btn.textContent = alt.label;
                if (alt.btn) { btn.className = 'btn btn-sm ' + alt.btn; }
                btn.dataset.status = alt.status;
                btn.dataset.cls = alt.cls;
                if (alt.confirm) { btn.dataset.confirm = alt.confirm; } else { delete btn.dataset.confirm; }
                btn.dataset.alt = JSON.stringify(cur);
            }
            toast(btn.dataset.toast || ('Status diubah menjadi "' + cur.status + '" (mode demo).'));
            refreshAll();
            return;
        }

        if (action === 'advance') {
            var flow = JSON.parse(btn.dataset.flow);
            var s = row.querySelector('.status');
            var now = s.textContent.trim();
            var i = flow.findIndex(function (f) { return f[0] === now; });
            if (i < 0 || i >= flow.length - 1) { return; }
            var nx = flow[i + 1];
            setStatus(row, nx[0], nx[1]);
            if (nx[2]) {
                btn.textContent = nx[2];
            } else {
                row.querySelectorAll('[data-action]').forEach(function (b) { b.remove(); });
            }
            toast('Status pesanan: ' + nx[0]);
            refreshAll();
            return;
        }

        toast(btn.dataset.toast || 'Berhasil (mode demo).');
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-action]');
        if (btn) {
            e.preventDefault();
            var run = function () { perform(btn); };
            if (btn.dataset.confirm) {
                confirmThen(btn.dataset.confirm, run, btn.dataset.danger === 'true');
            } else {
                run();
            }
            return;
        }

        var chip = e.target.closest('.chip[data-chip-table]');
        if (chip) {
            var id = chip.dataset.chipTable;
            document.querySelectorAll('.chip[data-chip-table="' + id + '"]').forEach(function (c) {
                c.classList.toggle('active', c === chip);
            });
            applyFilters(id);
            return;
        }

        var exp = e.target.closest('[data-export]');
        if (exp) { exportCsv(exp.dataset.export, exp.dataset.file || 'data.csv'); }
    });

    document.addEventListener('input', function (e) {
        var id = e.target.dataset && e.target.dataset.search;
        if (id) { applyFilters(id); }
    });
    document.addEventListener('change', function (e) {
        var id = e.target.dataset && e.target.dataset.filterTable;
        if (id) { applyFilters(id); }
    });

    /* ---------- CSV export (visible rows, skips .no-export columns) ---------- */
    function exportCsv(id, file) {
        var table = document.getElementById(id);
        if (!table) { return; }
        var keep = [];
        var lines = [];
        var head = [];
        table.querySelectorAll('thead th').forEach(function (th, i) {
            if (!th.classList.contains('no-export')) { keep.push(i); head.push(th.textContent.trim()); }
        });
        lines.push(head);
        table.querySelectorAll('tbody tr').forEach(function (tr) {
            if (tr.hidden) { return; }
            lines.push(keep.map(function (i) {
                return (tr.children[i].textContent || '').replace(/\s+/g, ' ').trim();
            }));
        });
        var csv = lines.map(function (r) {
            return r.map(function (c) { return '"' + c.replace(/"/g, '""') + '"'; }).join(',');
        }).join('\r\n');
        var blob = new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = file;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 500);
        toast('File ' + file + ' diunduh.');
    }

    /* ---------- Forms ---------- */
    function initForms() {
        document.querySelectorAll('form[data-demo]').forEach(function (f) {
            f.addEventListener('submit', function (e) {
                e.preventDefault();
                f.classList.add('was-validated');
                if (!f.checkValidity()) { return; }
                toast(f.dataset.demo || 'Perubahan disimpan (mode demo, belum terhubung ke server).');
                if (f.dataset.redirect) {
                    setTimeout(function () { location.href = f.dataset.redirect; }, 1000);
                }
            });
        });

        document.querySelectorAll('form[data-verify]').forEach(function (f) {
            f.addEventListener('submit', function (e) {
                e.preventDefault();
                var code = f.querySelector('input').value.trim().toUpperCase();
                var cells = [].slice.call(document.querySelectorAll('#' + f.dataset.verify + ' [data-code]'));
                var hit = cells.filter(function (c) { return c.dataset.code === code; })[0];
                if (hit) {
                    var tr = hit.closest('tr');
                    tr.classList.add('row-flash');
                    setTimeout(function () { tr.classList.remove('row-flash'); }, 2500);
                    toast('Kode ' + code + ' valid. Pesanan ditemukan.');
                } else {
                    toast('Kode tidak ditemukan.', 'bad');
                }
            });
        });

        document.querySelectorAll('[data-toggle-disable]').forEach(function (sw) {
            var target = document.querySelector(sw.dataset.toggleDisable);
            if (!target) { return; }
            var sync = function () {
                target.disabled = sw.checked;
                if (sw.checked) { target.value = 0; }
            };
            sw.addEventListener('change', sync);
            sync();
        });

        document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
            inp.addEventListener('change', function () {
                var img = document.querySelector(inp.dataset.preview);
                if (img && inp.files && inp.files[0]) { img.src = URL.createObjectURL(inp.files[0]); }
            });
        });

        document.querySelectorAll('form').forEach(function (f) {
            var a = f.querySelector('[name=password_new]');
            var b = f.querySelector('[name=password_confirm]');
            if (!a || !b) { return; }
            var check = function () {
                b.setCustomValidity(a.value && b.value !== a.value ? 'Password tidak sama' : '');
            };
            a.addEventListener('input', check);
            b.addEventListener('input', check);
        });
    }

    /* ---------- Init ---------- */
    var panel = document.querySelector('.panel');
    if (panel) { renderShell(panel); }
    document.querySelectorAll('[data-icon]').forEach(function (n) {
        n.innerHTML = svg(n.dataset.icon, +n.dataset.size || 20);
    });
    initForms();
    refreshAll();
})();