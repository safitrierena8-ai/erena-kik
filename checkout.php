<?php
include 'koneksi.php';

if (empty($_SESSION['keranjang'])) {
    header("Location: index.php");
    exit;
}

$total_bayar = 0;
$items_valid = [];
foreach ($_SESSION['keranjang'] as $id_p => $jml) {
    $stmt = mysqli_prepare($conn, "SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_p);
    mysqli_stmt_execute($stmt);
    $p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($p && $jml > 0 && $jml <= $p['stok']) {
        $sub = (int)$p['harga'] * (int)$jml;
        $total_bayar += $sub;
        $items_valid[] = ['id' => (int)$p['id_produk'], 'harga' => (int)$p['harga'], 'jml' => (int)$jml, 'sub' => $sub];
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $nama   = trim($_POST['nama'] ?? '');
    $no_hp  = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $no_hp === '' || $alamat === '' || empty($items_valid)) {
        $error = 'Lengkapi semua data pengiriman dengan benar.';
    } else {
        mysqli_begin_transaction($conn);
        try {
            $stmt_o = mysqli_prepare($conn, "INSERT INTO pesanan (nama_pembeli, no_hp, alamat, total_bayar) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_o, "sssi", $nama, $no_hp, $alamat, $total_bayar);
            mysqli_stmt_execute($stmt_o);
            $id_pesanan = mysqli_insert_id($conn);

            $stmt_d = mysqli_prepare($conn, "INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, subtotal) VALUES (?, ?, ?, ?)");
            $stmt_s = mysqli_prepare($conn, "UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?");

            foreach ($items_valid as $it) {
                mysqli_stmt_bind_param($stmt_d, "iiii", $id_pesanan, $it['id'], $it['jml'], $it['sub']);
                mysqli_stmt_execute($stmt_d);

                mysqli_stmt_bind_param($stmt_s, "iii", $it['jml'], $it['id'], $it['jml']);
                mysqli_stmt_execute($stmt_s);
                if (mysqli_stmt_affected_rows($stmt_s) === 0) {
                    throw new Exception("Stok tidak cukup saat proses checkout.");
                }
            }

            mysqli_commit($conn);
            unset($_SESSION['keranjang']);
            header("Location: sukses.php?id=" . $id_pesanan);
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout - Karya RPL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5" style="max-width: 600px;">
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white"><h5 class="mb-0">Checkout - Karya RPL</h5></div>
        <div class="card-body">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <p class="fw-bold">Total Pembayaran: Rp <?= number_format($total_bayar, 0, ',', '.') ?></p>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat Pengiriman</label>
                    <textarea name="alamat" class="form-control" rows="3" required></textarea>
                </div>
                <button type="submit" name="checkout" class="btn btn-success w-100">Konfirmasi Pesanan</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>