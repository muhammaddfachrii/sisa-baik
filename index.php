<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sisa Baik: temukan makanan dan minuman surplus dari warung dan kafe terdekat dengan harga lebih murah atau gratis.">
    <title>Sisa Baik</title>

    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="dashboard/dashboard.css">
</head>

<body>

    <!-- ===== NAVBAR ===== -->
    <nav class="navbar navbar-expand-lg site-nav sticky-top">
        <div class="container">

            <a class="navbar-brand" href="index.php">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                </span>
                <span class="brand-text">Sisa Baik</span>
            </a>

            <!-- Profil / Login + tombol menu (tetap terlihat di mobile) -->
            <div class="d-flex align-items-center gap-2 order-lg-3">
                <a class="profile-btn" href="login/login.php" title="Masuk ke akun" aria-label="Masuk ke akun">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>
                    </svg>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Buka menu navigasi">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse order-lg-2" id="navbarSupportedContent">
                <ul class="navbar-nav mx-lg-auto mb-3 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="/index.html">Home</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link" href="#rekomendasi">Rekomendasi</a>
                    </li>
                </ul>

                <!-- Search Bar -->
                <form class="search-form" role="search" id="searchForm">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input class="form-control" type="search" id="searchInput" placeholder="Cari makanan atau toko" aria-label="Cari makanan atau toko">
                </form>
            </div>
        </div>
    </nav>

    <main id="konten">

        <!-- ===== HERO ===== -->
        <section class="hero-wrap">
            <div class="container">
                <div class="hero">
                    <div class="row align-items-center g-4 g-lg-5">

                        <!-- Kolom kiri: teks -->
                        <div class="col-lg-6">
                            <span class="eyebrow">Kurangi sisa makanan</span>
                            <h1 class="mb-3">Masih layak,<br>jangan dibuang</h1>
                            <p class="lead-text mb-4">
                                Temukan makanan dan minuman surplus dari warung dan kafe
                                terdekat dengan harga lebih murah atau gratis.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="#tersedia" class="btn btn-orange">Lihat yang tersedia</a>
                                <a href="login/login.php" class="btn btn-ghost">Masuk</a>
                            </div>
                        </div>

                        <!-- Kolom kanan: panel -->
                        <div class="col-lg-6">
                            <div class="deadline-panel">
                                <h2>Segera berakhir</h2>

                                <div class="deadline-item">
                                    <div class="deadline-icon" aria-hidden="true">🍗</div>
                                    <div class="flex-grow-1">
                                        <p class="title">Nasi ayam geprek</p>
                                        <p class="meta">Geprek 77 · 0,8 km</p>
                                    </div>
                                    <span class="badge-time">45 menit</span>
                                </div>

                                <div class="deadline-item">
                                    <div class="deadline-icon" aria-hidden="true">🍞</div>
                                    <div class="flex-grow-1">
                                        <p class="title">Roti tawar</p>
                                        <p class="meta">Toko Roti Sari · 1,2 km</p>
                                    </div>
                                    <span class="badge-time">1 jam</span>
                                </div>

                                <div class="deadline-item">
                                    <div class="deadline-icon" aria-hidden="true">🧋</div>
                                    <div class="flex-grow-1">
                                        <p class="title">Es teh susu</p>
                                        <p class="meta">Kedai Teduh · 0,5 km</p>
                                    </div>
                                    <span class="badge-time">2 jam</span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </section>

        <!-- ===== MENU ===== -->
        <section class="menus-section" id="menus">
            <span id="tersedia" class="anchor-offset"></span>
            <div class="container">

                <div class="section-head" id="rekomendasi">
                    <div>
                        <h2>Rekomendasi untukmu</h2>
                        <p>Pilihan surplus yang masih segar di sekitarmu.</p>
                    </div>

                    <div class="chips" role="group" aria-label="Filter kategori">
                        <button type="button" class="chip active" data-filter="semua">Semua</button>
                        <button type="button" class="chip" data-filter="makanan">Makanan</button>
                        <button type="button" class="chip" data-filter="minuman">Minuman</button>
                        <button type="button" class="chip" data-filter="camilan">Camilan</button>
                        <button type="button" class="chip" data-filter="paketan">Paketan</button>
                    </div>
                </div>

                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4" id="menuGrid">

                    <div class="col" data-category="makanan">
                        <article class="card food-card h-100">
                            <div class="card-img-wrap">
                                <img src="img/nasikandar.jpg" class="card-img-top" alt="Nasi kandar" loading="lazy">
                                <span class="price-tag">Rp 8.000</span>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title">Nasi Kandar</h3>
                                <p class="card-text">Nasi hangat dengan lauk pilihan, porsi surplus dari dapur hari ini.</p>
                                <div class="card-meta">
                                    <span>Warung Kandar Medan</span>
                                    <span class="dot">·</span>
                                    <span>1,1 km</span>
                                </div>
                            </div>
                            <a class="stretched-link" href="menu/menu.php" aria-label="Lihat detail Nasi Kandar"></a>
                        </article>
                    </div>

                    <div class="col" data-category="makanan">
                        <article class="card food-card h-100">
                            <div class="card-img-wrap">
                                <img src="img/ayam.jpg" class="card-img-top" alt="Ayam goreng" loading="lazy">
                                <span class="price-tag free">Gratis</span>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title">Ayam Goreng</h3>
                                <p class="card-text">Ayam goreng renyah, tersedia sampai tutup hari ini.</p>
                                <div class="card-meta">
                                    <span>Geprek 77</span>
                                    <span class="dot">·</span>
                                    <span>0,8 km</span>
                                </div>
                            </div>
                            <a class="stretched-link" href="menu/menu.php" aria-label="Lihat detail Ayam Goreng"></a>
                        </article>
                    </div>

                    <div class="col" data-category="paketan">
                        <article class="card food-card h-100">
                            <div class="card-img-wrap">
                                <img src="img/pizza.jpg" class="card-img-top" alt="Pizza" loading="lazy">
                                <span class="price-tag">Rp 15.000</span>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title">Paket Pizza</h3>
                                <p class="card-text">Beberapa potong pizza dalam satu paket hemat.</p>
                                <div class="card-meta">
                                    <span>Pizza Corner</span>
                                    <span class="dot">·</span>
                                    <span>1,6 km</span>
                                </div>
                            </div>
                            <a class="stretched-link" href="menu/menu.php" aria-label="Lihat detail Paket Pizza"></a>
                        </article>
                    </div>

                    <div class="col" data-category="makanan">
                        <article class="card food-card h-100">
                            <div class="card-img-wrap">
                                <img src="img/spagetti.jpg" class="card-img-top" alt="Spageti" loading="lazy">
                                <span class="price-tag">Rp 10.000</span>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title">Spageti</h3>
                                <p class="card-text">Spageti saus tomat, masih hangat dan siap diambil.</p>
                                <div class="card-meta">
                                    <span>Kafe Nusantara</span>
                                    <span class="dot">·</span>
                                    <span>2,0 km</span>
                                </div>
                            </div>
                            <a class="stretched-link" href="menu/menu.php" aria-label="Lihat detail Spageti"></a>
                        </article>
                    </div>

                    <div class="col" data-category="camilan">
                        <article class="card food-card h-100">
                            <div class="card-img-wrap">
                                <img src="img/jajanan.jpg" class="card-img-top" alt="Camilan" loading="lazy">
                                <span class="price-tag">Rp 5.000</span>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title">Camilan Sore</h3>
                                <p class="card-text">Aneka camilan sisa produksi hari ini dengan harga ringan.</p>
                                <div class="card-meta">
                                    <span>Toko Roti Sari</span>
                                    <span class="dot">·</span>
                                    <span>1,2 km</span>
                                </div>
                            </div>
                            <a class="stretched-link" href="menu/menu.php" aria-label="Lihat detail Camilan Sore"></a>
                        </article>
                    </div>

                    <div class="col" data-category="minuman">
                        <article class="card food-card h-100">
                            <div class="card-img-wrap">
                                <img src="img/tehsusu.jpg" class="card-img-top" alt="Minuman" loading="lazy">
                                <span class="price-tag free">Gratis</span>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title">Es Teh Susu</h3>
                                <p class="card-text">Minuman dingin sisa stok kedai, bisa diambil langsung.</p>
                                <div class="card-meta">
                                    <span>Kedai Teduh</span>
                                    <span class="dot">·</span>
                                    <span>0,5 km</span>
                                </div>
                            </div>
                            <a class="stretched-link" href="menu/menu.php" aria-label="Lihat detail Es Teh Susu"></a>
                        </article>
                    </div>

                </div>

                <p class="empty-state" id="emptyState" hidden>Belum ada hasil yang cocok. Coba kata kunci atau kategori lain.</p>
            </div>
        </section>

    </main>

    <footer class="site-footer">
        <div class="container">
            <span>© 2026 Sisa Baik</span>
            <span>Masih layak, jangan dibuang.</span>
        </div>
    </footer>

    <script src="bootstrap/js/bootstrap.bundle.js"></script>
    <script>
        (function () {
            var chips = document.querySelectorAll('.chip');
            var items = document.querySelectorAll('#menuGrid > .col');
            var input = document.getElementById('searchInput');
            var empty = document.getElementById('emptyState');
            var current = 'semua';

            function apply() {
                var q = (input.value || '').trim().toLowerCase();
                var shown = 0;
                items.forEach(function (el) {
                    var okCat = current === 'semua' || el.dataset.category === current;
                    var okText = !q || el.textContent.toLowerCase().indexOf(q) !== -1;
                    var show = okCat && okText;
                    el.hidden = !show;
                    if (show) shown++;
                });
                empty.hidden = shown !== 0;
            }

            function setFilter(value) {
                current = value;
                chips.forEach(function (c) {
                    c.classList.toggle('active', c.dataset.filter === value);
                });
                apply();
            }

            document.querySelectorAll('[data-filter]').forEach(function (el) {
                el.addEventListener('click', function () { setFilter(el.dataset.filter); });
            });
            input.addEventListener('input', apply);
            document.getElementById('searchForm').addEventListener('submit', function (e) {
                e.preventDefault();
                apply();
                document.getElementById('menus').scrollIntoView({ behavior: 'smooth' });
            });
        })();
    </script>
</body>
</html>
