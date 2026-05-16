<?php
require_once __DIR__ . '/../db/config.php';
header('Content-Type: application/json; charset=utf-8');
requireAdmin();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $db=getDB(); $action=$_POST['action']??''; $id=(int)($_POST['id']??0);
    if ($action==='mark_read'&&$id) $db->prepare("UPDATE notifications SET is_read=1 WHERE id=?")->execute([$id]);
    elseif ($action==='mark_all_read') $db->query("UPDATE notifications SET is_read=1");
    jsonResponse(true,'OK');
}
$db    = getDB();
$since = (int)($_GET['since']??0);
$stmt  = $db->prepare("SELECT *,UNIX_TIMESTAMP(created_at) AS ts FROM notifications WHERE UNIX_TIMESTAMP(created_at)>:s ORDER BY created_at DESC LIMIT 30");
$stmt->execute([':s'=>$since]);
$notifs = $stmt->fetchAll();
$unread = (int)$db->query("SELECT COUNT(*) FROM notifications WHERE is_read=0")->fetchColumn();
echo json_encode(['notifications'=>$notifs,'unread'=>$unread,'server_time'=>time()],JSON_UNESCAPED_UNICODE);
