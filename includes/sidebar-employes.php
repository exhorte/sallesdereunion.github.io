<?php
// includes/sidebar-employes.php (version robuste pour logout)
// Conçu pour être inclus depuis n'importe quelle page du projet.
// Il détecte automatiquement le fichier de logout et construit une URL utilisable en production.

// page courante (ex: 'employees-dashboard.php')
$currentPage = basename($_SERVER['PHP_SELF']);

// Récupérer le nom utilisateur depuis la session (optionnel — session doit être démarrée dans config.php)
$displayName = 'Utilisateur';
if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user'])) {
    $prenom = trim($_SESSION['user']['prenom'] ?? '');
    $nom = trim($_SESSION['user']['nom'] ?? '');
    $email = $_SESSION['user']['email'] ?? '';

    if ($prenom !== '' || $nom !== '') {
        $displayName = trim("$prenom $nom");
    } elseif ($email !== '') {
        $displayName = $email;
    }
}

// ---------- Détection du fichier de logout côté serveur (filesystem) ----------
// Nous testons les noms possibles dans /pages/ (chemin basé sur __DIR__ qui pointe vers includes/)
$candidates = [
    __DIR__ . '/../pages/se-deconnecter.php',
    __DIR__ . '/../pages/se_deconnecter.php',
    __DIR__ . '/../pages/se-deconnecter.php', // doublon, safe
];

// La variable $logoutUrl contiendra l'URL utilisable dans l'attribut href
$logoutUrl = null;
foreach ($candidates as $file) {
    if (file_exists($file)) {
        // Obtenir le chemin absolu réel
        $real = realpath($file);
        if ($real !== false && !empty($_SERVER['DOCUMENT_ROOT']) && strpos($real, realpath($_SERVER['DOCUMENT_ROOT'])) === 0) {
            // Transformer le chemin filesystem en chemin web relatif à la racine du serveur
            $logoutUrl = str_replace('\\', '/', substr($real, strlen(realpath($_SERVER['DOCUMENT_ROOT']))));
            if ($logoutUrl === '') $logoutUrl = '/';
            // Assurer que commence par slash
            if ($logoutUrl[0] !== '/') $logoutUrl = '/' . $logoutUrl;
        } else {
            // Si document_root différent, on construit un chemin relatif basé sur l'URL du script courant
            // (fallback raisonnable)
            $logoutUrl = '../pages/' . basename($real ?: $file);
        }
        break;
    }
}

// Si aucun fichier détecté, fallback simple (probablement correct la plupart du temps)
if ($logoutUrl === null) {
    $logoutUrl = '../pages/se-deconnecter.php';
}
?>
<aside class="sidebar employee-sidebar" id="sidebar" aria-label="Navigation employés">
  <div class="brand" style="padding:16px;">
    <div class="logo-box" style="display:inline-block;width:36px;height:36px;border-radius:8px;background:#222;color:#fff;text-align:center;line-height:36px;font-weight:700;">R.</div>
    <div style="display:inline-block;vertical-align:middle;margin-left:10px"><strong>Reservio</strong></div>
  </div>

  <nav id="navList" class="nav flex-column" style="padding:6px 8px;">
    <!-- Dashboard employé -->
    <a href="employes-dashboard.php"
       class="nav-item<?php echo ($currentPage === 'employes-dashboard.php') ? ' active' : ''; ?>"
       aria-current="<?php echo ($currentPage === 'employes-dashboard.php') ? 'page' : 'false'; ?>">
      <i class="bi bi-house-door-fill"></i> Mon dashboard
    </a>

    <!-- Mes réservations -->
    <a href="mes-reservation.php"
       class="nav-item<?php echo ($currentPage === 'mes-reservation.php' || $currentPage === 'mes-reservations.php') ? ' active' : ''; ?>"
       aria-current="<?php echo ($currentPage === 'mes-reservation.php' || $currentPage === 'mes-reservations.php') ? 'page' : 'false'; ?>">
      <i class="bi bi-calendar-check"></i> Mes réservations
    </a>

    <!-- Réserver une salle -->
    <a href="reserver.php"
       class="nav-item<?php echo ($currentPage === 'reserver.php') ? ' active' : ''; ?>"
       aria-current="<?php echo ($currentPage === 'reserver.php') ? 'page' : 'false'; ?>">
      <i class="bi bi-plus-square"></i> Réserver une salle
    </a>
  </nav>

  <!-- Espace utilisateur (en bas) -->
  <div class="sidebar-user" style="margin-top:auto;padding:12px 16px;border-top:1px solid rgba(0,0,0,0.06);">
    <div style="display:flex;align-items:center;gap:10px;">
      <i class="bi bi-person-badge-fill"></i>
      <div>
        <div style="font-weight:600;"><?php echo htmlspecialchars($displayName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
        <div style="font-size:12px;color:#9b9b9b;">Employé</div>
      </div>
    </div>

    <!-- Bouton déconnexion : utilise l'URL détectée -->
    <div style="margin-top:10px;">
      <a href="<?php echo htmlspecialchars($logoutUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" class="nav-item" style="text-decoration:none;color:inherit;">
        <i class="bi bi-box-arrow-right"></i> Se déconnecter
      </a>
    </div>
  </div>
</aside>

<!-- Style minimal pour voir l'état actif. Si tu as un fichier CSS central, retire ces styles et ajoute-les dans ton CSS. -->
<style>
  .employee-sidebar .nav-item{
    display:block;
    padding:10px 12px;
    color: #ddd;
    text-decoration: none;
    border-radius:6px;
    margin:4px 6px;
  }
  .employee-sidebar .nav-item i{ margin-right:8px; }
  .employee-sidebar .nav-item:hover{ background: rgba(255,255,255,0.03); color:#fff; }
  .employee-sidebar .nav-item.active{
    background: rgba(255,255,255,0.06);
    color: #fff;
    font-weight:600;
  }
</style>
