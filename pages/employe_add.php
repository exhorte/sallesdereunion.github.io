<?php
// pages/employe_add.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Contrôle d'accès : seul admin peut ajouter
if (empty($_SESSION['user']['id']) || (strtolower($_SESSION['user']['role'] ?? '') !== 'admin')) {
    if (empty($_SESSION['user']['id'])) {
        header('Location: ../index.php');
    } else {
        header('Location: ../pages-employees/employees-dashboard.php');
    }
    exit;
}

$errors = [];
$nom = $prenom = $email = $role = '';
$role = 'employe';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'employe';

    if ($nom === '') $errors[] = 'Le nom est requis.';
    if ($prenom === '') $errors[] = 'Le prénom est requis.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';
    if ($password === '' || strlen($password) < 6) $errors[] = 'Mot de passe requis (min 6 caractères).';
    if (!in_array($role, ['employe','admin'], true)) $role = 'employe';

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $exists = (int)$stmt->fetchColumn();

            if ($exists > 0) {
                $errors[] = 'Un compte avec cet email existe déjà.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                // NOTE: on n'insère PAS created_at ici (évite l'erreur si la colonne n'existe pas).
                $insert = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES (:nom, :prenom, :email, :pass, :role)");
                $insert->execute([
                    ':nom' => $nom,
                    ':prenom' => $prenom,
                    ':email' => $email,
                    ':pass' => $hash,
                    ':role' => $role
                ]);

                header('Location: employes.php?msg=created');
                exit;
            }
        } catch (PDOException $e) {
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
      <div class="search-box"><h2 class="m-0">Nouvel Employé</h2></div>
    </div>

    <div class="content-panel shadow-sm p-3">
      <div class="mb-3"><a href="employes.php" class="btn btn-secondary">Retour à la liste</a></div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err) echo '<li>'.htmlspecialchars($err).'</li>'; ?></ul></div>
      <?php endif; ?>

      <!--
        Pour réduire l'autofill du navigateur :
         - autocomplete="off" sur le form (les navigateurs peuvent l'ignorer),
         - utiliser autocomplete spécifique sur les champs (username/new-password),
         - ajouter un champ "leurre" caché (name différent) pour tromper l'autofill.
      -->
      <form method="post" class="row g-3" autocomplete="off" novalidate>
        <!-- champ leurre (invisible) -->
        <input type="text" name="prevent_autofill_username" id="prevent_autofill_username" style="display:none" autocomplete="username">

        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Nom</label>
          <input name="nom" class="form-control" value="<?php echo htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE); ?>" required autocomplete="off">
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Prénom</label>
          <input name="prenom" class="form-control" value="<?php echo htmlspecialchars($prenom, ENT_QUOTES | ENT_SUBSTITUTE); ?>" required autocomplete="off">
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Email</label>
          <!-- autocomplete="new-email" ou "off" pour éviter autofill -->
          <input name="email" type="email" class="form-control" value="<?php echo htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE); ?>" required autocomplete="new-email">
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Rôle</label>
          <select name="role" class="form-select" autocomplete="off">
            <option value="employe" <?php echo ($role === 'employe' ? 'selected' : ''); ?>>Employé</option>
            <option value="admin" <?php echo ($role === 'admin' ? 'selected' : ''); ?>>Admin</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Mot de passe</label>
          <!-- important : autocomplete new-password pour empêcher remplissage par le navigateur -->
          <input name="password" type="password" class="form-control" required autocomplete="new-password">
        </div>

        <div class="col-12">
          <button class="btn btn-secondary" type="submit">Enregistrer</button>
          <a href="employes.php" class="btn btn-link">Annuler</a>
        </div>
      </form>
    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary mt-3"><small>© Reservio</small><small>Version 1.0</small></div>
  </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
