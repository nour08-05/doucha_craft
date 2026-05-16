<?php
require_once __DIR__ . '/../db/config.php';
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false,'Méthode non autorisée.');

$customerId    = !empty($_SESSION['customer_id'])    ? (int)$_SESSION['customer_id'] : null;
$customerEmail = !empty($_SESSION['customer_email']) ? $_SESSION['customer_email']   : null;

$name      = trim(strip_tags($_POST['Nom']         ?? ''));
$email     = trim(           $_POST['Email']        ?? '');
$phone     = trim(strip_tags($_POST['Telephone']   ?? ''));
$address   = trim(strip_tags($_POST['Adresse']     ?? ''));
$city      = trim(strip_tags($_POST['Ville']       ?? ''));
$postal    = trim(strip_tags($_POST['CodePostal']  ?? ''));
$gov       = trim(strip_tags($_POST['Gouvernorat'] ?? ''));
$payment   = trim(           $_POST['paiement']     ?? 'cash');
$notes     = trim(strip_tags($_POST['Remarques']   ?? ''));
$cartJson  = trim(           $_POST['cart']         ?? '[]');
$promoCode = strtoupper(trim(strip_tags($_POST['promo_code'] ?? '')));

if (mb_strlen($name) < 2)                       jsonResponse(false,'Nom invalide (min 2 caractères).');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(false,'Email invalide.');
if (empty($phone))                              jsonResponse(false,'Téléphone obligatoire.');
if (empty($address))                            jsonResponse(false,'Adresse obligatoire.');
if (empty($city))                               jsonResponse(false,'Ville obligatoire.');
if (empty($gov))                                jsonResponse(false,'Gouvernorat obligatoire.');
if (!in_array($payment,['cash','virement','d17'])) $payment = 'cash';

$cartItems = json_decode($cartJson, true);
if (!is_array($cartItems) || !count($cartItems)) jsonResponse(false,'Panier vide.');

$subtotal = array_reduce($cartItems, fn($s,$i) => $s + floatval($i['price']??0) * max(1,intval($i['qty']??1)), 0);
$delivery = 7.00;
$discount = 0.00;

if ($promoCode) {
    try {
        $db = getDB();
        $ps = $db->prepare("SELECT * FROM promo_codes WHERE code=:c AND active=1 AND (expires_at IS NULL OR expires_at>=CURDATE()) AND (max_uses IS NULL OR used_count<max_uses) LIMIT 1");
        $ps->execute([':c'=>$promoCode]);
        $pr = $ps->fetch();
        if ($pr && $subtotal >= floatval($pr['min_order'])) {
            $discount = $pr['type']==='percent' ? round($subtotal*floatval($pr['value'])/100,2) : min(floatval($pr['value']),$subtotal);
        }
    } catch(Exception $e) {}
}

$total       = max(0, $subtotal + $delivery - $discount);
$orderNumber = 'DC-'.date('Ymd').'-'.strtoupper(substr(uniqid(),-5));

try {
    $db = getDB();
    $db->beginTransaction();

    $db->prepare("
        INSERT INTO orders (order_number,customer_id,customer_email_link,customer_name,customer_email,customer_phone,address,city,postal_code,governorate,payment_method,subtotal,delivery_fee,discount,total,notes)
        VALUES (:on,:cid,:cemail,:name,:email,:phone,:addr,:city,:post,:gov,:pay,:sub,:del,:dis,:tot,:notes)
    ")->execute([
        ':on'    => $orderNumber,   ':cid'   => $customerId,
        ':cemail'=> $customerEmail ?? $email, ':name'  => $name,
        ':email' => $email,         ':phone' => $phone,
        ':addr'  => $address,       ':city'  => $city,
        ':post'  => $postal,        ':gov'   => $gov,
        ':pay'   => $payment,       ':sub'   => $subtotal,
        ':del'   => $delivery,      ':dis'   => $discount,
        ':tot'   => $total,         ':notes' => $notes,
    ]);

    $orderId  = $db->lastInsertId();
    $itemStmt = $db->prepare("INSERT INTO order_items (order_id,name,price,qty) VALUES (:oid,:name,:price,:qty)");

    foreach ($cartItems as $item) {
        $itemStmt->execute([
            ':oid'   => $orderId,
            ':name'  => mb_substr(strip_tags($item['name']??'Produit'),0,200),
            ':price' => floatval($item['price']??0),
            ':qty'   => max(1,intval($item['qty']??1)),
        ]);
    }

    if ($promoCode && $discount > 0)
        $db->prepare("UPDATE promo_codes SET used_count=used_count+1 WHERE code=?")->execute([$promoCode]);

    $db->commit();
} catch(PDOException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    jsonResponse(false,'Erreur base de données : '.$e->getMessage());
}

// Email
$lines = implode("\n", array_map(fn($i)=>'  - '.($i['name']??'').' x'.($i['qty']??1).' → '.number_format(floatval($i['price']??0)*intval($i['qty']??1),2).' DT', $cartItems));
$body  = "Bonjour {$name},\n\nCommande #{$orderNumber} confirmée !\n\nArticles :\n{$lines}\n\nSous-total : ".number_format($subtotal,2)." DT\nLivraison  : ".number_format($delivery,2)." DT\n";
if ($discount > 0) $body .= "Réduction  : -".number_format($discount,2)." DT\n";
$body .= "TOTAL      : ".number_format($total,2)." DT\n\nLivraison à : {$address}, {$city} {$postal}, {$gov}\nMerci !\nDoucha's Craft";
$h = "From: Doucha's Craft <".SITE_EMAIL.">\r\nContent-Type: text/plain; charset=utf-8\r\n";
@mail($email,      "Confirmation #{$orderNumber}", $body, $h);
@mail(ADMIN_EMAIL, "[Commande] #{$orderNumber} — {$name}", $body, $h);

jsonResponse(true,"Commande #{$orderNumber} confirmée !", ['order_number'=>$orderNumber,'total'=>$total]);
