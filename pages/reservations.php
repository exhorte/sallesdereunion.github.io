<?php
// pages/reservations.php (version corrigée et robuste)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

// Démarrer la session si elle n'est pas déjà démarrée.
// (attention : si config.php appelle déjà session_start(), cette vérif évite d'en appeler une seconde fois)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si pas connecté -> renvoyer vers login
if (empty($_SESSION['user']['id'])) {
    header('Location: ../index.php');
    exit;
}

// Si connecté mais pas admin -> afficher message d'accès refusé et stopper l'exécution
$role = strtolower(trim($_SESSION['user']['role'] ?? ''));
if ($role !== 'admin') {
    // Option : rediriger automatiquement vers le dashboard employé
    header('Location: ../pages-employees/employees-dashboard.php');
    exit;
}

// Initialisations
$error = '';
$reservations = []; // important : définir par défaut comme tableau

try {
    $sql = "
      SELECT
        r.id,
        r.date_reservation,
        r.heure_debut,
        r.heure_fin,
        r.motif,
        r.statut,
        u.nom AS user_nom,
        u.prenom AS user_prenom,
        u.email AS user_email,
        s.nom AS salle_nom
      FROM reservations r
      LEFT JOIN utilisateurs u ON r.utilisateur_id = u.id
      LEFT JOIN salles s ON r.salle_id = s.id
      ORDER BY r.date_reservation DESC, r.heure_debut DESC, r.id DESC
    ";
    $stmt = $pdo->query($sql);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Garantir que $reservations est bien un tableau (par sécurité)
    if (!is_array($reservations)) {
        $reservations = [];
    }
} catch (Exception $e) {
    // En cas d'erreur DB on capture le message et on garde $reservations = []
    $error = "Impossible de récupérer les réservations : " . $e->getMessage();
    $reservations = [];
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <div class="overlay" id="overlay" tabindex="-1"></div>

  <main class="main-area">
    <div class="top-bar">
      <i class="bi bi-list burger-btn" id="burgerBtn" role="button" aria-label="Toggle menu"></i>

      <div class="search-box">
        <h2>Réservations</h2>
      </div>
    </div>

    <div class="content-panel shadow-sm p-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0">Listes des réservations</h5>
        <small class="text-muted"><?php echo count($reservations ?? []); ?> résultats</small>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-hover table-sm align-middle">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Utilisateur</th>
              <th>Email</th>
              <th>Salle</th>
              <th>Date</th>
              <th>Heure début</th>
              <th>Heure fin</th>
              <th>Motif</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($reservations)): ?>
              <tr>
                <td colspan="9" class="text-center text-muted">Aucune réservation trouvée.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($reservations as $r): ?>
                <tr>
                  <td><?php echo (int)$r['id']; ?></td>
                  <td><?php echo htmlspecialchars(trim(($r['user_prenom'] ?? '') . ' ' . ($r['user_nom'] ?? '')) ?: 'Utilisateur supprimé', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars($r['user_email'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars($r['salle_nom'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars($r['date_reservation'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars(substr($r['heure_debut'], 0, 5), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars(substr($r['heure_fin'], 0, 5), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td style="max-width:300px;white-space:normal;"><?php echo nl2br(htmlspecialchars($r['motif'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')); ?></td>
                  <td>
                    <?php if (($r['statut'] ?? '') === 'annulée'): ?>
                      <span class="badge bg-secondary">Annulée</span>
                    <?php else: ?>
                      <span class="badge bg-secondary">Confirmée</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary mt-3"><small>© Reservio</small><small>Version 1.0</small></div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
