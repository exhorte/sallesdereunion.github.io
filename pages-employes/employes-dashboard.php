<?php
// pages-employees/mon-compte.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

// démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) session_start();

// --- Trouver l'ID utilisateur dans la session (supporte plusieurs formats)
$userId = null;
if (!empty($_SESSION['user']['id'])) {
    $userId = (int)$_SESSION['user']['id'];
} elseif (!empty($_SESSION['user_id'])) {
    $userId = (int)$_SESSION['user_id'];
} elseif (!empty($_SESSION['id'])) {
    $userId = (int)$_SESSION['id'];
} elseif (!empty($_SESSION['uid'])) {
    $userId = (int)$_SESSION['uid'];
}

if (empty($userId)) {
    header('Location: ../index.php');
    exit;
}

$msg = '';
$error = '';
$reservations = [];

// POST : annuler / supprimer réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $resId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($resId <= 0) {
        $error = "Réservation invalide.";
    } else {
        try {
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

// --- Détecter si la colonne `created_at` existe
$has_created_at = false;
try {
    $stmtCol = $pdo->prepare("
        SELECT COUNT(*) 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
          AND TABLE_NAME = 'utilisateurs' 
          AND COLUMN_NAME = 'created_at'
    ");
    $stmtCol->execute();
    $has_created_at = (bool) $stmtCol->fetchColumn();
} catch (Exception $e) {
    // si on ne peut pas interroger information_schema, on supposera false (fallback)
    $has_created_at = false;
}

// --- Récupérer les informations utilisateur avec ou sans created_at
try {
    if ($has_created_at) {
        $sqlUser = "SELECT id, nom, prenom, email, role, created_at FROM utilisateurs WHERE id = :id LIMIT 1";
    } else {
        $sqlUser = "SELECT id, nom, prenom, email, role FROM utilisateurs WHERE id = :id LIMIT 1";
    }
    $stmtUser = $pdo->prepare($sqlUser);
    $stmtUser->execute([':id' => $userId]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        session_unset();
        session_destroy();
        header('Location: ../index.php');
        exit;
    }
} catch (Exception $e) {
    $user = null;
    $error = "Impossible de récupérer les informations du compte : " . $e->getMessage();
}

// --- Récupérer les réservations de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT r.id, r.date_reservation, r.heure_debut, r.heure_fin, r.motif, r.statut,
               s.id AS salle_id, s.nom AS salle_nom
        FROM reservations r
        LEFT JOIN salles s ON r.salle_id = s.id
        WHERE r.utilisateur_id = :uid
        ORDER BY r.date_reservation DESC, r.heure_debut DESC
    ");
    $stmt->execute([':uid' => $userId]);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!is_array($reservations)) $reservations = [];
} catch (Exception $e) {
    $reservations = [];
    $error = $error ?: "Impossible de récupérer les réservations : " . $e->getMessage();
}

// --- Affichage
include __DIR__ . '/../includes/header.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar-employes.php'; ?>

  <div class="overlay" id="overlay" tabindex="-1"></div>

  <main class="main-area">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="m-0">Mon Dashboard</h2>
    </div>

    <div class="content-panel shadow-sm p-3">
      <div class="mb-4 d-flex justify-content-between align-items-center">
        <div>
          <h4 class="m-0 fw-semibold text-black">Mon compte</h4>
        </div>
        <div>
        </div>
      </div>

      <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <?php if ($user): ?>
        <div class="card mb-4">
          <div class="card-body d-flex gap-4 align-items-center">
            <div style="width:84px;height:84px;border-radius:12px;background:#f1f1f1;display:flex;align-items:center;justify-content:center;">
              <strong style="font-size:28px;color:#6b6b6b;"><?php echo strtoupper(substr(($user['prenom'] ?? $user['nom'] ?? 'U'), 0, 1)); ?></strong>
            </div>
            <div>
              <div style="font-weight:700;font-size:18px;">
                <?php echo htmlspecialchars(trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')), ENT_QUOTES | ENT_SUBSTITUTE); ?>
              </div>
              <div style="color:#6c757d;"><?php echo htmlspecialchars($user['email'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE); ?></div>
              
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="alert alert-warning">Impossible de récupérer les informations de votre compte.</div>
      <?php endif; ?>

      <div class="mb-3 d-flex justify-content-between align-items-center">
        <h5 class="m-0 fw-semibold text-black">Mes réservations (<?php echo count($reservations); ?>)</h5>
      </div>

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
              <tr><td colspan="8" class="text-center">Vous n'avez encore effectué aucune réservation.</td></tr>
            <?php else: foreach ($reservations as $r): ?>
              <tr>
                <td><?php echo (int)$r['id']; ?></td>
                <td><?php echo htmlspecialchars($r['salle_nom'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE); ?></td>
                <td><?php echo htmlspecialchars($r['date_reservation'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE); ?></td>
                <td><?php echo htmlspecialchars(isset($r['heure_debut']) ? substr($r['heure_debut'],0,5) : '—', ENT_QUOTES | ENT_SUBSTITUTE); ?></td>
                <td><?php echo htmlspecialchars(isset($r['heure_fin']) ? substr($r['heure_fin'],0,5) : '—', ENT_QUOTES | ENT_SUBSTITUTE); ?></td>
                <td style="max-width:220px;word-wrap:break-word;"><?php echo nl2br(htmlspecialchars($r['motif'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE)); ?></td>
                <td><?php echo htmlspecialchars($r['statut'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE); ?></td>
                <td>
                  <a href="reserver.php?id=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil-fill"></i></a>

                  <form method="post" action="mes-reservation.php" style="display:inline-block" onsubmit="return confirm('Supprimer définitivement cette réservation ? Cette action est irréversible.');">
                    <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3-fill"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary"><small>© Reservio</small><small>Version 1.0</small></div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
