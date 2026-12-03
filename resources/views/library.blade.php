<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFF1E4">
    <title>Koleksi Buku</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/library.css') }}">
    <script src="{{ asset('js/library.js') }}" defer></script>
</head>
<body id="top">
    <header class="topbar">
        <a class="brand" href="/" aria-label="Koleksi Buku, halaman utama">
            <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5c2.7-.8 5.3-.4 8 1.2v13c-2.7-1.6-5.3-2-8-1.2v-13Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M20 5.5c-2.7-.8-5.3-.4-8 1.2v13c2.7-1.6 5.3-2 8-1.2v-13Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg></span>
            <span class="brand-name">Koleksi Buku</span>
        </a>
        <div class="topbar-right">
            <div id="user-menu" class="user-menu hidden">
                <span id="user-avatar" class="avatar">KB</span>
                <span id="user-name" class="user-name"></span>
                <button id="logout-button" class="text-button" type="button">Keluar</button>
            </div>
            <span class="topbar-divider"></span>
            <span class="topbar-caption">PRAKTIKUM INTEROPERABILITAS</span>
        </div>
    </header>

    <main class="page-shell">
        <section class="page-heading">
            <div>
                <p class="breadcrumb">Perpustakaan <span>/</span> Katalog</p>
                <h1>Koleksi buku</h1>
                <p class="page-description">Kelola data buku dan pantau jumlah stok yang tersedia.</p>
            </div>
            <span class="page-tag"><span class="status-dot"></span> Katalog perpustakaan</span>
        </section>

        <section class="stats-row" aria-label="Ringkasan katalog">
            <article class="stat-card"><span class="stat-label">JUMLAH BUKU</span><strong id="total-count">—</strong><span class="stat-foot">judul dalam katalog</span></article>
            <article class="stat-card"><span class="stat-label">BUKU SAYA</span><strong id="mine-count">—</strong><span class="stat-foot">ditambahkan oleh akun ini</span></article>
            <article class="stat-card"><span class="stat-label">TOTAL STOK</span><strong id="stock-count">—</strong><span class="stat-foot">eksemplar tersedia</span></article>
        </section>

        <div id="notice" class="notice hidden" role="status" aria-live="polite"></div>

        <section class="workspace" aria-label="Pengelolaan koleksi buku">
            <div id="catalog" class="catalog-column">
                <div class="catalog-panel">
                    <div class="section-heading">
                        <div><h2>Daftar buku</h2><p>Buku yang tersedia di katalog.</p></div>
                        <span id="result-label" class="result-label">Masuk untuk melihat katalog</span>
                    </div>
                    <div id="catalog-tools" class="catalog-tools hidden">
                        <label class="search-box" for="search-input">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                            <input id="search-input" type="search" placeholder="Cari judul atau penulis" autocomplete="off">
                        </label>
                        <button id="add-book-button" class="primary-button" type="button"><span aria-hidden="true">＋</span> Tambah buku</button>
                    </div>
                    <div id="book-list" class="book-grid" aria-live="polite">
                        <div class="shelf-placeholder"><span class="placeholder-icon" aria-hidden="true">▤</span><p>Masuk untuk melihat katalog.</p><small>Daftar buku akan muncul di sini.</small></div>
                    </div>
                </div>
                <p class="catalog-footnote">Data katalog dikelola melalui API dan hanya dapat diubah oleh pemilik buku.</p>
            </div>

            <aside id="side-panel" class="side-panel">
                <div id="auth-panel" class="panel-card auth-card">
                    <div class="panel-heading"><span class="panel-icon" aria-hidden="true">↪</span><div><h3 id="auth-title">Masuk ke akun</h3><p id="auth-subtitle">Gunakan akun untuk mengakses katalog.</p></div></div>
                    <div class="auth-tabs" role="tablist" aria-label="Akun"><button class="auth-tab active" type="button" data-auth-tab="login" role="tab" aria-selected="true">Masuk</button><button class="auth-tab" type="button" data-auth-tab="register" role="tab" aria-selected="false">Daftar akun</button></div>
                    <form id="login-form" class="form-stack">
                        <label class="field-label" for="login-email">Email</label><input class="form-input" id="login-email" name="email" type="email" placeholder="nama@email.com" autocomplete="email" required>
                        <label class="field-label" for="login-password">Kata sandi</label><input class="form-input" id="login-password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                        <button class="primary-button full-button" type="submit">Masuk</button>
                    </form>
                    <form id="register-form" class="form-stack hidden">
                        <label class="field-label" for="register-name">Nama</label><input class="form-input" id="register-name" name="name" type="text" placeholder="Nama lengkap" autocomplete="name" required>
                        <label class="field-label" for="register-email">Email</label><input class="form-input" id="register-email" name="email" type="email" placeholder="nama@email.com" autocomplete="email" required>
                        <label class="field-label" for="register-password">Kata sandi</label><input class="form-input" id="register-password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required minlength="8">
                        <label class="field-label" for="register-confirmation">Konfirmasi kata sandi</label><input class="form-input" id="register-confirmation" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" autocomplete="new-password" required minlength="8">
                        <button class="primary-button full-button" type="submit">Buat akun</button>
                    </form>
                    <p class="privacy-note">Token akses hanya disimpan selama sesi browser ini.</p>
                </div>

                <div id="book-form-panel" class="panel-card book-form-card hidden">
                    <div class="panel-heading"><span class="panel-icon" aria-hidden="true">＋</span><div><h3 id="book-form-title">Tambah buku</h3><p id="book-form-kicker">Isi informasi buku yang akan dicatat.</p></div></div>
                    <form id="book-form" class="form-stack">
                        <label class="field-label" for="book-title">Judul buku</label><input class="form-input" id="book-title" name="judul" type="text" placeholder="Contoh: Laut Bercerita" required maxlength="255">
                        <label class="field-label" for="book-author">Penulis</label><input class="form-input" id="book-author" name="penulis" type="text" placeholder="Nama penulis" required maxlength="255">
                        <label class="field-label" for="book-stock">Stok</label><input class="form-input" id="book-stock" name="stok" type="number" min="0" step="1" placeholder="0" required>
                        <button id="save-book-button" class="primary-button full-button" type="submit">Simpan buku</button>
                        <button id="cancel-edit-button" class="secondary-button full-button hidden" type="button">Batal</button>
                    </form>
                    <p class="form-help">Buku yang kamu tambahkan akan tercatat sebagai koleksi akunmu.</p>
                </div>
            </aside>
        </section>

        <footer class="page-footer"><span>API KATALOG BUKU</span><span>Laravel · Sanctum</span><a href="#top" onclick="window.scrollTo({top:0,behavior:'smooth'});return false">Kembali ke atas ↑</a></footer>
    </main>
</body>
</html>
