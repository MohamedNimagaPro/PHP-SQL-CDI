<?php
// ============================================================
// EXERCICE 2 – Page protégée (accueil après connexion)
// Redirige vers login.php si la session est absente
// ============================================================
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: exercice2_login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Exercice 2 – Accueil</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #1a1a2e, #16213e, #0f3460);
            min-height: 100vh;
            display: flex; justify-content: center; align-items: center;
        }
        .card {
            background: rgba(255,255,255,.97);
            width: 480px; padding: 50px 40px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,.5);
            border-top: 5px solid #27ae60;
            text-align: center;
        }
        .avatar { font-size: 5rem; margin-bottom: 20px; }
        h1 { color: #2c3e50; font-size: 1.8rem; margin-bottom: 10px; }
        h1 span { color: #27ae60; }
        .email-badge {
            display: inline-block;
            background: #eafaf1; border: 1.5px solid #27ae60;
            color: #27ae60; padding: 6px 16px; border-radius: 20px;
            font-weight: bold; font-size: .95rem; margin: 15px 0 25px;
        }
        .info { color: #666; font-size: .95rem; line-height: 1.7; margin-bottom: 30px; }
        .info strong { color: #2c3e50; }
        .session-box {
            background: #f8f9fa; border: 1px solid #dee2e6;
            border-radius: 8px; padding: 15px; text-align: left;
            font-family: monospace; font-size: .85rem; color: #495057;
            margin-bottom: 30px;
        }
        .btn-logout {
            display: inline-block; padding: 12px 30px;
            background: linear-gradient(45deg, #e74c3c, #c0392b);
            color: white; border-radius: 8px; font-weight: bold;
            text-decoration: none; transition: .3s;
        }
        .btn-logout:hover { transform: scale(1.05); box-shadow: 0 5px 15px rgba(231,76,60,.4); }
    </style>
</head>
<body>
<div class="card">
    <div class="avatar">🏆</div>
    <h1>Bienvenue, <span>Dresseur !</span></h1>
    <div class="email-badge">📧 <?= htmlspecialchars($_SESSION['user_email']) ?></div>

    <p class="info">
        Tu es connecté avec succès.<br>
        <strong>ID utilisateur :</strong> <?= $_SESSION['user_id'] ?><br>
        Cette page est <strong>protégée</strong> — inaccessible sans session active.
    </p>

    <!-- Contenu de la session PHP -->
    <div class="session-box">
        $_SESSION = [<br>
        &nbsp;&nbsp;'user_id'    => <?= $_SESSION['user_id'] ?>,<br>
        &nbsp;&nbsp;'user_email' => '<?= htmlspecialchars($_SESSION['user_email']) ?>'<br>
        ]
    </div>

    <a href="exercice2_logout.php" class="btn-logout">🚪 Se déconnecter</a>
</div>
</body>
</html>
