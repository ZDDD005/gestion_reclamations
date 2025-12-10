<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
$reclamation_id = $_GET['id'] ?? 0;

// Récupérer les détails de la réclamation
$stmt = $pdo->prepare("SELECT r.*, u.nom as reclamant_nom, u.email as reclamant_email, c.nom as categorie_nom 
                      FROM reclamations r 
                      LEFT JOIN users u ON r.user_id = u.id 
                      LEFT JOIN categories c ON r.categorie_id = c.id 
                      WHERE r.id = ?");
$stmt->execute([$reclamation_id]);
$reclamation = $stmt->fetch();

if (!$reclamation) {
    die("Réclamation non trouvée");
}

// Vérifier les permissions
if ($user['role'] === 'reclamant' && $reclamation['user_id'] !== $user['id']) {
    die("Accès non autorisé");
}

// Récupérer les pièces jointes
$stmt = $pdo->prepare("SELECT * FROM pieces_jointes WHERE reclamation_id = ?");
$stmt->execute([$reclamation_id]);
$pieces_jointes = $stmt->fetchAll();

// Récupérer les commentaires
$stmt = $pdo->prepare("SELECT c.*, u.nom as auteur_nom, u.role as auteur_role 
                      FROM commentaires c 
                      LEFT JOIN users u ON c.user_id = u.id 
                      WHERE c.reclamation_id = ? 
                      ORDER BY c.date_commentaire ASC");
$stmt->execute([$reclamation_id]);
$commentaires = $stmt->fetchAll();

// Récupérer l'historique des statuts
$stmt = $pdo->prepare("SELECT h.*, u.nom as agent_nom 
                      FROM historique_statuts h 
                      LEFT JOIN users u ON h.user_id = u.id 
                      WHERE h.reclamation_id = ? 
                      ORDER BY h.date_changement DESC");
$stmt->execute([$reclamation_id]);
$historique = $stmt->fetchAll();

// Traitement du formulaire de commentaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['commentaire'])) {
    $commentaire = $_POST['commentaire'] ?? '';
    $type = $_POST['type'] ?? 'public';
    
    if ($commentaire) {
        $stmt = $pdo->prepare("INSERT INTO commentaires (reclamation_id, user_id, commentaire, type) VALUES (?, ?, ?, ?)");
        $stmt->execute([$reclamation_id, $user['id'], $commentaire, $type]);
        
        $_SESSION['success'] = "Commentaire ajouté avec succès";
        redirect("details_reclamation.php?id=$reclamation_id");
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Réclamation #<?= $reclamation['id'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style1.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                <?php if ($user['role'] === 'reclamant'): ?>
                    <li class="breadcrumb-item"><a href="reclamations.php">Mes réclamations</a></li>
                <?php else: ?>
                    <li class="breadcrumb-item"><a href="gestion_reclamations.php">Gestion des réclamations</a></li>
                <?php endif; ?>
                <li class="breadcrumb-item active">Réclamation #<?= $reclamation['id'] ?></li>
            </ol>
        </nav>
        
        <div class="row">
            <div class="col-md-8">
                <!-- Informations de la réclamation -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Réclamation #<?= $reclamation['id'] ?></h5>
                        <span class="<?= getStatutBadge($reclamation['statut']) ?>">
                            <?= getStatutText($reclamation['statut']) ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Objet:</strong><br>
                                <?= htmlspecialchars($reclamation['objet']) ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Catégorie:</strong><br>
                                <?= $reclamation['categorie_nom'] ?>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Réclamant:</strong><br>
                                <?= $reclamation['reclamant_nom'] ?><br>
                                <small class="text-muted"><?= $reclamation['reclamant_email'] ?></small>
                            </div>
                            <div class="col-md-6">
                                <strong>Date de soumission:</strong><br>
                                <?= formatDate($reclamation['date_soumission']) ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <strong>Description:</strong>
                            <p class="mt-2"><?= nl2br(htmlspecialchars($reclamation['description'])) ?></p>
                        </div>
                        
                        <!-- Pièces jointes -->
                        <?php if (!empty($pieces_jointes)): ?>
                            <div class="mb-3">
                                <strong>Pièces jointes:</strong>
                                <div class="mt-2">
                                    <?php foreach ($pieces_jointes as $piece): ?>
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="me-2">📎</span>
                                            <a href="<?= $piece['chemin_fichier'] ?>" target="_blank" class="me-2">
                                                <?= $piece['nom_fichier'] ?>
                                            </a>
                                            <small class="text-muted">(<?= round($piece['taille'] / 1024, 2) ?> KB)</small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Commentaires -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Commentaires</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($commentaires)): ?>
                            <p class="text-muted">Aucun commentaire pour le moment.</p>
                        <?php else: ?>
                            <div class="comment-list">
                                <?php foreach ($commentaires as $commentaire): ?>
                                    <div class="comment mb-3 pb-3 border-bottom">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <strong><?= $commentaire['auteur_nom'] ?></strong>
                                                <span class="badge bg-secondary ms-2"><?= $commentaire['auteur_role'] ?></span>
                                                <?php if ($commentaire['type'] === 'interne'): ?>
                                                    <span class="badge bg-warning ms-1">Interne</span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted"><?= formatDate($commentaire['date_commentaire']) ?></small>
                                        </div>
                                        <p class="mt-2 mb-0"><?= nl2br(htmlspecialchars($commentaire['commentaire'])) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Formulaire de commentaire -->
                        <?php if ($user['role'] !== 'reclamant' || $reclamation['statut'] !== 'fermee'): ?>
                            <form method="POST" class="mt-4">
                                <div class="mb-3">
                                    <label for="commentaire" class="form-label">Ajouter un commentaire</label>
                                    <textarea class="form-control" id="commentaire" name="commentaire" rows="3" required></textarea>
                                </div>
                                <?php if ($user['role'] !== 'reclamant'): ?>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="type_interne" name="type" value="interne">
                                            <label class="form-check-label" for="type_interne">
                                                Commentaire interne (non visible par le réclamant)
                                            </label>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-primary">Envoyer</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <!-- Actions -->
                <?php if ($user['role'] !== 'reclamant'): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <?php if ($reclamation['statut'] === 'nouvelle'): ?>
                                    <a href="api/changer_statut.php?id=<?= $reclamation_id ?>&statut=en_cours" class="btn btn-warning">
                                        Prendre en charge
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($reclamation['statut'] === 'en_cours'): ?>
                                    <a href="api/changer_statut.php?id=<?= $reclamation_id ?>&statut=en_attente" class="btn btn-info">
                                        Mettre en attente
                                    </a>
                                    <a href="api/changer_statut.php?id=<?= $reclamation_id ?>&statut=resolue" class="btn btn-success">
                                        Marquer comme résolu
                                    </a>
                                <?php endif; ?>
                                
                                <?php if (in_array($reclamation['statut'], ['en_attente', 'resolue'])): ?>
                                    <a href="api/changer_statut.php?id=<?= $reclamation_id ?>&statut=fermee" class="btn btn-secondary">
                                        Fermer la réclamation
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($reclamation['statut'] !== 'nouvelle'): ?>
                                    <a href="api/changer_statut.php?id=<?= $reclamation_id ?>&statut=en_cours" class="btn btn-warning">
                                        Reprendre le traitement
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Historique des statuts -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Historique</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($historique)): ?>
                            <p class="text-muted">Aucun historique disponible.</p>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($historique as $evenement): ?>
                                    <div class="timeline-item mb-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <strong><?= getStatutText($evenement['nouveau_statut']) ?></strong>
                                            <small class="text-muted"><?= formatDate($evenement['date_changement']) ?></small>
                                        </div>
                                        <small class="text-muted">Par: <?= $evenement['agent_nom'] ?></small>
                                        <?php if ($evenement['raison']): ?>
                                            <div class="mt-1">
                                                <small><?= htmlspecialchars($evenement['raison']) ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>