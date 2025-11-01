<?php
// pages/employes.php
require_once '../config.php';
require_once '../db.php';

// Table names (personnaliser si nécessaire)
$employeeTable = 'utilisateurs'; // ou 'employees'
$salleTable    = 'salles';

// Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier authentification (rediriger si non connecté)
if (empty($_SESSION['user']['id'])) {
    header('Location: ../index.php');
    exit;
}

// Récupérer le rôle de l'utilisateur connecté
$role = strtolower(trim($_SESSION['user']['role'] ?? ''));

// ---------------------------
// Suppression d'un employé (via GET id=... ; idéalement via POST + CSRF)
// ---------------------------
$error = '';

if (isset($_GET['id'])) {
    $Id = (int) $_GET['id'];

    if ($Id <= 0) {
        $error = "Identifiant invalide.";
    } elseif ($role !== 'admin') {
        // Empêcher la suppression si non-admin
        $error = "Accès refusé : vous n'êtes pas autorisé à supprimer un employé.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM {$employeeTable} WHERE id = :id");
            $executed = $stmt->execute([':id' => $Id]);

            if ($executed && $stmt->rowCount() > 0) {
                header('Location: employes.php?msg=deleted');
                exit;
            } else {
                $error = "Aucun employé supprimé (identifiant introuvable).";
            }
        } catch (Exception $e) {
            $error = "Erreur lors de la suppression : " . $e->getMessage();
        }
    }
}

// ---------------------------
// Récupération : employés (limite 5)
// ---------------------------
try {
    $sql = "SELECT id, nom, prenom, email, role
            FROM {$employeeTable}
            WHERE role = 'employe'
            ORDER BY id DESC
            LIMIT 5";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!is_array($employes)) {
        $employes = [];
    }
} catch (Exception $e) {
    $employes = [];
    $error = $error ? $error . ' ' : '';
    $error .= "Impossible de récupérer les employés : " . $e->getMessage();
}

// ---------------------------
// Récupération : salles (limite 5)
// ---------------------------
try {
    $sql = "SELECT id, nom, capacite, equipements, statut
            FROM {$salleTable}
            ORDER BY id DESC
            LIMIT 5";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $salles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!is_array($salles)) {
        $salles = [];
    }
} catch (Exception $e) {
    $salles = [];
    $error = $error ? $error . ' ' : '';
    $error .= "Impossible de récupérer les salles : " . $e->getMessage();
}

// ---------------------------
// Récupération : réservations (sans limite ici)
// ---------------------------
$reservations = [];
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
      LEFT JOIN {$employeeTable} u ON r.utilisateur_id = u.id
      LEFT JOIN {$salleTable} s ON r.salle_id = s.id
      ORDER BY r.date_reservation DESC, r.heure_debut DESC, r.id DESC
    ";
    $stmt = $pdo->query($sql);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!is_array($reservations)) {
        $reservations = [];
    }
} catch (Exception $e) {
    $reservations = [];
    $error = $error ? $error . ' ' : '';
    $error .= "Impossible de récupérer les réservations : " . $e->getMessage();
}
?>
<?php include '../includes/header.php'; ?>
<div class="app-shell">
  <?php include '../includes/sidebar.php'; ?>

  <div class="overlay" id="overlay" tabindex="-1"></div>

  <main class="main-area">
    <div class="top-bar">
      <i class="bi bi-list burger-btn" id="burgerBtn" role="button" aria-label="Toggle menu"></i>

      <div class="search-box">
        <h2>Dashboard</h2>
      </div>
    </div>

    <div class="content-panel shadow-sm p-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0 fw-semibold text-black">Liste des employés (5 max)</h5>
      </div>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-striped table-hover">
          <thead>
            <tr>
              <th>N°</th>
              <th>Nom</th>
              <th>Prénom</th>
              <th>Email</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($employes)): ?>
              <tr><td colspan="4" class="text-center">Aucun employé trouvé.</td></tr>
            <?php else: ?>
              <?php foreach ($employes as $emp): ?>
                <tr>
                  <td><?php echo (int)$emp['id']; ?></td>
                  <td><?php echo htmlspecialchars($emp['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars($emp['prenom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars($emp['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="d-flex justify-content-between align-items-center mb-3">
        <span></span>
        <a href="employes.php" class="btn btn-secondary"><i class="bi bi-arrow-right-square-fill"></i></a>
      </div>
    </div>

    <!-- Liste de salles (limit 5) -->
    <div class="content-panel shadow-sm p-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0 fw-semibold text-black">Liste des salles (5 max)</h5>
      </div>

      <div class="table-responsive">
        <table class="table table-striped table-hover">
          <thead>
            <tr>
              <th>N°</th>
              <th>Nom</th>
              <th>Capacité</th>
              <th>Équipements</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($salles)): ?>
              <tr><td colspan="5" class="text-center">Aucune salle trouvée.</td></tr>
            <?php else: ?>
              <?php foreach ($salles as $salle): ?>
                <tr>
                  <td><?php echo (int)$salle['id']; ?></td>
                  <td><?php echo htmlspecialchars($salle['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars($salle['capacite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars($salle['equipements'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars($salle['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="d-flex justify-content-between align-items-center mb-3">
        <span></span>
        <a href="salles.php" class="btn btn-secondary"><i class="bi bi-arrow-right-square-fill"></i></a>
      </div>
    </div>

    <!-- Liste des réservations -->
    <div class="content-panel shadow-sm p-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0 fw-semibold text-black">Liste des réservations</h5>
        <small class="text-muted"><?php echo count($reservations); ?> résultats</small>
      </div>

      <?php if (!empty($error)): ?>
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
                  <td><?php echo htmlspecialchars($r['date_reservation'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars(substr($r['heure_debut'] ?? '', 0, 5), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars(substr($r['heure_fin'] ?? '', 0, 5), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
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

      <div class="d-flex justify-content-between align-items-center mb-3">
        <span></span>
        <a href="reservations.php" class="btn btn-secondary"><i class="bi bi-arrow-right-square-fill"></i></a>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary">
      <small>© Reservio</small>
      <small>Version 1.0</small>
    </div>
  </main>
</div>
<?php include '../includes/footer.php'; ?>
