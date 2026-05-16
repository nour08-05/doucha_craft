<?php
/* =====================================================
   DOUCHA'S CRAFT — admin/promos.php
   Gestion des codes promotionnels
   ===================================================== */

require_once __DIR__ . '/../db/config.php';
requireAdmin();

$db = getDB();
$message = '';
$error   = '';

/* ─── Actions ─── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'save') {
    $id       = (int)($_POST['id'] ?? 0);
    $code     = strtoupper(trim(preg_replace('/[^A-Z0-9]/i', '', $_POST['code'] ?? '')));
    $type     = in_array($_POST['type'] ?? '', ['percent','fixed']) ? $_POST['type'] : 'fixed';
    $value    = abs((float)($_POST['value'] ?? 0));
    $minOrder = abs((float)($_POST['min_order'] ?? 0));
    $maxUses  = $_POST['max_uses'] !== '' ? abs((int)$_POST['max_uses']) : null;
    $expires  = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
    $active   = isset($_POST['active']) ? 1 : 0;

    if (empty($code) || $value <= 0) {
      $error = 'Code et valeur obligatoires.';
    } elseif ($type === 'percent' && $value > 100) {
      $error = 'Un pourcentage ne peut pas dépasser 100%.';
    } else {
      try {
        if ($id > 0) {
          $db->prepare("
            UPDATE promo_codes
            SET code=:code, type=:type, value=:value, min_order=:min,
                max_uses=:maxu, expires_at=:exp, active=:active
            WHERE id=:id
          ")->execute([':code'=>$code,':type'=>$type,':value'=>$value,
              ':min'=>$minOrder,':maxu'=>$maxUses,':exp'=>$expires,':active'=>$active,':id'=>$id]);
          $message = "Code «{$code}» modifié.";
        } else {
          $db->prepare("
            INSERT INTO promo_codes (code, type, value, min_order, max_uses, expires_at, active)
            VALUES (:code,:type,:value,:min,:maxu,:exp,:active)
          ")->execute([':code'=>$code,':type'=>$type,':value'=>$value,
              ':min'=>$minOrder,':maxu'=>$maxUses,':exp'=>$expires,':active'=>$active]);
          $message = "Code «{$code}» créé.";
        }
      } catch (PDOException $e) {
        $error = strpos($e->getMessage(), 'Duplicate') !== false
          ? "Ce code existe déjà." : "Erreur : " . $e->getMessage();
      }
    }

  } elseif ($action === 'toggle') {
    $id = (int)$_POST['id'];
    $db->prepare("UPDATE promo_codes SET active = NOT active WHERE id = ?")->execute([$id]);
    $message = 'Statut mis à jour.';

  } elseif ($action === 'delete') {
    $id = (int)$_POST['id'];
    $db->prepare("DELETE FROM promo_codes WHERE id = ?")->execute([$id]);
    $message = 'Code supprimé.';
  }
}

/* ─── Données ─── */
$promos = $db->query("SELECT * FROM promo_codes ORDER BY created_at DESC")->fetchAll();
$editPromo = null;
if (!empty($_GET['edit'])) {
  $s = $db->prepare("SELECT * FROM promo_codes WHERE id = ?");
  $s->execute([(int)$_GET['edit']]);
  $editPromo = $s->fetch();
}

// Stats rapides
$totalActive  = (int)$db->query("SELECT COUNT(*) FROM promo_codes WHERE active=1")->fetchColumn();
$totalUsed    = (int)$db->query("SELECT SUM(used_count) FROM promo_codes")->fetchColumn();
$totalSaved   = $db->query("
  SELECT COALESCE(SUM(discount),0) FROM orders WHERE discount > 0
")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Codes Promo — Admin Doucha's Craft</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="_admin.css">
  <style>
    body{margin:0}
    
    .admin-main{background:var(--bg);padding:2.5rem;overflow-y:auto}
    .stats-mini{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem}
    .stat-mini{background:white;padding:1.2rem 1.5rem;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.05)}
    .stat-mini .val{font-size:1.8rem;font-weight:700;color:var(--secondary)}
    .stat-mini .lbl{color:var(--text-muted);font-size:.85rem;margin-top:.2rem}
    .card{background:white;border-radius:16px;box-shadow:0 4px 20px rgba(0,0,0,.06);padding:2rem;margin-bottom:2rem}
    .card h2{color:var(--secondary);margin-bottom:1.5rem}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
    .form-group{margin-bottom:1rem}
    .form-group label{display:block;margin-bottom:.4rem;font-weight:500;color:var(--secondary);font-size:.9rem}
    .form-group input,.form-group select{width:100%;padding:.7rem 1rem;border:2px solid var(--border);border-radius:8px;font-size:.95rem;box-sizing:border-box}
    .form-group input:focus,.form-group select:focus{outline:none;border-color:var(--primary)}
    table{width:100%;border-collapse:collapse;font-size:.9rem}
    th,td{padding:.8rem;text-align:left;border-bottom:1px solid var(--border)}
    th{color:var(--text-muted);font-weight:500}
    .badge{display:inline-block;padding:.25rem .7rem;border-radius:20px;font-size:.78rem;font-weight:500}
    .badge-on{background:#eafaf1;color:#27ae60}
    .badge-off{background:#fdedec;color:#e74c3c}
    .badge-pct{background:#ebf5fb;color:#2980b9}
    .badge-fix{background:#fef9e7;color:#d35400}
    .btn-sm{padding:.4rem .9rem;font-size:.82rem;border-radius:6px;cursor:pointer;border:none;font-weight:500;text-decoration:none;display:inline-block}
    .btn-edit{background:var(--primary-light);color:var(--primary)}
    .btn-del{background:#ffebee;color:#e74c3c}
    .msg-ok{background:#e8f5e9;border-left:4px solid #4caf50;padding:1rem;border-radius:8px;margin-bottom:1.5rem;color:#2e7d32}
    .msg-err{background:#ffebee;border-left:4px solid #e74c3c;padding:1rem;border-radius:8px;margin-bottom:1.5rem;color:#c62828}
    .code-preview{font-family:monospace;font-size:1rem;font-weight:700;letter-spacing:2px;color:var(--primary);background:var(--primary-light);padding:.3rem .8rem;border-radius:6px}
    .hint{font-size:.8rem;color:var(--text-muted);margin-top:.3rem}
    .expired-row{opacity:.5}
  </style>
</head>
<body>
<div class="admin-layout" style="display:flex;min-height:100vh">
  <?php include '_sidebar.php'; ?>
<main class="admin-main">
    <h1 style="color:var(--secondary);margin-bottom:2rem">Codes Promotionnels</h1>

    <?php if ($message): ?><div class="msg-ok">✓ <?= h($message) ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="msg-err">⚠ <?= h($error)   ?></div><?php endif; ?>

    <!-- Stats mini -->
    <div class="stats-mini">
      <div class="stat-mini">
        <div class="val"><?= $totalActive ?></div>
        <div class="lbl">Codes actifs</div>
      </div>
      <div class="stat-mini">
        <div class="val"><?= $totalUsed ?></div>
        <div class="lbl">Utilisations totales</div>
      </div>
      <div class="stat-mini">
        <div class="val"><?= number_format((float)$totalSaved, 2) ?> DT</div>
        <div class="lbl">Réductions accordées</div>
      </div>
    </div>

    <!-- Formulaire -->
    <div class="card">
      <h2><?= $editPromo ? 'Modifier le code' : 'Créer un code promo' ?></h2>
      <form method="POST">
        <input type="hidden" name="action" value="save">
        <?php if ($editPromo): ?>
          <input type="hidden" name="id" value="<?= $editPromo['id'] ?>">
        <?php endif; ?>

        <div class="form-row">
          <div class="form-group">
            <label>Code promo *</label>
            <input type="text" name="code" value="<?= h($editPromo['code'] ?? '') ?>"
                   placeholder="Ex: ETE2025" required
                   style="text-transform:uppercase;font-weight:700;letter-spacing:2px;font-family:monospace">
            <p class="hint">Lettres et chiffres uniquement, automatiquement en majuscules.</p>
          </div>
          <div class="form-group">
            <label>Type de réduction *</label>
            <select name="type">
              <option value="fixed"   <?= ($editPromo['type'] ?? '') === 'fixed'   ? 'selected' : '' ?>>Montant fixe (DT)</option>
              <option value="percent" <?= ($editPromo['type'] ?? '') === 'percent' ? 'selected' : '' ?>>Pourcentage (%)</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Valeur de la réduction *</label>
            <input type="number" name="value" step="0.01" min="0.01"
                   value="<?= $editPromo['value'] ?? '' ?>" placeholder="Ex: 10" required>
            <p class="hint">Montant en DT ou pourcentage selon le type choisi.</p>
          </div>
          <div class="form-group">
            <label>Commande minimum (DT)</label>
            <input type="number" name="min_order" step="0.01" min="0"
                   value="<?= $editPromo['min_order'] ?? '0' ?>" placeholder="0 = pas de minimum">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Utilisations maximum</label>
            <input type="number" name="max_uses" min="1"
                   value="<?= $editPromo['max_uses'] ?? '' ?>" placeholder="Vide = illimité">
          </div>
          <div class="form-group">
            <label>Date d'expiration</label>
            <input type="date" name="expires_at"
                   value="<?= $editPromo['expires_at'] ?? '' ?>">
          </div>
        </div>

        <div style="margin-bottom:1.5rem">
          <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;font-weight:500;color:var(--secondary)">
            <input type="checkbox" name="active" <?= ($editPromo['active'] ?? 1) ? 'checked' : '' ?>> Code actif
          </label>
        </div>

        <div style="display:flex;gap:1rem">
          <button type="submit" class="btn btn-primary"><?= $editPromo ? 'Enregistrer' : 'Créer le code' ?></button>
          <?php if ($editPromo): ?><a href="promos.php" class="btn btn-secondary">Annuler</a><?php endif; ?>
        </div>
      </form>
    </div>

    <!-- Liste -->
    <div class="card">
      <h2>Tous les codes (<?= count($promos) ?>)</h2>
      <table>
        <thead>
          <tr><th>Code</th><th>Type</th><th>Valeur</th><th>Min. commande</th><th>Utilisations</th><th>Expiration</th><th>Statut</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($promos as $p):
            $expired = $p['expires_at'] && $p['expires_at'] < date('Y-m-d');
            $full    = $p['max_uses'] && $p['used_count'] >= $p['max_uses'];
          ?>
          <tr class="<?= $expired ? 'expired-row' : '' ?>">
            <td><span class="code-preview"><?= h($p['code']) ?></span></td>
            <td>
              <?php if ($p['type'] === 'percent'): ?>
                <span class="badge badge-pct">%</span>
              <?php else: ?>
                <span class="badge badge-fix">DT</span>
              <?php endif; ?>
            </td>
            <td><strong><?= $p['type'] === 'percent' ? $p['value'].'%' : number_format($p['value'],2).' DT' ?></strong></td>
            <td><?= $p['min_order'] > 0 ? number_format($p['min_order'],2).' DT' : '—' ?></td>
            <td>
              <?= (int)$p['used_count'] ?>
              <?= $p['max_uses'] ? ' / '.$p['max_uses'] : '' ?>
              <?php if ($full): ?><span class="badge badge-off" style="font-size:.7rem;margin-left:.3rem">Épuisé</span><?php endif; ?>
            </td>
            <td><?= $p['expires_at'] ? date('d/m/Y', strtotime($p['expires_at'])) : '—' ?></td>
            <td>
              <?php if ($expired): ?>
                <span class="badge badge-off">Expiré</span>
              <?php elseif ($p['active']): ?>
                <span class="badge badge-on">Actif</span>
              <?php else: ?>
                <span class="badge badge-off">Inactif</span>
              <?php endif; ?>
            </td>
            <td style="display:flex;gap:.4rem;flex-wrap:wrap">
              <a href="?edit=<?= $p['id'] ?>" class="btn-sm btn-edit">Modifier</a>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button type="submit" class="btn-sm" style="background:#e8f4e8;color:#27ae60">
                  <?= $p['active'] ? 'Désactiver' : 'Activer' ?>
                </button>
              </form>
              <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce code ?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button type="submit" class="btn-sm btn-del">Supprimer</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($promos)): ?>
            <tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--text-muted)">Aucun code créé</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
</body>
</html>
