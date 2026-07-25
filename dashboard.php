<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = currentUser();

// Ringkasan transaksi hari ini
$stmt = $pdo->prepare("SELECT COUNT(*) AS jumlah_transaksi, COALESCE(SUM(total),0) AS total_penjualan
                        FROM transaksi WHERE DATE(tanggal) = CURDATE()");
$stmt->execute();
$today = $stmt->fetch();

// Menu terlaris hari ini
$stmt = $pdo->prepare("SELECT td.nama_menu, SUM(td.qty) AS total_qty
                        FROM transaksi_detail td
                        JOIN transaksi t ON t.id = td.transaksi_id
                        WHERE DATE(t.tanggal) = CURDATE()
                        GROUP BY td.nama_menu
                        ORDER BY total_qty DESC
                        LIMIT 5");
$stmt->execute();
$terlaris = $stmt->fetchAll();

// Menu dengan stok menipis
$stmt = $pdo->query("SELECT nama_menu, stok, stok_minimum FROM menu
                      WHERE status = 'aktif' AND stok <= stok_minimum
                      ORDER BY stok ASC LIMIT 5");
$stokMenipis = $stmt->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">Selamat datang, <?= htmlspecialchars($user['nama']) ?> 👋</h4>
        <small class="text-muted"><?= date('l, d F Y') ?></small>
    </div>
    <a href="kasir/transaksi.php" class="btn btn-coffee">
        <i class="bi bi-cart-check"></i> Buka Halaman Kasir
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-4">
        <div class="card card-summary p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Transaksi Hari Ini</small>
                    <div class="display-6"><?= (int)$today['jumlah_transaksi'] ?></div>
                </div>
                <i class="bi bi-receipt" style="font-size:2rem;color:#6f4e37;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card card-summary p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Penjualan Hari Ini</small>
                    <div class="fs-4 fw-bold"><?= rupiah($today['total_penjualan']) ?></div>
                </div>
                <i class="bi bi-cash-stack" style="font-size:2rem;color:#6f4e37;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card card-summary p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Menu Stok Menipis</small>
                    <div class="display-6"><?= count($stokMenipis) ?></div>
                </div>
                <i class="bi bi-exclamation-triangle" style="font-size:2rem;color:#c0392b;"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card p-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-trophy"></i> Menu Terlaris Hari Ini</h6>
            <?php if (empty($terlaris)): ?>
                <p class="text-muted small mb-0">Belum ada transaksi hari ini.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($terlaris as $t): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span><?= htmlspecialchars($t['nama_menu']) ?></span>
                            <span class="fw-bold"><?= (int)$t['total_qty'] ?> terjual</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-triangle text-danger"></i> Stok Menipis</h6>
            <?php if (empty($stokMenipis)): ?>
                <p class="text-muted small mb-0">Semua stok menu masih aman.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($stokMenipis as $s): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span><?= htmlspecialchars($s['nama_menu']) ?></span>
                            <span class="badge text-bg-danger">sisa <?= (int)$s['stok'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
