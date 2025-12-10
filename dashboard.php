<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
$role = $user['role'];

// Initialiser les variables avec des valeurs par défaut
$totalReclamations = 0;
$nouvellesReclamations = 0;
$totalUsers = 0;
$enCoursReclamations = 0;

// Statistiques selon le rôle
try {
    if ($role === 'admin') {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM reclamations");
        $result = $stmt->fetch();
        $totalReclamations = $result ? $result['total'] : 0;
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
        $result = $stmt->fetch();
        $totalUsers = $result ? $result['total'] : 0;
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM reclamations WHERE statut = 'nouvelle'");
        $result = $stmt->fetch();
        $nouvellesReclamations = $result ? $result['total'] : 0;
        
    } elseif ($role === 'gestionnaire') {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM reclamations");
        $result = $stmt->fetch();
        $totalReclamations = $result ? $result['total'] : 0;
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM reclamations WHERE statut = 'nouvelle'");
        $result = $stmt->fetch();
        $nouvellesReclamations = $result ? $result['total'] : 0;
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM reclamations WHERE statut = 'en_cours'");
        $result = $stmt->fetch();
        $enCoursReclamations = $result ? $result['total'] : 0;
        
    } else { // Réclamant
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM reclamations WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $result = $stmt->fetch();
        $totalReclamations = $result ? $result['total'] : 0;
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM reclamations WHERE user_id = ? AND statut = 'nouvelle'");
        $stmt->execute([$user['id']]);
        $result = $stmt->fetch();
        $nouvellesReclamations = $result ? $result['total'] : 0;
    }
} catch (Exception $e) {
    error_log("Erreur dashboard: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Gestion des Réclamations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style1.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <h1>Tableau de bord</h1>
        <h class="welcome-text">Bienvenue, <?= htmlspecialchars($user['nom']) ?></h4> <br> <br>
        
        <!-- Statistiques avec design amélioré -->
<div class="row mb-4">
    <?php if ($role === 'admin' || $role === 'gestionnaire'): ?>
        <!-- Admin et Gestionnaire -->
        <div class="col-xl-3 col-lg-6 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total réclamations
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalReclamations ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-6 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Nouvelles
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $nouvellesReclamations ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-circle fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if ($role === 'admin'): ?>
            <div class="col-xl-3 col-lg-6 col-md-6 mb-4">
                <div class="card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Utilisateurs
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalUsers ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-users fa-2x text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="col-xl-3 col-lg-6 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                En cours
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $enCoursReclamations ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-sync-alt fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        <!-- Réclamant -->
        <div class="col-xl-6 col-lg-6 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Mes réclamations
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalReclamations ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-check fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-lg-6 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                En attente
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $nouvellesReclamations ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
        
        <!-- Actions rapides -->
        <div class="row mt-4">
            <div class="col-12">
                <h3>Actions rapides</h3>
                <div class="d-grid gap-2 d-md-flex">
                    <?php if ($role === 'reclamant'): ?>
                        <a href="reclamations.php?action=nouvelle" class="btn btn-primary">Nouvelle réclamation</a>
                        <a href="reclamations.php" class="btn btn-outline-primary">Mes réclamations</a>
                    <?php endif; ?>
                    <?php if ($role === 'gestionnaire' || $role === 'admin'): ?>
                        <a href="gestion_reclamations.php" class="btn btn-primary">Gérer les réclamations</a>
                        <a href="gestion_reclamations.php?statut=nouvelle" class="btn btn-info">Voir les nouvelles</a>
                    <?php endif; ?>
                    <?php if ($role === 'admin'): ?>
                        <a href="utilisateurs.php" class="btn btn-info">Gérer les utilisateurs</a>
                        <a href="categories.php" class="btn btn-info">Gérer les catégories</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Réclamations récentes -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <?php if ($role === 'reclamant'): ?>
                                Mes réclamations récentes
                            <?php else: ?>
                                Réclamations récentes
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            if ($role === 'reclamant') {
                                $stmt = $pdo->prepare("SELECT r.*, c.nom as categorie_nom 
                                                      FROM reclamations r 
                                                      LEFT JOIN categories c ON r.categorie_id = c.id 
                                                      WHERE r.user_id = ? 
                                                      ORDER BY r.date_soumission DESC 
                                                      LIMIT 5");
                                $stmt->execute([$user['id']]);
                            } else {
                                $stmt = $pdo->prepare("SELECT r.*, u.nom as reclamant_nom, c.nom as categorie_nom 
                                                      FROM reclamations r 
                                                      LEFT JOIN users u ON r.user_id = u.id 
                                                      LEFT JOIN categories c ON r.categorie_id = c.id 
                                                      ORDER BY r.date_soumission DESC 
                                                      LIMIT 5");
                                $stmt->execute();
                            }
                            $recentReclamations = $stmt->fetchAll();
                            
                            if (empty($recentReclamations)): ?>
                                <p class="text-muted">Aucune réclamation pour le moment.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <?php if ($role !== 'reclamant'): ?>
                                                    <th>Réclamant</th>
                                                <?php endif; ?>
                                                <th>Objet</th>
                                                <th>Catégorie</th>
                                                <th>Statut</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentReclamations as $reclamation): ?>
                                                <tr>
                                                    <td>#<?= $reclamation['id'] ?></td>
                                                    <?php if ($role !== 'reclamant'): ?>
                                                        <td><?= htmlspecialchars($reclamation['reclamant_nom'] ?? 'N/A') ?></td>
                                                    <?php endif; ?>
                                                    <td><?= htmlspecialchars($reclamation['objet']) ?></td>
                                                    <td><?= $reclamation['categorie_nom'] ?></td>
                                                    <td>
                                                        <span class="<?= getStatutBadge($reclamation['statut']) ?>">
                                                            <?= getStatutText($reclamation['statut']) ?>
                                                        </span>
                                                    </td>
                                                    <td><?= formatDate($reclamation['date_soumission']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-2">
                                    <a href="<?= $role === 'reclamant' ? 'reclamations.php' : 'gestion_reclamations.php' ?>" class="btn btn-sm btn-outline-primary">
                                        Voir toutes les réclamations
                                    </a>
                                </div>
                            <?php endif;
                        } catch (Exception $e) {
                            echo '<p class="text-danger">Erreur lors du chargement des réclamations récentes</p>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>