<?php
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND actif = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && $password === $user['password']) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        redirect('dashboard.php');
    } else {
        $error = "Email ou mot de passe incorrect";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Gestion des Réclamations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --p: #4361ee; --s: #3f37c9; --l: #f8f9fa; --d: #212529;
            --success: #4bb543; --danger: #e63946;
        }
        body {
            background: linear-gradient(135deg, #f8f9fa 0%, #4361ee 100%);
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-container {
            max-width: 400px;
            width: 100%;
            margin: 0 auto;
        }
        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .login-card:hover {
            transform: translateY(-5px);
        }
        .card-header {
            background: var(--p);
            color: white;
            text-align: center;
            padding: 25px 20px;
        }
        .card-body {
            padding: 30px;
        }
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #e1e5ee;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: var(--p);
            box-shadow: 0 0 0 0.2rem rgba(67,97,238,0.25);
        }
        .input-group-text {
            background: white;
            border: 1px solid #e1e5ee;
            border-right: none;
        }
        .btn-login {
            background: var(--p);
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-login:hover {
            background: var(--s);
            transform: translateY(-2px);
        }
        .form-label {
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--d);
        }
        .alert {
            border-radius: 8px;
            border: none;
        }
        .alert-danger {
            background: rgba(230,57,70,0.1);
            color: var(--danger);
        }
        .create-account-section {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e1e5ee;
        }
        .create-account-link {
            color: var(--p);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        .create-account-link:hover {
            color: var(--s);
            text-decoration: underline;
        }
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        .modal-header {
            background: var(--p);
            color: white;
            border-radius: 15px 15px 0 0;
            border: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-card">
                <div class="card-header">
                    <h3 class="mb-0">Gestion des Réclamations</h3>
                    <p class="mb-0 mt-2">Connectez-vous à votre compte</p>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <div><?= $error ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label for="email" class="form-label">Adresse email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" placeholder="votre@email.com" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Mot de passe</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Votre mot de passe" required>
                            </div>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-login">
                                <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                            </button>
                        </div>
                    </form>
                    
                    <div class="create-account-section">
                        <a href="#" class="create-account-link" data-bs-toggle="modal" data-bs-target="#createAccountModal">
                            <i class="fas fa-user-plus me-1"></i>Créer un compte
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de création de compte -->
    <div class="modal fade" id="createAccountModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>Créer un nouveau compte
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="createAccountForm">
                        <div class="mb-3">
                            <label for="new_nom" class="form-label">Nom complet</label>
                            <input type="text" class="form-control" id="new_nom" name="nom" placeholder="Votre nom complet" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_email" class="form-label">Adresse email</label>
                            <input type="email" class="form-control" id="new_email" name="email" placeholder="votre@email.com" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" id="new_password" name="password" placeholder="Choisissez un mot de passe" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirmez votre mot de passe" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-success" onclick="createAccount()">
                        <i class="fas fa-check me-2"></i>Créer le compte
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function createAccount() {
        const form = document.getElementById('createAccountForm');
        const formData = new FormData(form);
        const password = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (password !== confirmPassword) {
            alert('Les mots de passe ne correspondent pas.');
            return;
        }
        
        if (password.length < 6) {
            alert('Le mot de passe doit contenir au moins 6 caractères.');
            return;
        }
        
        fetch('api/create_account.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Compte créé avec succès ! Vous pouvez maintenant vous connecter.');
                bootstrap.Modal.getInstance(document.getElementById('createAccountModal')).hide();
                form.reset();
            } else {
                alert('Erreur: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Une erreur est survenue lors de la création du compte.');
        });
    }
    
    document.getElementById('confirm_password').addEventListener('input', function() {
        const password = document.getElementById('new_password').value;
        const confirmPassword = this.value;
        
        if (confirmPassword && password !== confirmPassword) {
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        } else if (confirmPassword) {
            this.classList.add('is-valid');
            this.classList.remove('is-invalid');
        } else {
            this.classList.remove('is-valid', 'is-invalid');
        }
    });
    </script>
</body>
</html>