<?php
function recommendation_list(?array $user): array {
    $pdo=db();
    $prefs=[]; $group=$user['group_code'] ?? null; $context=[];
    if ($user) {
        $q=$pdo->prepare('SELECT preference_id,value FROM user_preferences WHERE user_id=?');
        $q->execute([$user['id']]); foreach($q as $r) $prefs[$r['preference_id']]=(float)$r['value'];
        $q=$pdo->prepare("SELECT DISTINCT product_id FROM events WHERE user_id=? AND product_id IS NOT NULL AND event_type IN ('Просмотр товара','Повторный просмотр','Добавление в избранное','Добавление в корзину','Покупка') ORDER BY created_at DESC LIMIT 12");
        $q->execute([$user['id']]); $context=array_column($q->fetchAll(),'product_id');
    }
    $products=$pdo->query("SELECT p.*,c.name AS category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.stock>0 AND p.status='В продаже'")->fetchAll();
    $out=[];
    foreach($products as $p) {
        $features=[]; $q=$pdo->prepare('SELECT preference_id,value FROM product_preferences WHERE product_id=?');
        $q->execute([$p['id']]); foreach($q as $r) $features[$r['preference_id']]=(float)$r['value'];
        // Convert 0..1 preference and feature values into a normalized match 0..1.
        $personal=0.5; $den=0; $num=0;
        if ($prefs) {
            foreach($prefs as $k=>$v) {
                $f=$features[$k] ?? .5; $weight=abs($v-.5);
                if ($weight>0) { $num += (($v>=.5) ? $f : (1-$f))*$weight; $den += $weight; }
            }
            if ($den>0) $personal=$num/$den;
        }
        $groupScore=.5;
        if ($group) {
            $q=$pdo->prepare('SELECT value FROM group_preferences WHERE group_id=? AND preference_id=?');
            $sum=0;$d=0;
            foreach($features as $k=>$f) {
                $q->execute([$group,$k]); $v=$q->fetchColumn();
                if ($v!==false) { $w=abs((float)$v-.5); if($w>0){$sum+=(((float)$v>=.5)?$f:(1-$f))*$w;$d+=$w;} }
            }
            if($d>0)$groupScore=$sum/$d;
        }
        $categoryScore=.5;
        if ($group) {
            $q=$pdo->prepare('SELECT gc.value FROM group_categories gc JOIN categories c ON c.id=gc.category_id WHERE gc.group_id=? AND c.name=?');
            $q->execute([$group,$p['category']]); $v=$q->fetchColumn();
            if($v!==false)$categoryScore=(float)$v;
        }
        $relation=.5;
        if ($context) {
            $marks=implode(',',array_fill(0,count($context),'?'));
            $sql="SELECT AVG(weight) FROM product_relations WHERE source_product_id IN ($marks) AND target_product_id=?";
            $q=$pdo->prepare($sql); $q->execute(array_merge($context,[$p['id']])); $v=$q->fetchColumn();
            if($v!==false && $v!==null)$relation=(float)$v;
        }
        $total=.55*$personal+.20*$groupScore+.15*$categoryScore+.10*$relation;
        $out[]=$p+['personal'=>$personal,'group_score'=>$groupScore,'category_score'=>$categoryScore,'relation_score'=>$relation,'score'=>$total];
    }
    usort($out,fn($a,$b)=>($b['score']<=>$a['score']) ?: strcmp($a['id'],$b['id']));
    return $out;
}
function update_preferences_from_event(string $userId,string $productId,string $type): void {
    $pdo=db();
    $q=$pdo->prepare('SELECT weight FROM event_rules WHERE event_type=?'); $q->execute([$type]); $weight=$q->fetchColumn();
    if($weight===false || !in_array($type,['Просмотр товара','Добавление в избранное','Добавление в корзину','Покупка','Возврат товара'],true)) return;
    $q=$pdo->prepare('SELECT preference_id,value FROM product_preferences WHERE product_id=?'); $q->execute([$productId]);
    $rows=$q->fetchAll();
    $pdo->beginTransaction();
    try {
        $ins=$pdo->prepare('INSERT INTO events(id,session_id,user_id,product_id,event_type,details,created_at) VALUES(?,?,?,?,?,?,CURRENT_TIMESTAMP)');
        $ins->execute(['LIVE'.bin2hex(random_bytes(5)),null,$userId,$productId,$type,'Действие из интерфейса магазина']);
        $upd=$pdo->prepare('UPDATE user_preferences SET value=MIN(1,MAX(0,value + ? * (? - 0.5) * 0.25)), updated_at=CURRENT_TIMESTAMP WHERE user_id=? AND preference_id=?');
        foreach($rows as $r) $upd->execute([(float)$weight,(float)$r['value'],$userId,$r['preference_id']]);
        $pdo->commit();
    } catch(Throwable $e) { $pdo->rollBack(); throw $e; }
}
