<?php
// ============================================================
// EXERCICE 1 - Base de données "library"
// Crée la BDD catalogue_livres, insère des livres,
// affiche tous les livres + filtre ceux publiés après 2000
// ============================================================

$error = null;
$tous_les_livres = [];
$livres_recents = [];
$db_created = false;

try {
    // Connexion sans BDD pour la créer
    $pdo = new PDO('mysql:host=localhost;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Créer la base de données
    $pdo->exec("CREATE DATABASE IF NOT EXISTS catalogue_livres CHARACTER SET utf8 COLLATE utf8_unicode_ci");
    $pdo->exec("USE catalogue_livres");

    // 2. Créer la table livres
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS livres (
            id              INT AUTO_INCREMENT PRIMARY KEY,
            titre           VARCHAR(255) NOT NULL,
            auteur          VARCHAR(255) NOT NULL,
            annee_publication INT       NOT NULL,
            disponible      TINYINT(1)  DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8
    ");

    // 3. Insérer au moins 4 livres (seulement si la table est vide)
    $count = (int) $pdo->query("SELECT COUNT(*) FROM livres")->fetchColumn();
    if ($count === 0) {
        $pdo->exec("
            INSERT INTO livres (titre, auteur, annee_publication, disponible) VALUES
            ('Le Petit Prince',                        'Antoine de Saint-Exupéry', 1943, 677),
            ('1984',                                   'George Orwell',            1949,   1),
            ('Dune',                                   'Frank Herbert',            1965,  67),
            ('Harry Potter et la Pierre Philosophale', 'J.K. Rowling',             1997,  67),
            ('One Piece',                              'Eichiro Oda',              1997,  24),
            ('Invincible',                             'Robert Kirkman',           2002,   5),
            ('Da Vinci Code',                          'Dan Brown',                2003,   0),
            ('Twilight',                               'Stephenie Meyer',          2005,   1)
        ");
        $db_created = true;
    }

    // 4. Afficher tous les livres (triés par titre)
    $tous_les_livres = $pdo->query("
        SELECT * FROM livres ORDER BY titre ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 5. Filtrer ceux publiés APRÈS 2000, triés par titre
    $livres_recents = $pdo->query("
        SELECT * FROM livres
        WHERE annee_publication > 2000
        ORDER BY titre ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Exercice 1 – Catalogue de Livres</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 40px auto; padding: 0 20px; background: #f4f6f8; color: #333; }
        h1   { color: #2c3e50; border-bottom: 3px solid #3498db; padding-bottom: 10px; }
        h2   { color: #2980b9; margin-top: 40px; }
        .badge-ok  { background: #27ae60; color: white; padding: 2px 8px; border-radius: 10px; font-size: .8rem; }
        .badge-no  { background: #e74c3c; color: white; padding: 2px 8px; border-radius: 10px; font-size: .8rem; }
        .notice { background: #d5f5e3; border-left: 4px solid #27ae60; padding: 12px 16px; border-radius: 4px; margin-bottom: 20px; }
        .error  { background: #fadbd8; border-left: 4px solid #e74c3c; padding: 12px 16px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 2px 8px rgba(0,0,0,.1); border-radius: 8px; overflow: hidden; }
        thead { background: #2c3e50; color: white; }
        th, td { padding: 12px 16px; text-align: left; border-bottom: 1px solid #eee; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f0f4ff; }
        .highlight { background: #eaf4fe !important; }
        code { background: #2c3e50; color: #2ecc71; padding: 10px 16px; display: block; border-radius: 6px; margin: 10px 0; font-size: .9rem; white-space: pre; }
    </style>
</head>
<body>

<h1>📚 Exercice 1 – Base de données <em>catalogue_livres</em></h1>

<?php if ($error): ?>
    <div class="error">❌ Erreur PDO : <?= htmlspecialchars($error) ?></div>
<?php else: ?>

<?php if ($db_created): ?>
    <div class="notice">✅ Base de données <strong>catalogue_livres</strong> et table <strong>livres</strong> créées + données insérées.</div>
<?php else: ?>
    <div class="notice">ℹ️ Base de données déjà existante. Affichage des données actuelles.</div>
<?php endif; ?>

<!-- Requête SQL utilisée -->
<h2>🔍 Requête 1 – Tous les livres (triés par titre)</h2>
<code>SELECT * FROM livres ORDER BY titre ASC;</code>

<table>
    <thead>
        <tr><th>#</th><th>Titre</th><th>Auteur</th><th>Année</th><th>Disponible</th></tr>
    </thead>
    <tbody>
        <?php foreach ($tous_les_livres as $livre): ?>
        <tr>
            <td><?= $livre['id'] ?></td>
            <td><strong><?= htmlspecialchars($livre['titre']) ?></strong></td>
            <td><?= htmlspecialchars($livre['auteur']) ?></td>
            <td><?= $livre['annee_publication'] ?></td>
            <td>
                <?php if ($livre['disponible']): ?>
                    <span class="badge-ok">✓ Disponible</span>
                <?php else: ?>
                    <span class="badge-no">✗ Indisponible</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Filtre après 2000 -->
<h2>📅 Requête 2 – Livres publiés après 2000 (triés par titre)</h2>
<code>SELECT * FROM livres WHERE annee_publication > 2000 ORDER BY titre ASC;</code>

<table>
    <thead>
        <tr><th>#</th><th>Titre</th><th>Auteur</th><th>Année</th><th>Disponible</th></tr>
    </thead>
    <tbody>
        <?php if (empty($livres_recents)): ?>
            <tr><td colspan="5" style="text-align:center;color:#999;">Aucun livre trouvé après 2000.</td></tr>
        <?php else: ?>
            <?php foreach ($livres_recents as $livre): ?>
            <tr class="highlight">
                <td><?= $livre['id'] ?></td>
                <td><strong><?= htmlspecialchars($livre['titre']) ?></strong></td>
                <td><?= htmlspecialchars($livre['auteur']) ?></td>
                <td><?= $livre['annee_publication'] ?></td>
                <td>
                    <?php if ($livre['disponible']): ?>
                        <span class="badge-ok">✓ Disponible</span>
                    <?php else: ?>
                        <span class="badge-no">✗ Indisponible</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<p style="margin-top:30px;color:#666;font-size:.85rem;">
    Total : <strong><?= count($tous_les_livres) ?></strong> livre(s) au total —
    <strong><?= count($livres_recents) ?></strong> livre(s) publié(s) après 2000.
</p>

<?php endif; ?>
</body>
</html>
