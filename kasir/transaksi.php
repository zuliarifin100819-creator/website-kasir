<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

// Ambil daftar kategori untuk tab filter
$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

// Ambil semua menu aktif beserta nama kategorinya
$menuList = $pdo->query("
    SELECT m.*, k.nama_kategori
    FROM menu m
    JOIN kategori k ON k.id = m.kategori_id
    WHERE m.status = 'aktif'
    ORDER BY k.nama_kategori ASC, m.nama_menu ASC
")->fetchAll();

// Ikon sederhana per kategori (dekorasi saja, tidak perlu upload gambar)
function iconForKategori($nama) {
    $nama = strtolower($nama);
    if (str_contains($nama, 'kopi') && !str_contains($nama, 'non')) return 'bi-cup-hot-fill';
    if (str_contains($nama, 'non')) return 'bi-cup-straw';
    if (str_contains($nama, 'ringan')) return 'bi-egg-fried';
    if (str_contains($nama, 'berat')) return 'bi-basket2-fill';
    return 'bi-shop';
}

$pageTitle = 'Halaman Kasir';
require __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <!-- ================= DAFTAR MENU ================= -->
    <div class="col-lg-8">
        <div class="card p-3 mb-3">
            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <div class="input-group" style="max-width: 320px;">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" id="searchMenu" class="form-control" placeholder="Cari menu...">
                </div>
                <ul class="nav nav-pills flex-wrap gap-1" id="filterKategori">
                    <li class="nav-item">
                        <button class="nav-link active btn-filter" data-kategori="semua">Semua</button>
                    </li>
                    <?php foreach ($kategoriList as $k): ?>
                        <li class="nav-item">
                            <button class="nav-link btn-filter" data-kategori="<?= htmlspecialchars($k['nama_kategori']) ?>">
                                <?= htmlspecialchars($k['nama_kategori']) ?>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="row g-3" id="menuGrid">
            <?php foreach ($menuList as $m): ?>
                <div class="col-6 col-md-4 col-xl-3 menu-item"
                     data-nama="<?= htmlspecialchars(strtolower($m['nama_menu'])) ?>"
                     data-kategori="<?= htmlspecialchars($m['nama_kategori']) ?>">
                    <div class="card menu-card position-relative h-100 <?= $m['stok'] <= 0 ? 'disabled' : '' ?>"
                         data-id="<?= $m['id'] ?>"
                         data-nama="<?= htmlspecialchars($m['nama_menu']) ?>"
                         data-harga="<?= (int)$m['harga'] ?>"
                         data-stok="<?= (int)$m['stok'] ?>">
                        <?php if ($m['stok'] <= 0): ?>
                            <span class="badge text-bg-danger badge-stok-habis">Habis</span>
                        <?php elseif ($m['stok'] <= $m['stok_minimum']): ?>
                            <span class="badge text-bg-warning badge-stok-habis">Sisa <?= (int)$m['stok'] ?></span>
                        <?php endif; ?>
                        <div class="menu-icon">
                            <i class="bi <?= iconForKategori($m['nama_kategori']) ?>"></i>
                        </div>
                        <div class="card-body p-2 text-center">
                            <div class="fw-semibold small mb-1"><?= htmlspecialchars($m['nama_menu']) ?></div>
                            <div class="text-coffee fw-bold" style="color:#6f4e37;"><?= rupiah($m['harga']) ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($menuList)): ?>
                <p class="text-muted">Belum ada menu aktif. Silakan tambahkan menu terlebih dahulu.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- ================= KERANJANG / CART ================= -->
    <div class="col-lg-4">
        <div class="card p-3 cart-panel">
            <h6 class="fw-bold mb-3"><i class="bi bi-cart3"></i> Pesanan</h6>

            <div class="cart-items" id="cartItems">
                <p class="text-muted small text-center py-4" id="cartEmptyMsg">Keranjang masih kosong.<br>Klik menu di sebelah kiri untuk menambahkan.</p>
            </div>

            <hr>

            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Total</span>
                <span class="fw-bold fs-5" id="cartTotal">Rp 0</span>
            </div>

            <div class="mb-2">
                <label class="form-label small mb-1">Metode Pembayaran</label>
                <select id="metodeBayar" class="form-select form-select-sm">
                    <option value="tunai">Tunai</option>
                    <option value="qris">QRIS</option>
                </select>
            </div>

            <div class="mb-2">
                <label class="form-label small mb-1">Uang Dibayar</label>
                <input type="number" id="uangBayar" class="form-control" placeholder="0" min="0">
            </div>

            <div class="d-flex justify-content-between mb-3">
                <span class="text-muted">Kembalian</span>
                <span class="fw-bold" id="kembalianLabel">Rp 0</span>
            </div>

            <button class="btn btn-coffee w-100 mb-2" id="btnBayar" disabled>
                <i class="bi bi-check-circle"></i> Proses Pembayaran
            </button>
            <button class="btn btn-outline-secondary w-100 btn-sm" id="btnKosongkan">
                <i class="bi bi-trash"></i> Kosongkan Keranjang
            </button>
        </div>
    </div>
</div>

<script>
let cart = {}; // { menuId: { nama, harga, qty, stok } }

const cartItemsEl = document.getElementById('cartItems');
const cartTotalEl = document.getElementById('cartTotal');
const cartEmptyMsg = document.getElementById('cartEmptyMsg');
const uangBayarEl = document.getElementById('uangBayar');
const kembalianLabelEl = document.getElementById('kembalianLabel');
const btnBayar = document.getElementById('btnBayar');

function formatRupiah(angka) {
    return 'Rp ' + Number(angka).toLocaleString('id-ID');
}

function renderCart() {
    const ids = Object.keys(cart);
    if (ids.length === 0) {
        cartItemsEl.innerHTML = '';
        cartItemsEl.appendChild(cartEmptyMsg);
        cartEmptyMsg.style.display = 'block';
        btnBayar.disabled = true;
    } else {
        cartEmptyMsg.style.display = 'none';
        let html = '';
        let total = 0;
        ids.forEach(id => {
            const item = cart[id];
            const subtotal = item.harga * item.qty;
            total += subtotal;
            html += `
            <div class="cart-item-row">
                <div class="d-flex justify-content-between">
                    <span class="small fw-semibold">${item.nama}</span>
                    <button class="btn btn-sm btn-link text-danger p-0" onclick="removeItem('${id}')"><i class="bi bi-x-circle"></i></button>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <div class="qty-control d-flex align-items-center gap-2">
                        <button class="btn btn-sm btn-outline-secondary" onclick="changeQty('${id}', -1)">-</button>
                        <span>${item.qty}</span>
                        <button class="btn btn-sm btn-outline-secondary" onclick="changeQty('${id}', 1)">+</button>
                    </div>
                    <span class="small fw-bold">${formatRupiah(subtotal)}</span>
                </div>
            </div>`;
        });
        cartItemsEl.innerHTML = html;
        cartTotalEl.textContent = formatRupiah(total);
        btnBayar.disabled = false;
    }

    const total = Object.values(cart).reduce((s, i) => s + i.harga * i.qty, 0);
    cartTotalEl.textContent = formatRupiah(total);
    hitungKembalian();
}

function hitungKembalian() {
    const total = Object.values(cart).reduce((s, i) => s + i.harga * i.qty, 0);
    const bayar = Number(uangBayarEl.value) || 0;
    const kembalian = bayar - total;
    kembalianLabelEl.textContent = formatRupiah(kembalian < 0 ? 0 : kembalian);
    kembalianLabelEl.classList.toggle('text-danger', kembalian < 0);
}

uangBayarEl.addEventListener('input', hitungKembalian);

function addToCart(id, nama, harga, stok) {
    if (stok <= 0) return;
    if (!cart[id]) {
        cart[id] = { nama, harga, qty: 0, stok };
    }
    if (cart[id].qty < stok) {
        cart[id].qty += 1;
    } else {
        alert('Stok "' + nama + '" tidak mencukupi.');
    }
    renderCart();
}

function changeQty(id, delta) {
    if (!cart[id]) return;
    cart[id].qty += delta;
    if (cart[id].qty > cart[id].stok) {
        cart[id].qty = cart[id].stok;
        alert('Stok tidak mencukupi.');
    }
    if (cart[id].qty <= 0) {
        delete cart[id];
    }
    renderCart();
}

function removeItem(id) {
    delete cart[id];
    renderCart();
}

document.getElementById('btnKosongkan').addEventListener('click', () => {
    if (Object.keys(cart).length === 0) return;
    if (confirm('Kosongkan seluruh keranjang?')) {
        cart = {};
        renderCart();
    }
});

document.querySelectorAll('.menu-card').forEach(card => {
    card.addEventListener('click', () => {
        if (card.classList.contains('disabled')) return;
        addToCart(card.dataset.id, card.dataset.nama, Number(card.dataset.harga), Number(card.dataset.stok));
    });
});

// Filter kategori
document.querySelectorAll('.btn-filter').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.btn-filter').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const kategori = btn.dataset.kategori;
        document.querySelectorAll('.menu-item').forEach(item => {
            item.style.display = (kategori === 'semua' || item.dataset.kategori === kategori) ? '' : 'none';
        });
    });
});

// Search menu
document.getElementById('searchMenu').addEventListener('input', (e) => {
    const q = e.target.value.toLowerCase();
    document.querySelectorAll('.menu-item').forEach(item => {
        item.style.display = item.dataset.nama.includes(q) ? '' : 'none';
    });
});

// Proses pembayaran
btnBayar.addEventListener('click', () => {
    const total = Object.values(cart).reduce((s, i) => s + i.harga * i.qty, 0);
    const bayar = Number(uangBayarEl.value) || 0;
    const metode = document.getElementById('metodeBayar').value;

    if (metode === 'tunai' && bayar < total) {
        alert('Uang yang dibayarkan kurang dari total belanja.');
        return;
    }

    const payload = {
        items: Object.entries(cart).map(([id, i]) => ({ menu_id: id, qty: i.qty })),
        total: total,
        bayar: metode === 'qris' ? total : bayar,
        metode_bayar: metode
    };

    btnBayar.disabled = true;
    btnBayar.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Memproses...';

    fetch('proses_transaksi.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            window.location.href = 'struk.php?id=' + data.transaksi_id;
        } else {
            alert('Gagal memproses transaksi: ' + data.message);
            btnBayar.disabled = false;
            btnBayar.innerHTML = '<i class="bi bi-check-circle"></i> Proses Pembayaran';
        }
    })
    .catch(() => {
        alert('Terjadi kesalahan koneksi ke server.');
        btnBayar.disabled = false;
        btnBayar.innerHTML = '<i class="bi bi-check-circle"></i> Proses Pembayaran';
    });
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
