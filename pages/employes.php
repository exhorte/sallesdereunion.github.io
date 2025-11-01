<?php
// pages/employes.php
require_once '../config.php';
require_once '../db.php';

// Suppression (si ?id=xxx est fourni)
if (isset($_GET['id'])) {
    $Id = (int) $_GET['id'];

    if ($Id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = :id");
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
    } else {
        $error = "Identifiant invalide.";
    }
}

// Récupération des employés
try {
    $stmt = $pdo->prepare("SELECT id, nom, prenom, email, role FROM utilisateurs WHERE role = 'employe' ORDER BY id DESC");
    $stmt->execute();
    $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $employes = [];
    $error = "Impossible de récupérer les employés : " . $e->getMessage();
}
?>
<?php include '../includes/header.php'; ?>
<div class="app-shell">
  <?php include '../includes/sidebar.php'; ?>

  <div class="overlay" id="overlay" tabindex="-1"></div>

  <main class="main-area">
    <div class="top-bar">
      <i class="bi bi-list burger-btn" id="burgerBtn" statut="button" aria-label="Toggle menu"></i>

      <div class="search-box d-flex align-items-center" style="gap:0.75rem;">
        <h2 class="m-0">Gestion des employés</h2>

        <!-- Barre de recherche -->
        <div style="margin-left:1rem;">
          <input id="employeeSearch" type="search" class="form-control" placeholder="Rechercher par nom..." aria-label="Rechercher un employé par nom">
        </div>
      </div>
    </div>

    <div class="content-panel shadow-sm p-3" style="height: auto !important; min-height: 120px; overflow: visible;">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0 fw-semibold text-black">Liste des employés</h5>
        <a href="employe_add.php" class="btn btn-secondary">Ajouter un employé</a>
      </div>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
      <?php endif; ?>

      <div class="table-responsive">
        <table id="employeesTable" class="table table-striped table-hover">
          <thead>
            <tr>
              <th>N°</th>
              <th>Nom</th>
              <th>Prénom</th>
              <th>Email</th>
              <th>Editer</th>
              <th>Supprimer</th>
            </tr>
          </thead>
          <tbody id="employeesTbody">
            <?php if (empty($employes)): ?>
              <tr id="no-results" class="text-center">
                <td colspan="6">Aucun employé trouvé.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($employes as $emp): ?>
                <tr class="employee-row">
                  <td class="emp-id"><?php echo (int)$emp['id']; ?></td>
                  <td class="emp-nom"><?php echo htmlspecialchars($emp['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td class="emp-prenom"><?php echo htmlspecialchars($emp['prenom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td class="emp-email"><?php echo htmlspecialchars($emp['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td>
                    <a href="employe_edit.php?id=<?php echo (int)$emp['id']; ?>" class="btn btn-sm btn-outline-secondary" aria-label="Modifier">
                      <i class="bi bi-pencil"></i>
                    </a>
                  </td>
                  <td>
                    <!-- suppression via GET (minimale) ; idéalement faire un POST avec confirmation CSRF -->
                    <a href="employes.php?id=<?php echo (int)$emp['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Confirmer la suppression ?');" aria-label="Supprimer">
                      <i class="bi bi-trash"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <!-- ligne de "no results" masquée initialement -->
              <tr id="no-results" class="text-center" style="display:none;">
                <td colspan="6">Aucun employé trouvé.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center text-secondary"><small>© Reservio</small><small>Version 1.0</small></div>
  </main>
</div>

<!-- Script de recherche côté client : filtre instantané insensible à la casse et aux accents -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  const input = document.getElementById('employeeSearch');
  const tbody = document.getElementById('employeesTbody');
  const noResultsRows = Array.from(tbody.querySelectorAll('#no-results'));
  // prendre toutes les lignes d'employés
  const rows = Array.from(tbody.querySelectorAll('tr.employee-row'));

  // normalisation : minuscules + suppression des accents
  function normalizeText(str) {
    if (!str) return '';
    return str.toString().toLowerCase()
      .normalize('NFD')                // décomposer les caractères accentués
      .replace(/[\u0300-\u036f]/g, '') // enlever les marques diacritiques
      .trim();
  }

  // debounce pour éviter trop d'appels si l'utilisateur tape vite
  function debounce(fn, delay) {
    let t;
    return function (...args) {
      clearTimeout(t);
      t = setTimeout(() => fn.apply(this, args), delay);
    };
  }

  function filterTable() {
    const q = normalizeText(input.value);

    if (q === '') {
      // afficher toutes les lignes quand la recherche est vide
      rows.forEach(r => r.style.display = '');
      noResultsRows.forEach(nr => nr.style.display = 'none');
      return;
    }

    let visibleCount = 0;

    rows.forEach(row => {
      // cible principalement colonnes nom et prénom (cellules 1 et 2)
      const nomCell = row.querySelector('.emp-nom');
      const prenomCell = row.querySelector('.emp-prenom');

      const nom = normalizeText(nomCell ? nomCell.textContent : '');
      const prenom = normalizeText(prenomCell ? prenomCell.textContent : '');

      // recherche sur nom OU prénom OU combinaison prénom+nom
      const combined = (prenom + ' ' + nom).trim();

      if (nom.includes(q) || prenom.includes(q) || combined.includes(q)) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    // si aucun résultat, afficher la ligne "Aucun employé trouvé."
    if (visibleCount === 0) {
      noResultsRows.forEach(nr => nr.style.display = '');
    } else {
      noResultsRows.forEach(nr => nr.style.display = 'none');
    }
  }

  input.addEventListener('input', debounce(filterTable, 150));
});
</script>

<?php include '../includes/footer.php'; ?>
