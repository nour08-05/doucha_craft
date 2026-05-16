<?php
require_once __DIR__ . '/../db/config.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false,'Méthode non autorisée.');
$code     = strtoupper(trim(strip_tags($_POST['code'] ?? '')));
$subtotal = abs(floatval($_POST['subtotal'] ?? 0));
if (!$code) jsonResponse(false,'Entrez un code promo.');
try {
    $db = getDB();
    $ps = $db->prepare("SELECT * FROM promo_codes WHERE code=:c AND active=1 AND (expires_at IS NULL OR expires_at>=CURDATE()) AND (max_uses IS NULL OR used_count<max_uses) LIMIT 1");
    $ps->execute([':c'=>$code]);
    $p = $ps->fetch();
    if (!$p) jsonResponse(false,'Code invalide ou expiré.');
    if ($subtotal < floatval($p['min_order'])) jsonResponse(false,'Commande minimum : '.number_format($p['min_order'],2).' DT.');
    $discount = $p['type']==='percent' ? round($subtotal*floatval($p['value'])/100,2) : min(floatval($p['value']),$subtotal);
    $label    = $p['type']==='percent' ? $p['value'].'% de réduction' : number_format($discount,2).' DT de réduction';
    jsonResponse(true,"Code appliqué ! {$label}",['code'=>$p['code'],'discount'=>$discount,'discount_fmt'=>number_format($discount,2).' DT','label'=>$label]);
} catch(Exception $e) { jsonResponse(false,'Erreur serveur.'); }
