<?php
$user = getCurrentUser();
?>
<nav class="navbar navbar-expand-lg navbar-modern">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
             Gestion des Réclamations
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" 
                       href="dashboard.php">
                       📊 Tableau de bord
                    </a>
                </li>
                <?php if (hasRole('reclamant')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'reclamations.php' ? 'active' : '' ?>" 
                           href="reclamations.php">
                           📝 Mes réclamations
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (hasRole('gestionnaire') || hasRole('admin')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'gestion_reclamations.php' ? 'active' : '' ?>" 
                           href="gestion_reclamations.php">
                           🛠️ Gestion des réclamations
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (hasRole('admin')): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            ⚙️ Administration
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="utilisateurs.php">👥 Utilisateurs</a></li>
                            <li><a class="dropdown-item" href="categories.php">📂 Catégories</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                        <div class="user-avatar me-2">
                            <div class="avatar-placeholder">
                                <?= strtoupper(substr($user['nom'], 0, 1)) ?>
                            </div>
                        </div>
                        <div class="me-2">
                            <strong><?= $user['nom'] ?></strong>
                            <small class="d-block text-muted"><?= $user['role'] ?></small>
                        </div>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="logout.php">🚪 Déconnexion</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<style>
.user-avatar {
    display: flex;
    align-items: center;
}

.avatar-placeholder {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--p), var(--s));
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--w);
    font-weight: 700;
    font-size: 1.1rem;
    box-shadow: 0 4px 12px rgba(67, 97, 238, 0.3);
}
</style>

<!-- Apply dashboard background globally for pages that include this header -->
<style>
  /* fallback variables if not defined by css/style.css */
  :root { --p: #4361ee; --s: #92dae7; --w: #ffffff; }
  body { background: #f7f8fbff !important; min-height: 100vh; }
  /* ensure content has readable background */
  .container, .card, .card-body { background-clip: padding-box; }
</style>
</style>