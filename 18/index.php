<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : 0;
$activeCategoryName = null;
$categories = getCategories($pdo);

if ($categoryId > 0) {
    foreach ($categories as $cat) {
        if ((int)$cat['id'] === $categoryId) {
            $activeCategoryName = (string)$cat['category'];
            break;
        }
    }

    $stmt = $pdo->prepare(
        'SELECT id, "categoryID", name, image, price, description
         FROM public.goods
         WHERE "categoryID" = :category_id
         ORDER BY id DESC'
    );
    $stmt->execute([':category_id' => $categoryId]);
} else {
    $stmt = $pdo->query(
        'SELECT id, "categoryID", name, image, price, description
         FROM public.goods
         ORDER BY id ASC'
    );
}

$goods = $stmt->fetchAll();

$pageTitle = $activeCategoryName !== null
    ? 'Товари — ' . $activeCategoryName
    : 'Головна — Усі товари';

require_once __DIR__ . '/layout.php';
?>

<h2>
    <?= $activeCategoryName !== null ? 'Категорія: ' . e($activeCategoryName) : 'Усі товари' ?>
</h2>

<?php if (empty($goods)): ?>
    <p>Товарів поки немає.</p>
<?php else: ?>
    <div class="products-list">
        <?php foreach ($goods as $item): ?>
            <?php
            $image = trim((string)($item['image'] ?? ''));
            $description = trim((string)($item['description'] ?? ''));
            ?>
            <div class="product-card">
                <?php if ($image !== ''): ?>
                    <img src="<?= e($image) ?>" alt="<?= e($item['name']) ?>" class="product-thumb">
                <?php endif; ?>

                <div class="product-info">
                    <h3 class="product-title"><?= e($item['name']) ?></h3>
                    <div class="product-price"><?= e((string)$item['price']) ?> грн</div>
                    <?php if ($description !== ''): ?>
                        <p class="product-desc"><?= e($description) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section id="contacts" class="contacts-section">
    <h3>Контакти</h3>
    <p>Email: support@example.com | Телефон: +38 (000) 000-00-00</p>
</section>
</main>
</body>
</html>