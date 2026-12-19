<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isAdmin(): bool
{
    return (currentUser()['access'] ?? '') === 'admin';
}

function getCategories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, category FROM public.categories ORDER BY category ASC, id ASC');
    return $stmt->fetchAll();
}