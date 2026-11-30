<?php
session_start(); require __DIR__.'/../app/db.php'; require __DIR__.'/../app/recommend.php';
$user=current_user(); $id=$_GET['id']??''; $q=db()->prepare("SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=?"); $q->execute([$id]); $p=$q->fetch(); if(!$p){http_response_code(404);exit('Товар не найден');}
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!$user){ header('Location: login.php'); exit; }
 if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(400);exit('Ошибка формы');}
 $type=$_POST['action']??'';
 if(in_array($type,['Просмотр товара','Добавление в избранное','Добавление в корзину','Покупка'],true)){
  update_preferences_from_event($user['id'],$id,$type); $msg='Действие записано. Предпочтения обновлены.';
 }
}
if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(24));
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($p['name'])?> — TECHNOVA</title><link rel="stylesheet" href="style.css"></head><body><header><a class="logo" href="index.php">TECHNOVA</a><nav><a href="index.php">Каталог</a><a href="logout.php">Выйти</a></nav></header><main class="detail"><p class="eyebrow"><?=h($p['category'])?> / <?=h($p['subcategory'])?></p><h1><?=h($p['name'])?></h1><p class="muted"><?=h($p['brand'])?> · <?=h($p['variant'])?></p><div class="detail-price"><?=number_format((float)$p['price'],0,'.',' ')?> ₸</div><p>Остаток: <?=h($p['stock'])?> шт. · Гарантия: <?=h($p['warranty'])?> мес.</p><?php if($msg): ?><p class="success"><?=h($msg)?></p><?php endif; ?><?php if($user): ?><form method="post" class="actions"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><button name="action" value="Просмотр товара">Записать просмотр</button><button class="secondary" name="action" value="Добавление в избранное">В избранное</button><button class="secondary" name="action" value="Добавление в корзину">В корзину</button><button class="secondary" name="action" value="Покупка">Учебная покупка</button></form><?php else: ?><p class="muted">Войдите в аккаунт, чтобы сохранять действия и обновлять рекомендации.</p><a href="login.php">Войти в аккаунт</a><?php endif; ?><a href="index.php">← Вернуться в каталог</a></main></body></html>
