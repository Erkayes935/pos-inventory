let authToken = localStorage.getItem('pos_token') || '';
let currentUser = JSON.parse(localStorage.getItem('pos_user') || 'null');
let products = new Array();
let categories = new Array();
let cart = new Array();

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
        saveSession(json.data.token, json.data.user);
        notify('Akun berhasil dibuat!');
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

    const isAdmin = currentUser.role === 'admin';
    document.getElementById('btn-inventory').classList.toggle('hidden', !isAdmin);
    document.getElementById('btn-report').classList.toggle('hidden', !isAdmin);

    switchTab('pos');
    fetchCategories();
    fetchProducts();
    renderCart();
}

function switchTab(tabName) {
    ['pos', 'inventory', 'report'].forEach(t => {
        document.getElementById('tab-' + t).classList.toggle('hidden', t !== tabName);
        const btn = document.getElementById('btn-' + t);
        if (!btn.classList.contains('hidden')) {
            btn.className = t === tabName
                ? 'bg-white text-indigo-700 font-semibold px-4 py-1.5 rounded-lg text-sm'
                : 'text-indigo-100 hover:bg-indigo-600 px-4 py-1.5 rounded-lg text-sm';
        }
    });
    if (tabName === 'report') fetchReport();
}
async function fetchCategories() {
    const res = await fetch('/api/categories', { headers: authHeaders() });
    if (res.status === 401) return handleLogout();
    const json = await res.json();
    categories = json.data;
    const select = document.getElementById('prod-cat');
    select.innerHTML = '<option value="">-- Pilih Kategori --</option>' +
        categories.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
}

async function fetchProducts(search = '') {
    const res = await fetch('/api/products?search=' + encodeURIComponent(search), { headers: authHeaders() });
    const json = await res.json();
    products = json.data;
    renderPosProducts();
    renderInventoryList();
}

function renderPosProducts() {
    const container = document.getElementById('pos-product-list');
    container.innerHTML = products.map(p => `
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
            <div class="flex items-center space-x-4">
                <span>${rupiah(p.price)}</span>
                <span class="font-bold ${p.stock <= 5 ? 'text-red-600' : 'text-emerald-600'}">Stok: ${p.stock}</span>
                <button onclick="restockProduct(${p.id}, '${p.name}')" class="bg-amber-500 hover:bg-amber-600 text-white text-xs px-3 py-1.5 rounded-lg font-semibold">+ Restock</button>
            </div>
        </div>
    `).join('');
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

function renderCart() {
    const list = document.getElementById('cart-list');
    const totalEl = document.getElementById('cart-total');
    if (cart.length === 0) {
        list.innerHTML = '<p class="text-sm text-slate-400 text-center py-8">Belum ada item dipilih.</p>';
        totalEl.textContent = 'Rp 0';
        return;
    }
    list.innerHTML = cart.map((item, idx) => `
        <div class="py-3 flex justify-between items-center">
            <div>
                <p class="text-sm font-semibold">${item.name}</p>
                <p class="text-xs text-slate-500">${rupiah(item.price)} x ${item.quantity}</p>
            </div>
            <div class="flex items-center space-x-2">
                <button onclick="updateQty(${idx}, -1)" class="w-6 h-6 bg-slate-200 rounded text-sm font-bold">-</button>
                <span class="text-sm font-semibold">${item.quantity}</span>
                <button onclick="updateQty(${idx}, 1)" class="w-6 h-6 bg-slate-200 rounded text-sm font-bold">+</button>
            </div>
        </div>
    `).join('');
    const total = cart.reduce((sum, i) => sum + (i.price * i.quantity), 0);
    totalEl.textContent = rupiah(total);
}

async function checkout() {
    if (cart.length === 0) return;
    const btn = document.getElementById('btn-checkout');
    btn.disabled = true;
    btn.textContent = 'Memproses...';
    try {
        const res = await fetch('/api/orders', {
            method: 'POST',
            headers: authHeaders(),
            body: JSON.stringify({
                payment_method: document.getElementById('payment-method').value,
                items: cart.map(i => ({ product_id: i.product_id, quantity: i.quantity }))
            })
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.message || 'Transaksi gagal');
        notify('Transaksi sukses! Invoice: ' + json.data.invoice_number);
        cart = new Array();
        renderCart();
        await fetchProducts();
    } catch (e) {
        notify(e.message, true);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Bayar & Cetak Struk';
    }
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

async function fetchReport() {
    const res = await fetch('/api/reports/summary', { headers: authHeaders() });
    const json = await res.json();
    if (!res.ok) return notify(json.message || 'Akses ditolak', true);
    const d = json.data;
    document.getElementById('rep-revenue').textContent = rupiah(d.total_revenue);
    document.getElementById('rep-tx').textContent = d.total_transactions + ' Transaksi';
    document.getElementById('rep-top').innerHTML = d.top_products.map(i =>
        `<li class="py-2.5 flex justify-between"><span>${i.product ? i.product.name : '-'}</span><span class="font-bold text-indigo-600">${i.total_sold} terjual</span></li>`
    ).join('');
    document.getElementById('rep-low').innerHTML = d.low_stock_alerts.map(i =>
        `<li class="py-2.5 flex justify-between"><span>${i.name} (${i.sku})</span><span class="bg-red-100 text-red-700 px-2 py-0.5 rounded text-xs font-bold">Sisa: ${i.stock}</span></li>`
    ).join('');
}

initApp();
