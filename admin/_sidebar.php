<?php

$cur = basename($_SERVER['PHP_SELF']);

$newMsg = 0;
$pendingOrders = 0;

try {

    $db2 = getDB();

    $newMsg = (int) $db2
        ->query("SELECT COUNT(*) FROM contacts WHERE status = 'new'")
        ->fetchColumn();

    $pendingOrders = (int) $db2
        ->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")
        ->fetchColumn();

} catch (Exception $e) {
    // Ignorer les erreurs DB
}

$adminUsername = $_SESSION['admin_username'] ?? 'Admin';
$adminInitial  = strtoupper(substr($adminUsername, 0, 1));

?>

<style>

.sidebar{
    background:#2d1b4e;
    width:220px;
    min-height:100vh;
    display:flex;
    flex-direction:column;
    flex-shrink:0;
}

/* LOGO */
.sb-logo{
    padding:1.3rem 1.2rem;
    font-size:1.05rem;
    font-weight:700;
    color:white;
    border-bottom:1px solid rgba(255,255,255,.1);
    display:flex;
    align-items:center;
    gap:.5rem;
}

.sb-dot{
    width:8px;
    height:8px;
    background:#c084fc;
    border-radius:50%;
    flex-shrink:0;
}

/* NAV */
.sb-nav{
    padding:.5rem 0;
    flex:1;
    display:flex;
    flex-direction:column;
}

.sb-nav a{
    display:flex;
    align-items:center;
    gap:.65rem;
    padding:.75rem 1.2rem;
    color:rgba(255,255,255,.65);
    text-decoration:none;
    font-size:.875rem;
    border-left:3px solid transparent;
    transition:all .18s;
    white-space:nowrap;
}

.sb-nav a:hover{
    background:rgba(255,255,255,.07);
    color:white;
}

.sb-nav a.active{
    background:rgba(192,132,252,.14);
    color:white;
    border-left-color:#c084fc;
    font-weight:600;
}

.sb-nav svg{
    width:16px;
    height:16px;
    flex-shrink:0;
    opacity:.8;
}

.sb-nav a.active svg{
    opacity:1;
}

/* SEPARATOR */
.sb-sep{
    height:1px;
    background:rgba(255,255,255,.08);
    margin:.5rem 1rem;
}

/* BADGE */
.sb-badge{
    background:#e74c3c;
    color:white;
    font-size:.65rem;
    padding:.1rem .42rem;
    border-radius:10px;
    margin-left:auto;
    font-weight:700;
    line-height:1.5;
}

/* BACK BUTTON */
.sb-back{
    display:flex;
    align-items:center;
    gap:.6rem;
    margin:.5rem .9rem .3rem;
    padding:.65rem .9rem;
    background:rgba(192,132,252,.15);
    color:#c084fc !important;
    border-radius:8px;
    text-decoration:none;
    font-size:.82rem;
    font-weight:500;
    border:1px solid rgba(192,132,252,.25);
    transition:all .2s;
    width:calc(100% - 1.8rem);
    box-sizing:border-box;
}

.sb-back:hover{
    background:rgba(192,132,252,.28) !important;
    color:white !important;
}

/* FOOTER */
.sb-footer{
    padding:.9rem 1.2rem;
    border-top:1px solid rgba(255,255,255,.08);
}

.sb-user{
    display:flex;
    align-items:center;
    gap:.6rem;
}

.sb-avatar{
    width:27px;
    height:27px;
    background:#c084fc;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    color:white;
    font-weight:700;
    font-size:.78rem;
    flex-shrink:0;
}

.sb-user-name{
    color:white;
    font-size:.8rem;
    font-weight:500;
}

.sb-user-role{
    font-size:.7rem;
    color:rgba(255,255,255,.45);
}

/* RESPONSIVE */
@media(max-width:768px){

    .sidebar{
        width:100%;
        min-height:auto;
    }

}

</style>

<aside class="sidebar">

    <!-- LOGO -->
    <div class="sb-logo">
        <div class="sb-dot"></div>
        Doucha's Craft
    </div>

    <!-- NAVIGATION -->
    <nav class="sb-nav">

        <!-- DASHBOARD -->
        <a
            href="index.php"
            class="<?= $cur === 'index.php' ? 'active' : '' ?>"
        >

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/>
                <rect x="14" y="14" width="7" height="7" rx="1"/>
            </svg>

            Dashboard

        </a>

        <!-- COMMANDES -->
        <a
            href="orders.php"
            class="<?= $cur === 'orders.php' ? 'active' : '' ?>"
        >

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/>
                <line x1="3" y1="6" x2="21" y2="6"/>
                <path d="M16 10a4 4 0 01-8 0"/>
            </svg>

            Commandes

            <?php if ($pendingOrders > 0): ?>
                <span class="sb-badge">
                    <?= $pendingOrders ?>
                </span>
            <?php endif; ?>

        </a>

        <!-- PRODUITS -->
        <a
            href="products.php"
            class="<?= $cur === 'products.php' ? 'active' : '' ?>"
        >

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/>
                <line x1="7" y1="7" x2="7.01" y2="7"/>
            </svg>

            Produits

        </a>

        <!-- CONTACTS -->
        <a
            href="contacts.php"
            class="<?= $cur === 'contacts.php' ? 'active' : '' ?>"
        >

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                <polyline points="22,6 12,13 2,6"/>
            </svg>

            Messages

            <?php if ($newMsg > 0): ?>
                <span class="sb-badge">
                    <?= $newMsg ?>
                </span>
            <?php endif; ?>

        </a>

        <!-- PROMOS -->
        <a
            href="promos.php"
            class="<?= $cur === 'promos.php' ? 'active' : '' ?>"
        >

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
            </svg>

            Codes Promo

        </a>

        <!-- SEPARATOR -->
        <div class="sb-sep"></div>

        <!-- RETOUR SITE -->
        <a
            href="../index.html"
            target="_blank"
            class="sb-back"
        >

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>

            ← Retour au site

        </a>

        <!-- LOGOUT -->
        <a href="logout.php">

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>

            Déconnexion

        </a>

    </nav>

    <!-- FOOTER -->
    <div class="sb-footer">

        <div class="sb-user">

            <div class="sb-avatar">
                <?= $adminInitial ?>
            </div>

            <div>

                <div class="sb-user-name">
                    <?= h($adminUsername) ?>
                </div>

                <div class="sb-user-role">
                    Administrateur
                </div>

            </div>

        </div>

    </div>

</aside>