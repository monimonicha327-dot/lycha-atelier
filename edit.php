<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: dashboard.php');
    exit;
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
$error = '';

function uploadFotoEdit(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal upload file.');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file maksimal 2 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $map  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($map[$mime])) {
        throw new RuntimeException('Hanya boleh JPG, PNG, atau WEBP.');
    }

    $dir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $namaFile = bin2hex(random_bytes(12)) . '.' . $map[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $namaFile)) {
        throw new RuntimeException('Tidak bisa menyimpan gambar.');
    }
    return $namaFile;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $categoryId  = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: 0;
    $rawPrice    = str_replace(['.', ','], '', (string) ($_POST['price'] ?? '0'));
    $price       = is_numeric($rawPrice) ? (float) $rawPrice : -1;
    $stock       = (int) ($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || $categoryId <= 0 || $price < 0 || $stock < 0) {
        $error = 'Lengkapi data dengan benar.';
    } else {
        $fotoBaru = null;
        try {
            if (isset($_FILES['image'])) {
                $fotoBaru = uploadFotoEdit($_FILES['image']);
            }
            $fotoFinal = $fotoBaru ?? $product['image'];

            $upd = $pdo->prepare(
                'UPDATE products
                 SET category_id = :category_id, name = :name, price = :price,
                     stock = :stock, image = :image, description = :description
                 WHERE id = :id'
            );
            $upd->execute([
                'category_id' => $categoryId,
                'name'        => $name,
                'price'       => $price,
                'stock'       => $stock,
                'image'       => $fotoFinal,
                'description' => $description,
                'id'          => (int) $product['id'],
            ]);

            if ($fotoBaru && !empty($product['image'])) {
                $lama = __DIR__ . '/../assets/uploads/' . basename((string) $product['image']);
                if (is_file($lama)) {
                    unlink($lama);
                }
            }

            header('Location: dashboard.php');
            exit;
        } catch (Throwable $e) {
            if ($fotoBaru && is_file(__DIR__ . '/../assets/uploads/' . $fotoBaru)) {
                unlink(__DIR__ . '/../assets/uploads/' . $fotoBaru);
            }
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="wrap flex">
        <h1>Edit Produk</h1>
        <nav><a href="dashboard.php">Kembali</a></nav>
    </div>
</header>

<main class="wrap">
    <?php if ($error !== ''): ?><p class="alert err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <form method="post" action="edit.php?id=<?= (int) $product['id'] ?>" enctype="multipart/form-data" class="box">
        <label>Nama Produk</label>
        <input type="text" name="name" value="<?= htmlspecialchars((string) $product['name'], ENT_QUOTES, 'UTF-8') ?>" required>

        <label>Kategori</label>
        <select name="category_id" required>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $product['category_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Harga (Rp)</label>
        <input type="number" min="0" step="1" name="price" placeholder="Contoh: 100000" required>

        <label>Stok</label>
        <input type="number" min="0" name="stock" value="<?= (int) $product['stock'] ?>" required>

        <label>Ganti Foto (Opsional)</label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">

        <label>Deskripsi</label>
        <textarea name="description" rows="3"><?= htmlspecialchars((string) ($product['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>

        <button type="submit">Update</button>
    </form>
</main>
</body>
</html>