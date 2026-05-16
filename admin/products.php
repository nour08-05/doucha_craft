<?php
require_once __DIR__ . '/../db/config.php';
requireAdmin();
$db = getDB();
$message = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id     = (int)($_POST['id'] ?? 0);
        $name   = trim(strip_tags($_POST['name']        ?? ''));
        $desc   = trim(strip_tags($_POST['description'] ?? ''));
        $price  = abs((float)($_POST['price']           ?? 0));
        $stock  = max(0, (int)($_POST['stock']          ?? 0));
        $catId  = (int)($_POST['category_id']           ?? 0) ?: null;
        $active = isset($_POST['active'])       ? 1 : 0;
        $custom = isset($_POST['customizable']) ? 1 : 0;

        if (empty($name) || $price <= 0) {
            $error = 'Nom et prix obligatoires.';
        } else {
            $imagePath = $_POST['current_image'] ?? '';

            if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === 0) {
                $allowed  = ['image/jpeg','image/jpg','image/png','image/webp','image/gif'];
                $maxSize  = 5 * 1024 * 1024; // 5 Mo

                if (!in_array($_FILES['image']['type'], $allowed)) {
                    $error = 'Format non autorisé (JPG, PNG, WebP uniquement).';
                } elseif ($_FILES['image']['size'] > $maxSize) {
                    $error = 'Image trop grande (max 5 Mo).';
                } else {
                    $ext      = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    $imgDir   = __DIR__ . '/../images/';
                    if (!is_dir($imgDir)) mkdir($imgDir, 0755, true);
                    $filename = 'prod_' . time() . '_' . uniqid() . '.' . $ext;
                    $dest     = $imgDir . $filename;

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                        $imagePath = 'images/' . $filename;
                    } else {
                        $error = 'Échec de l\'upload. Vérifiez les permissions du dossier images/.';
                    }
                }
            }

            if (empty($error)) {
                if ($id > 0) {
                    $db->prepare("UPDATE products SET name=:n,description=:d,price=:p,stock=:s,image=:i,category_id=:c,active=:a,customizable=:cu WHERE id=:id")
                       ->execute([':n'=>$name,':d'=>$desc,':p'=>$price,':s'=>$stock,':i'=>$imagePath,':c'=>$catId,':a'=>$active,':cu'=>$custom,':id'=>$id]);
                    $message = "Produit \"$name\" modifié.";
                } else {
                    $db->prepare("INSERT INTO products (name,description,price,stock,image,category_id,active,customizable) VALUES(:n,:d,:p,:s,:i,:c,:a,:cu)")
                       ->execute([':n'=>$name,':d'=>$desc,':p'=>$price,':s'=>$stock,':i'=>$imagePath,':c'=>$catId,':a'=>$active,':cu'=>$custom]);
                    $message = "Produit \"$name\" ajouté.";
                }
            }
        }

    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $db->prepare("UPDATE products SET active = NOT active WHERE id=?")->execute([$id]);
        $message = 'Statut mis à jour.';

    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM products WHERE id=?")->execute([$id]);
        $message = 'Produit supprimé.';
    }
}

$categories  = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$products    = $db->query("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.created_at DESC")->fetchAll();
$editProduct = null;
if (!empty($_GET['edit'])) {
    $s = $db->prepare("SELECT * FROM products WHERE id=?");
    $s->execute([(int)$_GET['edit']]);
    $editProduct = $s->fetch();
}

// Vérifier si le dossier images/ existe et est accessible en écriture
$imgDirOk = is_dir(__DIR__ . '/../images/') && is_writable(__DIR__ . '/../images/');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Produits — Admin Doucha's Craft</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="_admin.css">
</head>
<body>
<div class="admin-layout">
<?php include '_sidebar.php'; ?>

<main class="admin-main">
<h1 class="page-title">Gestion des Produits</h1>

<?php if ($message): ?><div class="alert-ok">✓ <?=h($message)?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert-err">⚠ <?=h($error)?></div><?php endif; ?>

<?php if (!$imgDirOk): ?>
<div class="alert-err" style="margin-bottom:1.2rem">
  ⚠ Le dossier <strong>images/</strong> n'existe pas ou n'est pas accessible en écriture.<br>
  Créez le dossier <code>doucha_craft/images/</code> et donnez-lui les permissions d'écriture (chmod 755 ou 777).
</div>
<?php endif; ?>

<!-- FORMULAIRE -->
<div class="card">
  <h2><?=$editProduct ? 'Modifier le produit' : 'Ajouter un produit'?></h2>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="save">
    <?php if ($editProduct): ?>
      <input type="hidden" name="id" value="<?=$editProduct['id']?>">
      <input type="hidden" name="current_image" value="<?=h($editProduct['image']??'')?>">
    <?php endif; ?>

    <div class="form-row">
      <div class="form-group">
        <label>Nom du produit *</label>
        <input type="text" name="name" value="<?=h($editProduct['name']??'')?>" required placeholder="Ex: Tote Bag en Crochet">
      </div>
      <div class="form-group">
        <label>Prix (DT) *</label>
        <input type="number" name="price" step="0.01" min="0.01" value="<?=$editProduct['price']??''?>" required placeholder="Ex: 65">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Catégorie</label>
        <select name="category_id">
          <option value="">— Choisir —</option>
          <?php foreach ($categories as $cat): ?>
          <option value="<?=$cat['id']?>" <?=($editProduct['category_id']??'')==$cat['id']?'selected':''?>><?=h($cat['name'])?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Stock</label>
        <input type="number" name="stock" min="0" value="<?=$editProduct['stock']??0?>">
      </div>
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea name="description" rows="3" placeholder="Décrivez le produit..."><?=h($editProduct['description']??'')?></textarea>
    </div>

    <!-- IMAGE -->
    <div class="form-group">
      <label>Image du produit <span style="color:#aaa;font-weight:400">(JPG, PNG, WebP — max 5 Mo)</span></label>
      <?php if (!empty($editProduct['image'])): ?>
      <div style="margin-bottom:.8rem;display:flex;align-items:center;gap:1rem">
        <img src="../<?=h($editProduct['image'])?>"
             style="width:80px;height:80px;object-fit:cover;border-radius:10px;border:2px solid #e2d9f3"
             onerror="this.style.display='none'"
             alt="Image actuelle">
        <div>
          <p style="font-size:.82rem;color:#888;margin-bottom:.3rem">Image actuelle : <code style="background:#f5f0fa;padding:.1rem .4rem;border-radius:4px"><?=h($editProduct['image'])?></code></p>
          <p style="font-size:.78rem;color:#aaa">Choisir une nouvelle image pour remplacer</p>
        </div>
      </div>
      <?php endif; ?>
      <input type="file" name="image" accept="image/jpeg,image/jpg,image/png,image/webp,image/gif"
             style="border:2px dashed #e2d9f3;padding:.8rem 1rem;border-radius:8px;width:100%;cursor:pointer;background:#faf8ff">
    </div>

    <div style="display:flex;gap:1.5rem;margin-bottom:1.2rem">
      <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.88rem;color:#4a3060">
        <input type="checkbox" name="active" <?=($editProduct['active']??1)?'checked':''?> style="accent-color:#6b3fa0;width:16px;height:16px">
        Produit visible sur le site
      </label>
      <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.88rem;color:#4a3060">
        <input type="checkbox" name="customizable" <?=($editProduct['customizable']??1)?'checked':''?> style="accent-color:#6b3fa0;width:16px;height:16px">
        Personnalisable
      </label>
    </div>

    <div style="display:flex;gap:.8rem">
      <button type="submit" class="btn btn-primary"><?=$editProduct?'Enregistrer':'+ Ajouter le produit'?></button>
      <?php if ($editProduct): ?><a href="products.php" class="btn btn-secondary">Annuler</a><?php endif; ?>
    </div>
  </form>
</div>

<!-- LISTE -->
<div class="card">
  <h2>Catalogue — <?=count($products)?> produits</h2>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Photo</th><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
    <tr style="<?=!$p['active']?'opacity:.5':''?>">
      <td>
        <?php if (!empty($p['image'])): ?>
          <img class="prod-thumb" src="../<?=h($p['image'])?>"
               alt="<?=h($p['name'])?>"
               onerror="this.outerHTML='<div style=width:44px;height:44px;background:#f0ebfb;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.2rem>🧶</div>'">
        <?php else: ?>
          <div style="width:44px;height:44px;background:#f0ebfb;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.2rem">🧶</div>
        <?php endif; ?>
      </td>
      <td>
        <strong style="color:#2d1b4e"><?=h($p['name'])?></strong>
        <?php if (!empty($p['image'])): ?>
          <div style="font-size:.7rem;color:#bbb;margin-top:.2rem"><?=h($p['image'])?></div>
        <?php endif; ?>
      </td>
      <td style="color:#888"><?=h($p['cat_name']??'—')?></td>
      <td><strong style="color:#6b3fa0"><?=number_format($p['price'],2)?> DT</strong></td>
      <td style="color:<?=$p['stock']<=0?'#e74c3c':($p['stock']<=3?'#f39c12':'#27ae60')?>"><?=(int)$p['stock']?></td>
      <td>
        <?php if ($p['active']): ?>
          <span class="badge" style="background:#f0fdf4;color:#16a34a">Visible</span>
        <?php else: ?>
          <span class="badge" style="background:#fff1f2;color:#e74c3c">Masqué</span>
        <?php endif; ?>
      </td>
      <td>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
          <a href="?edit=<?=$p['id']?>" class="btn btn-secondary btn-sm">Modifier</a>
          <form method="POST" style="display:inline">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?=$p['id']?>">
            <button type="submit" class="btn btn-sm" style="background:#f5f0fa;color:#6b3fa0"><?=$p['active']?'Masquer':'Afficher'?></button>
          </form>
          <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce produit ?')">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?=$p['id']?>">
            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($products)): ?>
      <tr><td colspan="7" style="text-align:center;padding:2.5rem;color:#aaa">Aucun produit. Ajoutez-en un ci-dessus !</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

</main>
</div>
</body>
</html>
