(() => {
    const TOKEN_KEY = 'ruangbaca_token';
    const USER_KEY = 'ruangbaca_user';
    const state = {
        token: sessionStorage.getItem(TOKEN_KEY),
        user: null,
        books: [],
        query: '',
        editingId: null,
        noticeTimer: null,
    };

    try {
        state.user = JSON.parse(sessionStorage.getItem(USER_KEY) || 'null');
    } catch {
        sessionStorage.removeItem(USER_KEY);
    }

    const $ = (selector) => document.querySelector(selector);
    const els = {
        userMenu: $('#user-menu'),
        userName: $('#user-name'),
        userAvatar: $('#user-avatar'),
        logout: $('#logout-button'),
        authPanel: $('#auth-panel'),
        bookPanel: $('#book-form-panel'),
        loginForm: $('#login-form'),
        registerForm: $('#register-form'),
        authTitle: $('#auth-title'),
        authSubtitle: $('#auth-subtitle'),
        tabs: [...document.querySelectorAll('[data-auth-tab]')],
        tools: $('#catalog-tools'),
        search: $('#search-input'),
        addBook: $('#add-book-button'),
        bookForm: $('#book-form'),
        bookTitle: $('#book-title'),
        bookAuthor: $('#book-author'),
        bookStock: $('#book-stock'),
        formTitle: $('#book-form-title'),
        formKicker: $('#book-form-kicker'),
        saveButton: $('#save-book-button'),
        cancelEdit: $('#cancel-edit-button'),
        bookList: $('#book-list'),
        resultLabel: $('#result-label'),
        totalCount: $('#total-count'),
        mineCount: $('#mine-count'),
        stockCount: $('#stock-count'),
        notice: $('#notice'),
    };

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        }[character]));
    }

    function showNotice(message, isError = false) {
        clearTimeout(state.noticeTimer);
        els.notice.textContent = message;
        els.notice.classList.toggle('error', isError);
        els.notice.classList.remove('hidden');
        state.noticeTimer = setTimeout(() => els.notice.classList.add('hidden'), 4200);
    }

    async function api(path, options = {}) {
        const headers = { Accept: 'application/json', ...(options.headers || {}) };
        if (state.token) headers.Authorization = `Bearer ${state.token}`;
        if (options.body) headers['Content-Type'] = 'application/json';

        const response = await fetch(`/api${path}`, { ...options, headers });
        let data = {};
        try { data = await response.json(); } catch { /* response may be empty */ }

        if (!response.ok) {
            const validation = data.errors ? Object.values(data.errors).flat().join(' ') : '';
            const message = validation || data.message || 'Permintaan belum dapat diproses.';
            if (response.status === 401 && state.token) {
                clearSession();
                renderAuthState();
                showNotice('Sesi berakhir. Silakan masuk kembali.', true);
            }
            throw new Error(message);
        }

        return data;
    }

    function clearSession() {
        state.token = null;
        state.user = null;
        state.books = [];
        state.editingId = null;
        sessionStorage.removeItem(TOKEN_KEY);
        sessionStorage.removeItem(USER_KEY);
    }

    function setSession(data) {
        state.token = data.token;
        state.user = data.user;
        sessionStorage.setItem(TOKEN_KEY, data.token);
        sessionStorage.setItem(USER_KEY, JSON.stringify(data.user));
        renderAuthState();
        loadBooks();
    }

    function renderAuthState() {
        const authenticated = Boolean(state.token && state.user);
        els.userMenu.classList.toggle('hidden', !authenticated);
        els.userMenu.classList.toggle('user-menu', true);
        els.userName.textContent = state.user?.name || '';
        els.userAvatar.textContent = (state.user?.name || 'RB')
            .split(/\s+/).slice(0, 2).map((part) => part[0]?.toUpperCase() || '').join('');
        els.authPanel.classList.toggle('hidden', authenticated);
        els.bookPanel.classList.toggle('hidden', !authenticated);
        els.tools.classList.toggle('hidden', !authenticated);
        if (!authenticated) {
            els.bookList.innerHTML = '<div class="shelf-placeholder"><span class="placeholder-icon">✳</span><p>Masuk untuk membuka rak bukumu.</p><small>Koleksi menunggumu di sini.</small></div>';
            els.resultLabel.textContent = 'Masuk untuk melihat katalog';
            els.totalCount.textContent = '—';
            els.mineCount.textContent = '—';
            els.stockCount.textContent = '—';
            resetBookForm();
        } else {
            els.resultLabel.textContent = 'Memuat koleksi…';
        }
    }

    function updateStats() {
        const mine = state.books.filter((book) => Number(book.user_id) === Number(state.user?.id));
        const totalStock = state.books.reduce((sum, book) => sum + (Number(book.stok) || 0), 0);
        els.totalCount.textContent = String(state.books.length).padStart(2, '0');
        els.mineCount.textContent = String(mine.length).padStart(2, '0');
        els.stockCount.textContent = String(totalStock).padStart(2, '0');
    }

    function renderBooks() {
        updateStats();
        const query = state.query.trim().toLocaleLowerCase('id-ID');
        const books = state.books.filter((book) => `${book.judul} ${book.penulis}`.toLocaleLowerCase('id-ID').includes(query));
        els.resultLabel.textContent = `${books.length} ${books.length === 1 ? 'buku ditemukan' : 'buku ditemukan'}`;

        if (!books.length) {
            const message = query ? 'Buku yang kamu cari belum ada.' : 'Rak ini masih kosong.';
            const hint = query ? 'Coba kata kunci lain.' : 'Tambahkan buku pertama ke koleksimu.';
            els.bookList.innerHTML = `<div class="shelf-placeholder"><span class="placeholder-icon">✳</span><p>${message}</p><small>${hint}</small></div>`;
            return;
        }

        els.bookList.innerHTML = books.map((book, index) => {
            const isOwner = Number(book.user_id) === Number(state.user?.id);
            const actions = isOwner ? `
                <div class="book-actions">
                    <button class="icon-button" type="button" data-edit-book="${Number(book.id)}" aria-label="Ubah ${escapeHtml(book.judul)}" title="Ubah">✎</button>
                    <button class="icon-button delete" type="button" data-delete-book="${Number(book.id)}" aria-label="Hapus ${escapeHtml(book.judul)}" title="Hapus">×</button>
                </div>` : '';
            return `<article class="book-card" style="animation-delay:${Math.min(index, 8) * 35}ms">
                <div class="book-card-top"><span class="book-kind ${isOwner ? 'owned' : ''}">${isOwner ? 'KOLEKSI SAYA' : 'KOLEKSI BERSAMA'}</span><span class="book-stock">${Number(book.stok)} eks.</span></div>
                <h3>${escapeHtml(book.judul)}</h3><p class="book-author">${escapeHtml(book.penulis)}</p>
                <div class="book-card-footer"><span class="book-owner">${isOwner ? 'TERSIMPAN DI RAKMU' : 'DARI RUANG BACA'}</span>${actions}</div>
            </article>`;
        }).join('');
    }

    async function loadBooks() {
        if (!state.token) return;
        try {
            state.books = await api('/buku');
            renderBooks();
        } catch (error) {
            if (state.token) showNotice(error.message, true);
        }
    }

    function resetBookForm() {
        state.editingId = null;
        els.bookForm.reset();
        els.formTitle.textContent = 'Tambah buku';
        els.formKicker.textContent = 'Isi informasi buku yang akan dicatat.';
        els.saveButton.textContent = 'Simpan buku';
        els.cancelEdit.classList.add('hidden');
    }

    function startEditing(bookId) {
        const book = state.books.find((item) => Number(item.id) === Number(bookId));
        if (!book || Number(book.user_id) !== Number(state.user?.id)) return;
        state.editingId = Number(book.id);
        els.bookTitle.value = book.judul;
        els.bookAuthor.value = book.penulis;
        els.bookStock.value = book.stok;
        els.formTitle.textContent = 'Ubah buku';
        els.formKicker.textContent = 'Perbarui informasi buku milikmu.';
        els.saveButton.textContent = 'Simpan perubahan';
        els.cancelEdit.classList.remove('hidden');
        els.bookPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        els.bookTitle.focus({ preventScroll: true });
    }

    els.tabs.forEach((tab) => tab.addEventListener('click', () => {
        const isRegister = tab.dataset.authTab === 'register';
        els.tabs.forEach((item) => {
            const selected = item === tab;
            item.classList.toggle('active', selected);
            item.setAttribute('aria-selected', String(selected));
        });
        els.loginForm.classList.toggle('hidden', isRegister);
        els.registerForm.classList.toggle('hidden', !isRegister);
        els.authTitle.textContent = isRegister ? 'Buat ruangmu.' : 'Selamat datang.';
        els.authSubtitle.textContent = isRegister ? 'Mulai kumpulkan bacaan favorit.' : 'Masuk untuk mengelola koleksi.';
    }));

    els.loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = event.submitter || els.loginForm.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const form = new FormData(els.loginForm);
            setSession(await api('/login', { method: 'POST', body: JSON.stringify(Object.fromEntries(form)) }));
            showNotice(`Selamat datang, ${state.user.name}.`);
            els.loginForm.reset();
        } catch (error) {
            showNotice(error.message, true);
        } finally {
            button.disabled = false;
        }
    });

    els.registerForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = event.submitter || els.registerForm.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const form = new FormData(els.registerForm);
            setSession(await api('/register', { method: 'POST', body: JSON.stringify(Object.fromEntries(form)) }));
            showNotice(`Akun siap. Selamat datang, ${state.user.name}.`);
            els.registerForm.reset();
        } catch (error) {
            showNotice(error.message, true);
        } finally {
            button.disabled = false;
        }
    });

    els.logout.addEventListener('click', async () => {
        try {
            await api('/logout', { method: 'POST' });
            clearSession();
            renderAuthState();
            showNotice('Kamu sudah keluar dari Ruang Baca.');
        } catch (error) {
            showNotice(error.message, true);
        }
    });

    els.addBook.addEventListener('click', () => {
        resetBookForm();
        els.bookTitle.focus();
        els.bookPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    els.cancelEdit.addEventListener('click', resetBookForm);
    els.search.addEventListener('input', () => {
        state.query = els.search.value;
        renderBooks();
    });

    els.bookForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = els.saveButton;
        button.disabled = true;
        try {
            const payload = {
                judul: els.bookTitle.value.trim(),
                penulis: els.bookAuthor.value.trim(),
                stok: Number(els.bookStock.value),
            };
            if (state.editingId) {
                await api(`/buku/${state.editingId}`, { method: 'PATCH', body: JSON.stringify(payload) });
                showNotice('Detail buku berhasil diperbarui.');
            } else {
                await api('/buku', { method: 'POST', body: JSON.stringify(payload) });
                showNotice('Buku baru berhasil ditambahkan ke rak.');
            }
            resetBookForm();
            await loadBooks();
        } catch (error) {
            showNotice(error.message, true);
        } finally {
            button.disabled = false;
        }
    });

    els.bookList.addEventListener('click', async (event) => {
        const editButton = event.target.closest('[data-edit-book]');
        const deleteButton = event.target.closest('[data-delete-book]');
        if (editButton) startEditing(editButton.dataset.editBook);
        if (deleteButton) {
            const bookId = Number(deleteButton.dataset.deleteBook);
            const book = state.books.find((item) => Number(item.id) === bookId);
            if (!book || !window.confirm(`Hapus “${book.judul}” dari koleksimu?`)) return;
            try {
                await api(`/buku/${bookId}`, { method: 'DELETE' });
                if (state.editingId === bookId) resetBookForm();
                showNotice('Buku berhasil dihapus dari koleksi.');
                await loadBooks();
            } catch (error) {
                showNotice(error.message, true);
            }
        }
    });

    if (state.token && !state.user) clearSession();
    renderAuthState();
    if (state.token) loadBooks();
})();
