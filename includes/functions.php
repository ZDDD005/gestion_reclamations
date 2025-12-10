<?php
// Fonctions utilitaires pour l'application

function getStatutBadge($statut) {
    $badges = [
        'nouvelle' => 'badge bg-primary',
        'en_cours' => 'badge bg-warning',
        'en_attente' => 'badge bg-info',
        'resolue' => 'badge bg-success',
        'fermee' => 'badge bg-secondary'
    ];
    return $badges[$statut] ?? 'badge bg-secondary';
}

function getStatutText($statut) {
    $textes = [
        'nouvelle' => 'Nouvelle',
        'en_cours' => 'En cours',
        'en_attente' => 'En attente',
        'resolue' => 'Résolue',
        'fermee' => 'Fermée'
    ];
    return $textes[$statut] ?? $statut;
}

function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}

function uploadFile($file, $reclamation_id) {
    global $pdo;
    
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileName = time() . '_' . basename($file['name']);
    $filePath = $uploadDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        $stmt = $pdo->prepare("INSERT INTO pieces_jointes (reclamation_id, nom_fichier, chemin_fichier, type_fichier, taille) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$reclamation_id, $file['name'], $filePath, $file['type'], $file['size']]);
        return true;
    }
    
    return false;
}
?>