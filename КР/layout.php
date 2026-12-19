<?php
declare(strict_types=1);

$user = currentUser();
$admin = isAdmin();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?= e($pageTitle ?? 'Каталог') ?></title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            color: #1e293b;
            background: #ffffff;
        }

        .site-header {
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 18px 20px 14px;
        }

        .header-title {
            text-align: center;
            font-size: 28px;
            font-weight: 400;
            margin: 0 0 16px;
            color: #111827;
        }

        .nav-wrap {
            max-width: 1080px;
            margin: 0 auto;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 10px;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 28px;
            flex-wrap: wrap;
            font-size: 14px;
        }

        .nav-wrap a,
        .nav-trigger {
            position: relative;
            color: #1f2937;
            text-decoration: none;
            padding: 6px 2px;
            cursor: pointer;
            background: none;
            border: none;
            font: inherit;
        }

        .nav-wrap a:hover,
        .nav-trigger:hover {
            color: #0f172a;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .nav-dropdown {
            position: relative;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            min-width: 210px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            padding: 6px 0;
            z-index: 50;
            text-align: left;
        }

        .nav-dropdown:hover .dropdown-menu,
        .nav-dropdown:focus-within .dropdown-menu {
            display: block;
        }

        .dropdown-menu a {
            display: block;
            padding: 8px 14px;
            text-decoration: none;
            color: #1e293b;
        }

        .dropdown-menu a:hover {
            background: #f1f5f9;
            text-decoration: none;
        }

        .dropdown-empty {
            padding: 8px 14px;
            color: #64748b;
            font-size: 13px;
        }

        .admin-link {
            font-weight: 600;
            color: #1d4ed8 !important;
        }

        .page-main {
            max-width: 1200px;
            margin: 28px auto 60px;
            padding: 0 16px;
        }

        .catalog-heading {
            width: 80%;
            margin: 0 auto 14px;
            font-size: 24px;
            font-weight: 400;
            color: #0f172a;
        }

        .filter-bar {
            width: 80%;
            margin: 0 auto 22px;
            padding: 14px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #f8fafc;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px 18px;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }

        .filter-field {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .filter-field input[type="number"] {
            width: 110px;
            padding: 7px 9px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #ffffff;
            font-size: 14px;
        }

        .filter-checkbox {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            user-select: none;
        }

        .filter-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
        }

        .btn-search {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            background: #1e293b;
            color: #ffffff;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-search:hover {
            background: #0f172a;
        }

        .btn-reset {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #ffffff;
            color: #334155;
            font-size: 14px;
            text-decoration: none;
        }

        .btn-reset:hover {
            background: #f1f5f9;
        }

        .products-list {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .product-card {
            width: 80%;
            display: flex;
            flex-direction: row;
            align-items: flex-start;
            gap: 20px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 16px;
            background: #ffffff;
        }

        .product-thumb {
            width: 180px;
            height: 140px;
            object-fit: cover;
            border-radius: 4px;
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
        }

        .product-info {
            flex: 1;
            min-width: 0;
        }

        .product-title {
            margin: 0 0 8px;
            font-size: 18px;
            color: #0f172a;
        }

        .product-price {
            font-size: 16px;
            font-weight: 700;
            color: #15803d;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .price-old {
            color: #64748b;
            font-size: 14px;
            font-weight: 400;
            text-decoration: line-through;
        }

        .price-sale {
            color: #dc2626;
            font-size: 17px;
            font-weight: 700;
        }

        .discount-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            background: #fee2e2;
            color: #b91c1c;
            font-family: Arial, sans-serif;
            font-size: 12px;
            font-weight: 700;
        }

        .new-badge {
            display: inline-block;
            margin-right: 6px;
            padding: 2px 7px;
            border-radius: 4px;
            background: #dbeafe;
            color: #1d4ed8;
            font-family: Arial, sans-serif;
            font-size: 12px;
            font-weight: 700;
            vertical-align: middle;
        }

        .product-desc {
            margin: 0;
            color: #475569;
            line-height: 1.5;
            font-size: 14px;
        }

        .empty-state {
            width: 80%;
            margin: 0 auto;
            color: #475569;
        }

        @media (max-width: 768px) {
            .catalog-heading,
            .filter-bar,
            .product-card,
            .empty-state {
                width: 100%;
            }

            .filter-actions {
                margin-left: 0;
                width: 100%;
            }

            .product-card {
                flex-direction: column;
            }

            .product-thumb {
                width: 100%;
                height: 200px;
            }
        }

        .auth-box {
            max-width: 400px;
            margin: 20px auto;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 24px;
            background: #ffffff;
        }

        .auth-box h2 {
            margin: 0 0 18px;
            font-size: 20px;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            color: #334155;
        }

        .form-group input {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 14px;
        }

        .btn-submit {
            width: 100%;
            padding: 10px 14px;
            border: none;
            border-radius: 4px;
            background: #1e293b;
            color: #ffffff;
            font-size: 15px;
            cursor: pointer;
        }

        .btn-submit:hover {
            background: #0f172a;
        }

        .auth-switch {
            margin-top: 14px;
            text-align: center;
            font-size: 14px;
        }

        .auth-switch a {
            color: #2563eb;
            text-decoration: none;
        }

        .auth-switch a:hover {
            text-decoration: underline;
        }

        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 10px 12px;
            border-radius: 4px;
            margin-bottom: 14px;
            font-size: 14px;
        }

        .contacts-section {
            max-width: 840px;
            margin: 48px auto 0;
            padding-top: 24px;
            border-top: 1px solid #e5e7eb;
            color: #475569;
            font-size: 14px;
        }
    </style>
</head>
<body>
<header class="site-header">
    <h1 class="header-title">Sofa</h1>
    <?php $categories = $categories ?? getCategories($pdo); ?>
    <nav class="nav-wrap">
        <a href="index.php">Головна</a>

        <div class="nav-dropdown">
            <a href="index.php" class="nav-trigger">Категорії</a>
            <div class="dropdown-menu">
                <a href="index.php">Усі товари</a>
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $cat): ?>
                        <a href="index.php?category=<?= e((string)$cat['id']) ?>">
                            <?= e($cat['category']) ?>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="dropdown-empty">Категорій ще немає</div>
                <?php endif; ?>
            </div>
        </div>

        <a href="#contacts">Контакти</a>

        <?php if ($user === null): ?>
            <a href="login.php">Вхід/Реєстрація</a>
        <?php else: ?>
            <?php if ($admin): ?>
                <a href="admin.php" class="admin-link">Кабінет адміністратора</a>
            <?php endif; ?>
            <a href="logout.php">Вихід</a>
        <?php endif; ?>
    </nav>
</header>

<main class="page-main">