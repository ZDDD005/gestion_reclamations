<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('login.php');
}
$action = $_GET['action'] ?? 'liste';
$id = $_GET['id'] ?? 0;

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'creer') {
        $nom = $_POST['nom'] ?? '';
        $email = $_POST['email'] ?? '';
        $role = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if ($nom && $email && $role && $password) {
            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if (!$stmt->fetch()) {
                // MODIFICATION ICI : Enlever password_hash() et utiliser le mot de passe directement
                // $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $password_hash = $password;
                $stmt = $pdo->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nom, $email, $password_hash, $role]);
                
                $_SESSION['success'] = "Utilisateur créé avec succès";
                redirect('utilisateurs.php');
            } else {
                $error = "Un utilisateur avec cet email existe déjà";
            }
        } else {
            $error = "Tous les champs sont obligatoires";
        }
    } elseif ($action === 'modifier' && $id) {
        $nom = $_POST['nom'] ?? '';
        $email = $_POST['email'] ?? '';
        $role = $_POST['role'] ?? '';
        $actif = isset($_POST['actif']) ? 1 : 0;
        
        if ($nom && $email && $role) {
            // Vérifier si l'email existe déjà pour un autre utilisateur
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            
            if (!$stmt->fetch()) {
                $sql = "UPDATE users SET nom = ?, email = ?, role = ?, actif = ?";
                $params = [$nom, $email, $role, $actif];
                
                // Mettre à jour le mot de passe si fourni
                if (!empty($_POST['password'])) {
                    $sql .= ", password = ?";
                    // MODIFICATION ICI : Enlever password_hash() et utiliser le mot de passe directement
                    // $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $params[] = $_POST['password'];
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $id;
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                
                $_SESSION['success'] = "Utilisateur modifié avec succès";
                redirect('utilisateurs.php');
            } else {
                $error = "Un utilisateur avec cet email existe déjà";
            }
        } else {
            $error = "Tous les champs sont obligatoires";
        }
    }
}

// Suppression d'utilisateur
if ($action === 'supprimer' && $id) {
    // Empêcher la suppression de son propre compte
    if ($id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Utilisateur supprimé avec succès";
    } else {
        $error = "Vous ne pouvez pas supprimer votre propre compte";
    }
    redirect('utilisateurs.php');
}

// Récupérer la liste des utilisateurs
$stmt = $pdo->query("SELECT * FROM users ORDER BY nom");
$utilisateurs = $stmt->fetchAll();

// Récupérer un utilisateur spécifique pour modification
$utilisateur = null;
if ($id && ($action === 'modifier' || $action === 'voir')) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $utilisateur = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style1.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Gestion des Utilisateurs</h1>
            <a href="utilisateurs.php?action=creer" class="btn btn-primary">Nouvel Utilisateur</a>
        </div>
        
        <?php if ($action === 'creer' || $action === 'modifier'): ?>
            <!-- Formulaire de création/modification -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><?= $action === 'creer' ? 'Créer un utilisateur' : 'Modifier l\'utilisateur' ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nom" class="form-label">Nom complet *</label>
                                    <input type="text" class="form-control" id="nom" name="nom" 
                                           value="<?= $utilisateur['nom'] ?? '' ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= $utilisateur['email'] ?? '' ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="role" class="form-label">Rôle *</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="">Sélectionnez un rôle</option>
                                        <option value="reclamant" <?= ($utilisateur['role'] ?? '') === 'reclamant' ? 'selected' : '' ?>>Réclamant</option>
                                        <option value="gestionnaire" <?= ($utilisateur['role'] ?? '') === 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire</option>
                                        <option value="admin" <?= ($utilisateur['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">
                                        <?= $action === 'creer' ? 'Mot de passe *' : 'Nouveau mot de passe (laisser vide pour ne pas modifier)' ?>
                                    </label>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           <?= $action === 'creer' ? 'required' : '' ?>>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($action === 'modifier'): ?>
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="actif" name="actif" 
                                           <?= ($utilisateur['actif'] ?? 1) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="actif">
                                        Compte actif
                                    </label>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <?= $action === 'creer' ? 'Créer' : 'Modifier' ?>
                            </button>
                            <a href="utilisateurs.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Liste des utilisateurs -->
            <div class="card">
                <div class="card-body">
                    <?php if (empty($utilisateurs)): ?>
                        <div class="alert alert-info">
                            Aucun utilisateur trouvé.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Email</th>
                                        <th>Rôle</th>
                                        <th>Statut</th>
                                        <th>Date création</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($utilisateurs as $u): ?>
                                        <tr>
                                            <td><?= $u['id'] ?></td>
                                            <td><?= htmlspecialchars($u['nom']) ?></td>
                                            <td><?= $u['email'] ?></td>
                                            <td>
                                                <span class="badge 
                                                    <?= $u['role'] === 'admin' ? 'bg-danger' : 
                                                       ($u['role'] === 'gestionnaire' ? 'bg-warning' : 'bg-info') ?>">
                                                    <?= $u['role'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge <?= $u['actif'] ? 'bg-success' : 'bg-secondary' ?>">
                                                    <?= $u['actif'] ? 'Actif' : 'Inactif' ?>
                                                </span>
                                            </td>
                                            <td><?= formatDate($u['date_creation']) ?></td>
                                            <td>
                                                <a href="utilisateurs.php?action=modifier&id=<?= $u['id'] ?>" class="btn btn-sm btn-warning">Modifier</a>
                                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                                    <a href="utilisateurs.php?action=supprimer&id=<?= $u['id'] ?>" 
                                                       class="btn btn-sm btn-danger" 
                                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')">
                                                        Supprimer
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>