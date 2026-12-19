<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (!isAdmin()) { header('Location: login.php'); exit; }

$tab = (($_GET['tab'] ?? 'goods') === 'categories') ? 'categories' : 'goods';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
$error = null;
$notice = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $target = $_POST['target'] ?? 'goods';

    $existingGood = null;
    $recordId = (int)($_POST['id'] ?? $editId ?? 0);

    if ($target === 'goods' && $recordId > 0) {
        $stmt = $pdo->prepare('SELECT id, image FROM public.goods WHERE id = :id');
        $stmt->execute([':id' => $recordId]);
        $existingGood = $stmt->fetch() ?: null;
    }

    $imagePath = $existingGood['image'] ?? null;

    try {
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['image']['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];

            if (!isset($allowed[$mime])) {
                throw new RuntimeException('Дозволені лише зображення JPG, PNG або WEBP.');
            }

            $fileName = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            $destination = $uploadDir . $fileName;

            if (!move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                throw new RuntimeException('Не вдалося зберегти завантажений файл.');
            }

            $imagePath = 'uploads/' . $fileName;
        }

        if ($target === 'categories') {
            $tab = 'categories';

            if ($action === 'create') {
                $category = trim((string)($_POST['category'] ?? ''));
                if ($category === '') {
                    throw new RuntimeException('Назва категорії не може бути порожньою.');
                }
                $stmt = $pdo->prepare('INSERT INTO public.categories (category) VALUES (:category)');
                $stmt->execute([':category' => $category]);
                header('Location: ?tab=categories&msg=created');
                exit;
            }

            if ($action === 'update') {
                $id = (int)($_POST['id'] ?? 0);
                $category = trim((string)($_POST['category'] ?? ''));
                if ($id <= 0 || $category === '') {
                    throw new RuntimeException('Некоректні дані для оновлення категорії.');
                }
                $stmt = $pdo->prepare('UPDATE public.categories SET category = :category WHERE id = :id');
                $stmt->execute([':category' => $category, ':id' => $id]);
                header('Location: ?tab=categories&msg=updated');
                exit;
            }

            if ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) {
                    throw new RuntimeException('Некоректний ID категорії.');
                }
                $stmt = $pdo->prepare('DELETE FROM public.categories WHERE id = :id');
                $stmt->execute([':id' => $id]);
                header('Location: ?tab=categories&msg=deleted');
                exit;
            }
        } else {
            $tab = 'goods';

            if ($action === 'create' || $action === 'update') {
                $id = (int)($_POST['id'] ?? 0);
                $categoryId = (int)($_POST['categoryID'] ?? 0);
                $name = trim((string)($_POST['name'] ?? ''));
                $priceRaw = str_replace(',', '.', trim((string)($_POST['price'] ?? '0')));
                $discountRaw = str_replace(',', '.', trim((string)($_POST['discount'] ?? '0')));
                $description = trim((string)($_POST['description'] ?? ''));

                if ($categoryId <= 0) {
                    throw new RuntimeException('Оберіть категорію.');
                }
                if ($name === '') {
                    throw new RuntimeException('Назва товару не може бути порожньою.');
                }
                if (!is_numeric($priceRaw) || (float)$priceRaw < 0) {
                    throw new RuntimeException('Ціна має бути коректним невід’ємним числом.');
                }
                if ($discountRaw === '') {
                    $discountRaw = '0';
                }
                if (!is_numeric($discountRaw) || (float)$discountRaw < 0 || (float)$discountRaw > 100) {
                    throw new RuntimeException('Знижка має бути числом від 0 до 100%.');
                }

                $price = number_format((float)$priceRaw, 2, '.', '');
                $discount = number_format((float)$discountRaw, 2, '.', '');
                $descParam = ($description === '') ? null : $description;

                if ($action === 'create') {
                    $stmt = $pdo->prepare('
                        INSERT INTO public.goods ("categoryID", name, image, price, discount, description)
                        VALUES (:categoryID, :name, :image, :price, :discount, :description)
                    ');
                    $stmt->execute([
                        ':categoryID'  => $categoryId,
                        ':name'        => $name,
                        ':image'       => $imagePath,
                        ':price'       => $price,
                        ':discount'    => $discount,
                        ':description' => $descParam,
                    ]);
                    header('Location: ?tab=goods&msg=created');
                    exit;
                }

                if ($action === 'update' && $id > 0) {
                    $stmt = $pdo->prepare('
                        UPDATE public.goods
                        SET "categoryID" = :categoryID,
                            name = :name,
                            image = :image,
                            price = :price,
                            discount = :discount,
                            description = :description
                        WHERE id = :id
                    ');
                    $stmt->execute([
                        ':id'          => $id,
                        ':categoryID'  => $categoryId,
                        ':name'        => $name,
                        ':image'       => $imagePath,
                        ':price'       => $price,
                        ':discount'    => $discount,
                        ':description' => $descParam,
                    ]);
                    header('Location: ?tab=goods&msg=updated');
                    exit;
                }
            }

            if ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) {
                    throw new RuntimeException('Некоректний ID товару.');
                }
                $stmt = $pdo->prepare('DELETE FROM public.goods WHERE id = :id');
                $stmt->execute([':id' => $id]);
                header('Location: ?tab=goods&msg=deleted');
                exit;
            }
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23505') {
            $error = 'Такий запис уже існує (порушення унікальності).';
        } elseif ($e->getCode() === '23503') {
            $error = 'Неможливо виконати дію через зв’язок зовнішнього ключа (наприклад, у категорії ще є товари).';
        } else {
            $error = 'Помилка БД: ' . $e->getMessage();
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$messages = [
    'created' => 'Запис успішно додано.',
    'updated' => 'Запис успішно оновлено.',
    'deleted' => 'Запис успішно видалено.',
];
if (isset($_GET['msg'], $messages[$_GET['msg']])) {
    $notice = $messages[$_GET['msg']];
}

$categories = $pdo->query('SELECT id, category FROM public.categories ORDER BY id ASC')->fetchAll();

$editingCategory = null;
if ($tab === 'categories' && $editId !== null && $editId > 0) {
    $stmt = $pdo->prepare('SELECT id, category FROM public.categories WHERE id = :id');
    $stmt->execute([':id' => $editId]);
    $editingCategory = $stmt->fetch() ?: null;
}

$goods = [];
$editingGood = null;
if ($tab === 'goods') {
    $goods = $pdo->query('
        SELECT g.id, g."categoryID", g.name, g.image, g.price, g.discount, g.created_at, g.description, c.category AS category_name
        FROM public.goods g
        LEFT JOIN public.categories c ON c.id = g."categoryID"
        ORDER BY g.id ASC
    ')->fetchAll();

    if ($editId !== null && $editId > 0) {
        $stmt = $pdo->prepare('
            SELECT id, "categoryID", name, image, price, discount, description
            FROM public.goods
            WHERE id = :id
        ');
        $stmt->execute([':id' => $editId]);
        $editingGood = $stmt->fetch() ?: null;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Адміністрування БД</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; background: #f7f8fa; color: #222; }
        .nav { display: flex; gap: 10px; margin-bottom: 20px; }
        .nav a { padding: 8px 14px; text-decoration: none; background: #e5e7eb; color: #111; border-radius: 6px; }
        .nav a.active { background: #2563eb; color: #fff; }
        .card { background: #fff; padding: 18px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.08); margin-bottom: 20px; }
        .row { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; }
        label { display: flex; flex-direction: column; font-size: 13px; gap: 4px; }
        input, select, textarea { padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 14px; }
        button { padding: 8px 14px; border: 0; border-radius: 5px; background: #2563eb; color: #fff; cursor: pointer; }
        button.danger { background: #dc2626; }
        button.secondary { background: #64748b; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { border: 1px solid #e2e8f0; padding: 8px 10px; text-align: left; font-size: 14px; }
        th { background: #f1f5f9; }
        td.actions-cell { height: 1px; white-space: nowrap; }
        .actions {display: flex; align-items: center; gap: 6px; height: 100%; }
        .actions form { margin: 0; }
        .msg-ok { padding: 10px 14px; background: #dcfce7; color: #166534; border-radius: 6px; margin-bottom: 16px; }
        .msg-err { padding: 10px 14px; background: #fee2e2; color: #991b1b; border-radius: 6px; margin-bottom: 16px; }
        .thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 4px; }
    </style>
</head>
<body>

<h1>Адміністрування каталогу</h1>

<div class="nav">
    <a href="?tab=goods" class="<?= $tab === 'goods' ? 'active' : '' ?>">Товари (goods)</a>
    <a href="?tab=categories" class="<?= $tab === 'categories' ? 'active' : '' ?>">Категорії (categories)</a>
</div>

<?php if ($notice !== null): ?>
    <div class="msg-ok"><?= e($notice) ?></div>
<?php endif; ?>

<?php if ($error !== null): ?>
    <div class="msg-err"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($tab === 'categories'): ?>
    <div class="card">
        <h2><?= $editingCategory ? 'Редагувати категорію #' . e((string)$editingCategory['id']) : 'Додати категорію' ?></h2>
        <form method="post" class="row">
            <input type="hidden" name="target" value="categories">
            <input type="hidden" name="action" value="<?= $editingCategory ? 'update' : 'create' ?>">
            <?php if ($editingCategory): ?>
                <input type="hidden" name="id" value="<?= e((string)$editingCategory['id']) ?>">
            <?php endif; ?>

            <label>
                Назва категорії
                <input type="text" name="category" required value="<?= e($editingCategory['category'] ?? '') ?>">
            </label>

            <button type="submit"><?= $editingCategory ? 'Зберегти зміни' : 'Додати' ?></button>
            <?php if ($editingCategory): ?>
                <a href="?tab=categories">Скасувати</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2>Список категорій</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Назва</th>
                    <th>Дії</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?= e((string)$cat['id']) ?></td>
                    <td><?= e($cat['category']) ?></td>
                    <td class="actions">
                        <a href="?tab=categories&edit=<?= e((string)$cat['id']) ?>">Редагувати</a>
                        <form method="post" onsubmit="return confirm('Видалити категорію?');">
                            <input type="hidden" name="target" value="categories">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e((string)$cat['id']) ?>">
                            <button type="submit" class="danger">Видалити</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="card">
        <h2><?= $editingGood ? 'Редагувати товар #' . e((string)$editingGood['id']) : 'Додати товар' ?></h2>
        <form method="post" class="row" enctype="multipart/form-data">
            <input type="hidden" name="target" value="goods">
            <input type="hidden" name="action" value="<?= $editingGood ? 'update' : 'create' ?>">
            <?php if ($editingGood): ?>
                <input type="hidden" name="id" value="<?= e((string)$editingGood['id']) ?>">
            <?php endif; ?>

            <label>
                Категорія
                <select name="categoryID" required>
                    <option value="">-- оберіть --</option>
                    <?php $selectedCat = (int)($editingGood['categoryID'] ?? 0); ?>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e((string)$cat['id']) ?>" <?= (int)$cat['id'] === $selectedCat ? 'selected' : '' ?>>
                            <?= e($cat['category']) ?> (#<?= e((string)$cat['id']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Назва товару
                <input type="text" name="name" required value="<?= e($editingGood['name'] ?? '') ?>" placeholder="Назва">
            </label>

            <label>
                Ціна
                <input type="number" step="0.01" min="0" name="price" required value="<?= e((string)($editingGood['price'] ?? '')) ?>" placeholder="0.00">
            </label>

            <label>
                Знижка (%)
                <input type="number" step="0.01" min="0" max="100" name="discount" value="<?= e((string)($editingGood['discount'] ?? '0.00')) ?>" placeholder="0.00">
            </label>

            <label>
                Зображення
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            </label>

            <label>
                Опис
                <input type="text" name="description" value="<?= e($editingGood['description'] ?? '') ?>" placeholder="Короткий опис (необов’язково)">
            </label>

            <button type="submit"><?= $editingGood ? 'Зберегти зміни' : 'Додати' ?></button>
            <?php if ($editingGood): ?>
                <a href="?tab=goods">Скасувати</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2>Список товарів</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Категорія</th>
                    <th>Назва</th>
                    <th>Ціна</th>
                    <th>Знижка</th>
                    <th>Дата додавання</th>
                    <th>Зображення</th>
                    <th>Опис</th>
                    <th>Дії</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($goods as $item): ?>
                <tr>
                    <td><?= e((string)$item['id']) ?></td>
                    <td><?= e($item['category_name'] ?? ('ID ' . $item['categoryID'])) ?></td>
                    <td><?= e($item['name']) ?></td>
                    <td><?= e((string)$item['price']) ?></td>
                    <td><?= e((string)($item['discount'] ?? '0.00')) ?>%</td>
                    <td><?= e((string)($item['created_at'] ?? '—')) ?></td>
                    <td>
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= e($item['image']) ?>" alt="" class="thumb"><br>
                            <small><?= e($item['image']) ?></small>
                        <?php else: ?>
                            <em>немає</em>
                        <?php endif; ?>
                    </td>
                    <td><?= e($item['description'] ?? '—') ?></td>
                    <td class="actions-cell">
                        <div class="actions">
                            <a href="?tab=goods&edit=<?= e((string)$item['id']) ?>">Редагувати</a>
                            <form method="post" onsubmit="return confirm('Видалити товар?');">
                                <input type="hidden" name="target" value="goods">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e((string)$item['id']) ?>">
                                <button type="submit" class="danger">Видалити</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

</body>
</html>