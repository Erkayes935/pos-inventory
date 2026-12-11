let authToken = localStorage.getItem('pos_token') || '';
let currentUser = JSON.parse(localStorage.getItem('pos_user') || 'null');
let products = [];
let categories = [];
let orders = [];
let cart = [];
let otpSentOnRegister = false;

const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

function authHeaders() {
    return {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'Authorization': 'Bearer ' + authToken
    };
}

function notify(msg, isError = false) {
    const box = document.getElementById('alert-box');
    const content = document.getElementById('alert-content');
    box.classList.remove('hidden');
    content.className = isError
        ? 'border px-4 py-3 rounded-lg text-sm font-medium bg-red-100 border-red-400 text-red-700'
        : 'border px-4 py-3 rounded-lg text-sm font-medium bg-emerald-100 border-emerald-400 text-emerald-700';
    content.textContent = msg;
    setTimeout(() => box.classList.add('hidden'), 4000);
}

function toggleAuthMode(mode) {
    const isLogin = mode === 'login';
    document.getElementById('form-login').classList.toggle('hidden', !isLogin);
    document.getElementById('form-register').classList.toggle('hidden', isLogin);
    document.getElementById('tab-auth-login').className = isLogin
        ? 'w-1/2 py-2 border-b-2 border-indigo-600 text-indigo-700'
        : 'w-1/2 py-2 text-slate-400';
    document.getElementById('tab-auth-register').className = !isLogin
        ? 'w-1/2 py-2 border-b-2 border-indigo-600 text-indigo-700'
        : 'w-1/2 py-2 text-slate-400';
}

async function handleLogin(e) {
    e.preventDefault();
    const res = await fetch('/api/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
            email: document.getElementById('login-email').value,
            password: document.getElementById('login-password').value
        })
    });
    const json = await res.json();
    if (res.ok) {
        saveSession(json.data.token, json.data.user);
        notify('Selamat datang, ' + json.data.user.name + '!');
    } else {
        notify(json.message || 'Login gagal', true);
    }
}

async function handleRegister(e) {
    e.preventDefault();
    const res = await fetch('/api/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
            name: document.getElementById('reg-name').value,
            email: document.getElementById('reg-email').value,
            password: document.getElementById('reg-password').value,
            role: document.getElementById('reg-role').value
        })
    });
    const json = await res.json();
    if (res.ok) {
    otpSentOnRegister = true;
    saveSession(json.data.token, json.data.user);
    notify('Akun berhasil dibuat! Cek kode verifikasi di log.');
    } else {
        notify(json.message || 'Registrasi gagal', true);
    }
}

function saveSession(token, user) {
    authToken = token;
    currentUser = user;
    localStorage.setItem('pos_token', token);
    localStorage.setItem('pos_user', JSON.stringify(user));
    initApp();
}

async function handleLogout() {
    await fetch('/api/logout', { method: 'POST', headers: authHeaders() });
    localStorage.removeItem('pos_token');
    localStorage.removeItem('pos_user');
    authToken = '';
    currentUser = null;
    document.getElementById('app-screen').classList.add('hidden');
    document.getElementById('auth-screen').classList.remove('hidden');
    notify('Berhasil logout');
}

function initApp() {
    if (!authToken || !currentUser) {
        document.getElementById('auth-screen').classList.remove('hidden');
        document.getElementById('app-screen').classList.add('hidden');
        return;
    }

    document.getElementById('auth-screen').classList.add('hidden');
    document.getElementById('app-screen').classList.remove('hidden');
    document.getElementById('user-badge').textContent = `${currentUser.name} (${currentUser.role.toUpperCase()})`;

    const isVerified = Boolean(currentUser.email_verified_at);
    document.getElementById('verify-badge').classList.toggle('hidden', !isVerified);
    document.getElementById('btn-verify-email').classList.toggle('hidden', isVerified);

    const isAdmin = currentUser.role === 'admin';
    document.getElementById('btn-inventory').classList.toggle('hidden', !isAdmin);
    document.getElementById('btn-report').classList.toggle('hidden', !isAdmin);

    switchTab('pos');
    fetchCategories();
    fetchProducts();
    renderCart();
    toggleCashInput();
}


function switchTab(tabName) {
    ['pos', 'history', 'inventory', 'report'].forEach(t => {
        document.getElementById('tab-' + t).classList.toggle('hidden', t !== tabName);
        const btn = document.getElementById('btn-' + t);
        if (!btn.classList.contains('hidden')) {
            btn.className = t === tabName
                ? 'bg-white text-indigo-700 font-semibold px-4 py-1.5 rounded-lg text-sm'
                : 'text-indigo-100 hover:bg-indigo-600 px-4 py-1.5 rounded-lg text-sm';
        }
    });
    if (tabName === 'history') fetchOrders();
    if (tabName === 'report') fetchReport();
}
async function fetchCategories() {
    const res = await fetch('/api/categories', { headers: authHeaders() });
    if (res.status === 401) return handleLogout();
    const json = await res.json();
    categories = json.data;

    const options = categories.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
    document.getElementById('prod-cat').innerHTML = '<option value="">-- Pilih Kategori --</option>' + options;
    document.getElementById('filter-category').innerHTML = '<option value="">Semua Kategori</option>' + options;
    document.getElementById('edit-prod-cat').innerHTML = options;
    renderCategoryList();
}

function renderCategoryList() {
    const container = document.getElementById('category-list');
    if (!container) return;
    if (categories.length === 0) {
        container.innerHTML = '<p class="text-sm text-slate-400 py-4 text-center">Belum ada kategori.</p>';
        return;
    }
    container.innerHTML = categories.map(c => `
        <div class="py-3 flex flex-wrap justify-between items-center gap-2 text-sm">
            <div>
                <span class="font-bold text-slate-800">${c.name}</span>
                <span class="text-slate-400 ml-2">${c.description || ''}</span>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="openEditCatModal(${c.id})" class="bg-amber-500 hover:bg-amber-600 text-white text-xs px-3 py-1.5 rounded-lg font-semibold">Edit</button>
                <button onclick="deleteCategory(${c.id}, '${c.name.replace(/'/g, "\\'")}')" class="bg-red-500 hover:bg-red-600 text-white text-xs px-3 py-1.5 rounded-lg font-semibold">Hapus</button>
            </div>
        </div>
    `).join('');
}

function openEditCatModal(catId) {
    const c = categories.find(item => item.id === catId);
    if (!c) return;
    document.getElementById('edit-cat-id').value = c.id;
    document.getElementById('edit-cat-name').value = c.name;
    document.getElementById('edit-cat-desc').value = c.description || '';
    const modal = document.getElementById('modal-edit-category');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEditCatModal() {
    const modal = document.getElementById('modal-edit-category');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function updateCategory(e) {
    e.preventDefault();
    const id = document.getElementById('edit-cat-id').value;
    const res = await fetch(`/api/categories/${id}`, {
        method: 'PUT',
        headers: authHeaders(),
        body: JSON.stringify({
            name: document.getElementById('edit-cat-name').value,
            description: document.getElementById('edit-cat-desc').value
        })
    });
    const json = await res.json();
    if (res.ok) {
        notify(json.message || 'Kategori diperbarui');
        closeEditCatModal();
        await fetchCategories();
        await fetchProducts();
    } else {
        notify(json.message || 'Gagal memperbarui kategori', true);
    }
}

async function deleteCategory(id, name) {
    if (!confirm(`Yakin ingin menghapus kategori "${name}"?`)) return;
    const res = await fetch(`/api/categories/${id}`, {
        method: 'DELETE',
        headers: authHeaders()
    });
    const json = await res.json();
    if (res.ok) {
        notify(json.message || 'Kategori dihapus');
        await fetchCategories();
        await fetchProducts();
    } else {
        notify(json.message || 'Gagal menghapus kategori (pastikan tidak ada produk di kategori ini)', true);
    }
}

async function fetchProducts() {
    const res = await fetch('/api/products', { headers: authHeaders() });
    const json = await res.json();
    products = json.data;
    renderPosProducts();
    renderInventoryList();
}

function renderPosProducts() {
    const container = document.getElementById('pos-product-list');
    const keyword = (document.getElementById('search-input')?.value || '').toLowerCase();
    const selectedCat = document.getElementById('filter-category')?.value || '';

    const filtered = products.filter(p => {
        const matchText = p.name.toLowerCase().includes(keyword) || (p.sku && p.sku.toLowerCase().includes(keyword));
        const matchCat = selectedCat === '' || String(p.category_id) === String(selectedCat);
        return matchText && matchCat;
    });

    if (filtered.length === 0) {
        container.innerHTML = '<p class="col-span-full text-center text-sm text-slate-400 py-8">Produk tidak ditemukan.</p>';
        return;
    }

    container.innerHTML = filtered.map(p => `
        <div onclick="addToCart(${p.id})" class="border rounded-xl p-4 transition flex flex-col justify-between bg-slate-50 ${p.stock <= 0 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:border-indigo-500 hover:shadow'}">
            <div>
                <span class="text-xs text-indigo-600 font-semibold">${p.category ? p.category.name : 'Umum'}</span>
                <h3 class="font-bold text-slate-800 mt-1">${p.name}</h3>
                <p class="text-xs text-slate-400">${p.sku}</p>
            </div>
            <div class="mt-4 flex justify-between items-end">
                <span class="font-bold text-indigo-700">${rupiah(p.price)}</span>
                <span class="text-xs px-2 py-0.5 rounded-full font-medium ${p.stock <= 5 ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700'}">Stok: ${p.stock}</span>
            </div>
        </div>
    `).join('');
}

function renderInventoryList() {
    const container = document.getElementById('inventory-list');
    container.innerHTML = products.map(p => `
        <div class="py-3 flex flex-wrap justify-between items-center gap-2 text-sm">
            <div>
                <span class="font-mono text-xs bg-slate-200 px-2 py-0.5 rounded mr-2">${p.sku}</span>
                <span class="font-bold">${p.name}</span>
                <span class="text-slate-400 ml-2">(${p.category ? p.category.name : '-'})</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="mr-2">${rupiah(p.price)}</span>
                <span class="font-bold mr-2 ${p.stock <= 5 ? 'text-red-600' : 'text-emerald-600'}">Stok: ${p.stock}</span>
                <button onclick="restockProduct(${p.id}, '${p.name.replace(/'/g, "\\'")}')" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs px-3 py-1.5 rounded-lg font-semibold">+ Restock</button>
                <button onclick="openEditModal(${p.id})" class="bg-amber-500 hover:bg-amber-600 text-white text-xs px-3 py-1.5 rounded-lg font-semibold">Edit</button>
                <button onclick="deleteProduct(${p.id}, '${p.name.replace(/'/g, "\\'")}')" class="bg-red-500 hover:bg-red-600 text-white text-xs px-3 py-1.5 rounded-lg font-semibold">Hapus</button>
            </div>
        </div>
    `).join('');
}

function openEditModal(productId) {
    const p = products.find(item => item.id === productId);
    if (!p) return;
    document.getElementById('edit-prod-id').value = p.id;
    document.getElementById('edit-prod-cat').value = p.category_id;
    document.getElementById('edit-prod-sku').value = p.sku;
    document.getElementById('edit-prod-name').value = p.name;
    document.getElementById('edit-prod-price').value = p.price;
    document.getElementById('edit-prod-stock').value = p.stock;
    const modal = document.getElementById('modal-edit-product');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEditModal() {
    const modal = document.getElementById('modal-edit-product');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function updateProduct(e) {
    e.preventDefault();
    const id = document.getElementById('edit-prod-id').value;
    const res = await fetch(`/api/products/${id}`, {
        method: 'PUT',
        headers: authHeaders(),
        body: JSON.stringify({
            category_id: document.getElementById('edit-prod-cat').value,
            sku: document.getElementById('edit-prod-sku').value,
            name: document.getElementById('edit-prod-name').value,
            price: document.getElementById('edit-prod-price').value,
            stock: document.getElementById('edit-prod-stock').value
        })
    });
    const json = await res.json();
    if (res.ok) {
        notify(json.message || 'Produk berhasil diperbarui');
        closeEditModal();
        await fetchProducts();
    } else {
        notify(json.message || 'Gagal memperbarui produk', true);
    }
}

async function deleteProduct(id, name) {
    if (!confirm(`Yakin ingin menghapus produk "${name}"?`)) return;
    const res = await fetch(`/api/products/${id}`, {
        method: 'DELETE',
        headers: authHeaders()
    });
    const json = await res.json();
    if (res.ok) {
        notify(json.message || 'Produk berhasil dihapus');
        await fetchProducts();
    } else {
        notify(json.message || 'Gagal menghapus produk', true);
    }
}
function addToCart(productId) {
    const p = products.find(item => item.id === productId);
    if (!p || p.stock <= 0) return;
    const existing = cart.find(i => i.product_id === p.id);
    if (existing) {
        if (existing.quantity < p.stock) existing.quantity++;
        else notify('Stok maksimal tercapai!', true);
    } else {
        cart.push({ product_id: p.id, name: p.name, price: p.price, quantity: 1, max: p.stock });
    }
    renderCart();
}

function updateQty(index, delta) {
    const item = cart[index];
    const next = item.quantity + delta;
    if (next <= 0) cart.splice(index, 1);
    else if (next <= item.max) item.quantity = next;
    renderCart();
}

function getCartSubtotal() {
    return cart.reduce((sum, i) => sum + (i.price * i.quantity), 0);
}

function getDiscountAmount() {
    const raw = Math.max(0, Number(document.getElementById('discount-amount')?.value || 0));
    return Math.min(raw, getCartSubtotal());
}

function getCartTotal() {
    return Math.max(0, getCartSubtotal() - getDiscountAmount());
}

function renderCart() {
    const list = document.getElementById('cart-list');
    const totalEl = document.getElementById('cart-total');
    if (cart.length === 0) {
        list.innerHTML = '<p class="text-sm text-slate-400 py-6 text-center">Belum ada item dipilih.</p>';
        totalEl.textContent = 'Rp 0';
        calculateChange();
        return;
    }
    list.innerHTML = cart.map((item, idx) => `
        <div class="py-2.5 flex justify-between items-center text-sm">
            <div>
                <p class="font-semibold text-slate-800">${item.name}</p>
                <p class="text-xs text-slate-500">${rupiah(item.price)} x ${item.quantity}</p>
            </div>
            <div class="flex items-center space-x-2">
                <button onclick="updateQty(${idx}, -1)" class="w-7 h-7 bg-slate-200 rounded font-bold hover:bg-slate-300">-</button>
                <span class="w-6 text-center font-semibold">${item.quantity}</span>
                <button onclick="updateQty(${idx}, 1)" class="w-7 h-7 bg-slate-200 rounded font-bold hover:bg-slate-300">+</button>
            </div>
        </div>
    `).join('');
    totalEl.textContent = rupiah(getCartTotal());
    calculateChange();
}

function toggleCashInput() {
    const method = document.getElementById('payment-method').value;
    const cashBox = document.getElementById('cash-payment-box');
    cashBox.classList.toggle('hidden', method !== 'cash');
    calculateChange();
}

function calculateChange() {
    const total = getCartTotal();
    const paid = Number(document.getElementById('paid-amount')?.value || 0);
    const changeEl = document.getElementById('change-amount');
    if (!changeEl) return;

    if (paid === 0 && total > 0) {
        changeEl.textContent = 'Rp 0';
        changeEl.className = 'text-slate-500';
        return;
    }

    const diff = paid - total;
    if (diff < 0) {
        changeEl.textContent = 'Kurang ' + rupiah(Math.abs(diff));
        changeEl.className = 'text-red-600 font-bold';
    } else {
        changeEl.textContent = rupiah(diff);
        changeEl.className = 'text-emerald-600 font-bold';
    }
}

async function checkout() {
    if (cart.length === 0) return;

    const method = document.getElementById('payment-method').value;
    const discountAmount = getDiscountAmount();
    const total = getCartTotal();
    const paidInput = Number(document.getElementById('paid-amount')?.value || 0);
    const paidAmount = method === 'cash'
        ? (paidInput > 0 ? paidInput : total)
        : 0;

    if (method === 'cash' && paidInput > 0 && paidInput < total) {
        notify('Uang tunai yang diterima kurang dari total belanja!', true);
        return;
    }

    const btn = document.getElementById('btn-checkout');
    btn.disabled = true;
    btn.textContent = 'Memproses...';

    try {
        const res = await fetch('/api/orders', {
            method: 'POST',
            headers: authHeaders(),
            body: JSON.stringify({
                payment_method: method,
                discount_amount: discountAmount,
                paid_amount: paidAmount,
                items: cart.map(i => ({ product_id: i.product_id, quantity: i.quantity }))
            })
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.message || 'Transaksi gagal');

        const order = json.data;
        cart = [];
        document.getElementById('paid-amount').value = '';
        document.getElementById('discount-amount').value = '0';
        renderCart();
        await fetchProducts();

        if (method === 'midtrans') {
            if (!order.snap_token || !window.snap) {
                throw new Error('Snap belum siap. Cek MIDTRANS_CLIENT_KEY & config:clear.');
            }
            window.snap.pay(order.snap_token, {
                onSuccess: () => {
                    notify('Pembayaran diterima! Menunggu konfirmasi webhook.');
                    showReceiptModal({ ...order, payment_status: 'paid' });
                },
                onPending: () => {
                    notify('Menunggu pembayaran diselesaikan.');
                    showReceiptModal(order);
                },
                onError: () => notify('Pembayaran Midtrans gagal.', true),
                onClose: () => showReceiptModal(order)
            });
            return;
        }

        notify('Transaksi sukses! Invoice: ' + order.invoice_number);
        showReceiptModal(order);
    } catch (e) {
        notify(e.message, true);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Bayar & Cetak Struk';
    }
}

async function fetchOrders(page = 1) {
    const keyword = document.getElementById('search-invoice')?.value || '';
    const params = new URLSearchParams({ page });
    if (keyword) params.append('search', keyword);

    const res = await fetch('/api/orders?' + params.toString(), { headers: authHeaders() });
    if (!res.ok) return;
    const json = await res.json();
    const paginated = json.data;
    orders = paginated.data || [];

    renderOrdersList();
    renderPagination('orders-pagination', paginated, 'fetchOrders');
}

function renderOrdersList() {
    const container = document.getElementById('orders-list');
    if (!container) return;

    if (orders.length === 0) {
        container.innerHTML = '<p class="text-sm text-slate-400 py-8 text-center">Belum ada riwayat transaksi.</p>';
        return;
    }

    container.innerHTML = orders.map(o => `
        <div class="py-3.5 flex flex-wrap justify-between items-center gap-3 text-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-mono font-bold text-indigo-700">${o.invoice_number}</span>
                    <span class="text-xs uppercase bg-slate-200 px-2 py-0.5 rounded font-semibold">${o.payment_method}</span>
                </div>
                <p class="text-xs text-slate-500 mt-1">${new Date(o.created_at).toLocaleString('id-ID')} • Kasir: ${o.user ? o.user.name : '-'}</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="font-bold text-slate-800">${rupiah(o.total_amount)}</span>
                <button onclick="openReceiptById(${o.id})" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs px-3 py-1.5 rounded-lg font-semibold">Lihat Struk</button>
            </div>
        </div>
    `).join('');
}

function openReceiptById(orderId) {
    const order = orders.find(o => o.id === orderId);
    if (order) showReceiptModal(order);
}

function showReceiptModal(order) {
    const total = Number(order.total_amount || 0);
    const discount = Number(order.discount_amount || 0);
    const paid = Number(order.paid_amount ?? total);
    const change = Number(order.change_amount ?? Math.max(0, paid - total));

    document.getElementById('rec-invoice').textContent = order.invoice_number;
    document.getElementById('rec-date').textContent = new Date(order.created_at || Date.now()).toLocaleString('id-ID');
    document.getElementById('rec-cashier').textContent = order.user ? order.user.name : (currentUser ? currentUser.name : 'Kasir');
    document.getElementById('rec-method').textContent = order.payment_method;
    document.getElementById('rec-status').textContent = order.payment_status || 'paid';
    document.getElementById('rec-discount').textContent = rupiah(discount);
    document.getElementById('rec-total').textContent = rupiah(total);
    document.getElementById('rec-paid').textContent = rupiah(paid);
    document.getElementById('rec-change').textContent = rupiah(change);

    const emeterai = document.getElementById('rec-emeterai');
    if (emeterai) {
        const showEmeterai = total > 5000000;
        emeterai.classList.toggle('hidden', !showEmeterai);
        emeterai.classList.toggle('flex', showEmeterai);
    }
    document.getElementById('rec-items').innerHTML = (order.items || []).map(item => `
        <div class="flex justify-between text-xs">
            <div>
                <p class="font-semibold text-slate-800">${item.product ? item.product.name : 'Produk'}</p>
                <p class="text-slate-500">${item.quantity} x ${rupiah(item.unit_price)}</p>
            </div>
            <span class="font-semibold text-slate-800">${rupiah(item.subtotal)}</span>
        </div>
    `).join('');

    const modal = document.getElementById('modal-receipt');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeReceiptModal() {
    const modal = document.getElementById('modal-receipt');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function renderPagination(containerId, paginatedData, fnName) {
    const container = document.getElementById(containerId);
    if (!container) return;

    const { current_page, last_page, total } = paginatedData;
    if (!total || last_page <= 1) {
        container.innerHTML = total ? `<span>Total: <b>${total}</b> data</span><span></span>` : '';
        return;
    }

    container.innerHTML = `
        <span>Halaman <b>${current_page}</b> dari <b>${last_page}</b> (Total ${total} data)</span>
        <div class="flex gap-2">
            <button onclick="${fnName}(${current_page - 1})" ${current_page <= 1 ? 'disabled' : ''} class="px-3 py-1 rounded border bg-white hover:bg-slate-100 disabled:opacity-40 font-semibold">Prev</button>
            <button onclick="${fnName}(${current_page + 1})" ${current_page >= last_page ? 'disabled' : ''} class="px-3 py-1 rounded border bg-white hover:bg-slate-100 disabled:opacity-40 font-semibold">Next</button>
        </div>
    `;
}

async function createCategory(e) {
    e.preventDefault();
    const res = await fetch('/api/categories', {
        method: 'POST',
        headers: authHeaders(),
        body: JSON.stringify({
            name: document.getElementById('cat-name').value,
            description: document.getElementById('cat-desc').value
        })
    });
    const json = await res.json();
    if (res.ok) {
        notify(json.message);
        e.target.reset();
        await fetchCategories();
    } else notify(json.message || 'Gagal menambah kategori', true);
}

async function createProduct(e) {
    e.preventDefault();
    const res = await fetch('/api/products', {
        method: 'POST',
        headers: authHeaders(),
        body: JSON.stringify({
            category_id: document.getElementById('prod-cat').value,
            sku: document.getElementById('prod-sku').value,
            name: document.getElementById('prod-name').value,
            price: document.getElementById('prod-price').value,
            stock: document.getElementById('prod-stock').value
        })
    });
    const json = await res.json();
    if (res.ok) {
        notify(json.message);
        e.target.reset();
        await fetchProducts();
    } else notify(json.message || 'Gagal menambah produk', true);
}

async function restockProduct(id, name) {
    const qty = prompt(`Masukkan jumlah stok masuk untuk "${name}":`, '10');
    if (!qty || isNaN(qty) || Number(qty) <= 0) return;
    const res = await fetch(`/api/products/${id}/restock`, {
        method: 'POST',
        headers: authHeaders(),
        body: JSON.stringify({ quantity: Number(qty), note: 'Restock dari Web UI' })
    });
    const json = await res.json();
    if (res.ok) {
        notify(json.message);
        await fetchProducts();
    } else notify(json.message || 'Akses ditolak', true);
}
function resetReportFilter() {
    document.getElementById('rep-start').value = '';
    document.getElementById('rep-end').value = '';
    fetchReport();
}

async function fetchReport() {
    const start = document.getElementById('rep-start')?.value || '';
    const end = document.getElementById('rep-end')?.value || '';
    const params = (start && end) ? `?start_date=${start}&end_date=${end}` : '';

    const resSummary = await fetch('/api/reports/summary' + params, { headers: authHeaders() });
    const json = await resSummary.json();
    if (!resSummary.ok) return notify(json.message || 'Akses ditolak', true);

    const d = json.data;
    document.getElementById('rep-revenue').textContent = rupiah(d.total_revenue);
    document.getElementById('rep-tx').textContent = d.total_transactions + ' Transaksi';
    document.getElementById('rep-top').innerHTML = d.top_products.length
        ? d.top_products.map(i => `<li class="py-2.5 flex justify-between"><span>${i.product ? i.product.name : '-'}</span><span class="font-bold text-indigo-600">${i.total_sold} terjual</span></li>`).join('')
        : '<li class="py-4 text-center text-slate-400">Belum ada data penjualan.</li>';

    document.getElementById('rep-low').innerHTML = d.low_stock_alerts.length
        ? d.low_stock_alerts.map(i => `<li class="py-2.5 flex justify-between"><span>${i.name} (${i.sku})</span><span class="bg-red-100 text-red-700 px-2 py-0.5 rounded text-xs font-bold">Sisa: ${i.stock}</span></li>`).join('')
        : '<li class="py-4 text-center text-slate-400">Semua stok aman.</li>';

    await fetchMovements(1);
}

async function fetchMovements(page = 1) {
    const type = document.getElementById('movement-type')?.value || '';
    const params = new URLSearchParams({ page });
    if (type) params.append('type', type);

    const res = await fetch('/api/reports/stock-movements?' + params.toString(), { headers: authHeaders() });
    if (!res.ok) return;

    const json = await res.json();
    const paginated = json.data;
    const movList = paginated.data || [];

    document.getElementById('rep-movements').innerHTML = movList.length
        ? movList.map(m => {
            const isIn = m.type === 'in';
            return `
            <div class="py-2.5 flex flex-wrap justify-between items-center gap-2">
                <div>
                    <span class="px-2 py-0.5 rounded text-xs font-bold mr-2 ${isIn ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}">
                        ${isIn ? '+ MASUK' : '- KELUAR'} (${m.quantity})
                    </span>
                    <span class="font-semibold text-slate-800">${m.product ? m.product.name : 'Produk Dihapus'}</span>
                    <span class="text-xs text-slate-500 ml-2">${m.note || ''}</span>
                </div>
                <span class="text-xs text-slate-400">${new Date(m.created_at).toLocaleString('id-ID')}</span>
            </div>`;
        }).join('')
        : '<p class="py-4 text-center text-slate-400">Belum ada mutasi stok.</p>';

    renderPagination('movements-pagination', paginated, 'fetchMovements');
}

async function downloadReport(format) {
    const start = document.getElementById('rep-start')?.value || '';
    const end = document.getElementById('rep-end')?.value || '';
    const query = new URLSearchParams({ format });
    if (start && end) {
        query.append('start_date', start);
        query.append('end_date', end);
    }

    try {
        const res = await fetch('/api/reports/export?' + query.toString(), {
            headers: { 'Authorization': 'Bearer ' + authToken }
        });
        if (!res.ok) throw new Error('Gagal mengunduh laporan');

        const blob = await res.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `laporan-penjualan-${new Date().toISOString().slice(0, 10)}.${format}`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        window.URL.revokeObjectURL(url);
        notify(`Laporan ${format.toUpperCase()} berhasil diunduh!`);
    } catch (e) {
        notify(e.message, true);
    }
}

function openChangePwModal() {
    const modal = document.getElementById('modal-change-pw');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeChangePwModal() {
    const modal = document.getElementById('modal-change-pw');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function handleChangePassword(e) {
    e.preventDefault();
    const res = await fetch('/api/change-password', {
        method: 'POST',
        headers: authHeaders(),
        body: JSON.stringify({
            current_password: document.getElementById('pw-current').value,
            new_password: document.getElementById('pw-new').value,
            new_password_confirmation: document.getElementById('pw-confirm').value
        })
    });
    const json = await res.json();
    if (res.ok) {
        notify(json.message);
        e.target.reset();
        closeChangePwModal();
    } else {
        notify(json.message || 'Gagal mengganti password', true);
    }
}

function openVerifyModal() {
    const modal = document.getElementById('modal-verify-email');
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    if (!otpSentOnRegister) {
        resendVerificationCode();
        otpSentOnRegister = true;
    }
}


function closeVerifyModal() {
    const modal = document.getElementById('modal-verify-email');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function resendVerificationCode() {
    const res = await fetch('/api/email/send-verification', {
        method: 'POST',
        headers: authHeaders()
    });
    const json = await res.json();
    notify(json.message, !res.ok);
}

async function handleVerifyEmail(e) {
    e.preventDefault();
    const res = await fetch('/api/email/verify', {
        method: 'POST',
        headers: authHeaders(),
        body: JSON.stringify({ code: document.getElementById('otp-code').value })
    });
    const json = await res.json();
    if (res.ok) {
        notify(json.message);
        e.target.reset();
        closeVerifyModal();
        saveSession(authToken, json.data);
    } else {
        notify(json.message || 'Kode salah', true);
    }
}

initApp();
