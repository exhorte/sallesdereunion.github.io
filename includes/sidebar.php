<?php

$currentPage = basename($_SERVER['PHP_SELF']);

$displayName = '';
if (session_status() === PHP_SESSION_NONE) {
    
} else {
    if (!empty($_SESSION['user']['prenom']) || !empty($_SESSION['user']['nom'])) {
        $displayName = trim(($_SESSION['user']['prenom'] ?? '') . ' ' . ($_SESSION['user']['nom'] ?? ''));
    } elseif (!empty($_SESSION['user']['email'])) {
        $displayName = $_SESSION['user']['email'];
    }
}
?>
<aside class="sidebar" id="sidebar" aria-label="Navigation principale">
  <div class="brand">
    <div class="logo-box">R.</div>
    <div><strong>Reservio</strong></div>
  </div>

  <nav id="navList" class="nav flex-column">
    <!-- Dashboard -->
    <a href="dashboard.php"
       class="nav-item<?php echo ($currentPage === 'dashboard.php') ? ' active' : ''; ?>"
       style="text-decoration:none;color:inherit;"
       aria-current="<?php echo ($currentPage === 'dashboard.php') ? 'page' : 'false'; ?>">
      <i class="bi bi-house-door-fill"></i> Dashboard
    </a>

    <!-- Employés -->
    <a href="employes.php"
       class="nav-item<?php echo ($currentPage === 'employes.php') ? ' active' : ''; ?>"
              style="text-decoration:none;color:inherit;"
       aria-current="<?php echo ($currentPage === 'employes.php') ? 'page' : 'false'; ?>">
      <i class="bi bi-person"></i> Employés
    </a>

    <!-- Salles -->
    <a href="salles.php"
       class="nav-item<?php echo ($currentPage === 'salles.php') ? ' active' : ''; ?>"
              style="text-decoration:none;color:inherit;"
       aria-current="<?php echo ($currentPage === 'salles.php') ? 'page' : 'false'; ?>">
      <i class="bi bi-grid-3x3-gap"></i> Salles
    </a>

    <!-- Reservations -->
    <a href="reservations.php"
       class="nav-item<?php echo ($currentPage === 'reservations.php') ? ' active' : ''; ?>"
              style="text-decoration:none;color:inherit;"
       aria-current="<?php echo ($currentPage === 'reservations.php') ? 'page' : 'false'; ?>">
      <i class="bi bi-cart3"></i> Réservations
    </a>
  </nav>

  <!-- Espace utilisateur / avatar (optionnel) -->
  <div class="sidebar-user" style="margin-top:auto;padding:12px 16px;">
    <?php if ($displayName): ?>
      <div style="font-weight:600;margin-bottom:6px;"><?php echo htmlspecialchars($displayName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
      <div style="font-size:13px;color:#9b9b9b;">Administrateur</div>
    <?php else: ?>
      <div style="font-weight:600;margin-bottom:6px;">Utilisateur</div>
    <?php endif; ?>
  </div>

  <!-- Bouton de déconnexion -->
  <div style="padding:12px 16px;">
    <a href="se_deconnecter.php" class="nav-item" style="text-decoration:none;color:inherit;">
      <i class="bi bi-box-arrow-right"></i> Se déconnecter
    </a>
  </div>
</aside>
