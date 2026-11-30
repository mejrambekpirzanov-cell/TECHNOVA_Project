<?php
declare(strict_types=1);

session_start();

require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/recommend.php';

$user = current_user();
$id = trim($_GET['id'] ?? '');

$products = api_request('products.php');
$product = null;

foreach ($products as $item) {
    if (($item['id'] ?? '') === $id) {
        $product = $item;
        break;
    }
}

if (!$product) {
    http_response_code(404);
    exit('Товар не найден');
}

$p = $product;
$p['category'] = $p['category_name'] ?? '';

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user) {
        header('Location: login.php');
        exit;
    }

    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Ошибка проверки формы');
    }

    $type = $_POST['action'] ?? '';

    $allowed = [
        'Просмотр товара',
        'Добавление в избранное',
        'Добавление в корзину',
        'Покупка'
    ];

    if (in_array($type, $allowed, true)) {
        try {
            update_preferences_from_event($user['id'], $id, $type);
            $msg = 'Действие записано. Предпочтения обновлены.';
        } catch (Throwable $e) {
            $error = 'Не удалось сохранить действие. Проверьте доступность API.';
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
    <title><?= h($p['name']) ?> — TECHNOVA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a class="logo" href="index.php">TECHNOVA</a>
    <nav>
        <a href="index.php">Каталог</a>
        <?php if ($user): ?>
            <a href="logout.php">Выйти</a>
        <?php else: ?>
            <a href="login.php">Войти</a>
        <?php endif; ?>
    </nav>
</header>

<main class="detail">
    <p class="eyebrow">
        <?= h($p['category']) ?> / <?= h($p['subcategory'] ?? '') ?>
    </p>

    <h1><?= h($p['name']) ?></h1>

    <p class="muted">
        <?= h($p['brand'] ?? '') ?> · <?= h($p['variant'] ?? '') ?>
    </p>

    <div class="detail-price">
        <?= number_format((float)$p['price'], 0, '.', ' ') ?> ₸
    </div>

    <p>
        Остаток: <?= h($p['stock']) ?> шт.
        · Гарантия: <?= h($p['warranty'] ?? '') ?> мес.
    </p>

    <?php if ($msg): ?>
        <p class="success"><?= h($msg) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= h($error) ?></p>
    <?php endif; ?>

    <?php if ($user): ?>
        <form method="post" class="actions">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

            <button name="action" value="Просмотр товара">
                Записать просмотр
            </button>

            <button class="secondary" name="action" value="Добавление в избранное">
                В избранное
            </button>

            <button class="secondary" name="action" value="Добавление в корзину">
                В корзину
            </button>

            <button class="secondary" name="action" value="Покупка">
                Учебная покупка
            </button>
        </form>
    <?php else: ?>
        <p class="muted">
            Войдите в аккаунт, чтобы сохранять действия и обновлять рекомендации.
        </p>
        <a href="login.php">Войти в аккаунт</a>
    <?php endif; ?>

    <p><a href="index.php">← Вернуться в каталог</a></p>
</main>

</body>
</html>
