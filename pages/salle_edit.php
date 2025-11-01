<?php
// pages/salle_edit.php
// Edition d'une salle (accessible uniquement aux administrateurs)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

// Démarrer session si nécessaire
if (session_status() === PHP_SESSION_NONE) session_start();

// Contrôle d'accès : uniquement admin
if (empty($_SESSION['user']['id'])) {
    header('Location: ../index.php');
    exit;
}
if (strtolower($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ../pages-employees/employees-dashboard.php');
    exit;
}

// Vérifier param id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: salles.php');
    exit;
}
$id = (int)$_GET['id'];

$errors = [];
$success = '';

// 1) Récupérer les colonnes de la table 'salles' (si possible)
$columns = [];
try {
    $stmtCols = $pdo->prepare("
        SELECT COLUMN_NAME
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'salles'
    ");
    $stmtCols->execute();
    $cols = $stmtCols->fetchAll(PDO::FETCH_COLUMN);
    if (is_array($cols)) {
        $columns = array_map('strtolower', $cols);
    }
} catch (Exception $e) {
    // permission ou autre : on continuera avec fallback
    $columns = [];
}

// 2) Liste des champs qu'on souhaite gérer (ajout de equipements et statut)
$wanted = ['nom', 'description', 'capacite', 'emplacement', 'equipements', 'statut'];

// Filtrer selon les colonnes réellement présentes (si on sait les lire)
$editable = [];
if (!empty($columns)) {
    foreach ($wanted as $w) {
        if (in_array($w, $columns, true)) $editable[] = $w;
    }
} else {
    // fallback : on utilisera la liste voulue — la requête échouera pour les colonnes manquantes
    $editable = $wanted;
}

// 3) Charger la salle existante
try {
    $stmt = $pdo->prepare("SELECT * FROM salles WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $salle = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$salle) {
        $errors[] = "Salle introuvable.";
        $salle = null;
    }
} catch (Exception $e) {
    $errors[] = "Erreur lors du chargement : " . $e->getMessage();
    $salle = null;
}

// Valeurs valides pour le statut (au cas où la colonne existe)
$validStatuts = ['disponible', 'indisponible'];

// 4) Traitement POST (mise à jour)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $salle) {
    // Récupérer et nettoyer les champs soumis (seulement ceux éditables)
    $updateData = [];
    foreach ($editable as $col) {
        if (isset($_POST[$col])) {
            $val = is_string($_POST[$col]) ? trim($_POST[$col]) : $_POST[$col];
            $updateData[$col] = $val;
        } else {
            // si non envoyé, marque comme absent pour ne pas écraser
            // on n'ajoute pas la clé dans $updateData
        }
    }

    // Validations
    if (in_array('nom', $editable, true)) {
        if (empty($updateData['nom']) && empty($salle['nom'])) {
            $errors[] = "Le nom de la salle est requis.";
        }
    }

    if (in_array('capacite', $editable, true) && array_key_exists('capacite', $updateData)) {
        $cap = $updateData['capacite'];
        if ($cap !== '' && !is_numeric($cap)) {
            $errors[] = "La capacité doit être un nombre.";
        } else {
            $updateData['capacite'] = $cap === '' ? null : (int)$cap;
        }
    }

    // Validation statut (si présent)
    if (in_array('statut', $editable, true) && array_key_exists('statut', $updateData)) {
        $st = strtolower($updateData['statut'] ?? '');
        if (!in_array($st, $validStatuts, true)) {
            $errors[] = "Statut invalide.";
        } else {
            $updateData['statut'] = $st;
        }
    }

    // Equipements : accepte texte (JSON ou CSV si tu veux) — on le stocke tel quel
    if (in_array('equipements', $editable, true) && array_key_exists('equipements', $updateData)) {
        // rien de spécial, mais on peut normaliser espaces
        $updateData['equipements'] = trim($updateData['equipements']);
    }

    // Si pas d'erreur -> construire UPDATE dynamiquement
    if (empty($errors)) {
        $sets = [];
        $params = [':id' => $id];

        foreach ($editable as $col) {
            if (!array_key_exists($col, $updateData)) continue; // pas envoyé => ne pas écraser
            $sets[] = "`$col` = :$col";
            $params[":$col"] = $updateData[$col];
        }

        if (!empty($sets)) {
            $sql = "UPDATE salles SET " . implode(', ', $sets) . " WHERE id = :id";
            try {
                $upd = $pdo->prepare($sql);
                $upd->execute($params);
                $success = "Salle mise à jour avec succès.";
                // recharger les valeurs
                $stmt = $pdo->prepare("SELECT * FROM salles WHERE id = :id LIMIT 1");
                $stmt->execute([':id' => $id]);
                $salle = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                $errors[] = "Erreur serveur lors de la mise à jour : " . $e->getMessage();
            }
        } else {
            $errors[] = "Aucun champ envoyé pour mise à jour.";
        }
    }
}

// Inclusion header / sidebar
include __DIR__ . '/../includes/header.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <div class="overlay" id="overlay" tabindex="-1"></div>

  <main class="main-area">
    <div class="top-bar">
      <i class="bi bi-list burger-btn" id="burgerBtn" role="button" aria-label="Toggle menu"></i>
      <div class="search-box"><h2 class="m-0">Modifier la salle</h2></div>
    </div>

    <div class="content-panel shadow-sm p-3">
      <div class="mb-3">
        <a href="salles.php" class="btn btn-secondary">Retour à la liste</a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err) echo '<li>'.htmlspecialchars($err, ENT_QUOTES | ENT_SUBSTITUTE).'</li>'; ?></ul></div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES | ENT_SUBSTITUTE); ?></div>
      <?php endif; ?>

      <?php if ($salle): ?>
        <form method="post" class="row g-3" novalidate>
          <?php if (in_array('nom', $editable, true)): ?>
            <div class="col-md-6">
              <label class="form-label fw-semibold text-black">Nom</label>
              <input name="nom" class="form-control" value="<?php echo htmlspecialchars($salle['nom'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE); ?>" required>
            </div>
          <?php endif; ?>

          <?php if (in_array('capacite', $editable, true)): ?>
            <div class="col-md-3">
              <label class="form-label fw-semibold text-black">Capacité</label>
              <input name="capacite" type="number" min="0" class="form-control" value="<?php echo htmlspecialchars($salle['capacite'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE); ?>">
            </div>
          <?php endif; ?>

          <?php if (in_array('emplacement', $editable, true)): ?>
            <div class="col-md-3">
              <label class="form-label fw-semibold text-black">Emplacement</label>
              <input name="emplacement" class="form-control" value="<?php echo htmlspecialchars($salle['emplacement'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE); ?>">
            </div>
          <?php endif; ?>

          <?php if (in_array('description', $editable, true)): ?>
            <div class="col-12">
              <label class="form-label fw-semibold text-black">Description</label>
              <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($salle['description'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE); ?></textarea>
            </div>
          <?php endif; ?>

          <!-- Equipements (texte) -->
          <?php if (in_array('equipements', $editable, true)): ?>
            <div class="col-12">
              <label class="form-label fw-semibold text-black">Équipements (sépare par virgule ou nouvelle ligne)</label>
              <textarea name="equipements" rows="3" class="form-control"><?php echo htmlspecialchars($salle['equipements'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE); ?></textarea>
            </div>
          <?php endif; ?>

          <!-- Statut (enum) -->
          <?php if (in_array('statut', $editable, true)): 
                $currentStatut = $salle['statut'] ?? 'disponible';
          ?>
            <div class="col-md-4">
              <label class="form-label fw-semibold text-black">Statut</label>
              <select name="statut" class="form-select">
                <option value="disponible" <?php echo ($currentStatut === 'disponible') ? 'selected' : ''; ?>>Disponible</option>
                <option value="indisponible" <?php echo ($currentStatut === 'indisponible') ? 'selected' : ''; ?>>Indisponible</option>
              </select>
            </div>
          <?php endif; ?>

          <div class="col-12">
            <button class="btn btn-secondary" type="submit">Enregistrer</button>
            <a href="salles.php" class="btn btn-link">Annuler</a>
          </div>
        </form>
      <?php else: ?>
        <div class="alert alert-warning">Impossible d'afficher la salle.</div>
      <?php endif; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary mt-3"><small>© Reservio</small><small>Version 1.0</small></div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
