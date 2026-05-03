<?php
// ============================================================
// EXERCICE 3 – CRUD dans le projet d'Axe PokéGame
// Gestion d'une collection Pokémon en base de données
// Opérations : INSERT (ajout sécurisé), SELECT (affichage + tri),
//              UPDATE (modification avec validation),
//              DELETE (suppression avec confirmation)
// ============================================================
session_start();

// ---------- Connexion PDO ----------
function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=localhost;charset=utf8',
                'root', '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
            // Créer la BDD et la table si elles n'existent pas
            $pdo->exec("CREATE DATABASE IF NOT EXISTS pokegame_db CHARACTER SET utf8 COLLATE utf8_unicode_ci");
            $pdo->exec("USE pokegame_db");
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS collection (
                    id      INT AUTO_INCREMENT PRIMARY KEY,
                    nom     VARCHAR(100) NOT NULL,
                    type    VARCHAR(50)  NOT NULL,
                    rarete  ENUM('Commune','Peu Commune','Rare','Légendaire') NOT NULL DEFAULT 'Commune',
                    pv      INT          NOT NULL DEFAULT 50 CHECK (pv BETWEEN 1 AND 999),
                    note    TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8
            ");
            // Données de démo (uniquement si table vide)
            $n = (int)$pdo->query("SELECT COUNT(*) FROM collection")->fetchColumn();
            if ($n === 0) {
                $pdo->exec("
                    INSERT INTO collection (nom, type, rarete, pv, note) VALUES
                    ('Dracaufeu',  'Feu',      'Rare',       200, 'Mon favori absolu !'),
                    ('Pikachu',    'Électrik', 'Peu Commune', 60, 'La mascotte de Pokémon.'),
                    ('Mewtwo',     'Psy',      'Légendaire', 416, 'Pokémon génétique ultrapuissant.'),
                    ('Bulbizarre',  'Plante',  'Commune',    45,  'Starter original de Kanto.')
                ");
            }
        } catch (PDOException $e) {
            die("<p style='color:red;font-family:Arial'>Erreur PDO : " . htmlspecialchars($e->getMessage()) . "</p>");
        }
    }
    return $pdo;
}

$pdo = getPDO();

// ---------- Variables globales ----------
$action  = $_GET['action'] ?? 'list';
$msg     = '';
$erreurs = [];
$types   = ['Plante','Feu','Eau','Électrik','Psy','Combat','Ténèbres','Dragon','Fée','Acier'];
$raretes = ['Commune','Peu Commune','Rare','Légendaire'];

// ==========================================
// CREATE – Ajout sécurisé (INSERT)
// ==========================================
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = trim($_POST['nom']   ?? '');
    $type   = trim($_POST['type']  ?? '');
    $rarete = trim($_POST['rarete'] ?? '');
    $pv     = (int)($_POST['pv']   ?? 0);
    $note   = trim($_POST['note']  ?? '');

    // Validations
    if (strlen($nom) < 2 || strlen($nom) > 100) $erreurs[] = "Nom invalide (2–100 caractères).";
    if (!in_array($type, $types))                $erreurs[] = "Type invalide.";
    if (!in_array($rarete, $raretes))            $erreurs[] = "Rareté invalide.";
    if ($pv < 1 || $pv > 999)                   $erreurs[] = "PV doit être entre 1 et 999.";

    if (empty($erreurs)) {
        $stmt = $pdo->prepare("INSERT INTO collection (nom, type, rarete, pv, note) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nom, $type, $rarete, $pv, $note]);
        $_SESSION['flash'] = "✅ <strong>" . htmlspecialchars($nom) . "</strong> ajouté à la collection !";
        header('Location: crud_pokemon.php');
        exit;
    }
    $action = 'form_add'; // Réafficher le formulaire avec les erreurs
}

// ==========================================
// UPDATE – Modification avec validation
// ==========================================
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id']    ?? 0);
    $nom    = trim($_POST['nom']    ?? '');
    $type   = trim($_POST['type']   ?? '');
    $rarete = trim($_POST['rarete'] ?? '');
    $pv     = (int)($_POST['pv']    ?? 0);
    $note   = trim($_POST['note']   ?? '');

    if (strlen($nom) < 2 || strlen($nom) > 100) $erreurs[] = "Nom invalide.";
    if (!in_array($type, $types))                $erreurs[] = "Type invalide.";
    if (!in_array($rarete, $raretes))            $erreurs[] = "Rareté invalide.";
    if ($pv < 1 || $pv > 999)                   $erreurs[] = "PV doit être entre 1 et 999.";

    if (empty($erreurs) && $id > 0) {
        $stmt = $pdo->prepare("UPDATE collection SET nom=?, type=?, rarete=?, pv=?, note=? WHERE id=?");
        $stmt->execute([$nom, $type, $rarete, $pv, $note, $id]);
        $_SESSION['flash'] = "✏️ <strong>" . htmlspecialchars($nom) . "</strong> mis à jour avec succès.";
        header('Location: crud_pokemon.php');
        exit;
    }
    $action = 'form_edit';
}

// ==========================================
// DELETE – Suppression avec confirmation GET token
// ==========================================
if ($action === 'delete' && isset($_GET['id'], $_GET['confirm']) && $_GET['confirm'] === '1') {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT nom FROM collection WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $pdo->prepare("DELETE FROM collection WHERE id = ?")->execute([$id]);
        $_SESSION['flash'] = "🗑️ <strong>" . htmlspecialchars($row['nom']) . "</strong> supprimé de la collection.";
    }
    header('Location: crud_pokemon.php');
    exit;
}

// ==========================================
// READ – Affichage avec tri
// ==========================================
$tri_col  = in_array($_GET['tri'] ?? '', ['nom','type','rarete','pv','created_at']) ? $_GET['tri'] : 'created_at';
$tri_dir  = ($_GET['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
$next_dir = $tri_dir === 'asc' ? 'desc' : 'asc';

$pokemons = $pdo->query("SELECT * FROM collection ORDER BY {$tri_col} {$tri_dir}")->fetchAll();

// Charger les données d'un Pokémon pour l'édition
$edit_pokemon = null;
if ($action === 'form_edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM collection WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $edit_pokemon = $stmt->fetch();
}

// Message flash
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Couleurs des types
$type_colors = [
    'Plante' => '#78C850','Feu' => '#F08030','Eau' => '#6890F0','Électrik' => '#F8D030',
    'Psy' => '#F95587','Combat' => '#C22E28','Ténèbres' => '#705746','Dragon' => '#6F35FC',
    'Fée' => '#EE99AC','Acier' => '#B7B7CE'
];
$rarete_colors = [
    'Commune' => '#95a5a6','Peu Commune' => '#27ae60','Rare' => '#2980b9','Légendaire' => '#f39c12'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PokéGame – Gestion Collection (CRUD)</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&family=Orbitron:wght@700&display=swap" rel="stylesheet">
    <style>
        /* ---- Variables reprises du projet ---- */
        :root {
            --primary: #00A1E9;
            --secondary: #E5005A;
            --accent: #FFD700;
            --bg: #f0f4f8;
            --card: #fff;
            --text: #2c3e50;
            --muted: #6c757d;
            --radius: 14px;
            --shadow: 0 8px 32px rgba(0,0,0,.10);
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Roboto',sans-serif; background:var(--bg); color:var(--text); min-height:100vh; }

        /* Header */
        header {
            background:#fff; border-bottom:3px solid;
            border-image:linear-gradient(to right,var(--primary),var(--secondary)) 1;
            padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center;
            box-shadow:0 4px 20px rgba(0,0,0,.1); position:sticky; top:0; z-index:100;
        }
        .logo { font-family:'Orbitron',sans-serif; font-size:1.6rem; color:var(--text); }
        .logo span { color:var(--secondary); }
        .header-badge {
            background:linear-gradient(45deg,var(--secondary),#c0392b);
            color:#fff; padding:6px 16px; border-radius:20px;
            font-weight:bold; font-size:.85rem;
        }

        /* Layout */
        .container { max-width:1200px; margin:30px auto; padding:0 20px; }
        .page-title { font-family:'Orbitron',sans-serif; font-size:1.6rem; color:var(--text); margin-bottom:25px; }
        .page-title span { color:var(--primary); }

        /* Flash message */
        .flash { background:#d5f5e3; border-left:4px solid #27ae60; padding:12px 18px; border-radius:8px; margin-bottom:20px; font-weight:bold; }

        /* Boutons */
        .btn {
            display:inline-block; padding:10px 22px; border:none; border-radius:8px;
            font-weight:bold; cursor:pointer; text-decoration:none; font-size:.9rem; transition:.2s;
        }
        .btn-primary { background:linear-gradient(45deg,var(--secondary),#c0392b); color:#fff; }
        .btn-primary:hover { transform:scale(1.03); box-shadow:0 4px 12px rgba(229,0,90,.4); }
        .btn-blue { background:linear-gradient(45deg,var(--primary),#0077b6); color:#fff; }
        .btn-blue:hover { transform:scale(1.03); }
        .btn-grey { background:#95a5a6; color:#fff; }
        .btn-grey:hover { background:#7f8c8d; }
        .btn-sm { padding:6px 14px; font-size:.8rem; }

        /* Table */
        .table-wrap { background:var(--card); border-radius:var(--radius); box-shadow:var(--shadow); overflow:hidden; margin-top:20px; }
        .toolbar { padding:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border-bottom:1px solid #eee; }
        table { width:100%; border-collapse:collapse; }
        thead { background:linear-gradient(135deg,#2c3e50,#34495e); color:#fff; }
        th { padding:14px 16px; text-align:left; font-family:'Orbitron',sans-serif; font-size:.8rem; letter-spacing:.5px; }
        th a { color:#fff; text-decoration:none; display:flex; align-items:center; gap:5px; }
        th a:hover { color:var(--accent); }
        td { padding:14px 16px; border-bottom:1px solid #f0f0f0; vertical-align:middle; }
        tr:last-child td { border-bottom:none; }
        tr:hover td { background:#f8f9ff; }

        /* Badges */
        .badge { padding:4px 10px; border-radius:12px; font-size:.75rem; font-weight:bold; color:#fff; display:inline-block; }
        .badge-rarete { font-size:.72rem; }

        /* Actions */
        .actions { display:flex; gap:8px; }

        /* Formulaire */
        .form-card { background:var(--card); border-radius:var(--radius); box-shadow:var(--shadow); padding:30px; border-top:4px solid var(--primary); }
        .form-title { font-family:'Orbitron',sans-serif; font-size:1.2rem; margin-bottom:25px; color:var(--text); }
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
        .form-group { display:flex; flex-direction:column; gap:6px; }
        .form-group.full { grid-column:1/-1; }
        label { font-weight:bold; font-size:.85rem; color:#555; }
        input[type=text], input[type=number], select, textarea {
            padding:11px 14px; border:1.5px solid #ddd; border-radius:8px;
            font-size:.95rem; font-family:'Roboto',sans-serif; transition:.2s;
            width:100%;
        }
        input:focus, select:focus, textarea:focus { outline:none; border-color:var(--primary); }
        textarea { resize:vertical; min-height:90px; }
        .form-actions { display:flex; gap:12px; margin-top:25px; }

        /* Erreurs */
        .errors { background:#fdecea; border:1.5px solid #e74c3c; border-radius:8px; padding:14px 18px; margin-bottom:20px; color:#c0392b; }
        .errors ul { padding-left:18px; margin-top:6px; font-size:.9rem; }

        /* Confirmation */
        .confirm-box { background:var(--card); border-radius:var(--radius); box-shadow:var(--shadow); padding:40px; text-align:center; border-top:4px solid var(--secondary); }
        .confirm-box h2 { font-family:'Orbitron',sans-serif; margin-bottom:15px; }
        .confirm-actions { display:flex; gap:15px; justify-content:center; margin-top:25px; }

        /* Compteur */
        .count-badge {
            background:var(--primary); color:#fff;
            padding:3px 12px; border-radius:20px; font-size:.85rem; font-weight:bold;
        }

        /* Tri */
        .sort-arrow { opacity:.6; font-size:.75rem; }

        @media(max-width:768px) {
            .form-grid { grid-template-columns:1fr; }
            .toolbar { flex-direction:column; align-items:flex-start; }
        }
    </style>
</head>
<body>

<header>
    <div class="logo">Poké<span>Game</span></div>
    <div class="header-badge">🗄️ Exercice 3 – CRUD PDO</div>
    <nav style="display:flex;gap:15px;font-weight:bold;font-size:.9rem;">
        <a href="index.html" style="color:var(--text);text-decoration:none;opacity:.7;">← Collection</a>
    </nav>
</header>

<div class="container">

    <h1 class="page-title">Gestion de la <span>Collection</span> Pokémon</h1>

    <?php if ($flash): ?>
    <div class="flash"><?= $flash ?></div>
    <?php endif; ?>

    <!-- ============================================================
         FORMULAIRE D'AJOUT
    ============================================================ -->
    <?php if ($action === 'form_add' || ($action === 'add' && !empty($erreurs))): ?>

    <div class="form-card">
        <h2 class="form-title">➕ Ajouter un Pokémon</h2>

        <?php if (!empty($erreurs)): ?>
        <div class="errors">
            ❌ Veuillez corriger les erreurs suivantes :
            <ul><?php foreach($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="POST" action="crud_pokemon.php?action=add">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nom du Pokémon *</label>
                    <input type="text" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                           placeholder="Ex : Dracaufeu" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label>Type *</label>
                    <select name="type" required>
                        <option value="">-- Choisir un type --</option>
                        <?php foreach($types as $t): ?>
                        <option value="<?= $t ?>" <?= (($_POST['type'] ?? '') === $t) ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Rareté *</label>
                    <select name="rarete" required>
                        <?php foreach($raretes as $r): ?>
                        <option value="<?= $r ?>" <?= (($_POST['rarete'] ?? 'Commune') === $r) ? 'selected' : '' ?>><?= $r ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>PV (1–999) *</label>
                    <input type="number" name="pv" value="<?= htmlspecialchars($_POST['pv'] ?? '50') ?>"
                           min="1" max="999" required>
                </div>
                <div class="form-group full">
                    <label>Note personnelle</label>
                    <textarea name="note" placeholder="Mes impressions sur ce Pokémon..."><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">✅ Ajouter à la collection</button>
                <a href="crud_pokemon.php" class="btn btn-grey">Annuler</a>
            </div>
        </form>
    </div>

    <!-- ============================================================
         FORMULAIRE DE MODIFICATION
    ============================================================ -->
    <?php elseif ($action === 'form_edit' && $edit_pokemon): ?>

    <div class="form-card" style="border-color:var(--accent);">
        <h2 class="form-title">✏️ Modifier – <?= htmlspecialchars($edit_pokemon['nom']) ?></h2>

        <?php if (!empty($erreurs)): ?>
        <div class="errors">
            ❌ Veuillez corriger les erreurs suivantes :
            <ul><?php foreach($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <?php $d = $_POST ?: $edit_pokemon; ?>
        <form method="POST" action="crud_pokemon.php?action=edit">
            <input type="hidden" name="id" value="<?= $edit_pokemon['id'] ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nom du Pokémon *</label>
                    <input type="text" name="nom" value="<?= htmlspecialchars($d['nom']) ?>" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label>Type *</label>
                    <select name="type" required>
                        <?php foreach($types as $t): ?>
                        <option value="<?= $t ?>" <?= ($d['type'] === $t) ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Rareté *</label>
                    <select name="rarete" required>
                        <?php foreach($raretes as $r): ?>
                        <option value="<?= $r ?>" <?= ($d['rarete'] === $r) ? 'selected' : '' ?>><?= $r ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>PV (1–999) *</label>
                    <input type="number" name="pv" value="<?= (int)$d['pv'] ?>" min="1" max="999" required>
                </div>
                <div class="form-group full">
                    <label>Note personnelle</label>
                    <textarea name="note"><?= htmlspecialchars($d['note'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-blue">💾 Sauvegarder</button>
                <a href="crud_pokemon.php" class="btn btn-grey">Annuler</a>
            </div>
        </form>
    </div>

    <!-- ============================================================
         CONFIRMATION DE SUPPRESSION
    ============================================================ -->
    <?php elseif ($action === 'delete' && isset($_GET['id'])): ?>
    <?php
        $id_del = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM collection WHERE id = ?");
        $stmt->execute([$id_del]);
        $pokemon_del = $stmt->fetch();
    ?>
    <?php if ($pokemon_del): ?>
    <div class="confirm-box">
        <div style="font-size:3rem;margin-bottom:15px;">⚠️</div>
        <h2>Supprimer <?= htmlspecialchars($pokemon_del['nom']) ?> ?</h2>
        <p style="color:var(--muted);margin-top:10px;">Cette action est irréversible.<br>
        Le Pokémon sera définitivement retiré de ta collection.</p>
        <div class="confirm-actions">
            <a href="crud_pokemon.php?action=delete&id=<?= $id_del ?>&confirm=1"
               class="btn btn-primary">🗑️ Oui, supprimer</a>
            <a href="crud_pokemon.php" class="btn btn-grey">Annuler</a>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================
         LISTE PRINCIPALE (SELECT + tri)
    ============================================================ -->
    <?php else: ?>

    <div class="table-wrap">
        <div class="toolbar">
            <div style="display:flex;align-items:center;gap:12px;">
                <span style="font-weight:bold;color:var(--text);">Collection</span>
                <span class="count-badge"><?= count($pokemons) ?> Pokémon</span>
            </div>
            <a href="crud_pokemon.php?action=form_add" class="btn btn-primary">➕ Ajouter un Pokémon</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>
                        <a href="?tri=nom&dir=<?= $tri_col==='nom'?$next_dir:'asc' ?>">
                            Nom <?= $tri_col==='nom' ? ($tri_dir==='asc'?'▲':'▼') : '<span class="sort-arrow">⇅</span>' ?>
                        </a>
                    </th>
                    <th>
                        <a href="?tri=type&dir=<?= $tri_col==='type'?$next_dir:'asc' ?>">
                            Type <?= $tri_col==='type' ? ($tri_dir==='asc'?'▲':'▼') : '<span class="sort-arrow">⇅</span>' ?>
                        </a>
                    </th>
                    <th>
                        <a href="?tri=rarete&dir=<?= $tri_col==='rarete'?$next_dir:'asc' ?>">
                            Rareté <?= $tri_col==='rarete' ? ($tri_dir==='asc'?'▲':'▼') : '<span class="sort-arrow">⇅</span>' ?>
                        </a>
                    </th>
                    <th>
                        <a href="?tri=pv&dir=<?= $tri_col==='pv'?$next_dir:'asc' ?>">
                            PV <?= $tri_col==='pv' ? ($tri_dir==='asc'?'▲':'▼') : '<span class="sort-arrow">⇅</span>' ?>
                        </a>
                    </th>
                    <th>Note</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($pokemons)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:40px;">
                    Aucun Pokémon dans la collection. <a href="?action=form_add" style="color:var(--primary);">Ajouter le premier !</a>
                </td></tr>
            <?php else: ?>
            <?php foreach($pokemons as $p): ?>
                <tr>
                    <td style="color:var(--muted);font-size:.85rem;">#<?= $p['id'] ?></td>
                    <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
                    <td>
                        <span class="badge" style="background:<?= $type_colors[$p['type']] ?? '#95a5a6' ?>">
                            <?= htmlspecialchars($p['type']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge badge-rarete" style="background:<?= $rarete_colors[$p['rarete']] ?? '#95a5a6' ?>">
                            <?= htmlspecialchars($p['rarete']) ?>
                        </span>
                    </td>
                    <td><strong><?= (int)$p['pv'] ?></strong> <span style="color:var(--muted);font-size:.8rem;">PV</span></td>
                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--muted);font-size:.85rem;">
                        <?= $p['note'] ? htmlspecialchars($p['note']) : '<em>—</em>' ?>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="crud_pokemon.php?action=form_edit&id=<?= $p['id'] ?>"
                               class="btn btn-blue btn-sm">✏️ Modifier</a>
                            <a href="crud_pokemon.php?action=delete&id=<?= $p['id'] ?>"
                               class="btn btn-primary btn-sm">🗑️</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Résumé des requêtes SQL -->
    <details style="margin-top:30px;background:#2c3e50;border-radius:var(--radius);padding:20px;color:#2ecc71;font-family:monospace;font-size:.85rem;">
        <summary style="cursor:pointer;color:#f1c40f;font-family:'Orbitron',sans-serif;font-size:.9rem;margin-bottom:10px;">
            📋 Requêtes SQL utilisées (CRUD)
        </summary>
        <strong style="color:#e74c3c;">INSERT (ajout sécurisé avec prepare/execute) :</strong><br>
        INSERT INTO collection (nom, type, rarete, pv, note) VALUES (?, ?, ?, ?, ?);<br><br>
        <strong style="color:#3498db;">SELECT (affichage + tri dynamique) :</strong><br>
        SELECT * FROM collection ORDER BY <?= $tri_col ?> <?= strtoupper($tri_dir) ?>;<br><br>
        <strong style="color:#f39c12;">UPDATE (modification avec validation) :</strong><br>
        UPDATE collection SET nom=?, type=?, rarete=?, pv=?, note=? WHERE id=?;<br><br>
        <strong style="color:#e74c3c;">DELETE (avec confirmation) :</strong><br>
        DELETE FROM collection WHERE id=?;
    </details>

    <?php endif; ?>

</div><!-- /container -->

<footer style="text-align:center;padding:30px;margin-top:50px;background:#fff;border-top:4px solid var(--secondary);">
    <p style="color:var(--muted);font-weight:bold;">Exercice 3 – CRUD PDO · Projet PokéGame IIM · Axe CDI 2025-2026</p>
</footer>

</body>
</html>