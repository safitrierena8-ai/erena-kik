<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Berhasil - Karya RPL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5 text-center" style="max-width: 500px;">
    <div class="card shadow-sm p-4">
        <h3 class="text-success fw-bold">Pesanan Berhasil!</h3>
        <p class="mt-2">Kode Pesanan Anda di <strong>Karya RPL</strong>:</p>
        <div class="bg-light border rounded py-2 fw-bold fs-5">#ORD-<?= str_pad($id, 4, '0', STR_PAD_LEFT) ?></div>
        <p class="text-muted small mt-3">Simpan kode pesanan untuk konfirmasi ke tim Karya RPL.</p>
        <a href="index.php" class="btn btn-primary mt-2">Kembali ke Katalog</a>
    </div>
</div>
</body>
</html>