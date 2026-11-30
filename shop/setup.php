<?php
declare(strict_types=1);
session_start();
require __DIR__.'/app/db.php';
$storage=__DIR__.'/storage';
if(!is_dir($storage)) mkdir($storage,0775,true);
$dbFile=$storage.'/technova.sqlite';
if(is_file($dbFile)) { echo 'База уже создана. Для повторного импорта удалите storage/technova.sqlite вручную.'; exit; }
$pdo=new PDO('sqlite:'.$dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(__DIR__.'/sql/schema.sql'));
$data=json_decode(file_get_contents(__DIR__.'/data/technova_seed.json'),true,512,JSON_THROW_ON_ERROR);
$pdo->beginTransaction();
try {
    foreach($data['groups'] as $g) {
        $q=$pdo->prepare('INSERT INTO groups(id,name,description) VALUES(?,?,?)');
        $q->execute([$g['id'],$g['name'],$g['description']]);
    }
    foreach($data['preference_ids'] as $id) {
        $q=$pdo->prepare('INSERT INTO preferences(id,name) VALUES(?,?)');
        $q->execute([$id,$id]);
    }
    $categoryIds=[];
    foreach($data['categories'] as $name) {
        $q=$pdo->prepare('INSERT INTO categories(name) VALUES(?)'); $q->execute([$name]);
        $categoryIds[$name]=(int)$pdo->lastInsertId();
    }
    foreach($data['users'] as $u) {
        $q=$pdo->prepare('INSERT INTO users(id,name,password_hash,group_code,behavior) VALUES(?,?,?,?,?)');
        $primary=$u['groups'][0];
        $q->execute([$u['id'],$u['name'],password_hash('123456',PASSWORD_DEFAULT),$primary,$u['behavior']]);
        foreach($u['groups'] as $gid) {
            $q=$pdo->prepare('INSERT INTO user_groups(user_id,group_id,weight) VALUES(?,?,?)');
            $q->execute([$u['id'],$gid,1/count($u['groups'])]);
        }
        foreach($u['preferences'] as $pid=>$val) {
            $q=$pdo->prepare('INSERT INTO user_preferences(user_id,preference_id,value) VALUES(?,?,?)');
            $q->execute([$u['id'],$pid,$val]);
        }
    }
    foreach($data['products'] as $p) {
        $q=$pdo->prepare('INSERT INTO products(id,name,category_id,subcategory,price,stock,brand,variant,warranty,status) VALUES(?,?,?,?,?,?,?,?,?,?)');
        $q->execute([$p['id'],$p['name'],$categoryIds[$p['category']],$p['subcategory'],$p['price'],$p['stock'],$p['brand'],$p['variant'],$p['warranty'],$p['status']]);
        foreach($p['features'] as $pid=>$val) {
            $q=$pdo->prepare('INSERT INTO product_preferences(product_id,preference_id,value) VALUES(?,?,?)');
            $q->execute([$p['id'],$pid,$val]);
        }
    }
    foreach($data['group_preferences'] as $gid=>$values) foreach($values as $pid=>$val) {
        $q=$pdo->prepare('INSERT INTO group_preferences(group_id,preference_id,value) VALUES(?,?,?)');
        $q->execute([$gid,$pid,$val]);
    }
    foreach($data['group_categories'] as $gid=>$values) foreach($values as $cat=>$val) {
        $q=$pdo->prepare('INSERT INTO group_categories(group_id,category_id,value) VALUES(?,?,?)');
        $q->execute([$gid,$categoryIds[$cat],$val]);
    }
    foreach($data['relations'] as $r) {
        $q=$pdo->prepare('INSERT OR IGNORE INTO product_relations(source_product_id,target_product_id,relation_type,weight) VALUES(?,?,?,?)');
        $q->execute([$r['source'],$r['target'],$r['type'],$r['weight']]);
    }
    foreach($data['sessions'] as $s) {
        $q=$pdo->prepare('INSERT INTO sessions(id,user_id,visit_number,started_at,ended_at,visitor_type,entry_profile) VALUES(?,?,?,?,?,?,?)');
        $q->execute([$s['ID сеанса'],$s['ID покупателя'],$s['Номер посещения'],$s['Начало сеанса'],$s['Окончание сеанса'],$s['Тип посетителя'],$s['Профиль при входе']]);
    }
    foreach($data['events'] as $e) {
        $q=$pdo->prepare('INSERT INTO events(id,session_id,user_id,product_id,event_type,details,created_at) VALUES(?,?,?,?,?,?,?)');
        $q->execute([$e['id'],$e['session'],$e['user'],$e['product'],$e['type'],$e['details'],$e['time']]);
    }
    foreach($data['rules'] as $type=>$weight) {
        preg_match('/-?\d+(?:\.\d+)?/',(string)$weight,$m); $numeric=isset($m[0])?(float)$m[0]:0;
        $q=$pdo->prepare('INSERT INTO event_rules(event_type,weight,description) VALUES(?,?,?)');
        $q->execute([$type,$numeric,(string)$weight]);
    }
    $pdo->commit();
    echo '<h2>База TECHNOVA успешно создана</h2><p>Импортировано: '.count($data['products']).' товаров, '.count($data['users']).' покупателей, '.count($data['events']).' событий.</p><p>Учебный пароль для аккаунтов: <b>123456</b>.</p><p><a href="public/index.php">Открыть магазин</a></p><p>После настройки удалите или переименуйте setup.php.</p>';
} catch(Throwable $e) {
    $pdo->rollBack(); http_response_code(500); echo 'Ошибка импорта: '.htmlspecialchars($e->getMessage());
}
