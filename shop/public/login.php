<?php
declare(strict_types=1);
session_start();

require __DIR__ . '/../app/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        $error = 'Обновите страницу и повторите попытку.';
    } else {
        try {
            $result = api_request('auth.php', 'POST', [
                'login' => trim($_POST['login'] ?? ''),
                'password' => $_POST['password'] ?? ''
            ]);

            if (empty($result['user']) || !is_array($result['user'])) {
                throw new RuntimeException('Не удалось получить профиль пользователя.');
            }

            session_regenerate_id(true);

            $_SESSION['user_id'] = $result['user']['id'];
            $_SESSION['user'] = $result['user'];

            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            $error = 'Неверный ID или пароль. Проверьте подключение API.';
        }
    }
}

$csrf = csrf_token();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — TECHNOVA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <a class="logo" href="index.php">TECHNOVA</a>
    <nav><a href="index.php">Каталог</a></nav>
</header>

<main class="login-wrap">
    <form class="login" method="post">
        <p class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</p>
        <h1>Вход в аккаунт</h1>

        <?php if ($error): ?>
            <p class="error"><?= h($error) ?></p>
        <?php endif; ?>

        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

        <label>ID покупателя</label>
        <input name="login" placeholder="Например, U001" required>

        <label>Пароль</label>
        <input type="password" name="password" required>

        <button type="submit">Войти</button>

        <p class="muted">
            Учебный пароль для всех 10 аккаунтов: 123456
        </p>
    </form>
</main>
</body>
</html>
