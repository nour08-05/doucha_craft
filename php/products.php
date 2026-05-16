<?php
require_once __DIR__ . '/../db/config.php';
header('Content-Type: application/json; charset=utf-8');

$cat   = trim($_GET['cat']   ?? '');
$limit = min(50, (int)($_GET['limit'] ?? 50));
$db    = getDB();

$where  = ['p.active = 1'];
$params = [];
if ($cat !== '') { $where[] = 'c.slug = :cat'; $params[':cat'] = $cat; }

$stmt = $db->prepare("
    SELECT p.id, p.name, p.description, p.price, p.stock, p.image, p.customizable,
           c.name AS cat_name, c.slug AS cat_slug
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE ".implode(' AND ', $where)."
    ORDER BY p.created_at DESC
    LIMIT :lim
");
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$products = array_map(fn($p) => [
    'id'          => (int)$p['id'],
    'name'        => $p['name'],
    'description' => $p['description'] ?? '',
    'price'       => (float)$p['price'],
    'price_fmt'   => number_format($p['price'], 2) . ' DT',
    'stock'       => (int)$p['stock'],
    'image'       => $p['image'] ?? '',
    'customizable'=> (bool)$p['customizable'],
    'cat_name'    => $p['cat_name'] ?? '',
    'cat_slug'    => $p['cat_slug'] ?? '',
], $rows);

echo json_encode(['products' => $products, 'total' => count($products)], JSON_UNESCAPED_UNICODE);
