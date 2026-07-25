<?php
// $pageTitle harus di-set sebelum include file ini
$user = currentUser();
$base = basePath();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'POS Warung Kopi') ?> - POS Warung Kopi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= $base ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= $base ?>dashboard.php">
            <i class="bi bi-cup-hot-fill"></i> POS Warung Kopi
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>kasir/transaksi.php"><i class="bi bi-cart-check"></i> Kasir</a>
                </li>
                <?php if (isAdmin()): ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>menu/index.php"><i class="bi bi-cup-straw"></i> Menu</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>kategori/index.php"><i class="bi bi-tags"></i> Kategori</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>laporan/index.php"><i class="bi bi-graph-up"></i> Laporan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>user/index.php"><i class="bi bi-people"></i> Pengguna</a>
                </li>
                <?php endif; ?>
            </ul>
            <span class="navbar-text text-white me-3">
                <i class="bi bi-person-circle"></i> <?= htmlspecialchars($user['nama']) ?>
                <span class="badge text-bg-light text-dark ms-1"><?= htmlspecialchars(ucfirst($user['role'])) ?></span>
            </span>
            <a href="<?= $base ?>logout.php" class="btn btn-outline-light btn-sm" onclick="return confirm('Yakin ingin logout?');">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>
</nav>
<main class="container-fluid py-4 px-3 px-md-4">
