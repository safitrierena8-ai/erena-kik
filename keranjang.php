<?php
include 'koneksi.php';
$_SESSION['keranjang'] = $_SESSION['keranjang'] ?? [];

if (isset($_GET['aksi'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $aksi = $_GET['aksi'];

    if ($aksi === 'hapus') {
        unset($_SESSION['keranjang'][$id]);
    } elseif ($aksi === 'kurang' && isset($_SESSION['keranjang'][$id])) {
        $_SESSION['keranjang'][$id]--;
        if ($_SESSION['keranjang'][$id] <= 0) {
            unset($_SESSION['keranjang'][$id]);
        }
    } elseif ($aksi === 'tambah') {
        $stmt = mysqli_prepare($conn, "SELECT stok FROM produk WHERE id_produk = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $now = $_SESSION['keranjang'][$id] ?? 0;
        if ($p && ($now + 1) <= $p['stok']) {
            $_SESSION['keranjang'][$id] = $now + 1;
        }
    }
    header("Location: keranjang.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang Belanja - Karya RPL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h3 class="fw-bold mb-4">Keranjang Belanja - Karya RPL</h3>
    <?php if (empty($_SESSION['keranjang'])): ?>
        <div class="alert alert-info">Keranjang masih kosong.</div>
        <a href="index.php" class="btn btn-primary">Kembali ke Katalog</a>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Produk</th>
                            <th>Jurusan</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $total = 0;
                        foreach ($_SESSION['keranjang'] as $id_p => $jml):
                            $stmt = mysqli_prepare($conn, "SELECT * FROM produk WHERE id_produk = ?");
                            mysqli_stmt_bind_param($stmt, "i", $id_p);
                            mysqli_stmt_execute($stmt);
                            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                            if (!$row) continue;
                            $sub = (int)$row['harga'] * (int)$jml;
                            $total += $sub;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_produk']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($row['jurusan']) ?></span></td>
                            <td>Rp <?= number_format((int)$row['harga'], 0, ',', '.') ?></td>
                            <td>
                                <a href="keranjang.php?aksi=kurang&id=<?= (int)$id_p ?>" class="btn btn-sm btn-outline-secondary">-</a>
                                <span class="mx-2 fw-semibold"><?= (int)$jml ?></span>
                                <a href="keranjang.php?aksi=tambah&id=<?= (int)$id_p ?>" class="btn btn-sm btn-outline-secondary">+</a>
                            </td>
                            <td>Rp <?= number_format($sub, 0, ',', '.') ?></td>
                            <td>
                                <a href="keranjang.php?aksi=hapus&id=<?= (int)$id_p ?>" class="btn btn-sm btn-danger">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-end">Total</th>
                            <th colspan="2">Rp <?= number_format($total, 0, ',', '.') ?></th>
                        </tr>
                    </tfoot>
                </table>
                <div class="d-flex justify-content-between">
                    <a href="index.php" class="btn btn-secondary">Lanjut Belanja</a>
                    <a href="checkout.php" class="btn btn-success">Checkout</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>