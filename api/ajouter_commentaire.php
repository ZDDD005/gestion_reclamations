<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Récupération des données
$reclamation_id = $_POST['reclamation_id'] ?? 0;
$commentaire = trim($_POST['commentaire'] ?? '');
$type = $_POST['type'] ?? 'public';
$user = getCurrentUser();

// Validation des données
if (!$reclamation_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de réclamation manquant']);
    exit;
}

if (empty($commentaire)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le commentaire ne peut pas être vide']);
    exit;
}

// Vérifier que la réclamation existe et que l'utilisateur a les droits
try {
    $stmt = $pdo->prepare("SELECT r.*, u.id as user_id FROM reclamations r LEFT JOIN users u ON r.user_id = u.id WHERE r.id = ?");
    $stmt->execute([$reclamation_id]);
    $reclamation = $stmt->fetch();

    if (!$reclamation) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Réclamation non trouvée']);
        exit;
    }

    // Vérification des permissions
    if ($user['role'] === 'reclamant') {
        // Le réclamant ne peut commenter que ses propres réclamations
        if ($reclamation['user_id'] !== $user['id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Accès non autorisé à cette réclamation']);
            exit;
        }
        // Les réclamants ne peuvent pas faire de commentaires internes
        $type = 'public';
    } else {
        // Gestionnaires et admins peuvent commenter toutes les réclamations
        // Le type est déterminé par le formulaire
        if (!in_array($type, ['public', 'interne'])) {
            $type = 'public';
        }
    }

    // Vérifier que la réclamation n'est pas fermée (sauf pour les gestionnaires/admins)
    if ($reclamation['statut'] === 'fermee' && $user['role'] === 'reclamant') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Impossible de commenter une réclamation fermée']);
        exit;
    }

    // Insertion du commentaire
    $stmt = $pdo->prepare("INSERT INTO commentaires (reclamation_id, user_id, commentaire, type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$reclamation_id, $user['id'], $commentaire, $type]);
    
    $commentaire_id = $pdo->lastInsertId();

    // Récupérer les informations du commentaire pour la réponse
    $stmt = $pdo->prepare("SELECT c.*, u.nom as auteur_nom, u.role as auteur_role 
                          FROM commentaires c 
                          LEFT JOIN users u ON c.user_id = u.id 
                          WHERE c.id = ?");
    $stmt->execute([$commentaire_id]);
    $nouveau_commentaire = $stmt->fetch();

    // Si c'est un gestionnaire/admin qui commente et que la réclamation était "nouvelle", la passer en "en_cours"
    if ($user['role'] !== 'reclamant' && $reclamation['statut'] === 'nouvelle') {
        $stmt = $pdo->prepare("UPDATE reclamations SET statut = 'en_cours' WHERE id = ?");
        $stmt->execute([$reclamation_id]);
        
        // Ajouter à l'historique des statuts
        $stmt = $pdo->prepare("INSERT INTO historique_statuts (reclamation_id, ancien_statut, nouveau_statut, user_id, raison) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $reclamation_id, 
            'nouvelle', 
            'en_cours', 
            $user['id'],
            'Premier commentaire par un agent'
        ]);
    }

    // Préparer la réponse
    $response = [
        'success' => true,
        'message' => 'Commentaire ajouté avec succès',
        'commentaire' => [
            'id' => $nouveau_commentaire['id'],
            'commentaire' => htmlspecialchars($nouveau_commentaire['commentaire']),
            'type' => $nouveau_commentaire['type'],
            'auteur_nom' => $nouveau_commentaire['auteur_nom'],
            'auteur_role' => $nouveau_commentaire['auteur_role'],
            'date_commentaire' => formatDate($nouveau_commentaire['date_commentaire']),
            'badge_type' => $nouveau_commentaire['type'] === 'interne' ? 'bg-warning' : 'bg-secondary',
            'badge_text' => $nouveau_commentaire['type'] === 'interne' ? 'Interne' : $nouveau_commentaire['auteur_role']
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()]);
    error_log("Erreur ajout commentaire: " . $e->getMessage());
}
?>