<?php
// ============================================================
// EXERCICE 2 – Connexion avec redirection
// Vérifie email + mot de passe haché via PDO
// Crée une session et redirige vers accueil.php si OK
// ============================================================
session_start();

// Si déjà connecté → redirection directe
if (isset($_SESSION['user_id'])) {
    header('Location: exercice2_accueil.php');
    exit;
}

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mot_de_passe'] ?? '';

    // --- Validations ---
    if (empty($email))           $erreurs[] = "L'email est obligatoire.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = "Format d'email invalide.";
    if (empty($mdp))             $erreurs[] = "Le mot de passe est obligatoire.";

    if (empty($erreurs)) {
        try {
            $pdo = new PDO(
                'mysql:host=localhost;dbname=exercice_login;charset=utf8',
                'root', '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );

            // Récupérer l'utilisateur par email
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Vérifier le hash
            if ($user && password_verify($mdp, $user['mot_de_passe'])) {
                // ✅ Succès : on crée la session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                header('Location: exercice2_accueil.php');
                exit;
            } else {
                $erreurs[] = "Email ou mot de passe incorrect.";
            }

        } catch (PDOException $e) {
            $erreurs[] = "Erreur serveur : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Exercice 2 – Connexion</title>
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
            width: 420px; padding: 40px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,.5);
            border-top: 5px solid #3498db;
        }
        h1 { color: #2c3e50; font-size: 1.8rem; text-align: center; margin-bottom: 8px; }
        h1 span { color: #e74c3c; }
        .subtitle { text-align: center; color: #888; font-size: .9rem; margin-bottom: 30px; }
        label { display: block; font-weight: bold; color: #555; margin-bottom: 6px; font-size: .9rem; }
        input[type=email], input[type=password] {
            width: 100%; padding: 12px 14px; border: 1.5px solid #ddd;
            border-radius: 8px; font-size: 1rem; margin-bottom: 20px;
            transition: border-color .2s;
        }
        input:focus { outline: none; border-color: #3498db; }
        .btn {
            width: 100%; padding: 14px; background: linear-gradient(45deg, #3498db, #2980b9);
            color: white; border: none; border-radius: 8px; font-size: 1.1rem;
            font-weight: bold; cursor: pointer; transition: .3s;
        }
        .btn:hover { transform: scale(1.02); box-shadow: 0 5px 15px rgba(52,152,219,.4); }
        .errors {
            background: #fdecea; border: 1.5px solid #e74c3c;
            border-radius: 8px; padding: 12px 16px; margin-bottom: 20px;
            color: #c0392b; font-size: .9rem;
        }
        .errors ul { padding-left: 16px; margin: 4px 0 0; }
        .hint { text-align: center; margin-top: 20px; font-size: .85rem; color: #aaa; }
        .hint a { color: #3498db; text-decoration: none; }
    </style>
</head>
<body>
<div class="card">
    <h1>Poké<span>Game</span></h1>
    <p class="subtitle">Exercice 2 – Connexion sécurisée</p>

    <?php if (!empty($erreurs)): ?>
    <div class="errors">
        ❌ <strong>Erreur :</strong>
        <ul>
            <?php foreach ($erreurs as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
        <label for="email">Email</label>
        <input type="email" id="email" name="email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               placeholder="ton.adresse@email.com" required>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe"
               placeholder="••••••••" required>

        <button type="submit" class="btn">Se connecter →</button>
    </form>

    <p class="hint">
        Compte de test : <strong>test@iim.fr</strong> / <strong>password123</strong><br>
        Pas encore initialisé ? <a href="exercice2_setup.php">Créer la BDD</a>
    </p>
</div>
</body>
</html>
