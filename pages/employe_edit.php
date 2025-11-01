<?php
// pages/employe_edit.php
require_once '../config.php';
require_once '../db.php';

if (!isset($_GET['id'])) {
    header('Location: employes.php');
    exit;
}

$id = (int)$_GET['id'];
$errors = [];

try {
    $stmt = $pdo->prepare("SELECT id, nom, prenom, email, role FROM utilisateurs WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        header('Location: employes.php');
        exit;
    }
} catch (Exception $e) {
    $errors[] = "Erreur : " . $e->getMessage();
    $user = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'employe';
    $password = $_POST['password'] ?? '';

    if ($nom === '') $errors[] = 'Le nom est requis.';
    if ($prenom === '') $errors[] = 'Le prénom est requis.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';

    if (empty($errors)) {
        try {
            // vérifier si email utilisé par un autre id
            $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email AND id != :id LIMIT 1");
            $check->execute([':email' => $email, ':id' => $id]);
            if ($check->fetch()) {
                $errors[] = 'Cet email est déjà utilisé par un autre compte.';
            } else {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = $pdo->prepare("UPDATE utilisateurs SET nom=:nom, prenom=:prenom, email=:email, mot_de_passe=:pass, role=:role WHERE id=:id");
                    $upd->execute([':nom'=>$nom, ':prenom'=>$prenom, ':email'=>$email, ':pass'=>$hash, ':role'=>$role, ':id'=>$id]);
                } else {
                    $upd = $pdo->prepare("UPDATE utilisateurs SET nom=:nom, prenom=:prenom, email=:email, role=:role WHERE id=:id");
                    $upd->execute([':nom'=>$nom, ':prenom'=>$prenom, ':email'=>$email, ':role'=>$role, ':id'=>$id]);
                }
                header('Location: employes.php?msg=updated');
                exit;
            }
        } catch (Exception $e) {
            $errors[] = "Erreur serveur : " . $e->getMessage();
        }
    }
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
        <h2>Modifier Employé</h2>
      </div>
    </div>

    <div class="content-panel shadow-sm p-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="employes.php" class="btn btn-secondary">Retour à la liste</a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><ul><?php foreach ($errors as $err) echo "<li>".htmlspecialchars($err)."</li>"; ?></ul></div>
      <?php endif; ?>

      <?php if ($user): ?>
      <form method="post" class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Nom</label>
          <input name="nom" class="form-control" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Prénom</label>
          <input name="prenom" class="form-control" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Email</label>
          <input name="email" type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Role</label>
          <select name="role" class="form-select">
            <option value="employe" <?php echo ($user['role'] === 'employe' ? 'selected' : ''); ?>>Employé</option>
            <option value="admin" <?php echo ($user['role'] === 'admin' ? 'selected' : ''); ?>>Admin</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold text-black">Mot de passe (laisser vide pour ne pas changer)</label>
          <input name="password" type="password" class="form-control">
        </div>

        <div class="col-12">
          <button class="btn btn-success" type="submit">Enregistrer</button>
          <a href="employes.php" class="btn btn-link">Annuler</a>
        </div>
      </form>
      <?php endif; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary"><small>© Reservio</small><small>Version 1.0</small></div>
  </main>
</div>
<?php include '../includes/footer.php'; ?>
