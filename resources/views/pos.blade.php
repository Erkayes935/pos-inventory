<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS & Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script
        src="{{ config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('services.midtrans.client_key') }}">
    </script>
</head>
<body class="bg-slate-100 text-slate-800 font-sans">

    <div id="alert-box" class="hidden fixed top-4 right-4 z-50 max-w-md shadow-lg">
        <div id="alert-content" class="border px-4 py-3 rounded-lg text-sm font-medium"></div>
    </div>

    <div id="auth-screen" class="min-h-screen flex items-center justify-center px-4">
        <div class="bg-white p-8 rounded-2xl shadow-md w-full max-w-md">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-indigo-700">POS & Inventory</h1>
                <p class="text-sm text-slate-500 mt-1">Masuk untuk mulai mengelola toko atau kasir</p>
            </div>
            <div class="flex border-b mb-5 text-sm font-semibold">
                <button onclick="toggleAuthMode('login')" id="tab-auth-login" class="w-1/2 py-2 border-b-2 border-indigo-600 text-indigo-700">Login</button>
                <button onclick="toggleAuthMode('register')" id="tab-auth-register" class="w-1/2 py-2 text-slate-400">Daftar Akun Baru</button>
            </div>
            <form id="form-login" onsubmit="handleLogin(event)" class="space-y-4">
                <div>
                    <label class="text-xs font-semibold text-slate-600">Email</label>
                    <input type="email" id="login-email" required placeholder="admin@toko.com" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Password</label>
                    <input type="password" id="login-password" required placeholder="Minimal 6 karakter" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-lg text-sm">Masuk Sekarang</button>
            </form>
            <form id="form-register" onsubmit="handleRegister(event)" class="hidden space-y-4">
                <div>
                    <label class="text-xs font-semibold text-slate-600">Nama Lengkap</label>
                    <input type="text" id="reg-name" required placeholder="Budi Santoso" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Email</label>
                    <input type="email" id="reg-email" required placeholder="budi@toko.com" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Password</label>
                    <input type="password" id="reg-password" required placeholder="Minimal 6 karakter" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Peran (Role)</label>
                    <select id="reg-role" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                        <option value="admin">Admin (Akses Penuh)</option>
                        <option value="cashier">Kasir (Hanya Transaksi POS)</option>
                    </select>
                </div>
                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-lg text-sm">Buat Akun & Masuk</button>
            </form>
        </div>
    </div>

    <div id="app-screen" class="hidden">
        <nav class="bg-indigo-700 text-white shadow-md">
            <div class="max-w-7xl mx-auto px-4 py-4 flex flex-wrap justify-between items-center gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xl font-bold tracking-wide">POS & Inventory</span>
                    <span id="user-badge" class="text-xs bg-indigo-500 px-2.5 py-0.5 rounded-full font-medium"></span>
                    <span id="verify-badge" class="hidden text-xs bg-emerald-500 px-2 py-0.5 rounded-full font-semibold">✓ Verified</span>
                    <button id="btn-verify-email" onclick="openVerifyModal()" class="hidden text-xs bg-amber-400 hover:bg-amber-500 text-slate-900 px-2.5 py-0.5 rounded-full font-bold">! Verifikasi Email</button>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button onclick="switchTab('pos')" id="btn-pos" class="bg-white text-indigo-700 font-semibold px-4 py-1.5 rounded-lg text-sm">Kasir (POS)</button>
                    <button onclick="switchTab('history')" id="btn-history" class="text-indigo-100 hover:bg-indigo-600 px-4 py-1.5 rounded-lg text-sm">Riwayat</button>
                    <button onclick="switchTab('inventory')" id="btn-inventory" class="text-indigo-100 hover:bg-indigo-600 px-4 py-1.5 rounded-lg text-sm">Stok & Produk</button>
                    <button onclick="switchTab('report')" id="btn-report" class="text-indigo-100 hover:bg-indigo-600 px-4 py-1.5 rounded-lg text-sm">Laporan</button>
                    <button onclick="openChangePwModal()" class="bg-indigo-800 hover:bg-indigo-900 text-indigo-100 px-3 py-1.5 rounded-lg text-xs font-semibold">Ganti Password</button>
                    <button onclick="handleLogout()" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1.5 rounded-lg text-sm font-semibold">Logout</button>
                </div>
            </div>
        </nav>


        <main class="max-w-7xl mx-auto px-4 py-6">
            <div id="tab-pos" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white p-5 rounded-xl shadow-sm">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-4">
                        <h2 class="text-lg font-bold text-slate-700">Pilih Produk</h2>
                        <div class="flex flex-wrap gap-2">
                            <select id="filter-category" onchange="renderPosProducts()" class="border rounded-lg px-3 py-1.5 text-sm bg-white">
                                <option value="">Semua Kategori</option>
                            </select>
                            <input type="text" id="search-input" oninput="renderPosProducts()" placeholder="Cari nama / SKU..." class="border rounded-lg px-3 py-1.5 text-sm w-52">
                        </div>
                    </div>
                    <div id="pos-product-list" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4"></div>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm h-fit">
                    <h2 class="text-lg font-bold text-slate-700 border-b pb-3">Keranjang Transaksi</h2>
                    <div id="cart-list" class="divide-y max-h-72 overflow-y-auto my-2"></div>
                    <div class="border-t pt-4 mt-4 space-y-3">
                        <div>
                            <label class="text-xs font-semibold text-slate-600">Diskon (Rp)</label>
                            <input type="number" id="discount-amount" min="0" value="0" oninput="renderCart()" class="w-full border rounded-lg px-3 py-1.5 text-sm mt-1 bg-white">
                        </div>
                        <div class="flex justify-between font-bold text-lg">
                            <span>Total</span>
                            <span id="cart-total" class="text-indigo-700">Rp 0</span>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-600">Metode Pembayaran</label>
                            <select id="payment-method" onchange="toggleCashInput()" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                                <option value="cash">Tunai (Cash)</option>
                                <option value="midtrans">Non-Tunai (Midtrans)</option>
                            </select>
                        </div>
                        <div id="cash-payment-box" class="space-y-2 bg-slate-50 p-3 rounded-lg border">
                            <div>
                                <label class="text-xs font-semibold text-slate-600">Uang Tunai Diterima (Rp)</label>
                                <input type="number" id="paid-amount" oninput="calculateChange()" placeholder="Masukkan nominal bayar..." class="w-full border rounded-lg px-3 py-1.5 text-sm mt-1 bg-white">
                            </div>
                            <div class="flex justify-between text-sm font-semibold">
                                <span class="text-slate-600">Kembalian:</span>
                                <span id="change-amount" class="text-emerald-600">Rp 0</span>
                            </div>
                        </div>
                        <button onclick="checkout()" id="btn-checkout" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-lg">Bayar & Cetak Struk</button>
                    </div>
                </div>
            </div>
            <div id="tab-history" class="hidden space-y-6">
                <div class="bg-white p-5 rounded-xl shadow-sm">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-4">
                        <h2 class="text-lg font-bold text-slate-700">Riwayat Transaksi</h2>
                        <input type="text" id="search-invoice" oninput="fetchOrders(1)" placeholder="Cari No. Invoice / Kasir..." class="border rounded-lg px-3 py-1.5 text-sm w-64">
                    </div>
                    <div id="orders-list" class="divide-y"></div>
                    <div id="orders-pagination" class="flex justify-between items-center pt-4 mt-4 border-t text-xs text-slate-600"></div>
                </div>
            </div>
            <div id="tab-inventory" class="hidden space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white p-5 rounded-xl shadow-sm">
                        <h3 class="font-bold text-slate-700 mb-3">+ Tambah Kategori Baru</h3>
                        <form onsubmit="createCategory(event)" class="space-y-3">
                            <input type="text" id="cat-name" placeholder="Nama Kategori" required class="w-full border rounded-lg px-3 py-2 text-sm">
                            <input type="text" id="cat-desc" placeholder="Deskripsi singkat" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <button type="submit" class="bg-slate-800 text-white text-sm px-4 py-2 rounded-lg font-medium">Simpan Kategori</button>
                        </form>
                    </div>
                    <div class="bg-white p-5 rounded-xl shadow-sm">
                        <h3 class="font-bold text-slate-700 mb-3">+ Tambah Produk Baru</h3>
                        <form onsubmit="createProduct(event)" class="grid grid-cols-2 gap-3">
                            <select id="prod-cat" required class="border rounded-lg px-3 py-2 text-sm col-span-2"></select>
                            <input type="text" id="prod-sku" placeholder="Kode SKU" required class="border rounded-lg px-3 py-2 text-sm">
                            <input type="text" id="prod-name" placeholder="Nama Produk" required class="border rounded-lg px-3 py-2 text-sm">
                            <input type="number" id="prod-price" placeholder="Harga Jual" required class="border rounded-lg px-3 py-2 text-sm">
                            <input type="number" id="prod-stock" placeholder="Stok Awal" required class="border rounded-lg px-3 py-2 text-sm">
                            <button type="submit" class="col-span-2 bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg font-medium">Simpan Produk</button>
                        </form>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm">
                    <h3 class="font-bold text-slate-700 mb-4">Daftar Kategori</h3>
                    <div id="category-list" class="divide-y"></div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm">
                    <h3 class="font-bold text-slate-700 mb-4">Daftar Inventaris Produk</h3>
                    <div id="inventory-list" class="divide-y"></div>
                </div>
            </div>

            <div id="tab-report" class="hidden space-y-6">
                <div class="bg-white p-5 rounded-xl shadow-sm flex flex-wrap justify-between items-end gap-4">
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="text-xs font-semibold text-slate-600 block">Dari Tanggal</label>
                            <input type="date" id="rep-start" class="border rounded-lg px-3 py-1.5 text-sm mt-1">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-600 block">Sampai Tanggal</label>
                            <input type="date" id="rep-end" class="border rounded-lg px-3 py-1.5 text-sm mt-1">
                        </div>
                        <button onclick="fetchReport()" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-4 py-1.5 rounded-lg font-semibold">Terapkan Filter</button>
                        <button onclick="resetReportFilter()" class="bg-slate-200 hover:bg-slate-300 text-slate-700 text-sm px-3 py-1.5 rounded-lg font-medium">Reset</button>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="downloadReport('xls')" class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm px-4 py-1.5 rounded-lg font-semibold">Export Excel (.xls)</button>
                        <button onclick="downloadReport('csv')" class="bg-slate-800 hover:bg-slate-900 text-white text-sm px-4 py-1.5 rounded-lg font-semibold">Export CSV</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-indigo-600">
                        <p class="text-sm text-slate-500">Total Pendapatan (Omzet)</p>
                        <p id="rep-revenue" class="text-3xl font-bold text-slate-800 mt-1">Rp 0</p>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-emerald-500">
                        <p class="text-sm text-slate-500">Total Transaksi Berhasil</p>
                        <p id="rep-tx" class="text-3xl font-bold text-slate-800 mt-1">0 Transaksi</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white p-5 rounded-xl shadow-sm">
                        <h3 class="font-bold text-slate-700 mb-3">Produk Terlaris</h3>
                        <ul id="rep-top" class="divide-y text-sm"></ul>
                    </div>
                    <div class="bg-white p-5 rounded-xl shadow-sm">
                        <h3 class="font-bold text-red-600 mb-3">Peringatan Stok Menipis (≤ 5)</h3>
                        <ul id="rep-low" class="divide-y text-sm"></ul>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
                        <h3 class="font-bold text-slate-700">Log Riwayat Mutasi Stok</h3>
                        <select id="movement-type" onchange="fetchMovements(1)" class="border rounded-lg px-3 py-1.5 text-sm bg-white">
                            <option value="">Semua Tipe</option>
                            <option value="in">Stok Masuk (+ IN)</option>
                            <option value="out">Stok Keluar (- OUT)</option>
                        </select>
                    </div>
                    <div id="rep-movements" class="divide-y text-sm"></div>
                    <div id="movements-pagination" class="flex justify-between items-center pt-4 mt-4 border-t text-xs text-slate-600"></div>
                </div>

            </div>
        </main>
    </div>
    <div id="modal-edit-category" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
        <div class="bg-white rounded-xl p-6 w-full max-w-md shadow-xl">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Edit Kategori</h3>
            <form onsubmit="updateCategory(event)" class="space-y-3">
                <input type="hidden" id="edit-cat-id">
                <div>
                    <label class="text-xs font-semibold text-slate-600">Nama Kategori</label>
                    <input type="text" id="edit-cat-name" required class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Deskripsi</label>
                    <input type="text" id="edit-cat-desc" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="closeEditCatModal()" class="px-4 py-2 text-sm bg-slate-200 hover:bg-slate-300 rounded-lg font-medium">Batal</button>
                    <button type="submit" class="px-4 py-2 text-sm bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-edit-product" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
        <div class="bg-white rounded-xl p-6 w-full max-w-md shadow-xl">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Edit Data Produk</h3>
            <form onsubmit="updateProduct(event)" class="space-y-3">
                <input type="hidden" id="edit-prod-id">
                <div>
                    <label class="text-xs font-semibold text-slate-600">Kategori</label>
                    <select id="edit-prod-cat" required class="w-full border rounded-lg px-3 py-2 text-sm mt-1"></select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Kode SKU</label>
                    <input type="text" id="edit-prod-sku" required class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Nama Produk</label>
                    <input type="text" id="edit-prod-name" required class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Harga Jual</label>
                        <input type="number" id="edit-prod-price" required class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Stok</label>
                        <input type="number" id="edit-prod-stock" required class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-sm bg-slate-200 hover:bg-slate-300 rounded-lg font-medium">Batal</button>
                    <button type="submit" class="px-4 py-2 text-sm bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-receipt" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
        <div class="bg-white rounded-xl p-6 w-full max-w-sm shadow-xl font-mono text-sm">
            <div class="text-center border-b border-dashed pb-3 mb-3">
                <h3 class="font-bold text-base uppercase">POS & INVENTORY</h3>
                <p class="text-xs text-slate-500" id="rec-invoice">INV-0000</p>
                <p class="text-xs text-slate-500" id="rec-date">-</p>
                <p class="text-xs text-slate-500">Kasir: <span id="rec-cashier">-</span></p>
            </div>
            <div id="rec-items" class="space-y-2 border-b border-dashed pb-3 mb-3 max-h-60 overflow-y-auto"></div>
            <div class="space-y-1 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Metode Bayar</span>
                    <span id="rec-method" class="uppercase font-semibold">-</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Status</span>
                    <span id="rec-status" class="uppercase font-semibold">-</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Diskon</span>
                    <span id="rec-discount">Rp 0</span>
                </div>
                <div class="flex justify-between font-bold text-sm pt-1">
                    <span>TOTAL</span>
                    <span id="rec-total">Rp 0</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Tunai / Bayar</span>
                    <span id="rec-paid">Rp 0</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Kembalian</span>
                    <span id="rec-change">Rp 0</span>
                </div>
            </div>
            <div id="rec-emeterai" class="hidden mt-3 items-center gap-2.5 border border-dashed border-indigo-400 bg-indigo-50 p-2.5 rounded text-[11px] font-sans text-indigo-900">
                <svg class="w-10 h-10 shrink-0 text-indigo-700" viewBox="0 0 48 48" fill="none">
                    <rect x="3" y="3" width="42" height="42" rx="4" stroke="currentColor" stroke-width="2" stroke-dasharray="3 2"/>
                    <text x="24" y="21" text-anchor="middle" font-size="8" font-weight="700" fill="currentColor">e-METERAI</text>
                    <text x="24" y="32" text-anchor="middle" font-size="8" font-weight="700" fill="currentColor">10000</text>
                </svg>
                <div>
                    <p class="font-bold">SIMULASI e-METERAI Rp 10.000</p>
                    <p>Transaksi di atas Rp 5.000.000 — tampilan demo, bukan meterai resmi PERURI.</p>
                </div>
            </div>
            <div class="mt-5 flex gap-2 font-sans">
                <button type="button" onclick="window.print()" class="w-1/2 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-semibold">Cetak Struk</button>
                <button type="button" onclick="closeReceiptModal()" class="w-1/2 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-semibold">Selesai</button>
            </div>
        </div>
    </div>

        <div id="modal-change-pw" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
        <div class="bg-white rounded-xl p-6 w-full max-w-md shadow-xl">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Ganti Password Akun</h3>
            <form onsubmit="handleChangePassword(event)" class="space-y-3">
                <div>
                    <label class="text-xs font-semibold text-slate-600">Password Saat Ini</label>
                    <input type="password" id="pw-current" required class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Password Baru (Min. 6 Karakter)</label>
                    <input type="password" id="pw-new" required minlength="6" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Konfirmasi Password Baru</label>
                    <input type="password" id="pw-confirm" required minlength="6" class="w-full border rounded-lg px-3 py-2 text-sm mt-1">
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="closeChangePwModal()" class="px-4 py-2 text-sm bg-slate-200 hover:bg-slate-300 rounded-lg font-medium">Batal</button>
                    <button type="submit" class="px-4 py-2 text-sm bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold">Simpan Password</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-verify-email" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
        <div class="bg-white rounded-xl p-6 w-full max-w-sm shadow-xl">
            <h3 class="text-lg font-bold text-slate-800 mb-2">Verifikasi Email</h3>
            <p class="text-xs text-slate-500 mb-4">Masukkan 6 digit kode verifikasi yang dikirim ke email Anda (cek <code class="bg-slate-100 px-1 rounded">storage/logs/laravel.log</code>).</p>
            <form onsubmit="handleVerifyEmail(event)" class="space-y-3">
                <input type="text" id="otp-code" maxlength="6" required placeholder="Contoh: 123456" class="w-full border rounded-lg px-3 py-2 text-center font-mono text-lg tracking-widest">
                <div class="flex justify-between items-center pt-1">
                    <button type="button" onclick="resendVerificationCode()" class="text-xs text-indigo-600 hover:underline font-semibold">Kirim Ulang Kode</button>
                    <div class="flex gap-2">
                        <button type="button" onclick="closeVerifyModal()" class="px-3 py-1.5 text-sm bg-slate-200 hover:bg-slate-300 rounded-lg font-medium">Batal</button>
                        <button type="submit" class="px-4 py-1.5 text-sm bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-semibold">Verifikasi</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <script src="/js/pos.js"></script>
</body>
</html>
