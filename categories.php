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
    $nom = $_POST['nom'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if ($nom) {
        if ($action === 'creer') {
            $stmt = $pdo->prepare("INSERT INTO categories (nom, description) VALUES (?, ?)");
            $stmt->execute([$nom, $description]);
            $_SESSION['success'] = "Catégorie créée avec succès";
        } elseif ($action === 'modifier' && $id) {
            $stmt = $pdo->prepare("UPDATE categories SET nom = ?, description = ? WHERE id = ?");
            $stmt->execute([$nom, $description, $id]);
            $_SESSION['success'] = "Catégorie modifiée avec succès";
        }
        redirect('categories.php');
    } else {
        $error = "Le nom de la catégorie est obligatoire";
    }
}

// Suppression de catégorie
if ($action === 'supprimer' && $id) {
    // Vérifier si la catégorie est utilisée
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM reclamations WHERE categorie_id = ?");
    $stmt->execute([$id]);
    $usage = $stmt->fetch();
    
    if ($usage['count'] == 0) {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Catégorie supprimée avec succès";
    } else {
        $error = "Impossible de supprimer cette catégorie car elle est utilisée par des réclamations";
    }
    redirect('categories.php');
}

// Récupérer la liste des catégories
$stmt = $pdo->query("SELECT c.*, COUNT(r.id) as nb_reclamations 
                     FROM categories c 
                     LEFT JOIN reclamations r ON c.id = r.categorie_id 
                     GROUP BY c.id 
                     ORDER BY c.nom");
$categories = $stmt->fetchAll();

// Récupérer une catégorie spécifique pour modification
$categorie = null;
if ($id && $action === 'modifier') {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $categorie = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Catégories</title>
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
            <h1>Gestion des Catégories</h1>
            <a href="categories.php?action=creer" class="btn btn-primary">Nouvelle Catégorie</a>
        </div>
        
        <?php if ($action === 'creer' || $action === 'modifier'): ?>
            <!-- Formulaire de création/modification -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><?= $action === 'creer' ? 'Créer une catégorie' : 'Modifier la catégorie' ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="nom" class="form-label">Nom de la catégorie *</label>
                            <input type="text" class="form-control" id="nom" name="nom" 
                                   value="<?= $categorie['nom'] ?? '' ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?= $categorie['description'] ?? '' ?></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <?= $action === 'creer' ? 'Créer' : 'Modifier' ?>
                            </button>
                            <a href="categories.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Liste des catégories -->
            <div class="card">
                <div class="card-body">
                    <?php if (empty($categories)): ?>
                        <div class="alert alert-info">
                            Aucune catégorie trouvée.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Description</th>
                                        <th>Nombre de réclamations</th>
                                        <th>Date création</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $cat): ?>
                                        <tr>
                                            <td><?= $cat['id'] ?></td>
                                            <td><?= htmlspecialchars($cat['nom']) ?></td>
                                            <td><?= $cat['description'] ? htmlspecialchars($cat['description']) : '<span class="text-muted">Aucune description</span>' ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?= $cat['nb_reclamations'] ?></span>
                                            </td>
                                            <td><?= formatDate($cat['date_creation']) ?></td>
                                            <td>
                                                <a href="categories.php?action=modifier&id=<?= $cat['id'] ?>" class="btn btn-sm btn-warning">Modifier</a>
                                                <a href="categories.php?action=supprimer&id=<?= $cat['id'] ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?')">
                                                    Supprimer
                                                </a>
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