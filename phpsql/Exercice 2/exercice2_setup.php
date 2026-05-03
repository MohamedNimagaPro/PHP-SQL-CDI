<?php
// ============================================================
// EXERCICE 2 – Setup : Crée la BDD exercice_login
// Ouvrir ce fichier UNE seule fois pour initialiser la base.
// ============================================================
try {
    $pdo = new PDO('mysql:host=localhost;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS exercice_login CHARACTER SET utf8 COLLATE utf8_unicode_ci");
    $pdo->exec("USE exercice_login");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS utilisateurs (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            email       VARCHAR(255) NOT NULL UNIQUE,
            mot_de_passe VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8
    ");

    // Compte de test : test@iim.fr / password123
    $hash = password_hash('password123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO utilisateurs (email, mot_de_passe) VALUES (?, ?)");
    $stmt->execute(['test@iim.fr', $hash]);

    echo "<p style='font-family:Arial;color:green;'>✅ Base <strong>exercice_login</strong> et table <strong>utilisateurs</strong> créées avec succès !<br>
    Compte de test : <strong>test@iim.fr</strong> / <strong>password123</strong><br><br>
    <a href='exercice2_login.php'>👉 Aller à la page de connexion</a></p>";

} catch (PDOException $e) {
    echo "<p style='color:red;'>Erreur : " . $e->getMessage() . "</p>";
}
