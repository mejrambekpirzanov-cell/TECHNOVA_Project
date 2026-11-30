<?php
session_start(); require __DIR__.'/../app/db.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')) $error='Обновите страницу и повторите попытку.';
 else {
  $q=db()->prepare('SELECT id,name,password_hash FROM users WHERE id=?'); $q->execute([trim($_POST['login']??'')]); $u=$q->fetch();
  if($u && password_verify($_POST['password']??'',$u['password_hash'])) { session_regenerate_id(true); $_SESSION['user_id']=$u['id']; header('Location: index.php'); exit; }
  $error='Неверный ID или пароль.';
 }
}
if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(24));
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Вход — TECHNOVA</title><link rel="stylesheet" href="style.css"></head><body><header><a class="logo" href="index.php">TECHNOVA</a><nav><a href="index.php">Каталог</a></nav></header><main class="login-wrap"><form class="login" method="post"><p class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</p><h1>Вход в аккаунт</h1><?php if($error): ?><p class="error"><?=h($error)?></p><?php endif; ?><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><label>ID покупателя</label><input name="login" placeholder="Например, U001" required><label>Пароль</label><input type="password" name="password" required><button>Войти</button><p class="muted">Учебный пароль для всех 10 аккаунтов: 123456</p></form></main></body></html>
