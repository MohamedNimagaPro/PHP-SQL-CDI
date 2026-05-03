<?php
// ============================================================
// EXERCICE 2 – Déconnexion
// Détruit la session et redirige vers la page de connexion
// ============================================================
session_start();
session_unset();    // Vide toutes les variables de session
session_destroy();  // Détruit la session côté serveur

header('Location: exercice2_login.php');
exit;
