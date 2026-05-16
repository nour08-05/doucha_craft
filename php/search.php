<?php
require_once __DIR__ . '/../db/config.php';
header('Content-Type: application/json; charset=utf-8');
$q=$_GET['q']??''; $limit=min(20,(int)($_GET['limit']??12));
$db=getDB();
if (strlen(trim($q))<1){echo json_encode(['results'=>[],'total'=>0]);exit;}
$stmt=$db->prepare("SELECT p.id,p.name,p.description,p.price,p.stock,p.image,c.name AS cat FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND (p.name LIKE :q OR p.description LIKE :q2) ORDER BY p.name ASC LIMIT :lim");
$stmt->bindValue(':q',"%{$q}%"); $stmt->bindValue(':q2',"%{$q}%"); $stmt->bindValue(':lim',$limit,PDO::PARAM_INT); $stmt->execute();
$results=array_map(fn($p)=>['id'=>(int)$p['id'],'name'=>$p['name'],'description'=>mb_substr($p['description']??'',0,100),'price'=>(float)$p['price'],'price_fmt'=>number_format($p['price'],2).' DT','stock'=>(int)$p['stock'],'image'=>$p['image']??'','category'=>$p['cat']??'','name_hl'=>str_ireplace($q,'<mark>'.$q.'</mark>',htmlspecialchars($p['name'])),'url'=>'produit.html'],$stmt->fetchAll());
echo json_encode(['results'=>$results,'total'=>count($results),'query'=>$q],JSON_UNESCAPED_UNICODE);
