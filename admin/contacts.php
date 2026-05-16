<?php
require_once __DIR__ . '/../db/config.php';

requireAdmin();

$db = getDB();
$message = '';

/* =========================================================
   ACTIONS
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action    = $_POST['action'] ?? '';
    $contactId = (int) ($_POST['id'] ?? 0);

    try {

        switch ($action) {

            case 'mark_read':
                if ($contactId > 0) {
                    $stmt = $db->prepare("
                        UPDATE contacts
                        SET status = 'read'
                        WHERE id = ?
                    ");
                    $stmt->execute([$contactId]);

                    $message = 'Message marqué comme lu.';
                }
                break;

            case 'mark_replied':
                if ($contactId > 0) {
                    $stmt = $db->prepare("
                        UPDATE contacts
                        SET status = 'replied'
                        WHERE id = ?
                    ");
                    $stmt->execute([$contactId]);

                    $message = 'Message marqué comme répondu.';
                }
                break;

            case 'delete':
                if ($contactId > 0) {
                    $stmt = $db->prepare("
                        DELETE FROM contacts
                        WHERE id = ?
                    ");
                    $stmt->execute([$contactId]);

                    $message = 'Message supprimé.';
                }
                break;

            case 'mark_all_read':
                $db->query("
                    UPDATE contacts
                    SET status = 'read'
                    WHERE status = 'new'
                ");

                $message = 'Tous les messages ont été marqués comme lus.';
                break;
        }

    } catch (Exception $e) {
        $message = 'Une erreur est survenue.';
    }
}

/* =========================================================
   FILTRE
========================================================= */
$filter = $_GET['status'] ?? 'all';

$where  = '';
$params = [];

if ($filter !== 'all') {
    $where = "WHERE status = ?";
    $params[] = $filter;
}

/* =========================================================
   LISTE DES CONTACTS
========================================================= */
$stmt = $db->prepare("
    SELECT *
    FROM contacts
    $where
    ORDER BY created_at DESC
");

$stmt->execute($params);

$contacts = $stmt->fetchAll();

/* =========================================================
   STATISTIQUES
========================================================= */
$counts = $db->query("
    SELECT status, COUNT(*) AS total
    FROM contacts
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

$totalNew = $counts['new'] ?? 0;

/* =========================================================
   DETAIL MESSAGE
========================================================= */
$detail = null;

if (!empty($_GET['id'])) {

    $stmt = $db->prepare("
        SELECT *
        FROM contacts
        WHERE id = ?
    ");

    $stmt->execute([(int) $_GET['id']]);

    $detail = $stmt->fetch();

    // Marquer automatiquement comme lu
    if ($detail && $detail['status'] === 'new') {

        $stmt = $db->prepare("
            UPDATE contacts
            SET status = 'read'
            WHERE id = ?
        ");

        $stmt->execute([$detail['id']]);

        $detail['status'] = 'read';
    }
}

/* =========================================================
   STATUS LABELS
========================================================= */
$statusLabels = [
    'new' => [
        'label' => 'Nouveau',
        'color' => '#e74c3c',
        'bg'    => '#ffebee'
    ],

    'read' => [
        'label' => 'Lu',
        'color' => '#3498db',
        'bg'    => '#ebf5fb'
    ],

    'replied' => [
        'label' => 'Répondu',
        'color' => '#27ae60',
        'bg'    => '#eafaf1'
    ]
];
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">

    <title>Messages — Admin Doucha's Craft</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="_admin.css">

    <style>

        .admin-main{
            background:var(--bg);
            padding:2.5rem;
        }

        .page-header-row{
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:1rem;
            margin-bottom:2rem;
            flex-wrap:wrap;
        }

        .page-header-row h1{
            color:var(--secondary);
            font-size:1.8rem;
            margin:0;
        }

        .card,
        .detail-card{
            background:white;
            border-radius:16px;
            box-shadow:0 4px 20px rgba(0,0,0,.06);
            padding:2rem;
            margin-bottom:2rem;
        }

        .filter-tabs{
            display:flex;
            flex-wrap:wrap;
            gap:.6rem;
            margin-bottom:1.5rem;
        }

        .filter-tab{
            padding:.55rem 1.2rem;
            border-radius:20px;
            border:2px solid var(--border);
            color:var(--text-muted);
            text-decoration:none;
            font-size:.85rem;
            font-weight:500;
            transition:.2s;
        }

        .filter-tab:hover,
        .filter-tab.active{
            border-color:var(--primary);
            background:var(--primary-light);
            color:var(--primary);
        }

        .msg-grid{
            display:flex;
            flex-direction:column;
            gap:1rem;
        }

        .msg-card{
            display:block;
            text-decoration:none;
            color:inherit;

            background:white;
            border:2px solid var(--border);
            border-radius:14px;

            padding:1.4rem;

            transition:.2s;
        }

        .msg-card:hover{
            border-color:var(--primary);
            transform:translateY(-2px);
            box-shadow:0 8px 22px rgba(0,0,0,.06);
        }

        .msg-card.unread{
            border-left:4px solid #e74c3c;
            background:#fffafb;
        }

        .msg-header{
            display:flex;
            justify-content:space-between;
            gap:1rem;
            align-items:flex-start;
            margin-bottom:.8rem;
            flex-wrap:wrap;
        }

        .msg-from strong{
            display:block;
            color:var(--secondary);
            font-size:1rem;
        }

        .msg-from span{
            color:var(--text-muted);
            font-size:.84rem;
        }

        .msg-date{
            font-size:.78rem;
            color:var(--text-muted);
            white-space:nowrap;
        }

        .msg-subject{
            font-size:.95rem;
            font-weight:600;
            color:var(--secondary);
            margin-bottom:.45rem;
        }

        .msg-preview{
            color:var(--text-muted);
            font-size:.9rem;

            overflow:hidden;
            text-overflow:ellipsis;
            white-space:nowrap;
        }

        .status-badge{
            display:inline-block;
            padding:.25rem .7rem;
            border-radius:20px;
            font-size:.78rem;
            font-weight:600;
        }

        .detail-meta{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
            gap:1rem;

            background:var(--bg);
            border-radius:12px;

            padding:1.5rem;
            margin-bottom:2rem;
        }

        .detail-meta-item label{
            display:block;
            margin-bottom:.35rem;

            font-size:.78rem;
            text-transform:uppercase;
            letter-spacing:.4px;

            color:var(--text-muted);
        }

        .detail-meta-item strong{
            color:var(--secondary);
            font-size:.94rem;
        }

        .detail-message{
            background:var(--bg);
            border-left:4px solid var(--primary);

            border-radius:12px;

            padding:1.5rem;

            line-height:1.7;
            white-space:pre-wrap;
        }

        .reply-form textarea{
            width:100%;
            min-height:140px;

            padding:1rem;

            border:2px solid var(--border);
            border-radius:12px;

            resize:vertical;
            outline:none;

            font-size:.95rem;
            box-sizing:border-box;
        }

        .reply-form textarea:focus{
            border-color:var(--primary);
        }

        .action-row{
            display:flex;
            flex-wrap:wrap;
            gap:.8rem;
            margin-top:1.3rem;
        }

        .msg-ok{
            background:#e8f5e9;
            border-left:4px solid #4caf50;

            color:#2e7d32;

            padding:1rem;
            border-radius:8px;

            margin-bottom:1.5rem;
        }

        .empty-state{
            text-align:center;
            padding:4rem 2rem;
            color:var(--text-muted);
        }

        .empty-state-icon{
            font-size:3rem;
            margin-bottom:1rem;
        }

        .danger-btn{
            background:#ffebee;
            color:#e74c3c;
            border:none;

            padding:.85rem 1.5rem;
            border-radius:10px;

            cursor:pointer;
            font-weight:600;
        }

        @media(max-width:768px){

            .admin-main{
                padding:1.2rem;
            }

            .detail-card,
            .card{
                padding:1.3rem;
            }
        }

    </style>
</head>

<body>

<div class="admin-layout" style="display:flex;min-height:100vh">

    <?php include '_sidebar.php'; ?>

    <main class="admin-main">

        <!-- HEADER -->
        <div class="page-header-row">

            <h1>Messages de Contact</h1>

            <?php if ($totalNew > 0): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="mark_all_read">

                    <button type="submit" class="btn btn-secondary">
                        ✓ Tout marquer comme lu
                    </button>
                </form>
            <?php endif; ?>

        </div>

        <!-- MESSAGE -->
        <?php if ($message): ?>
            <div class="msg-ok">
                ✓ <?= h($message) ?>
            </div>
        <?php endif; ?>

        <!-- DETAIL MESSAGE -->
        <?php if ($detail): ?>

            <?php
                $detailStatus = $statusLabels[$detail['status']] ?? $statusLabels['read'];
            ?>

            <div class="detail-card">

                <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.5rem">

                    <h2 style="margin:0;color:var(--secondary)">
                        <?= h($detail['subject'] ?: 'Sans sujet') ?>
                    </h2>

                    <a href="contacts.php"
                       style="font-size:1.6rem;color:var(--text-muted);text-decoration:none">
                        ×
                    </a>

                </div>

                <!-- META -->
                <div class="detail-meta">

                    <div class="detail-meta-item">
                        <label>Nom</label>
                        <strong><?= h($detail['name']) ?></strong>
                    </div>

                    <div class="detail-meta-item">
                        <label>Email</label>

                        <a href="mailto:<?= h($detail['email']) ?>"
                           style="color:var(--primary)">
                            <?= h($detail['email']) ?>
                        </a>
                    </div>

                    <div class="detail-meta-item">
                        <label>Téléphone</label>
                        <strong><?= h($detail['phone'] ?: '—') ?></strong>
                    </div>

                    <div class="detail-meta-item">
                        <label>Date</label>

                        <strong>
                            <?= date('d/m/Y à H:i', strtotime($detail['created_at'])) ?>
                        </strong>
                    </div>

                    <div class="detail-meta-item">
                        <label>Statut</label>

                        <span class="status-badge"
                              style="background:<?= $detailStatus['bg'] ?>;color:<?= $detailStatus['color'] ?>">
                            <?= $detailStatus['label'] ?>
                        </span>
                    </div>

                </div>

                <!-- MESSAGE -->
                <h4 style="margin-bottom:1rem;color:var(--secondary)">
                    Message :
                </h4>

                <div class="detail-message">
                    <?= h($detail['message']) ?>
                </div>

                <!-- REPONSE -->
                <div style="margin-top:2rem">

                    <h4 style="margin-bottom:1rem;color:var(--secondary)">
                        Répondre :
                    </h4>

                    <div class="reply-form">

                        <textarea
                            id="reply-text"
                            placeholder="Votre réponse..."
                        ></textarea>

                        <div class="action-row">

                            <!-- EMAIL -->
                            <a
                                href="mailto:<?= h($detail['email']) ?>?subject=Re:%20<?= urlencode($detail['subject'] ?: 'Contact') ?>"
                                class="btn btn-primary"
                                id="reply-mail-btn"
                            >
                                📧 Ouvrir dans le client email
                            </a>

                            <!-- MARK REPLIED -->
                            <form method="POST">

                                <input type="hidden" name="action" value="mark_replied">
                                <input type="hidden" name="id" value="<?= $detail['id'] ?>">

                                <button type="submit" class="btn btn-secondary">
                                    ✓ Marquer comme répondu
                                </button>

                            </form>

                            <!-- DELETE -->
                            <form
                                method="POST"
                                onsubmit="return confirm('Supprimer ce message ?')"
                            >

                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $detail['id'] ?>">

                                <button type="submit" class="danger-btn">
                                    🗑 Supprimer
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        <?php endif; ?>

        <!-- LISTE DES MESSAGES -->
        <div class="card">

            <!-- FILTRES -->
            <div class="filter-tabs">

                <a href="contacts.php"
                   class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">
                    Tous (<?= array_sum($counts) ?>)
                </a>

                <?php foreach ($statusLabels as $slug => $s): ?>

                    <a
                        href="?status=<?= $slug ?>"
                        class="filter-tab <?= $filter === $slug ? 'active' : '' ?>"
                    >
                        <?= $s['label'] ?>
                        (<?= $counts[$slug] ?? 0 ?>)
                    </a>

                <?php endforeach; ?>

            </div>

            <!-- EMPTY -->
            <?php if (empty($contacts)): ?>

                <div class="empty-state">

                    <div class="empty-state-icon">📭</div>

                    <h3 style="color:var(--secondary)">
                        Aucun message
                    </h3>

                    <p>
                        Les messages du formulaire de contact apparaîtront ici.
                    </p>

                </div>

            <?php else: ?>

                <div class="msg-grid">

                    <?php foreach ($contacts as $c): ?>

                        <?php
                            $s = $statusLabels[$c['status']] ?? $statusLabels['read'];
                        ?>

                        <a
                            href="?id=<?= $c['id'] ?>"
                            class="msg-card <?= $c['status'] === 'new' ? 'unread' : '' ?>"
                        >

                            <div class="msg-header">

                                <div class="msg-from">

                                    <strong><?= h($c['name']) ?></strong>

                                    <span>
                                        <?= h($c['email']) ?>

                                        <?php if (!empty($c['phone'])): ?>
                                            · <?= h($c['phone']) ?>
                                        <?php endif; ?>
                                    </span>

                                </div>

                                <div style="display:flex;align-items:center;gap:.7rem">

                                    <span
                                        class="status-badge"
                                        style="background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>"
                                    >
                                        <?= $s['label'] ?>
                                    </span>

                                    <span class="msg-date">
                                        <?= date('d/m/Y H:i', strtotime($c['created_at'])) ?>
                                    </span>

                                </div>

                            </div>

                            <div class="msg-subject">
                                <?= h($c['subject'] ?: 'Sans sujet') ?>
                            </div>

                            <div class="msg-preview">
                                <?= h(mb_substr($c['message'], 0, 100)) ?>...
                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<script>

    // Ajouter automatiquement le texte dans le mailto
    const mailBtn = document.getElementById('reply-mail-btn');

    if (mailBtn) {

        mailBtn.addEventListener('click', function () {

            const textarea = document.getElementById('reply-text');

            if (!textarea || !textarea.value.trim()) {
                return;
            }

            this.href += '&body=' + encodeURIComponent(textarea.value);
        });
    }

</script>

</body>
</html>