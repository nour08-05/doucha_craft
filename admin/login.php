<?php

declare(strict_types=1);

require_once __DIR__ . '/../db/config.php';

session_start();

/* =========================================================
   REDIRECT IF ALREADY CONNECTED
========================================================= */

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

/* =========================================================
   VARIABLES
========================================================= */

$error = '';
$csrfToken = csrfToken();

/* =========================================================
   LOGIN PROCESS
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ─── CSRF CHECK ─── */
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

        $error = 'Requête invalide. Veuillez réessayer.';

    } else {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        /* ─── VALIDATION ─── */
        if ($username === '' || $password === '') {

            $error = 'Veuillez remplir tous les champs.';

        } else {

            try {

                $db = getDB();

                $stmt = $db->prepare("
                    SELECT *
                    FROM admins
                    WHERE username = :username
                    LIMIT 1
                ");

                $stmt->execute([
                    ':username' => $username
                ]);

                $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                /* ─── VERIFY PASSWORD ─── */
                if (
                    $admin &&
                    password_verify($password, $admin['password'])
                ) {

                    session_regenerate_id(true);

                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id']        = $admin['id'];
                    $_SESSION['admin_username']  = $admin['username'];

                    header('Location: index.php');
                    exit;
                }

                sleep(1);

                $error = 'Nom d’utilisateur ou mot de passe incorrect.';

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $error = 'Erreur serveur. Veuillez réessayer plus tard.';
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="utf-8">

    <title>
        Connexion Admin — Doucha's Craft
    </title>

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <style>

        /* =====================================================
           RESET
        ===================================================== */

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        /* =====================================================
           BODY
        ===================================================== */

        body{
            font-family:
                -apple-system,
                BlinkMacSystemFont,
                'Segoe UI',
                sans-serif;

            min-height:100vh;

            display:flex;
            align-items:center;
            justify-content:center;

            padding:1.5rem;

            background:
                linear-gradient(
                    135deg,
                    #f5f0fa 0%,
                    #ede9f7 100%
                );
        }

        /* =====================================================
           WRAPPER
        ===================================================== */

        .login-wrapper{
            width:100%;
            max-width:430px;
        }

        /* =====================================================
           LOGO
        ===================================================== */

        .login-logo{
            text-align:center;
            margin-bottom:2rem;
        }

        .brand{
            display:flex;
            align-items:center;
            justify-content:center;
            gap:.55rem;

            font-size:1.55rem;
            font-weight:700;
            color:#2d1b4e;
        }

        .brand-dot{
            width:10px;
            height:10px;
            border-radius:50%;
            background:#8b5cf6;
        }

        .login-logo p{
            margin-top:.45rem;
            color:#888;
            font-size:.88rem;
        }

        /* =====================================================
           LOGIN BOX
        ===================================================== */

        .login-box{
            background:#fff;

            border-radius:20px;

            padding:2.3rem;

            box-shadow:
                0 10px 40px rgba(107,63,160,.12);
        }

        .login-box h1{
            font-size:1.25rem;
            font-weight:700;
            color:#2d1b4e;

            margin-bottom:.3rem;
        }

        .login-box .subtitle{
            color:#888;
            font-size:.86rem;

            margin-bottom:1.8rem;
        }

        /* =====================================================
           ALERT
        ===================================================== */

        .alert-error{
            background:#fff1f2;

            border-left:4px solid #ef4444;

            color:#991b1b;

            padding:.9rem 1rem;

            border-radius:0 10px 10px 0;

            font-size:.85rem;

            margin-bottom:1.5rem;
        }

        /* =====================================================
           FORM
        ===================================================== */

        .form-group{
            margin-bottom:1.25rem;
        }

        .form-group label{
            display:block;

            margin-bottom:.45rem;

            color:#4a3060;

            font-size:.84rem;
            font-weight:600;
        }

        .form-group input{
            width:100%;

            padding:.85rem 1rem;

            border:2px solid #e2d9f3;

            border-radius:12px;

            font-size:.95rem;

            color:#333;

            outline:none;

            transition:
                border-color .2s,
                box-shadow .2s;
        }

        .form-group input:focus{
            border-color:#8b5cf6;

            box-shadow:
                0 0 0 4px rgba(139,92,246,.10);
        }

        .form-group input::placeholder{
            color:#aaa;
        }

        /* =====================================================
           BUTTON
        ===================================================== */

        .btn-login{
            width:100%;

            border:none;

            padding:.95rem;

            margin-top:.5rem;

            border-radius:12px;

            background:#6b3fa0;

            color:#fff;

            font-size:.95rem;
            font-weight:600;

            cursor:pointer;

            transition:
                background .2s,
                transform .1s;
        }

        .btn-login:hover{
            background:#5b3387;
        }

        .btn-login:active{
            transform:scale(.99);
        }

        /* =====================================================
           BACK LINK
        ===================================================== */

        .back-link{
            display:block;

            margin-top:1.5rem;

            text-align:center;

            text-decoration:none;

            color:#888;

            font-size:.84rem;

            transition:color .2s;
        }

        .back-link:hover{
            color:#6b3fa0;
        }

        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 500px){

            .login-box{
                padding:1.8rem;
            }

            .brand{
                font-size:1.35rem;
            }
        }

    </style>

</head>

<body>

    <div class="login-wrapper">

        <!-- ==================================================
             LOGO
        =================================================== -->

        <div class="login-logo">

            <div class="brand">
                <div class="brand-dot"></div>
                Doucha's Craft
            </div>

            <p>
                Espace Administration
            </p>

        </div>

        <!-- ==================================================
             LOGIN BOX
        =================================================== -->

        <div class="login-box">

            <h1>
                Bon retour !
            </h1>

            <p class="subtitle">
                Connectez-vous pour gérer votre boutique.
            </p>

            <!-- ERROR -->
            <?php if ($error): ?>

                <div class="alert-error">
                    ⚠ <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>

            <!-- FORM -->
            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken) ?>"
                >

                <!-- USERNAME -->
                <div class="form-group">

                    <label for="username">
                        Nom d'utilisateur
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"

                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"

                        placeholder="admin"

                        required
                        autofocus

                        autocomplete="username"
                    >

                </div>

                <!-- PASSWORD -->
                <div class="form-group">

                    <label for="password">
                        Mot de passe
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"

                        placeholder="••••••••"

                        required

                        autocomplete="current-password"
                    >

                </div>

                <!-- BUTTON -->
                <button
                    type="submit"
                    class="btn-login"
                >
                    Se connecter
                </button>

            </form>

        </div>

        <!-- BACK -->
        <a
            href="../index.html"
            class="back-link"
        >
            ← Retour au site
        </a>

    </div>

</body>
</html>