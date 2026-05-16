<?php
require_once __DIR__ . '/../db/config.php';
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false,'Méthode non autorisée.');

$customerId = !empty($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : null;
$name    = trim(strip_tags($_POST['Nom']       ?? ''));
$email   = trim(           $_POST['Email']     ?? '');
$phone   = trim(strip_tags($_POST['Telephone'] ?? ''));
$subject = trim(strip_tags($_POST['Sujet']     ?? ''));
$message = trim(strip_tags($_POST['Message']   ?? ''));
if (!empty($_POST['website'])) jsonResponse(false,'Spam.');
if (mb_strlen($name) < 2)                       jsonResponse(false,'Nom invalide.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(false,'Email invalide.');
if (mb_strlen($message) < 5)                    jsonResponse(false,'Message trop court.');

try {
    $db = getDB();
    $db->prepare("INSERT INTO contacts (customer_id,name,email,phone,subject,message) VALUES (:cid,:n,:e,:p,:s,:m)")
       ->execute([':cid'=>$customerId,':n'=>$name,':e'=>$email,':p'=>$phone,':s'=>$subject,':m'=>$message]);
    $body = "Nouveau message de {$name} ({$email})\nSujet: {$subject}\n\n{$message}";
    @mail(ADMIN_EMAIL,"[Contact] ".mb_substr($subject,0,60),$body,"From: ".SITE_EMAIL."\r\n");
    @mail($email,"Confirmation — Doucha's Craft","Bonjour {$name},\n\nVotre message a bien été reçu. Nous vous répondrons sous 24h.\n\nDoucha's Craft","From: ".SITE_EMAIL."\r\n");
    jsonResponse(true,'Message envoyé ! Nous vous répondrons sous 24h.');
} catch(PDOException $e) {
    jsonResponse(false,'Erreur serveur.');
}
