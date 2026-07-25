<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT t.*, u.nama AS nama_kasir FROM transaksi t
                        JOIN users u ON u.id = t.user_id
                        WHERE t.id = ?");
$stmt->execute([$id]);
$transaksi = $stmt->fetch();

if (!$transaksi) {
    die('Transaksi tidak ditemukan.');
}

$stmt = $pdo->prepare("SELECT * FROM transaksi_detail WHERE transaksi_id = ?");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$pageTitle = 'Struk Transaksi';
require __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card p-4 mb-3" id="struk">
            <div class="text-center mb-3">
                <i class="bi bi-cup-hot-fill" style="font-size:1.8rem;color:#6f4e37;"></i>
                <h5 class="fw-bold mb-0 mt-1">Warung Kopi</h5>
                <small class="text-muted">Jl. Contoh Alamat No. 1</small>
            </div>
            <hr>
            <div class="d-flex justify-content-between small">
                <span>No. Struk</span><span><?= htmlspecialchars($transaksi['kode_transaksi']) ?></span>
            </div>
            <div class="d-flex justify-content-between small">
                <span>Tanggal</span><span><?= date('d/m/Y H:i', strtotime($transaksi['tanggal'])) ?></span>
            </div>
            <div class="d-flex justify-content-between small mb-2">
                <span>Kasir</span><span><?= htmlspecialchars($transaksi['nama_kasir']) ?></span>
            </div>
            <hr>
            <?php foreach ($items as $it): ?>
                <div class="mb-1">
                    <div class="d-flex justify-content-between">
                        <span class="small fw-semibold"><?= htmlspecialchars($it['nama_menu']) ?></span>
                        <span class="small"><?= rupiah($it['subtotal']) ?></span>
                    </div>
                    <div class="small text-muted"><?= (int)$it['qty'] ?> x <?= rupiah($it['harga']) ?></div>
                </div>
            <?php endforeach; ?>
            <hr>
            <div class="d-flex justify-content-between fw-bold">
                <span>Total</span><span><?= rupiah($transaksi['total']) ?></span>
            </div>
            <div class="d-flex justify-content-between small">
                <span><?= $transaksi['metode_bayar'] === 'qris' ? 'QRIS' : 'Tunai' ?></span>
                <span><?= rupiah($transaksi['bayar']) ?></span>
            </div>
            <div class="d-flex justify-content-between small mb-2">
                <span>Kembalian</span><span><?= rupiah($transaksi['kembalian']) ?></span>
            </div>
            <hr>
            <p class="text-center small text-muted mb-0">Terima kasih atas kunjungan Anda ☕</p>
        </div>

        <div class="d-flex gap-2 no-print">
            <button class="btn btn-coffee w-50" onclick="window.print()">
                <i class="bi bi-printer"></i> Cetak Struk
            </button>
            <a href="transaksi.php" class="btn btn-outline-secondary w-50">
                <i class="bi bi-plus-circle"></i> Transaksi Baru
            </a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
