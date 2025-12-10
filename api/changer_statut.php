<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || (!hasRole('gestionnaire') && !hasRole('admin'))) {
    http_response_code(403);
    die('Accès non autorisé');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? 0;
    $nouveau_statut = $_GET['statut'] ?? '';
    
    if ($id && $nouveau_statut) {
        // Récupérer l'ancien statut
        $stmt = $pdo->prepare("SELECT statut FROM reclamations WHERE id = ?");
        $stmt->execute([$id]);
        $reclamation = $stmt->fetch();
        
        if ($reclamation) {
            // Mettre à jour le statut
            $stmt = $pdo->prepare("UPDATE reclamations SET statut = ? WHERE id = ?");
            $stmt->execute([$nouveau_statut, $id]);
            
            // Ajouter à l'historique
            $stmt = $pdo->prepare("INSERT INTO historique_statuts (reclamation_id, ancien_statut, nouveau_statut, user_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id, $reclamation['statut'], $nouveau_statut, $_SESSION['user_id']]);
            
            header('Location: ../gestion_reclamations.php');
            exit;
        }
    }
}

http_response_code(400);
die('Requête invalide');
?>