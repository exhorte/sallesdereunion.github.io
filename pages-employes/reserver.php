<?php
// pages-employees/reserver.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user']['id'])) {
    header('Location: ../index.php');
    exit;
}
$userId = (int) $_SESSION['user']['id'];

$errors = [];
$success = '';
// valeurs par défaut
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$date = '';
$heure_debut = '';
$heure_fin = '';
$salle_id = '';
$motif = '';
$statut = 'confirmée';

// Charger la liste des salles pour le select
try {
    $stmtS = $pdo->query("SELECT id, nom FROM salles ORDER BY nom ASC");
    $salles = $stmtS->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $salles = [];
    $errors[] = "Impossible de récupérer la liste des salles.";
}

// Si édition : charger la réservation (et vérifier appartenance)
if ($id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = :id AND utilisateur_id = :uid LIMIT 1");
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$res) {
            header('Location: mes-reservation.php');
            exit;
        }
        $date = $res['date_reservation'];
        $heure_debut = $res['heure_debut'];
        $heure_fin = $res['heure_fin'];
        $salle_id = $res['salle_id'];
        $motif = $res['motif'];
        $statut = $res['statut'];
    } catch (Exception $e) {
        $errors[] = "Erreur lors du chargement : " . $e->getMessage();
    }
}

// Traitement POST (create / update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = trim($_POST['date'] ?? '');
    $heure_debut = trim($_POST['heure_debut'] ?? '');
    $heure_fin = trim($_POST['heure_fin'] ?? '');
    $salle_id = (int) ($_POST['salle_id'] ?? 0);
    $motif = trim($_POST['motif'] ?? '');
    $statut = in_array($_POST['statut'] ?? '', ['confirmée','annulée']) ? $_POST['statut'] : 'confirmée';
    $id_post = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    // validations simples
    if ($date === '') $errors[] = "La date est requise.";
    if ($heure_debut === '') $errors[] = "L'heure de début est requise.";
    if ($heure_fin === '') $errors[] = "L'heure de fin est requise.";
    if ($salle_id <= 0) $errors[] = "Veuillez choisir une salle.";

    // vérifier que heure_debut < heure_fin
    if ($heure_debut !== '' && $heure_fin !== '' && $heure_debut >= $heure_fin) {
        $errors[] = "L'heure de début doit être antérieure à l'heure de fin.";
    }

    if (empty($errors)) {
        try {
            if ($id_post > 0) {
                // mise à jour (vérifier appartenance)
                $check = $pdo->prepare("SELECT id FROM reservations WHERE id = :id AND utilisateur_id = :uid LIMIT 1");
                $check->execute([':id' => $id_post, ':uid' => $userId]);
                if (!$check->fetch()) {
                    $errors[] = "Accès refusé à cette réservation.";
                } else {
                    $upd = $pdo->prepare("UPDATE reservations SET salle_id=:salle, date_reservation=:date, heure_debut=:hd, heure_fin=:hf, motif=:motif, statut=:statut WHERE id=:id");
                    $upd->execute([
                        ':salle' => $salle_id,
                        ':date' => $date,
                        ':hd' => $heure_debut,
                        ':hf' => $heure_fin,
                        ':motif' => $motif,
                        ':statut' => $statut,
                        ':id' => $id_post
                    ]);
                    header('Location: mes-reservation.php?msg=updated');
                    exit;
                }
            } else {
                // insertion
                $ins = $pdo->prepare("INSERT INTO reservations (utilisateur_id, salle_id, date_reservation, heure_debut, heure_fin, motif, statut) VALUES (:uid, :salle, :date, :hd, :hf, :motif, :statut)");
                $ins->execute([
                    ':uid' => $userId,
                    ':salle' => $salle_id,
                    ':date' => $date,
                    ':hd' => $heure_debut,
                    ':hf' => $heure_fin,
                    ':motif' => $motif,
                    ':statut' => $statut
                ]);
                header('Location: mes-reservation.php?msg=created');
                exit;
            }
        } catch (Exception $e) {
            $errors[] = "Erreur serveur : " . $e->getMessage();
        }
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar-employes.php'; ?>

  <div class="overlay" id="overlay" tabindex="-1"></div>

  <main class="main-area">
    <div class="top-bar">
      <i class="bi bi-list burger-btn" id="burgerBtn" role="button" aria-label="Toggle menu"></i>
      <div class="search-box">
        <h2>Reserver une salle</h2>
      </div>
    </div>

    <div class="content-panel shadow-sm p-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0"><?php echo $id ? 'Modifier la réservation' : 'Nouvelle réservation'; ?></h5>
        <a href="mes-reservation.php" class="btn btn-secondary">Retour à mes réservations</a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><ul><?php foreach ($errors as $err) echo "<li>".htmlspecialchars($err)."</li>"; ?></ul></div>
      <?php endif; ?>

      <form method="post" class="row g-3">
        <input type="hidden" name="id" value="<?php echo (int)($id ?: 0); ?>">
        <div class="col-md-4">
          <label class="form-label fw-bold text-black">Salle</label>
          <select name="salle_id" class="form-select" required>
        <option value="">-- Choisir une salle --</option>
        <?php foreach ($salles as $s): ?>
          <option value="<?php echo (int)$s['id']; ?>" <?php echo ($salle_id == $s['id'] ? 'selected' : ''); ?>><?php echo htmlspecialchars($s['nom']); ?></option>
        <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-bold text-black">Date</label>
          <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date); ?>" required>
        </div>

        <div class="col-md-2">
          <label class="form-label fw-bold text-black">Heure début</label>
          <input type="time" name="heure_debut" class="form-control" value="<?php echo htmlspecialchars($heure_debut); ?>" required>
        </div>

        <div class="col-md-2">
          <label class="form-label fw-bold text-black">Heure fin</label>
          <input type="time" name="heure_fin" class="form-control" value="<?php echo htmlspecialchars($heure_fin); ?>" required>
        </div>

        <div class="col-12">
          <label class="form-label fw-bold text-black">Motif</label>
          <textarea name="motif" class="form-control" rows="3"><?php echo htmlspecialchars($motif); ?></textarea>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-bold text-black">Statut</label>
          <select name="statut" class="form-select">
        <option value="confirmée" <?php echo ($statut === 'confirmée' ? 'selected' : ''); ?>>Confirmée</option>
        <option value="annulée" <?php echo ($statut === 'annulée' ? 'selected' : ''); ?>>Annulée</option>
          </select>
        </div>

        <div class="col-12">
          <button class="btn btn-secondary" type="submit">Enregistrer</button>
          <a href="mes-reservation.php" class="btn btn-link">Annuler</a>
        </div>
      </form>
    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary"><small>© Reservio</small><small>Version 1.0</small></div>
  </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
