<?php
/* =====================================================
   DOUCHA'S CRAFT — admin/orders.php
   Gestion des commandes avec changement de statut
   ===================================================== */

require_once __DIR__ . '/../db/config.php';
requireAdmin();

$db = getDB();
$message = '';

/* ─── Mise à jour statut ─── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['order_id'])) {
  $orderId   = (int)$_POST['order_id'];
  $newStatus = $_POST['status'] ?? '';
  $allowed   = ['pending','confirmed','processing','shipped','delivered','cancelled'];

  if (in_array($newStatus, $allowed)) {
    $db->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $orderId]);
    $message = "Statut mis à jour.";
  }
}

/* ─── Filtre statut ─── */
$filterStatus = $_GET['status'] ?? 'all';
$statusLabels = [
  'pending'    => ['label' => 'En attente',    'color' => '#f39c12', 'bg' => '#fef5e7'],
  'confirmed'  => ['label' => 'Confirmée',     'color' => '#3498db', 'bg' => '#ebf5fb'],
  'processing' => ['label' => 'En préparation','color' => '#9b59b6', 'bg' => '#f4ecf7'],
  'shipped'    => ['label' => 'Expédiée',      'color' => '#1abc9c', 'bg' => '#e8f8f5'],
  'delivered'  => ['label' => 'Livrée',        'color' => '#27ae60', 'bg' => '#eafaf1'],
  'cancelled'  => ['label' => 'Annulée',       'color' => '#e74c3c', 'bg' => '#fdedec'],
];

$where = $filterStatus !== 'all' ? "WHERE o.status = " . $db->quote($filterStatus) : '';
$orders = $db->query("
  SELECT o.*, COUNT(oi.id) AS item_count
  FROM orders o
  LEFT JOIN order_items oi ON oi.order_id = o.id
  {$where}
  GROUP BY o.id
  ORDER BY o.created_at DESC
")->fetchAll();

/* ─── Détail d'une commande ─── */
$detail = null;
$detailItems = [];
if (!empty($_GET['id'])) {
  $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
  $stmt->execute([(int)$_GET['id']]);
  $detail = $stmt->fetch();
  if ($detail) {
    $detailItems = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $detailItems->execute([$detail['id']]);
    $detailItems = $detailItems->fetchAll();
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Commandes — Admin Doucha's Craft</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="_admin.css">
  <style>
    
    .admin-main { background: var(--bg); padding: 2.5rem; }
    .card { background: white; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); padding: 2rem; margin-bottom: 2rem; }
    .filter-tabs { display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
    .filter-tab { padding: 0.5rem 1.2rem; border-radius: 20px; text-decoration: none; font-size: 0.85rem; font-weight: 500; border: 2px solid var(--border); color: var(--text-muted); transition: all 0.2s; }
    .filter-tab:hover, .filter-tab.active { border-color: var(--primary); color: var(--primary); background: var(--primary-light); }
    table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
    th, td { padding: 0.8rem; text-align: left; border-bottom: 1px solid var(--border); }
    th { color: var(--text-muted); font-weight: 500; }
    .status-badge { display: inline-block; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.8rem; font-weight: 500; }
    .msg-ok { background: #e8f5e9; border-left: 4px solid #4caf50; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; color: #2e7d32; }
    .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
    .detail-box { background: var(--bg); padding: 1.5rem; border-radius: 12px; }
    .detail-box h4 { color: var(--secondary); margin-bottom: 1rem; font-size: 1rem; }
    .detail-row { display: flex; justify-content: space-between; padding: 0.4rem 0; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
    .detail-row:last-child { border-bottom: none; }
    .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }
    .total-line { font-weight: 700; color: var(--primary); font-size: 1.1rem; }
  </style>
</head>
<body>
<div class="admin-layout" style="display:flex;min-height:100vh">
  <?php include '_sidebar.php'; ?>
<main class="admin-main">
    <h1 style="color: var(--secondary); margin-bottom: 2rem;">Gestion des Commandes</h1>

    <?php if ($message): ?><div class="msg-ok">✓ <?= h($message) ?></div><?php endif; ?>

    <!-- Filtres -->
    <div class="filter-tabs">
      <a href="orders.php" class="filter-tab <?= $filterStatus === 'all' ? 'active' : '' ?>">Toutes</a>
      <?php foreach ($statusLabels as $slug => $s): ?>
        <a href="?status=<?= $slug ?>" class="filter-tab <?= $filterStatus === $slug ? 'active' : '' ?>"><?= $s['label'] ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($detail): ?>
    <!-- ─── DÉTAIL COMMANDE ─── -->
    <div class="card" style="position: relative;">
      <a href="orders.php" style="position:absolute;top:1.5rem;right:1.5rem;color:var(--text-muted);font-size:1.5rem;text-decoration:none;">×</a>
      <h2 style="color: var(--secondary);">Commande #<?= h($detail['order_number']) ?></h2>
      <p style="color: var(--text-muted); margin-bottom: 2rem;"><?= date('d/m/Y H:i', strtotime($detail['created_at'])) ?></p>

      <div class="detail-grid">
        <div class="detail-box">
          <h4>Client</h4>
          <div class="detail-row"><span>Nom</span><strong><?= h($detail['customer_name']) ?></strong></div>
          <div class="detail-row"><span>Email</span><?= h($detail['customer_email']) ?></div>
          <div class="detail-row"><span>Téléphone</span><?= h($detail['customer_phone']) ?></div>
          <div class="detail-row"><span>Adresse</span><?= h($detail['address']) ?></div>
          <div class="detail-row"><span>Ville</span><?= h($detail['city']) ?> <?= h($detail['postal_code']) ?></div>
          <div class="detail-row"><span>Gouvernorat</span><?= h($detail['governorate']) ?></div>
        </div>

        <div class="detail-box">
          <h4>Paiement & Statut</h4>
          <?php $pay = ['cash'=>'Paiement à la livraison','virement'=>'Virement','d17'=>'D17']; ?>
          <div class="detail-row"><span>Paiement</span><strong><?= $pay[$detail['payment_method']] ?? $detail['payment_method'] ?></strong></div>
          <div class="detail-row"><span>Sous-total</span><?= number_format($detail['subtotal'], 2) ?> DT</div>
          <div class="detail-row"><span>Livraison</span><?= number_format($detail['delivery_fee'], 2) ?> DT</div>
          <div class="detail-row"><span>Réduction</span>-<?= number_format($detail['discount'], 2) ?> DT</div>
          <div class="detail-row total-line"><span>TOTAL</span><?= number_format($detail['total'], 2) ?> DT</div>

          <form method="POST" style="margin-top: 1.5rem;">
            <input type="hidden" name="order_id" value="<?= $detail['id'] ?>">
            <label style="display:block;margin-bottom:0.5rem;font-weight:500;color:var(--secondary);">Changer le statut</label>
            <div style="display:flex;gap:0.5rem;">
              <select name="status" style="flex:1;padding:0.6rem;border:2px solid var(--border);border-radius:8px;">
                <?php foreach ($statusLabels as $slug => $s): ?>
                  <option value="<?= $slug ?>" <?= $detail['status'] === $slug ? 'selected' : '' ?>><?= $s['label'] ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-primary" style="white-space:nowrap">Mettre à jour</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Articles -->
      <h3 style="margin: 2rem 0 1rem; color: var(--secondary);">Articles commandés</h3>
      <table>
        <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr></thead>
        <tbody>
          <?php foreach ($detailItems as $item): ?>
          <tr>
            <td><?= h($item['name']) ?></td>
            <td><?= number_format($item['price'], 2) ?> DT</td>
            <td><?= (int)$item['qty'] ?></td>
            <td><?= number_format($item['price'] * $item['qty'], 2) ?> DT</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php if ($detail['notes']): ?>
        <div style="margin-top:1.5rem;padding:1rem;background:var(--primary-light);border-radius:8px;border-left:4px solid var(--primary);">
          <strong>Note client :</strong> <?= h($detail['notes']) ?>
        </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ─── LISTE COMMANDES ─── -->
    <div class="card">
      <h2 style="color: var(--secondary); margin-bottom: 1.5rem;">Toutes les commandes (<?= count($orders) ?>)</h2>
      <table>
        <thead>
          <tr><th>N° Commande</th><th>Client</th><th>Articles</th><th>Total</th><th>Statut</th><th>Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
          <?php $s = $statusLabels[$order['status']] ?? ['label' => $order['status'], 'color' => '#999', 'bg' => '#eee']; ?>
          <tr>
            <td><strong><?= h($order['order_number']) ?></strong></td>
            <td>
              <?= h($order['customer_name']) ?><br>
              <small style="color:var(--text-muted)"><?= h($order['customer_phone']) ?></small>
            </td>
            <td><?= (int)$order['item_count'] ?> article(s)</td>
            <td><strong><?= number_format($order['total'], 2) ?> DT</strong></td>
            <td>
              <span class="status-badge" style="background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>">
                <?= $s['label'] ?>
              </span>
            </td>
            <td><?= date('d/m/Y', strtotime($order['created_at'])) ?></td>
            <td>
              <a href="?id=<?= $order['id'] ?>" class="btn btn-secondary" style="padding:0.4rem 0.8rem;font-size:0.85rem;">Détails</a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($orders)): ?>
          <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--text-muted);">Aucune commande trouvée</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
</body>
</html>
