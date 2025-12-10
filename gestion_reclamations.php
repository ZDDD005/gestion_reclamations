<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || (!hasRole('gestionnaire') && !hasRole('admin'))) {
    redirect('login.php');
}

$user = getCurrentUser();
$action = $_GET['action'] ?? 'liste';
$id = $_GET['id'] ?? 0;

// Filtres
$statut = $_GET['statut'] ?? '';
$categorie = $_GET['categorie'] ?? '';
$date_debut = $_GET['date_debut'] ?? '';
$date_fin = $_GET['date_fin'] ?? '';

// Construction de la requête avec filtres
$sql = "SELECT r.*, u.nom as reclamant_nom, c.nom as categorie_nom 
        FROM reclamations r 
        LEFT JOIN users u ON r.user_id = u.id 
        LEFT JOIN categories c ON r.categorie_id = c.id 
        WHERE 1=1";
$params = [];

if ($statut) {
    $sql .= " AND r.statut = ?";
    $params[] = $statut;
}

if ($categorie) {
    $sql .= " AND r.categorie_id = ?";
    $params[] = $categorie;
}

if ($date_debut) {
    $sql .= " AND DATE(r.date_soumission) >= ?";
    $params[] = $date_debut;
}

if ($date_fin) {
    $sql .= " AND DATE(r.date_soumission) <= ?";
    $params[] = $date_fin;
}

$sql .= " ORDER BY r.date_soumission DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reclamations = $stmt->fetchAll();

// Récupérer les catégories pour les filtres
$stmt = $pdo->query("SELECT * FROM categories ORDER BY nom");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Réclamations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style1.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <h1>Gestion des Réclamations</h1>
        
        <!-- Filtres -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="statut" class="form-label">Statut</label>
                        <select class="form-select" id="statut" name="statut">
                            <option value="">Tous les statuts</option>
                            <option value="nouvelle" <?= $statut === 'nouvelle' ? 'selected' : '' ?>>Nouvelle</option>
                            <option value="en_cours" <?= $statut === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                            <option value="en_attente" <?= $statut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                            <option value="resolue" <?= $statut === 'resolue' ? 'selected' : '' ?>>Résolue</option>
                            <option value="fermee" <?= $statut === 'fermee' ? 'selected' : '' ?>>Fermée</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="categorie" class="form-label">Catégorie</label>
                        <select class="form-select" id="categorie" name="categorie">
                            <option value="">Toutes les catégories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $categorie == $cat['id'] ? 'selected' : '' ?>>
                                    <?= $cat['nom'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="date_debut" class="form-label">Date début</label>
                        <input type="date" class="form-control" id="date_debut" name="date_debut" value="<?= $date_debut ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="date_fin" class="form-label">Date fin</label>
                        <input type="date" class="form-control" id="date_fin" name="date_fin" value="<?= $date_fin ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a href="gestion_reclamations.php" class="btn btn-secondary">Réinitialiser</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Liste des réclamations -->
        <?php if (empty($reclamations)): ?>
            <div class="alert alert-info">
                Aucune réclamation trouvée avec les critères sélectionnés.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Objet</th>
                            <th>Réclamant</th>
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
                                <td><?= $reclamation['reclamant_nom'] ?></td>
                                <td><?= $reclamation['categorie_nom'] ?></td>
                                <td>
                                    <span class="<?= getStatutBadge($reclamation['statut']) ?>">
                                        <?= getStatutText($reclamation['statut']) ?>
                                    </span>
                                </td>
                                <td><?= formatDate($reclamation['date_soumission']) ?></td>
                                <td>
                                    <a href="details_reclamation.php?id=<?= $reclamation['id'] ?>" class="btn btn-sm btn-info">Voir</a>
                                    <?php if ($reclamation['statut'] === 'nouvelle'): ?>
                                        <a href="api/changer_statut.php?id=<?= $reclamation['id'] ?>&statut=en_cours" class="btn btn-sm btn-warning">Prendre en charge</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>