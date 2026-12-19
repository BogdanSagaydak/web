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
        $error = 'Заповніть усі три поля.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, name, email, password, access
             FROM public.users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $emailInput]);
        $userRow = $stmt->fetch();

        if (
            $userRow !== false
            && password_verify($passwordInput, (string)$userRow['password'])
            && mb_strtolower(trim((string)$userRow['name'])) === mb_strtolower($nameInput)
        ) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'     => (int)$userRow['id'],
                'name'   => (string)$userRow['name'],
                'email'  => (string)$userRow['email'],
                'access' => (string)$userRow['access'],
            ];

            if ($_SESSION['user']['access'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit;
        }

        $error = 'Невірне ім’я, email або пароль.';
    }
}

$pageTitle = 'Вхід';
require_once __DIR__ . '/layout.php';
?>

<div class="auth-box">
    <h2>Вхід</h2>

    <?php if ($error !== null): ?>
        <div class="alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label for="login-name">Ім’я</label>
            <input id="login-name" type="text" name="name" value="<?= e($nameInput) ?>" required>
        </div>

        <div class="form-group">
            <label for="login-email">Email</label>
            <input id="login-email" type="email" name="email" value="<?= e($emailInput) ?>" required>
        </div>

        <div class="form-group">
            <label for="login-password">Пароль</label>
            <input id="login-password" type="password" name="password" required>
        </div>

        <button type="submit" class="btn-submit">Увійти</button>
    </form>

    <div class="auth-switch">
        <a href="register.php">Зареєструватись</a>
    </div>
</div>

<section id="contacts" class="contacts-section">
    <h3>Контакти</h3>
    <p>Email: support@example.com | Телефон: +38 (000) 000-00-00</p>
</section>
</main>
</body>
</html>