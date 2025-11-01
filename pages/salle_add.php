<?php
// pages/salle_add.php
// Ajouter une salle (accessible uniquement aux administrateurs)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

// Démarrer la session si nécessaire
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

$errors = [];
$nom = '';
$capacite = '';
$equipements = '';
$statut = 'disponible'; // valeur par défaut

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération + assainissement
    $nom = trim($_POST['nom'] ?? '');
    $capacite = trim($_POST['capacite'] ?? '');
    $equipements = trim($_POST['equipements'] ?? '');
    $statut = trim($_POST['statut'] ?? 'disponible');

    // Validations
    if ($nom === '') {
        $errors[] = 'Le nom de la salle est requis.';
    } elseif (strlen($nom) > 100) {
        $errors[] = 'Le nom ne doit pas dépasser 100 caractères.';
    }

    if ($capacite === '') {
        $errors[] = 'La capacité est requise.';
    } elseif (!is_numeric($capacite) || (int)$capacite < 0) {
        $errors[] = 'La capacité doit être un nombre entier positif.';
    } else {
        $capacite = (int)$capacite;
    }

    // Valider le statut (sécuriser la valeur envoyée)
    $validStatuts = ['disponible', 'indisponible'];
    if (!in_array($statut, $validStatuts, true)) {
        $statut = 'disponible';
    }

    // Si pas d'erreurs -> insertion
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO salles (nom, capacite, equipements, statut) VALUES (:nom, :capacite, :equipements, :statut)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nom' => $nom,
                ':capacite' => $capacite,
                ':equipements' => $equipements !== '' ? $equipements : null,
                ':statut' => $statut
            ]);

            // Redirection vers la liste
            header('Location: salles.php?msg=created');
            exit;
        } catch (PDOException $e) {
            // En dev afficher le message ; en prod logger et afficher message générique
            $errors[] = 'Erreur serveur : ' . $e->getMessage();
        }
    }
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
        <h2 class="m-0">Nouvelle salle</h2>
      </div>
    </div>

    <div class="content-panel shadow-sm p-3">
      <div class="mb-3">
        <a href="salles.php" class="btn btn-secondary">Retour à la liste</a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
              <li><?php echo htmlspecialchars($err, ENT_QUOTES | ENT_SUBSTITUTE); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" class="row g-3" novalidate>
        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Nom<span class="text-danger"> *</span></label>
          <input name="nom" type="text" class="form-control" maxlength="100" required value="<?php echo htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE); ?>">
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold text-black">Capacité<span class="text-danger"> *</span></label>
          <input name="capacite" type="number" min="0" class="form-control" required value="<?php echo htmlspecialchars($capacite, ENT_QUOTES | ENT_SUBSTITUTE); ?>">
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold text-black">Statut</label>
          <select name="statut" class="form-select">
            <option value="disponible" <?php echo ($statut === 'disponible') ? 'selected' : ''; ?>>Disponible</option>
            <option value="indisponible" <?php echo ($statut === 'indisponible') ? 'selected' : ''; ?>>Indisponible</option>
          </select>
        </div>

        <div class="col-12">
          <label class="form-label fw-semibold text-black">Équipements (sépare par virgule ou nouvelle ligne)</label>
          <textarea name="equipements" rows="3" class="form-control"><?php echo htmlspecialchars($equipements, ENT_QUOTES | ENT_SUBSTITUTE); ?></textarea>
        </div>

        <div class="col-12">
          <button class="btn btn-secondary" type="submit">Enregistrer</button>
          <a href="salles.php" class="btn btn-link">Annuler</a>
        </div>
      </form>
    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary mt-3"><small>© Reservio</small><small>Version 1.0</small></div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
