<?php
require_once 'init.php';

if (empty($_SESSION['auth_user'])) {
    header('Location: login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $imageFile = $_FILES['image'] ?? null;

    if ($name === '' || $price === '') {
        $error = 'Вкажіть назву та ціну товару.';
    } elseif (!is_numeric($price) || (float)$price < 0) {
        $error = 'Некоректно вказана ціна';
    } elseif (!$imageFile || $imageFile['error'] !== UPLOAD_ERR_OK) {
        $error = 'Оберіть фото товару з комп\'ютера.';
    } else {
        $uploadDir = __DIR__ . '/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $safeName = uniqid('prod_', true) . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', basename($imageFile['name']));
        $targetPath = $uploadDir . '/' . $safeName;

        if (move_uploaded_file($imageFile['tmp_name'], $targetPath)) {
            $_SESSION['products'][] = [
                'name' => $name,
                'price' => $price,
                'image' => 'uploads/' . $safeName
            ];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Не вдалося зберегти завантажене фото.';
        }
    }
}
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8" />
    <title>Додати Продукт</title>
    <link type="text/css" href="lab14-15.css" rel="stylesheet">
</head>
<body>
    <div class="main">
        <div class="header">Додати Продукт</div>
        <div class="form-box">
            <?php if ($error !== ''): ?>
                <p class="msg-error"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post" action="add_product.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Назва продукту:</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="price">Ціна (грн):</label>
                    <input type="number" min="0" id="price" name="price" required>
                </div>
                <div class="form-group">
                    <label for="image">Фото з комп'ютера:</label>
                    <input type="file" id="image" name="image" accept="image/*" required>
                </div>
                <button type="submit" class="btn-link">Додати</button>
                <a href="index.php" class="btn-link btn-secondary">Назад до каталогу</a>
            </form>
        </div>
        <div class="footer">

        </div>
    </div>
</body>
</html>