<?php 
// pages/salles.php
require_once '../config.php';
require_once '../db.php';

// Suppression (si ?id=xxx est fourni)
if (isset($_GET['id'])) {
    $Id = (int) $_GET['id'];

    if ($Id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM salles WHERE id = :id");
            $executed = $stmt->execute([':id' => $Id]);

            if ($executed && $stmt->rowCount() > 0) {
                header('Location: salles.php?msg=deleted');
                exit;
            } else {
                $error = "Aucune salle supprimée (identifiant introuvable).";
            }
        } catch (Exception $e) {
            $error = "Erreur lors de la suppression : " . $e->getMessage();
        }
    } else {
        $error = "Identifiant invalide.";
    }
}

// Récupération de toutes les salles
try {
    $stmt = $pdo->prepare("SELECT id, nom, capacite, equipements, statut FROM salles ORDER BY id DESC");
    $stmt->execute();
    $salles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $salles = [];
    $error = "Impossible de récupérer les salles : " . $e->getMessage();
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
        <h2 class="m-0">Gestion des Salles</h2>

        <!-- Barre de recherche (recherche instantanée par nom de salle) -->
        <div style="margin-left:1rem;">
          <input id="salleSearch" type="search" class="form-control" placeholder="Rechercher une salle par nom..." aria-label="Rechercher une salle par nom">
        </div>
      </div>
    </div>

    <div class="content-panel shadow-sm p-3" style="height: auto !important; min-height: 120px; overflow: visible;">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0 fw-semibold text-black">Liste des Salles</h5>
        <a href="salle_add.php" class="btn btn-secondary">Ajouter une salle</a>
      </div>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
      <?php endif; ?>

      <div class="table-responsive">
        <table id="sallesTable" class="table table-striped table-hover">
          <thead>
            <tr>
              <th>N°</th>
              <th>Nom</th>
              <th>Capacité</th>
              <th>Équipements</th>
              <th>Statut</th>
              <th>Editer</th>
              <th>Supprimer</th>
            </tr>
          </thead>
          <tbody id="sallesTbody">
            <?php if (empty($salles)): ?>
              <tr id="no-results" class="text-center">
                <td colspan="7">Aucune salle trouvée.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($salles as $salle): ?>
                <tr class="salle-row">
                  <td class="salle-id"><?php echo (int)$salle['id']; ?></td>
                  <td class="salle-nom"><?php echo htmlspecialchars($salle['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td class="salle-capacite"><?php echo htmlspecialchars($salle['capacite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td class="salle-equipements"><?php echo htmlspecialchars($salle['equipements'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td class="salle-statut"><?php echo htmlspecialchars($salle['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                  <td>
                    <a href="salle_edit.php?id=<?php echo (int)$salle['id']; ?>" class="btn btn-sm btn-outline-secondary" aria-label="Modifier">
                      <i class="bi bi-pencil"></i>
                    </a>
                  </td>
                  <td>
                    <!-- suppression via GET (minimale) ; idéalement faire un POST avec confirmation CSRF -->
                    <a href="salles.php?id=<?php echo (int)$salle['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Confirmer la suppression ?');" aria-label="Supprimer">
                      <i class="bi bi-trash"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <!-- ligne "no results" cachée par défaut -->
              <tr id="no-results" class="text-center" style="display:none;">
                <td colspan="7">Aucune salle trouvée.</td>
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
  const input = document.getElementById('salleSearch');
  const tbody = document.getElementById('sallesTbody');
  const noResultsRows = Array.from(tbody.querySelectorAll('#no-results'));
  const rows = Array.from(tbody.querySelectorAll('tr.salle-row'));

  function normalizeText(str) {
    if (!str) return '';
    return str.toString().toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim();
  }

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
      rows.forEach(r => r.style.display = '');
      noResultsRows.forEach(nr => nr.style.display = 'none');
      return;
    }

    let visibleCount = 0;

    rows.forEach(row => {
      const nomCell = row.querySelector('.salle-nom');
      const nom = normalizeText(nomCell ? nomCell.textContent : '');

      if (nom.includes(q)) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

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
