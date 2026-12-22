<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config/koneksi.php';

$search     = trim($_GET['q'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$sql = 'SELECT p.id, p.name, p.price, p.stock, p.image, p.description, c.name AS category_name
        FROM products p
        INNER JOIN categories c ON p.category_id = c.id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (p.name LIKE :search OR p.description LIKE :search)';
    $params['search'] = '%' . $search . '%';
}
if ($categoryId > 0) {
    $sql .= ' AND p.category_id = :category_id';
    $params['category_id'] = $categoryId;
}
$sql .= ' ORDER BY p.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lycha.Atelier — Katalog Fashion & Kerajinan</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="wrap flex">
        <h1>Lycha.Atelier</h1>
        <nav>
            <a href="index.php">Katalog</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="pages/dashboard.php">Dashboard</a>
                <?php else: ?>
                    <?php $jmlCart = array_sum($_SESSION['cart'] ?? []); ?>
                    <a href="pages/keranjang.php">Keranjang (<?= (int) $jmlCart ?>)</a>
                <?php endif; ?>
                <a href="auth/logout.php">Logout (<?= htmlspecialchars((string) ($_SESSION['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</a>
            <?php else: ?>
                <a href="auth/login.php">Login</a>
                <a href="auth/register.php">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="wrap">
    <form method="get" class="filter-bar">
        <input type="text" name="q" placeholder="Cari produk..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        <select name="category">
            <option value="0">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Cari</button>
        <a href="index.php" class="btn-light">Reset</a>
    </form>

    <?php if (count($products) === 0): ?>
        <p class="empty">Belum ada produk. Login lalu tambahkan produk di Dashboard.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($products as $p): ?>
                <article class="card">
                    <?php if (!empty($p['image']) && is_file(__DIR__ . '/assets/uploads/' . $p['image'])): ?>
                        <img src="assets/uploads/<?= htmlspecialchars($p['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php else: ?>
                        <div class="no-img">Tanpa Gambar</div>
                    <?php endif; ?>
                    <div class="card-body">
                        <span class="tag"><?= htmlspecialchars($p['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <h2><?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="harga">Rp <?= number_format((float) $p['price'], 0, ',', '.') ?></p>
                        <p class="stok">Stok: <?= (int) $p['stock'] ?></p>
                        <p><?= htmlspecialchars($p['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>

                        <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') !== 'admin'): ?>
                            <?php if ((int) $p['stock'] > 0): ?>
                                <form method="post" action="pages/keranjang.php" class="buy-form">
                                    <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                    <input type="number" name="qty" value="1" min="1" max="<?= (int) $p['stock'] ?>" required>
                                    <button type="submit" name="add_to_cart" value="1">+ Keranjang</button>
                                </form>
                            <?php else: ?>
                                <p class="stok" style="color: var(--err-ink); font-weight: 600;">Stok habis</p>
                            <?php endif; ?>
                        <?php elseif (!isset($_SESSION['user_id'])): ?>
                            <a href="auth/login.php" class="btn-light" style="margin-top: 0.5rem;">Login untuk Belanja</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<footer class="foot">
    <div class="wrap">Lycha.Atelier — Tugas Proyek Pemrograman Web Dasar</div>
</footer>
</body>
</html>