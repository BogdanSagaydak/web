<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : 0;
$priceFromRaw = str_replace(',', '.', trim((string)($_GET['price_from'] ?? '')));
$priceToRaw = str_replace(',', '.', trim((string)($_GET['price_to'] ?? '')));
$onlyPromo = isset($_GET['promo']) && $_GET['promo'] === '1';
$onlyNew = isset($_GET['new']) && $_GET['new'] === '1';

$priceFrom = ($priceFromRaw !== '' && is_numeric($priceFromRaw) && (float)$priceFromRaw >= 0)
    ? (float)$priceFromRaw
    : null;
$priceTo = ($priceToRaw !== '' && is_numeric($priceToRaw) && (float)$priceToRaw >= 0)
    ? (float)$priceToRaw
    : null;

$activeCategoryName = null;
$categories = getCategories($pdo);

foreach ($categories as $cat) {
    if ((int)$cat['id'] === $categoryId) {
        $activeCategoryName = (string)$cat['category'];
        break;
    }
}

$where = [];
$params = [];
$effectivePriceExpr = 'g.price * (1 - COALESCE(g.discount, 0) / 100.0)';
$newConditionExpr = "g.created_at >= (NOW() - INTERVAL '14 days')";

if ($categoryId > 0) {
    $where[] = 'g."categoryID" = :category_id';
    $params[':category_id'] = $categoryId;
}

if ($priceFrom !== null) {
    $where[] = "({$effectivePriceExpr}) >= :price_from";
    $params[':price_from'] = $priceFrom;
}

if ($priceTo !== null) {
    $where[] = "({$effectivePriceExpr}) <= :price_to";
    $params[':price_to'] = $priceTo;
}

if ($onlyPromo) {
    $where[] = 'COALESCE(g.discount, 0) > 0';
}

if ($onlyNew) {
    $where[] = $newConditionExpr;
}

$sql = "
    SELECT
        g.id,
        g.\"categoryID\",
        g.name,
        g.image,
        g.price,
        COALESCE(g.discount, 0) AS discount,
        g.created_at,
        g.description,
        ({$newConditionExpr}) AS is_new
    FROM public.goods g
";

if ($where !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ($categoryId > 0) ? ' ORDER BY g.id DESC' : ' ORDER BY g.id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$goods = $stmt->fetchAll();

$pageTitle = $activeCategoryName !== null
    ? 'Товари — ' . $activeCategoryName
    : 'Головна — Усі товари';

$resetUrl = $categoryId > 0 ? 'index.php?category=' . $categoryId : 'index.php';

require_once __DIR__ . '/layout.php';
?>

<h2 class="catalog-heading">
    <?= $activeCategoryName !== null ? 'Категорія: ' . e($activeCategoryName) : 'Усі товари' ?>
</h2>

<form method="get" action="index.php" class="filter-bar">
    <?php if ($categoryId > 0): ?>
        <input type="hidden" name="category" value="<?= e((string)$categoryId) ?>">
    <?php endif; ?>

    <label class="filter-field">
        <span>Ціна від</span>
        <input
            type="number"
            name="price_from"
            step="0.01"
            min="0"
            value="<?= $priceFrom !== null ? e((string)$priceFrom) : '' ?>"
            placeholder="0.00"
        >
    </label>

    <label class="filter-field">
        <span>до</span>
        <input
            type="number"
            name="price_to"
            step="0.01"
            min="0"
            value="<?= $priceTo !== null ? e((string)$priceTo) : '' ?>"
            placeholder="100000"
        >
    </label>

    <label class="filter-checkbox">
        <input type="checkbox" name="promo" value="1" <?= $onlyPromo ? 'checked' : '' ?>>
        <span>Акції</span>
    </label>

    <label class="filter-checkbox">
        <input type="checkbox" name="new" value="1" <?= $onlyNew ? 'checked' : '' ?>>
        <span>Новинки</span>
    </label>

    <div class="filter-actions">
        <button type="submit" class="btn-search">Пошук</button>
        <a href="<?= e($resetUrl) ?>" class="btn-reset">Скинути</a>
    </div>
</form>

<?php if (empty($goods)): ?>
    <p class="empty-state">Товарів за заданими критеріями не знайдено.</p>
<?php else: ?>
    <div class="products-list">
        <?php foreach ($goods as $item): ?>
            <?php
            $image = trim((string)($item['image'] ?? ''));
            $description = trim((string)($item['description'] ?? ''));
            $basePrice = (float)$item['price'];
            $discount = (float)($item['discount'] ?? 0);
            $hasDiscount = $discount > 0;
            $finalPrice = $hasDiscount
                ? round($basePrice * (1 - $discount / 100), 2)
                : $basePrice;
            $isNew = filter_var($item['is_new'] ?? false, FILTER_VALIDATE_BOOLEAN);
            ?>
            <div class="product-card">
                <?php if ($image !== ''): ?>
                    <img src="<?= e($image) ?>" alt="<?= e($item['name']) ?>" class="product-thumb">
                <?php endif; ?>

                <div class="product-info">
                    <h3 class="product-title"><?= e($item['name']) ?></h3>

                    <div class="product-price">
                        <?php if ($hasDiscount): ?>
                            <span class="price-old"><?= e(number_format($basePrice, 2, '.', ' ')) ?> грн</span>
                            <span class="price-sale"><?= e(number_format($finalPrice, 2, '.', ' ')) ?> грн</span>
                            <span class="discount-badge">-<?= e(rtrim(rtrim(number_format($discount, 2, '.', ''), '0'), '.')) ?>%</span>
                        <?php else: ?>
                            <span><?= e(number_format($basePrice, 2, '.', ' ')) ?> грн</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($isNew || $description !== ''): ?>
                        <p class="product-desc">
                            <?php if ($isNew): ?>
                                <span class="new-badge">Новинка</span>
                            <?php endif; ?>
                            <?php if ($description !== ''): ?>
                                <?= e($description) ?>
                            <?php endif; ?>
                        </p>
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