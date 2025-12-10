<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$user = getCurrentUser();

// Vérifier que l'utilisateur a le rôle réclamant
if ($user['role'] !== 'reclamant') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé. Seuls les réclamants peuvent soumettre des réclamations.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Récupération et validation des données
$objet = trim($_POST['objet'] ?? '');
$categorie_id = $_POST['categorie_id'] ?? 0;
$description = trim($_POST['description'] ?? '');

// Validation des champs obligatoires
$errors = [];

if (empty($objet)) {
    $errors[] = 'L\'objet de la réclamation est obligatoire';
}

if (empty($categorie_id) || !is_numeric($categorie_id)) {
    $errors[] = 'La catégorie est obligatoire';
}

if (empty($description)) {
    $errors[] = 'La description est obligatoire';
}

if (strlen($objet) > 255) {
    $errors[] = 'L\'objet ne peut pas dépasser 255 caractères';
}

if (strlen($description) > 2000) {
    $errors[] = 'La description ne peut pas dépasser 2000 caractères';
}

// Vérifier que la catégorie existe
if ($categorie_id) {
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
    $stmt->execute([$categorie_id]);
    if (!$stmt->fetch()) {
        $errors[] = 'Catégorie invalide';
    }
}

// Si il y a des erreurs, retourner les erreurs
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Erreurs de validation', 'errors' => $errors]);
    exit;
}

try {
    // Commencer une transaction
    $pdo->beginTransaction();

    // Insérer la réclamation
    $stmt = $pdo->prepare("INSERT INTO reclamations (user_id, categorie_id, objet, description, statut) VALUES (?, ?, ?, ?, 'nouvelle')");
    $stmt->execute([$user['id'], $categorie_id, $objet, $description]);
    
    $reclamation_id = $pdo->lastInsertId();

    // Gérer les pièces jointes
    $pieces_jointes_uploaded = [];
    
    if (!empty($_FILES['pieces_jointes'])) {
        $uploadDir = '../uploads/';
        
        // Créer le dossier uploads s'il n'existe pas
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Créer un sous-dossier pour cette réclamation
        $reclamationDir = $uploadDir . 'reclamation_' . $reclamation_id . '/';
        if (!is_dir($reclamationDir)) {
            mkdir($reclamationDir, 0755, true);
        }

        // Parcourir les fichiers uploadés
        $files = $_FILES['pieces_jointes'];
        
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $fileName = $files['name'][$i];
                $fileTmpName = $files['tmp_name'][$i];
                $fileSize = $files['size'][$i];
                $fileType = $files['type'][$i];
                
                // Validation du fichier
                $maxFileSize = 5 * 1024 * 1024; // 5MB
                $allowedTypes = [
                    'image/jpeg', 'image/jpg', 'image/png', 'image/gif',
                    'application/pdf', 
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                ];
                
                // Vérifier la taille
                if ($fileSize > $maxFileSize) {
                    throw new Exception("Le fichier '$fileName' est trop volumineux. Taille maximum: 5MB");
                }
                
                // Vérifier le type
                if (!in_array($fileType, $allowedTypes)) {
                    throw new Exception("Le type de fichier '$fileName' n'est pas autorisé");
                }
                
                // Générer un nom de fichier unique
                $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
                $newFileName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9\._-]/', '_', $fileName);
                $filePath = $reclamationDir . $newFileName;
                
                // Déplacer le fichier
                if (move_uploaded_file($fileTmpName, $filePath)) {
                    // Enregistrer en base de données
                    $stmt = $pdo->prepare("INSERT INTO pieces_jointes (reclamation_id, nom_fichier, chemin_fichier, type_fichier, taille) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$reclamation_id, $fileName, $filePath, $fileType, $fileSize]);
                    
                    $pieces_jointes_uploaded[] = [
                        'nom_original' => $fileName,
                        'chemin' => $filePath,
                        'taille' => $fileSize
                    ];
                } else {
                    throw new Exception("Erreur lors de l'upload du fichier '$fileName'");
                }
            } elseif ($files['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                // Gérer les erreurs d'upload
                $uploadErrors = [
                    UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la taille maximale autorisée par le serveur',
                    UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale autorisée par le formulaire',
                    UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement uploadé',
                    UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant',
                    UPLOAD_ERR_CANT_WRITE => 'Erreur d\'écriture du fichier sur le disque',
                    UPLOAD_ERR_EXTENSION => 'Une extension PHP a arrêté l\'upload du fichier'
                ];
                
                $errorMsg = $uploadErrors[$files['error'][$i]] ?? 'Erreur inconnue lors de l\'upload';
                throw new Exception("Erreur pour le fichier '$fileName': $errorMsg");
            }
        }
    }

    // Ajouter une entrée dans l'historique des statuts
    $stmt = $pdo->prepare("INSERT INTO historique_statuts (reclamation_id, ancien_statut, nouveau_statut, user_id, raison) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$reclamation_id, null, 'nouvelle', $user['id'], 'Réclamation soumise']);

    // Valider la transaction
    $pdo->commit();

    // Préparer la réponse
    $response = [
        'success' => true,
        'message' => 'Réclamation soumise avec succès',
        'reclamation_id' => $reclamation_id,
        'data' => [
            'objet' => htmlspecialchars($objet),
            'categorie_id' => $categorie_id,
            'description' => nl2br(htmlspecialchars($description)),
            'pieces_jointes' => $pieces_jointes_uploaded
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $pdo->rollBack();
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur lors de la soumission de la réclamation: ' . $e->getMessage()
    ]);
    
    error_log("Erreur soumission réclamation: " . $e->getMessage());
}
?> 