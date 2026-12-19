<?php
require_once 'init.php';
$isLoggedIn = !empty($_SESSION['auth_user']);
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8" />
    <title>Каталог меблів</title>
    <link type="text/css" href="lab14-15.css" rel="stylesheet">
</head>
<body>

    <div class="main">

        <div class="header">
            <div>Header</div>
            <div class="auth-bar">
                <?php if (!$isLoggedIn): ?>
                    <a href="login.php" class="btn-link">Вхід</a>
                    <a href="register.php" class="btn-link">Реєстрація</a>
                <?php else: ?>
                    <span class="auth-user">Користувач: <b><?= e($_SESSION['auth_user']) ?></b></span>
                    <a href="add_product.php" class="btn-link">Додати Продукт</a>
                    <a href="logout.php" class="btn-link btn-secondary">Вийти</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="menu">
            <ul id="nav">
                <li><a href="index.php" title="На головну">Головна</a></li>
                <li>
                    <a href="#" title="Інформація про компанію">Про нас</a>
                    <ul>
                        <li><a href="#">Продукти</a></li>
                        <li><a href="#">Команда</a></li>
                    </ul>
                </li>
                <li>
                    <a href="#" title="Що ми можемо для Вас зробити">Послуги</a>
                    <ul>
                        <li><a href="#">Послуга один</a></li>
                        <li><a href="#">Послуга два</a></li>
                        <li><a href="#">Послуга три</a></li>
                        <li><a href="#">Послуга чотири</a></li>
                    </ul>
                </li>
                <li>
                    <a href="#" title="Наші роботи">Портфоліо</a>
                    <ul>
                        <li><a href="#">Дивани</a></li>
                        <li><a href="#">Крісла</a></li>
                        <li><a href="#">Столи</a></li>
                        <li><a href="#">Шафи</a></li>
                    </ul>
                </li>
                <li>
                    <a href="#" title="Вартість послуг">Ціни</a>
                    <ul>
                        <li><a href="#">Базовий</a></li>
                        <li><a href="#">Стандартний</a></li>
                        <li><a href="#">Преміум</a></li>
                    </ul>
                </li>
                <li>
                    <a href="#" title="Корисні статті">Блог</a>
                    <ul>
                        <li><a href="#">Новини</a></li>
                        <li><a href="#">Поради</a></li>
                        <li><a href="#">Огляди</a></li>
                    </ul>
                </li>
                <li>
                    <a href="#" title="Відгуки клієнтів">Відгуки</a>
                    <ul>
                        <li><a href="#">Клієнти</a></li>
                        <li><a href="#">Партнери</a></li>
                    </ul>
                </li>
                <li>
                    <a href="#" title="Як з нами зв'язатися">Контакти</a>
                    <ul>
                        <li><a href="#">Години роботи</a></li>
                        <li><a href="#">Місцерозташування</a></li>
                    </ul>
                </li>
            </ul>
        </div>

        

        <?php if (!empty($_SESSION['products'])): ?>
            <div class="added-products-column">
                <h3 class="added-title">Додані товари</h3>
                <?php foreach ($_SESSION['products'] as $product): ?>
                    <div class="column-item">
                    <div class="product-media">
                        <img src="<?= $product['image'] ?>" alt="<?= $product['name'] ?>">
                    </div>
                    <div class="product-info">
                        <p class="product-title"><?= $product['name'] ?></p>
                        <p class="product-price"><?= (string)$product['price'] ?> грн</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="footer">
            
        </div>

    </div>

</body>
</html>