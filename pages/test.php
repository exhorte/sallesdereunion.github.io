<?php
// index.php - Login (remplace l'ancien fichier)
// Nécessite : config.php (session_start()) et db.php (PDO $pdo)
// Basé sur la structure du projet fournie. :contentReference[oaicite:1]{index=1}

require_once '../config.php';
require_once '../db.php';

// Si déjà connecté, rediriger selon le rôle
if (!empty($_SESSION['user'])) {
    if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') {
        header('Location: pages/admin-dashboard.php');
        exit;
    } else {
        header('Location: pages/employes-dashboard.php');
        exit;
    }
}

$errors = [];
$emailValue = '';

// Traitement du POST (connexion)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $remember = isset($_POST['remember']) ? true : false;

    $emailValue = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // Validation basique
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Veuillez entrer une adresse email valide.";
    }
    if (empty($password)) {
        $errors[] = "Le mot de passe est requis.";
    }

    if (empty($errors)) {
        try {
            // Requête sécurisée pour récupérer l'utilisateur
            $stmt = $pdo->prepare('SELECT id, nom, prenom, email, mot_de_passe, role FROM utilisateurs WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $errors[] = "Identifiants incorrects.";
            } else {
                $hash = $user['mot_de_passe'];

                // Vérification sécurisée : on suppose que les mots de passe sont hashés (password_hash).
                // Pour faciliter la migration, on accepte aussi la comparaison en clair (fallback) 
                // mais **il est fortement recommandé** de stocker les mots de passe hachés.
                $passwordOk = false;
                if (!empty($hash) && password_verify($password, $hash)) {
                    $passwordOk = true;
                } elseif ($password === $hash) {
                    // WARNING: fallback insecure only if DB stores mot_de_passe en clair.
                    $passwordOk = true;
                }

                if ($passwordOk) {
                    // Authentification réussie : créer session utilisateur
                    session_regenerate_id(true); // prévention fixation session
                    $_SESSION['user'] = [
                        'id' => (int)$user['id'],
                        'nom' => $user['nom'],
                        'prenom' => $user['prenom'],
                        'email' => $user['email'],
                        'role' => $user['role']
                    ];

                    // Option "remember" (UI only) : ici on ne crée pas de token persistant sécurisé.
                    // Si tu veux un vrai "remember me", il faut stocker un token dans la table utilisateurs
                    // et associer un cookie durable côté client. (Je peux l'ajouter si tu veux.)
                    if ($remember) {
                        // simple cookie UI (ne stocke pas la session) : mémorise l'email pour confort utilisateur
                        setcookie('remember_email', $user['email'], time() + (30 * 24 * 60 * 60), "/");
                    } else {
                        setcookie('remember_email', '', time() - 3600, "/");
                    }

                    // Redirection selon rôle
                    if ($user['role'] === 'admin') {
                        header('Location: pages/admin-dashboard.php');
                        exit;
                    } else {
                        header('Location: pages/employes-dashboard.php');
                        exit;
                    }
                } else {
                    $errors[] = "Identifiants incorrects.";
                }
            }
        } catch (Exception $e) {
            // Ne pas divulguer l'erreur exacte en production ; ici on l'affiche pour dev.
            $errors[] = "Erreur serveur : " . htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion - Reservio</title>
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <style>
    /* (ton CSS existant — inchangé) */
    :root{ --bg-right: #e9e9e9; --accent: #111; --muted: #9b9b9b; --btn-bg: #000; }
    html,body{height:100%;font-family: 'Poppins', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;}
    .split{height:100vh;overflow:hidden}
    .left{background:#000;color:#fff;display:flex;align-items:center;justify-content:center}
    .left .card-logo{max-width:520px;width:80%;text-align:left}
    .left .card-logo img{max-width:50%;height:auto;display:inline-block;vertical-align:middle}
    .left h3{margin-top:1rem;opacity:0.9;font-weight:600}

    .right{background:var(--bg-right);display:flex;align-items:center;justify-content:center}
    .form-shell{width:540px;max-width:86%;}
    .title{font-size:48px;font-weight:600;margin-bottom:40px;text-align:center;letter-spacing:1px;color:var(--accent);text-shadow:0 4px 0 rgba(0,0,0,0.08)}

    label{font-weight:600;color:var(--accent);}
    .form-control{border-radius:14px;height:44px;background:#fff;border:1px solid rgba(0,0,0,0.06);box-shadow:none}
    .form-control::placeholder{color:var(--muted);font-weight:300}
    .forgot{float:right;font-size:13px}

    .remember{display:flex;align-items:center;gap:10px;font-size:14px;color:var(--accent)}
    .btn-login{width:100%;background:var(--btn-bg);color:#fff;border-radius:12px;padding:10px 18px;font-weight:700;border:0;box-shadow:0 6px 0 rgba(0,0,0,0.12)}

    .bottom-note{text-align:center;margin-top:60px;color:var(--accent)}
    .bottom-note a{color:#1a56db;font-weight:600}

    /* small screens */
    @media (max-width: 900px){
      .split{flex-direction:column}
      .left{height:260px}
      .title{font-size:36px}
      .form-shell{max-width:92%}
      .left .card-logo img{max-width:25%;height:auto;display:inline-block;vertical-align:middle}
    }
  </style>
</head>
<body>
  <div class="container-fluid p-0">
    <div class="row g-0 split">
      <div class="col-lg-6 left">
        <div class="card-logo">
          <img src="../images/logo1.png" alt="Reservio logo">
          <h3 style="font-weight:400;color:#ddd;margin-left:8px">Réservez vite, travaillez mieux</h3>
        </div>
      </div>

      <div class="col-lg-6 right">
        <div class="form-shell">
          <div class="title">Connexion</div>

          <!-- Affichage des erreurs serveur -->
          <?php if (!empty($errors)): ?>
            <div class="mb-3">
              <?php foreach ($errors as $err): ?>
                <div class="alert alert-danger py-2" role="alert"><?php echo htmlspecialchars($err, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form id="loginForm" method="post" novalidate>
            <div class="mb-4">
              <label for="email" class="form-label">Adresse email</label>
              <input id="email" name="email" type="email" class="form-control" placeholder="Enter your email" required value="<?php echo $emailValue ?: (isset($_COOKIE['remember_email']) ? htmlspecialchars($_COOKIE['remember_email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : ''); ?>">
              <div class="invalid-feedback">Veuillez entrer une adresse email valide.</div>
            </div>

            <div class="mb-2 position-relative">
              <label for="password" class="form-label">Mot de passe</label>
              <input id="password" name="password" type="password" class="form-control" placeholder="Mot de passe" required>
              <br>
              <a href="#" class="forgot">  mot de passe oublié</a>
              <div class="invalid-feedback">Le mot de passe est requis.</div>
            </div>

            <div class="mb-4 d-flex align-items-center">
              <input id="remember" name="remember" type="checkbox" class="form-check-input me-2" <?php echo (isset($_COOKIE['remember_email']) ? 'checked' : ''); ?>>
              <label for="remember" class="remember mb-0">Se souvenir de moi</label>
            </div>

            <div class="mb-4">
              <button type="submit" class="btn btn-login">Se connecter</button>
            </div>

            <div class="bottom-note">
              <div>Pas encore de compte? <a href="#">S'inscrire</a></div>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Client-side validation UX (complète la vérification serveur)
    (function(){
      const form = document.getElementById('loginForm');
      form.addEventListener('submit', function(e){
        const email = form.email;
        const password = form.password;
        let valid = true;

        if(!email.value || !/.+@.+\..+/.test(email.value)){
          email.classList.add('is-invalid');
          valid = false;
        } else email.classList.remove('is-invalid');

        if(!password.value || password.value.length < 3){
          password.classList.add('is-invalid');
          valid = false;
        } else password.classList.remove('is-invalid');

        if(!valid){
          e.preventDefault();
        } else {
          // Laisser le formulaire POST se faire (server-side traitera)
        }
      });
    })();
  </script>
</body>
</html>
