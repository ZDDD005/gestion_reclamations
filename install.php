<?php
// Script d'installation de l'application
if (file_exists('includes/config.php')) {
    die("L'application est déjà installée.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = $_POST['db_host'] ?? 'localhost';
    $db_name = $_POST['db_name'] ?? 'gestion_reclamations1';
    $db_user = $_POST['db_user'] ?? 'root';
    $db_pass = $_POST['db_pass'] ?? '';
    
    // Test de connexion à la base de données
    try {
        $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Création de la base de données
        $pdo->exec("CREATE DATABASE IF NOT EXISTS $db_name");
        $pdo->exec("USE $db_name");
        
        // Lecture et exécution du fichier SQL
        $sql = file_get_contents('DB.SQL');
        // Supprimer l'insertion du compte admin dans le SQL
        $sql = preg_replace("/INSERT INTO users \(nom, email, password, role\) VALUES \([^;]+\);/", '', $sql);
        $pdo->exec($sql);

        // Insertion du compte administrateur avec mot de passe hashé
        $password_hash = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Administrateur', 'admin5@gmail.com', $password_hash, 'admin']);

        // Création du fichier config.php
        $config_content = "<?php
session_start();

// Configuration de la base de données
define('DB_HOST', '$db_host');
define('DB_NAME', '$db_name');
define('DB_USER', '$db_user');
define('DB_PASS', '$db_pass');

// Connexion à la base de données
try {
    \$pdo = new PDO(\"mysql:host=\" . DB_HOST . \";dbname=\" . DB_NAME, DB_USER, DB_PASS);
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException \$e) {
    die(\"Erreur de connexion: \" . \$e->getMessage());
}

// Fonction de redirection
function redirect(\$url) {
    header(\"Location: \$url\");
    exit();
}

// Vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset(\$_SESSION['user_id']);
}

// Vérifier le rôle de l'utilisateur
function hasRole(\$role) {
    return isset(\$_SESSION['user_role']) && \$_SESSION['user_role'] === \$role;
}

// Obtenir l'utilisateur connecté
function getCurrentUser() {
    if (isset(\$_SESSION['user_id'])) {
        return [
            'id' => \$_SESSION['user_id'],
            'nom' => \$_SESSION['user_nom'],
            'email' => \$_SESSION['user_email'],
            'role' => \$_SESSION['user_role']
        ];
    }
    return null;
}
?>";
        
        file_put_contents('includes/config.php', $config_content);
        
        // Création du dossier uploads
        if (!is_dir('uploads')) {
            mkdir('uploads', 0755, true);
        }
        
        $success = "Installation réussie ! Vous pouvez maintenant vous connecter avec admin@organisation.com / password";
        
    } catch (PDOException $e) {
        $error = "Erreur de connexion à la base de données: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Gestion des Réclamations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <h2 class="text-center mb-4">Installation</h2>
                        
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success">
                                <?= $success ?>
                                <div class="mt-3">
                                    <a href="login.php" class="btn btn-primary">Se connecter</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger"><?= $error ?></div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="db_host" class="form-label">Hôte MySQL</label>
                                    <input type="text" class="form-control" id="db_host" name="db_host" value="localhost" required>
                                </div>
                                <div class="mb-3">
                                    <label for="db_name" class="form-label">Nom de la base de données</label>
                                    <input type="text" class="form-control" id="db_name" name="db_name" value="gestion_reclamations" required>
                                </div>
                                <div class="mb-3">
                                    <label for="db_user" class="form-label">Utilisateur MySQL</label>
                                    <input type="text" class="form-control" id="db_user" name="db_user" value="root" required>
                                </div>
                                <div class="mb-3">
                                    <label for="db_pass" class="form-label">Mot de passe MySQL</label>
                                    <input type="password" class="form-control" id="db_pass" name="db_pass">
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Installer</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>