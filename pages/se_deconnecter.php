<?php
// pages/se_deconnecter.php
// Détruit la session utilisateur et supprime les cookies liés, puis redirige vers la page de connexion.

// Si tu as un config.php central qui initialise la session et les paramètres, on le require.
// Ajuste le chemin si nécessaire.
require_once __DIR__ . '/../config.php';

// Assure-toi que la session est démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1) Vider toutes les variables de session
$_SESSION = [];

// 2) Supprimer le cookie de session côté client (si utilisé)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3) Détruire la session serveur
session_destroy();

// 4) Supprimer d'autres cookies applicatifs (ex: remember_email, remember_token)
setcookie('remember_email', '', time() - 42000, "/");
setcookie('remember_token', '', time() - 42000, "/");

// 5) Optionnel : régénérer l'id de session (sécurité) - déjà détruit mais safe
// session_regenerate_id(true);

// 6) Redirection vers la page de connexion (index.php à la racine du projet)
header('Location: ../index.php');
exit;
