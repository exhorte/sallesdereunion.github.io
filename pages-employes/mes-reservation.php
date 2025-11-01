<?php
// pages-employees/mes-reservation.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

// ----------------- Protection accès -----------------
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user']['id'])) {
    header('Location: ../index.php');
    exit;
}
$userId = (int) $_SESSION['user']['id'];

// ----------------- Traitement POST (annuler / delete) -----------------
$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // action = cancel or delete
    $action = $_POST['action'] ?? '';
    $resId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($resId <= 0) {
        $error = "Réservation invalide.";
    } else {
        try {
            // Vérifier que la réservation appartient bien à l'utilisateur
            $check = $pdo->prepare("SELECT id FROM reservations WHERE id = :id AND utilisateur_id = :uid LIMIT 1");
            $check->execute([':id' => $resId, ':uid' => $userId]);
            $found = $check->fetch(PDO::FETCH_ASSOC);

            if (!$found) {
                $error = "Réservation introuvable ou accès refusé.";
            } else {
                if ($action === 'cancel') {
                    $upd = $pdo->prepare("UPDATE reservations SET statut = 'annulée' WHERE id = :id");
                    $upd->execute([':id' => $resId]);
                    $msg = "Réservation annulée.";
                } elseif ($action === 'delete') {
                    $del = $pdo->prepare("DELETE FROM reservations WHERE id = :id");
                    $del->execute([':id' => $resId]);
                    $msg = "Réservation supprimée définitivement.";
                } else {
                    $error = "Action inconnue.";
                }
            }
        } catch (Exception $e) {
            $error = "Erreur serveur : " . $e->getMessage();
        }
    }
}

// ----------------- Récupérer les réservations de l'utilisateur -----------------
try {
    $stmt = $pdo->prepare(
        "SELECT r.id, r.date_reservation, r.heure_debut, r.heure_fin, r.motif, r.statut, 
                s.id AS salle_id, s.nom AS salle_nom
         FROM reservations r
         LEFT JOIN salles s ON r.salle_id = s.id
         WHERE r.utilisateur_id = :uid
         ORDER BY r.date_reservation DESC, r.heure_debut DESC"
    );
    $stmt->execute([':uid' => $userId]);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $reservations = [];
    $error = $error ?: "Impossible de récupérer les réservations : " . $e->getMessage();
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar-employes.php'; ?>

  <div class="overlay" id="overlay" tabindex="-1"></div>

  <main class="main-area">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="m-0">Mes Réservations</h2>
    </div>
    <div class="top-bar">
      <i class="bi bi-list burger-btn" id="burgerBtn" role="button" aria-label="Toggle menu"></i>
    </div>

    <div class="content-panel shadow-sm p-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="reserver.php" class="btn btn-secondary">Ajouter une réservation</a>
      </div>

      <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-striped table-hover">
          <thead>
            <tr>
              <th>#</th>
              <th>Salle</th>
              <th>Date</th>
              <th>Heure début</th>
              <th>Heure fin</th>
              <th>Motif</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($reservations)): ?>
              <tr><td colspan="8" class="text-center">Aucune réservation trouvée.</td></tr>
            <?php else: ?>
              <?php foreach ($reservations as $r): ?>
                <tr>
                  <td><?php echo (int)$r['id']; ?></td>
                  <td><?php echo htmlspecialchars($r['salle_nom'] ?: '—'); ?></td>
                  <td><?php echo htmlspecialchars($r['date_reservation']); ?></td>
                  <td><?php echo htmlspecialchars(substr($r['heure_debut'],0,5)); ?></td>
                  <td><?php echo htmlspecialchars(substr($r['heure_fin'],0,5)); ?></td>
                  <td><?php echo nl2br(htmlspecialchars($r['motif'])); ?></td>
                  <td><?php echo htmlspecialchars($r['statut']); ?></td>
                  <td>
                    <a href="reserver.php?id=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil-fill"></i></a>

                    <form method="post" action="mes-reservation.php" style="display:inline-block" onsubmit="return confirm('Supprimer définitivement cette réservation ? Cette action est irréversible.');">
                      <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                      <input type="hidden" name="action" value="delete">
                      <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3-fill"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary"><small>© Reservio</small><small>Version 1.0</small></div>
  </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
