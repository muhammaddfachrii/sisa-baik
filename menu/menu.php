<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Nasi Kandar dari Restoran Padang Uni Una di Sisa Baik.">
    <title>Nasi Kandar | Sisa Baik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../dashboard/dashboard.css">
</head>

<body>

    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <!-- ===== NAVBAR ===== -->
    <nav class="navbar navbar-expand-lg site-nav sticky-top">
        <div class="container">

            <a class="navbar-brand" href="../index.php">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                </span>
                <span class="brand-text">Sisa Baik</span>
            </a>

            <div class="d-flex align-items-center gap-2 order-lg-3">
                <a class="profile-btn" href="../login/login.html" title="Masuk ke akun" aria-label="Masuk ke akun">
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
                <ul class="navbar-nav me-lg-auto mb-3 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="../index.php#menus">Rekomendasi</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Kategori
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../index.php#menus">Makanan</a></li>
                            <li><a class="dropdown-item" href="../index.php#menus">Minuman</a></li>
                            <li><a class="dropdown-item" href="../index.php#menus">Camilan</a></li>
                            <li><a class="dropdown-item" href="../index.php#menus">Paketan</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main id="konten" class="product-page">
        <div class="container">

            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="../index.php#menus">Rekomendasi</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Nasi Kandar</li>
                </ol>
            </nav>

            <!-- ===== PRODUCT ===== -->
            <section class="product">
                <div class="row g-4 g-lg-5 align-items-start">

                    <!-- Foto -->
                    <div class="col-lg-6">
                        <div class="product-photo">
                            <img src="../img/nasikandar.jpg" alt="Nasi Kandar">
                        </div>
                    </div>

                    <!-- Info & pembelian -->
                    <div class="col-lg-6">
                        <div class="product-card">
                            <span class="eyebrow">Makanan</span>
                            <h1 class="product-title">Nasi Kandar</h1>
                            <p class="product-store">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 9l1-5h16l1 5"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/>
                                </svg>
                                Restoran Padang Uni Una
                            </p>

                            <p class="product-price" id="unitPrice" data-price="120000">Rp 120.000</p>

                            <div class="buy-row">
                                <div class="qty" role="group" aria-label="Jumlah porsi">
                                    <button type="button" class="qty-btn" id="qtyMinus" aria-label="Kurangi jumlah">&minus;</button>
                                    <output class="qty-value" id="qtyValue" aria-live="polite">1</output>
                                    <button type="button" class="qty-btn" id="qtyPlus" aria-label="Tambah jumlah">+</button>
                                </div>
                                <p class="total">
                                    <span>Total</span>
                                    <strong id="totalPrice">Rp 120.000</strong>
                                </p>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-orange btn-lg">Beli Sekarang</button>
                                <a href="../index.php#menus" class="btn btn-ghost">Kembali ke daftar</a>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            <!-- ===== KETERANGAN ===== -->
            <section class="detail-section">
                <h2>Keterangan</h2>
                <p>Nasi Kandar adalah makanan khas Padang yang terdiri dari nasi putih, lauk pauk, dan sambal. Harga yang ditawarkan adalah Rp. 120.000.</p>
            </section>

        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <span>© 2026 Sisa Baik</span>
            <span>Masih layak, jangan dibuang.</span>
        </div>
    </footer>

    <script src="../bootstrap/js/bootstrap.bundle.js"></script>
    <script>
        (function () {
            var price = Number(document.getElementById('unitPrice').dataset.price);
            var qty = 1;
            var valueEl = document.getElementById('qtyValue');
            var totalEl = document.getElementById('totalPrice');
            var minus = document.getElementById('qtyMinus');

            function rupiah(n) {
                return 'Rp ' + n.toLocaleString('id-ID');
            }

            function render() {
                valueEl.textContent = qty;
                totalEl.textContent = rupiah(price * qty);
                minus.disabled = qty <= 1;
            }

            minus.addEventListener('click', function () {
                if (qty > 1) { qty--; render(); }
            });
            document.getElementById('qtyPlus').addEventListener('click', function () {
                if (qty < 20) { qty++; render(); }
            });

            render();
        })();
    </script>
</body>
</html>
