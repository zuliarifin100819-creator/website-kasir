<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi login berakhir, silakan login kembali.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['items']) || !is_array($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'Keranjang belanja kosong.']);
    exit;
}

$metode = ($input['metode_bayar'] ?? 'tunai') === 'qris' ? 'qris' : 'tunai';

try {
    $pdo->beginTransaction();

    $total = 0;
    $detailRows = [];

    // Validasi ulang harga & stok langsung dari database (jangan percaya data dari client)
    foreach ($input['items'] as $item) {
        $menuId = (int) $item['menu_id'];
        $qty = (int) $item['qty'];

        if ($qty <= 0) continue;

        $stmt = $pdo->prepare("SELECT * FROM menu WHERE id = ? AND status = 'aktif' FOR UPDATE");
        $stmt->execute([$menuId]);
        $menu = $stmt->fetch();

        if (!$menu) {
            throw new Exception("Menu tidak ditemukan atau sudah tidak aktif.");
        }
        if ($menu['stok'] < $qty) {
            throw new Exception("Stok \"{$menu['nama_menu']}\" tidak mencukupi (sisa {$menu['stok']}).");
        }

        $subtotal = $menu['harga'] * $qty;
        $total += $subtotal;

        $detailRows[] = [
            'menu_id'   => $menu['id'],
            'nama_menu' => $menu['nama_menu'],
            'harga'     => $menu['harga'],
            'qty'       => $qty,
            'subtotal'  => $subtotal,
        ];
    }

    if (empty($detailRows)) {
        throw new Exception('Tidak ada item valid dalam keranjang.');
    }

    $bayar = (float) ($input['bayar'] ?? 0);
    if ($metode === 'tunai' && $bayar < $total) {
        throw new Exception('Uang yang dibayarkan kurang dari total belanja.');
    }
    if ($metode === 'qris') {
        $bayar = $total; // QRIS dianggap pas
    }
    $kembalian = $bayar - $total;

    $kodeTransaksi = generateKodeTransaksi();

    $stmt = $pdo->prepare("INSERT INTO transaksi (kode_transaksi, user_id, total, bayar, kembalian, metode_bayar)
                            VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$kodeTransaksi, $_SESSION['user_id'], $total, $bayar, $kembalian, $metode]);
    $transaksiId = $pdo->lastInsertId();

    $stmtDetail = $pdo->prepare("INSERT INTO transaksi_detail (transaksi_id, menu_id, nama_menu, harga, qty, subtotal)
                                  VALUES (?, ?, ?, ?, ?, ?)");
    $stmtStok = $pdo->prepare("UPDATE menu SET stok = stok - ? WHERE id = ?");

    foreach ($detailRows as $row) {
        $stmtDetail->execute([
            $transaksiId, $row['menu_id'], $row['nama_menu'], $row['harga'], $row['qty'], $row['subtotal']
        ]);
        $stmtStok->execute([$row['qty'], $row['menu_id']]);
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'transaksi_id' => $transaksiId, 'kode_transaksi' => $kodeTransaksi]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
