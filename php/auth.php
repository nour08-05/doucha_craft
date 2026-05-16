<?php
require_once __DIR__ . '/../db/config.php';
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'register') {
    $name=$_POST['name']??''; $email=$_POST['email']??''; $pwd=$_POST['password']??''; $con=$_POST['confirm']??''; $phone=$_POST['phone']??'';
    if (mb_strlen(trim($name))<2) jsonResponse(false,'Nom trop court.');
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) jsonResponse(false,'Email invalide.');
    if (mb_strlen($pwd)<6) jsonResponse(false,'Mot de passe trop court (min 6).');
    if ($pwd!==$con) jsonResponse(false,'Mots de passe différents.');
    try {
        $db=getDB();
        if ($db->prepare("SELECT id FROM customers WHERE email=:e")->execute([':e'=>$email]) && $db->query("SELECT id FROM customers WHERE email='".addslashes($email)."'")->fetch()) jsonResponse(false,'Email déjà utilisé.');
        $db->prepare("INSERT INTO customers (name,email,password,phone) VALUES (:n,:e,:p,:ph)")->execute([':n'=>trim($name),':e'=>$email,':p'=>password_hash($pwd,PASSWORD_DEFAULT),':ph'=>trim($phone)]);
        $id=$db->lastInsertId();
        session_regenerate_id(true);
        $_SESSION['customer_id']=$id; $_SESSION['customer_name']=trim($name); $_SESSION['customer_email']=$email;
        jsonResponse(true,'Compte créé ! Bienvenue '.trim($name).' !',['name'=>trim($name),'email'=>$email]);
    } catch(PDOException $e){ jsonResponse(false,'Email déjà utilisé ou erreur serveur.'); }
}

if ($action === 'login') {
    $email=$_POST['email']??''; $pwd=$_POST['password']??'';
    if (!$email||!$pwd) jsonResponse(false,'Email et mot de passe requis.');
    try {
        $db=getDB(); $s=$db->prepare("SELECT * FROM customers WHERE email=:e AND active=1 LIMIT 1"); $s->execute([':e'=>$email]); $c=$s->fetch();
        if (!$c||!password_verify($pwd,$c['password'])){sleep(1);jsonResponse(false,'Email ou mot de passe incorrect.');}
        session_regenerate_id(true);
        $_SESSION['customer_id']=$c['id']; $_SESSION['customer_name']=$c['name']; $_SESSION['customer_email']=$c['email'];
        jsonResponse(true,'Bienvenue '.$c['name'].' !',['name'=>$c['name'],'email'=>$c['email']]);
    } catch(Exception $e){ jsonResponse(false,'Erreur serveur.'); }
}

if ($action === 'logout') { $_SESSION=[]; session_destroy(); jsonResponse(true,'Déconnecté.'); }

if ($action === 'check') {
    if (!empty($_SESSION['customer_id'])) jsonResponse(true,'Connecté',['id'=>$_SESSION['customer_id'],'name'=>$_SESSION['customer_name'],'email'=>$_SESSION['customer_email']]);
    else jsonResponse(false,'Non connecté');
}

if ($action === 'get_account') {
    if (empty($_SESSION['customer_id'])) jsonResponse(false,'Non connecté.');
    try {
        $db=getDB(); $cid=(int)$_SESSION['customer_id']; $cem=$_SESSION['customer_email'];
        $os=$db->prepare("SELECT o.id,o.order_number,o.total,o.status,o.created_at,COUNT(oi.id) AS item_count FROM orders o LEFT JOIN order_items oi ON oi.order_id=o.id WHERE o.customer_id=:cid OR o.customer_email_link=:e GROUP BY o.id ORDER BY o.created_at DESC LIMIT 10");
        $os->execute([':cid'=>$cid,':e'=>$cem]); $orders=$os->fetchAll();
        $ms=$db->prepare("SELECT c.*,r.message AS reply,r.created_at AS reply_date FROM contacts c LEFT JOIN contact_replies r ON r.contact_id=c.id WHERE c.customer_id=:cid OR c.email=:e ORDER BY c.created_at DESC LIMIT 20");
        $ms->execute([':cid'=>$cid,':e'=>$cem]); $messages=$ms->fetchAll();
        $ps=$db->prepare("SELECT id,name,email,phone,address,city,governorate,created_at FROM customers WHERE id=:id"); $ps->execute([':id'=>$cid]); $profile=$ps->fetch();
        $db->prepare("UPDATE contacts SET reply_read=1 WHERE (customer_id=:cid OR email=:e) AND reply_read=0")->execute([':cid'=>$cid,':e'=>$cem]);
        jsonResponse(true,'OK',['profile'=>$profile,'orders'=>$orders,'messages'=>$messages]);
    } catch(Exception $e){ jsonResponse(false,'Erreur serveur.'); }
}

if ($action === 'update_profile') {
    if (empty($_SESSION['customer_id'])) jsonResponse(false,'Non connecté.');
    $name=trim(strip_tags($_POST['name']??'')); $phone=trim(strip_tags($_POST['phone']??'')); $city=trim(strip_tags($_POST['city']??'')); $gov=trim(strip_tags($_POST['gov']??'')); $addr=trim(strip_tags($_POST['address']??''));
    if (mb_strlen($name)<2) jsonResponse(false,'Nom invalide.');
    try {
        $db=getDB(); $cid=(int)$_SESSION['customer_id']; $newpwd=trim($_POST['new_password']??''); $curpwd=trim($_POST['current_password']??'');
        if ($newpwd) {
            if (mb_strlen($newpwd)<6) jsonResponse(false,'Nouveau MDP trop court.');
            $row=$db->query("SELECT password FROM customers WHERE id=$cid")->fetch();
            if (!password_verify($curpwd,$row['password'])) jsonResponse(false,'MDP actuel incorrect.');
            $db->prepare("UPDATE customers SET name=:n,phone=:p,city=:c,governorate=:g,address=:a,password=:pw WHERE id=:id")->execute([':n'=>$name,':p'=>$phone,':c'=>$city,':g'=>$gov,':a'=>$addr,':pw'=>password_hash($newpwd,PASSWORD_DEFAULT),':id'=>$cid]);
        } else {
            $db->prepare("UPDATE customers SET name=:n,phone=:p,city=:c,governorate=:g,address=:a WHERE id=:id")->execute([':n'=>$name,':p'=>$phone,':c'=>$city,':g'=>$gov,':a'=>$addr,':id'=>$cid]);
        }
        $_SESSION['customer_name']=$name;
        jsonResponse(true,'Profil mis à jour.');
    } catch(Exception $e){ jsonResponse(false,'Erreur serveur.'); }
}

jsonResponse(false,'Action inconnue.');
