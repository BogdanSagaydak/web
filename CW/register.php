<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$error = null;
$nameInput = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameInput = trim((string)($_POST['name'] ?? ''));
    $emailInput = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $passwordInput = (string)($_POST['password'] ?? '');

    if ($nameInput === '' || $emailInput === '' || $passwordInput === '') {
        $error = 'Заповніть усі поля.';
    } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введіть коректний email.';
    } elseif (mb_strlen($passwordInput) < 6) {
        $error = 'Пароль має містити щонайменше 6 символів.';
    } else {
        $checkStmt = $pdo->prepare('SELECT id FROM public.users WHERE email = :email LIMIT 1');
        $checkStmt->execute([':email' => $emailInput]);

        if ($checkStmt->fetch() !== false) {
            $error = 'Користувач з таким email уже існує.';
        } else {
            $hash = password_hash($passwordInput, PASSWORD_DEFAULT);

            $insertStmt = $pdo->prepare(
                'INSERT INTO public.users (name, email, password, access)
                 VALUES (:name, :email, :password, :access)'
            );
            $insertStmt->execute([
                ':name'     => $nameInput,
                ':email'    => $emailInput,
                ':password' => $hash,
                ':access'   => 'user',
            ]);

            header('Location: login.php');
            exit;
        }
    }
}

$pageTitle = 'Реєстрація';
require_once __DIR__ . '/layout.php';
?>

<div class="auth-box">
    <h2>Реєстрація</h2>

    <?php if ($error !== null): ?>
        <div class="alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label for="reg-name">Ім’я</label>
            <input id="reg-name" type="text" name="name" value="<?= e($nameInput) ?>" required>
        </div>

        <div class="form-group">
            <label for="reg-email">Email</label>
            <input id="reg-email" type="email" name="email" value="<?= e($emailInput) ?>" required>
        </div>

        <div class="form-group">
            <label for="reg-password">Пароль</label>
            <input id="reg-password" type="password" name="password" required>
        </div>

        <button type="submit" class="btn-submit">Зареєструватись</button>
    </form>

    <div class="auth-switch">
        <a href="login.php">Уже є акаунт? Увійти</a>
    </div>
</div>

<section id="contacts" class="contacts-section">
    <h3>Контакти</h3>
    <p>Email: support@example.com | Телефон: +38 (000) 000-00-00</p>
</section>
</main>
</body>
</html>