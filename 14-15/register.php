<?php
require_once 'init.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Заповніть логін і пароль.';
    } elseif (isset($_SESSION['users'][$login])) {
        $error = 'Користувач з таким логіном вже існує.';
    } else {
        $_SESSION['users'][$login] = [
            'login' => $login,
            'password' => $password
        ];
        $_SESSION['auth_user'] = $login;
        header('Location: index.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8" />
    <title>Реєстрація</title>
    <link type="text/css" href="lab14-15.css" rel="stylesheet">
</head>
<body>
    <div class="main">
        <div class="header">Реєстрація</div>
        <div class="form-box">
            <?php if ($error !== ''): ?>
                <p class="msg-error"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post" action="register.php">
                <div class="form-group">
                    <label for="login">Логін:</label>
                    <input type="text" id="login" name="login" required>
                </div>
                <div class="form-group">
                    <label for="password">Пароль:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn-link">Зареєструватися</button>
                <a href="index.php" class="btn-link btn-secondary">На головну</a>
            </form>
        </div>
        <div class="footer">

        </div>
    </div>
</body>
</html>