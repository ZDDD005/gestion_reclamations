<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
$action = $_GET['action'] ?? 'liste';

if ($action === 'nouvelle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Traitement de la nouvelle réclamation
    $objet = $_POST['objet'] ?? '';
    $categorie_id = $_POST['categorie_id'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if ($objet && $categorie_id && $description) {
        $stmt = $pdo->prepare("INSERT INTO reclamations (user_id, categorie_id, objet, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user['id'], $categorie_id, $objet, $description]);
        $reclamation_id = $pdo->lastInsertId();
        
        // Gestion des pièces jointes
        if (!empty($_FILES['pieces_jointes']['name'][0])) {
            foreach ($_FILES['pieces_jointes']['tmp_name'] as $key => $tmp_name) {
                $file = [
                    'name' => $_FILES['pieces_jointes']['name'][$key],
                    'type' => $_FILES['pieces_jointes']['type'][$key],
                    'tmp_name' => $tmp_name,
                    'size' => $_FILES['pieces_jointes']['size'][$key]
                ];
                uploadFile($file, $reclamation_id);
            }
        }
        
        $_SESSION['success'] = "Réclamation soumise avec succès";
        redirect('reclamations.php');
    }
}

// Récupérer les catégories pour le formulaire
$stmt = $pdo->query("SELECT * FROM categories ORDER BY nom");
$categories = $stmt->fetchAll();

// Récupérer les réclamations de l'utilisateur
$stmt = $pdo->prepare("SELECT r.*, c.nom as categorie_nom 
                      FROM reclamations r 
                      LEFT JOIN categories c ON r.categorie_id = c.id 
                      WHERE r.user_id = ? 
                      ORDER BY r.date_soumission DESC");
$stmt->execute([$user['id']]);
$reclamations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Réclamations - Gestion des Réclamations</title>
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
        
        <?php if ($action === 'nouvelle'): ?>
            <h1>Nouvelle Réclamation</h1>
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="objet" class="form-label">Objet *</label>
                    <input type="text" class="form-control" id="objet" name="objet" required>
                </div>
                <div class="mb-3">
                    <label for="categorie_id" class="form-label">Catégorie *</label>
                    <select class="form-select" id="categorie_id" name="categorie_id" required>
                        <option value="">Sélectionnez une catégorie</option>
                        <?php foreach ($categories as $categorie): ?>
                            <option value="<?= $categorie['id'] ?>"><?= $categorie['nom'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Description détaillée *</label>
                    <textarea class="form-control" id="description" name="description" rows="5" required></textarea>
                </div>
                <div class="mb-3">
                    <label for="pieces_jointes" class="form-label">Pièces jointes</label>
                    <input type="file" class="form-control" id="pieces_jointes" name="pieces_jointes[]" multiple>
                    <div class="form-text">Formats acceptés: images, PDF, documents Word. Taille max: 5MB par fichier.</div>
                </div>
                <button type="submit" class="btn btn-primary">Soumettre la réclamation</button>
                <a href="reclamations.php" class="btn btn-secondary">Annuler</a>
            </form>
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Mes Réclamations</h1>
                <a href="reclamations.php?action=nouvelle" class="btn btn-primary">Nouvelle Réclamation</a>
            </div>
            
            <?php if (empty($reclamations)): ?>
                <div class="alert alert-info">
                    Vous n'avez aucune réclamation pour le moment.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Objet</th>
                                <th>Catégorie</th>
                                <th>Statut</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reclamations as $reclamation): ?>
                                <tr>
                                    <td>#<?= $reclamation['id'] ?></td>
                                    <td><?= htmlspecialchars($reclamation['objet']) ?></td>
                                    <td><?= $reclamation['categorie_nom'] ?></td>
                                    <td>
                                        <span class="<?= getStatutBadge($reclamation['statut']) ?>">
                                            <?= getStatutText($reclamation['statut']) ?>
                                        </span>
                                    </td>
                                    <td><?= formatDate($reclamation['date_soumission']) ?></td>
                                    <td>
                                        <a href="details_reclamation.php?id=<?= $reclamation['id'] ?>" class="btn btn-sm btn-info">Voir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>