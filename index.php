<?php
include 'koneksi.php';

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if (isset($_GET['beli'])) {
    $id_produk = (int)$_GET['beli'];
    $stmt = mysqli_prepare($conn, "SELECT stok FROM produk WHERE id_produk = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_produk);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $produk = mysqli_fetch_assoc($res);

    if (!$produk) {
        header("Location: index.php?pesan=tidak_ditemukan");
        exit;
    }

    $jumlah_saat_ini = $_SESSION['keranjang'][$id_produk] ?? 0;
    if ($produk['stok'] <= 0 || ($jumlah_saat_ini + 1) > $produk['stok']) {
        header("Location: index.php?pesan=stok_habis");
        exit;
    }

    $_SESSION['keranjang'][$id_produk] = $jumlah_saat_ini + 1;
    header("Location: index.php?pesan=ditambah");
    exit;
}

$jurusan = isset($_GET['jurusan']) ? strtoupper(trim($_GET['jurusan'])) : '';
if (!in_array($jurusan, ['TITL', 'DKV', 'TKR'], true)) {
    $jurusan = '';
}

$keyword = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$urutan  = isset($_GET['urut']) ? $_GET['urut'] : 'terbaru';

$order_sql = match ($urutan) {
    'harga_rendah' => "harga ASC, id_produk DESC",
    'harga_tinggi' => "harga DESC, id_produk DESC",
    default        => "id_produk DESC",
};

$sql = "SELECT * FROM produk WHERE stok > 0";
$params = [];
$types = "";

if ($jurusan !== '') {
    $sql .= " AND jurusan = ?";
    $params[] = $jurusan;
    $types .= "s";
}
if ($keyword !== '') {
    $sql .= " AND (nama_produk LIKE ? OR deskripsi LIKE ?)";
    $like = "%" . $keyword . "%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}
$sql .= " ORDER BY " . $order_sql;

if (!empty($params)) {
    $stmt_p = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt_p, $types, ...$params);
    mysqli_stmt_execute($stmt_p);
    $query = mysqli_stmt_get_result($stmt_p);
} else {
    $query = mysqli_query($conn, $sql);
}

$total_item = array_sum($_SESSION['keranjang']);

function bangunUrl(array $override = []): string {
    global $jurusan, $keyword, $urutan;
    $params = [];
    $j = array_key_exists('jurusan', $override) ? $override['jurusan'] : $jurusan;
    $c = array_key_exists('cari', $override) ? $override['cari'] : $keyword;
    $u = array_key_exists('urut', $override) ? $override['urut'] : $urutan;

    if ($j !== '') $params['jurusan'] = $j;
    if ($c !== '') $params['cari'] = $c;
    if ($u !== '' && $u !== 'terbaru') $params['urut'] = $u;

    return 'index.php' . (!empty($params) ? '?' . http_build_query($params) : '');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karya RPL - TITL, DKV & TKR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .product-img {
            height: 220px;
            object-fit: contain;
            background-color: #ffffff;
            padding: 8px;
        }
    </style>
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Karya RPL</a>
        <a href="keranjang.php" class="btn btn-warning fw-semibold">
            Keranjang <span class="badge bg-dark"><?= $total_item ?></span>
        </a>
    </div>
</nav>

<div class="container flex-grow-1">
    <?php if (isset($_GET['pesan'])): ?>
        <?php if ($_GET['pesan'] === 'ditambah'): ?>
            <div class="alert alert-success alert-dismissible fade show">Produk ditambahkan ke keranjang.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php elseif ($_GET['pesan'] === 'stok_habis'): ?>
            <div class="alert alert-warning alert-dismissible fade show">Stok produk tidak mencukupi.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php elseif ($_GET['pesan'] === 'tidak_ditemukan'): ?>
            <div class="alert alert-danger alert-dismissible fade show">Produk tidak ditemukan.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
    <?php endif; ?>

    <h3 class="fw-bold mb-1">Katalog Produk Karya RPL</h3>
    <p class="text-muted small mb-3">Setiap variasi harga memiliki gambar produk yang berbeda — TITL, DKV & TKR</p>

    <div class="row align-items-center mb-4 g-2">
        <div class="col-md-6">
            <div class="btn-group flex-wrap">
                <a href="<?= htmlspecialchars(bangunUrl(['jurusan' => ''])) ?>" class="btn btn-sm <?= $jurusan === '' ? 'btn-primary' : 'btn-outline-primary' ?>">Semua</a>
                <a href="<?= htmlspecialchars(bangunUrl(['jurusan' => 'TITL'])) ?>" class="btn btn-sm <?= $jurusan === 'TITL' ? 'btn-primary' : 'btn-outline-primary' ?>">TITL (Mesin Pencacah)</a>
                <a href="<?= htmlspecialchars(bangunUrl(['jurusan' => 'DKV'])) ?>" class="btn btn-sm <?= $jurusan === 'DKV' ? 'btn-primary' : 'btn-outline-primary' ?>">DKV (Kaos Sablon DTF)</a>
                <a href="<?= htmlspecialchars(bangunUrl(['jurusan' => 'TKR'])) ?>" class="btn btn-sm <?= $jurusan === 'TKR' ? 'btn-primary' : 'btn-outline-primary' ?>">TKR (Hiasan Besi)</a>
            </div>
        </div>
        <div class="col-md-6">
            <form method="GET" action="index.php" class="d-flex gap-2">
                <?php if ($jurusan !== ''): ?>
                    <input type="hidden" name="jurusan" value="<?= htmlspecialchars($jurusan) ?>">
                <?php endif; ?>
                <input type="text" name="cari" class="form-control" placeholder="Cari produk..." value="<?= htmlspecialchars($keyword) ?>">
                <select name="urut" class="form-select" style="max-width: 175px;">
                    <option value="terbaru" <?= $urutan === 'terbaru' ? 'selected' : '' ?>>Urutkan: Terbaru</option>
                    <option value="harga_rendah" <?= $urutan === 'harga_rendah' ? 'selected' : '' ?>>Harga Terendah</option>
                    <option value="harga_tinggi" <?= $urutan === 'harga_tinggi' ? 'selected' : '' ?>>Harga Tertinggi</option>
                </select>
                <button type="submit" class="btn btn-primary">Terapkan</button>
                <?php if ($jurusan !== '' || $keyword !== '' || $urutan !== 'terbaru'): ?>
                    <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="row">
        <?php if (mysqli_num_rows($query) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($query)): ?>
                <?php $gambar = !empty($row['gambar']) ? htmlspecialchars($row['gambar']) : 'https://placehold.co/400x250?text=Karya+RPL'; ?>
                <div class="col-sm-6 col-md-4 mb-4">
                    <div class="card h-100 shadow-sm border-0">
                        <img src="<?= $gambar ?>" class="card-img-top product-img border-bottom" alt="<?= htmlspecialchars($row['nama_produk']) ?>">
                        <div class="card-body d-flex flex-column">
                            <span class="badge bg-secondary align-self-start mb-2"><?= htmlspecialchars($row['jurusan']) ?></span>
                            <h5 class="card-title"><?= htmlspecialchars($row['nama_produk']) ?></h5>
                            <p class="card-text text-muted small"><?= htmlspecialchars($row['deskripsi']) ?></p>
                            <div class="mt-auto">
                                <p class="fw-bold text-primary fs-6 mb-1">Rp <?= number_format((int)$row['harga'], 0, ',', '.') ?></p>
                                <p class="small text-secondary mb-3">Stok: <?= (int)$row['stok'] ?></p>
                                <a href="index.php?beli=<?= (int)$row['id_produk'] ?>" class="btn btn-primary w-100">+ Keranjang</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12"><div class="alert alert-info text-center">Produk tidak ditemukan.</div></div>
        <?php endif; ?>
    </div>
</div>

<footer class="bg-white border-top py-3 mt-5 text-center text-muted small">
    &copy; <?= date('Y') ?> Karya RPL — TITL, DKV & TKR
</footer>
</body>
</html>