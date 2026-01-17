<?php
session_start();
include_once 'config.php';

// Simple routing
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Check if user is logged in
$is_logged_in = isLoggedIn();
$current_user = $is_logged_in ? getCurrentUser() : null;

// Redirect logic
if (!$is_logged_in && !in_array($page, ['home', 'login', 'register'])) {
    header('Location: index.php?page=login');
    exit();
}

if ($is_logged_in && in_array($page, ['login', 'register'])) {
    if ($current_user['is_admin']) {
        header('Location: index.php?page=admin-dashboard');
    } else {
        header('Location: index.php?page=user-dashboard');
    }
    exit();
}

// Handle logout
if ($action == 'logout') {
    logout();
    header('Location: index.php?page=home');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center w-100">
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-book-open"></i>
                    <?php echo APP_NAME; ?>
                </a>
                
                <button class="navbar-toggler d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" style="border: none; background: none; padding: var(--space-2);">
                    <i class="fas fa-bars" style="color: var(--gray-600);"></i>
                </button>
                
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <?php if ($is_logged_in): ?>
                            <?php if ($current_user['is_admin']): ?>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo ($page == 'admin-dashboard') ? 'active' : ''; ?>" href="index.php?page=admin-dashboard">
                                        <i class="fas fa-tachometer-alt"></i>Dashboard
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo ($page == 'manage-books') ? 'active' : ''; ?>" href="index.php?page=manage-books">
                                        <i class="fas fa-book"></i>Manage Books
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo ($page == 'manage-users') ? 'active' : ''; ?>" href="index.php?page=manage-users">
                                        <i class="fas fa-users"></i>Manage Users
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo ($page == 'borrowing-history') ? 'active' : ''; ?>" href="index.php?page=borrowing-history">
                                        <i class="fas fa-history"></i>Borrowing History
                                    </a>
                                </li>
                            <?php else: ?>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo ($page == 'user-dashboard') ? 'active' : ''; ?>" href="index.php?page=user-dashboard">
                                        <i class="fas fa-tachometer-alt"></i>Dashboard
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo ($page == 'browse-books') ? 'active' : ''; ?>" href="index.php?page=browse-books">
                                        <i class="fas fa-search"></i>Browse Books
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo ($page == 'my-borrowings') ? 'active' : ''; ?>" href="index.php?page=my-borrowings">
                                        <i class="fas fa-book-reader"></i>My Borrowings
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($page == 'browse-books') ? 'active' : ''; ?>" href="index.php?page=browse-books">
                                    <i class="fas fa-search"></i>Browse Books
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                    
                    <ul class="navbar-nav">
                        <?php if ($is_logged_in): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-user"></i><?php echo htmlspecialchars($current_user['name']); ?>
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="index.php?page=profile">
                                        <i class="fas fa-user-edit"></i>Profile
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="index.php?action=logout">
                                        <i class="fas fa-sign-out-alt"></i>Logout
                                    </a></li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($page == 'login') ? 'active' : ''; ?>" href="index.php?page=login">
                                    <i class="fas fa-sign-in-alt"></i>Login
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($page == 'register') ? 'active' : ''; ?>" href="index.php?page=register">
                                    <i class="fas fa-user-plus"></i>Register
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container-fluid py-4">
        <?php
        // Include the appropriate page
        switch ($page) {
            case 'home':
                include 'pages/home.php';
                break;
            case 'login':
                include 'pages/login.php';
                break;
            case 'register':
                include 'pages/register.php';
                break;
            case 'admin-dashboard':
                if ($current_user['is_admin']) {
                    include 'pages/admin/dashboard.php';
                } else {
                    include 'pages/403.php';
                }
                break;
            case 'user-dashboard':
                if (!$current_user['is_admin']) {
                    include 'pages/user/dashboard.php';
                } else {
                    include 'pages/admin/dashboard.php';
                }
                break;
            case 'manage-books':
                if ($current_user['is_admin']) {
                    include 'pages/admin/manage-books.php';
                } else {
                    include 'pages/403.php';
                }
                break;
            case 'add-book':
                if ($current_user['is_admin']) {
                    include 'pages/admin/add-book.php';
                } else {
                    include 'pages/403.php';
                }
                break;
            case 'edit-book':
                if ($current_user['is_admin']) {
                    include 'pages/admin/edit-book.php';
                } else {
                    include 'pages/403.php';
                }
                break;
            case 'manage-users':
                if ($current_user['is_admin']) {
                    include 'pages/admin/manage-users.php';
                } else {
                    include 'pages/403.php';
                }
                break;
            case 'edit-user':
                if ($current_user['is_admin']) {
                    include 'pages/admin/edit-user.php';
                } else {
                    include 'pages/403.php';
                }
                break;
            case 'borrowing-history':
                if ($current_user['is_admin']) {
                    include 'pages/admin/borrowing-history.php';
                } else {
                    include 'pages/403.php';
                }
                break;
            case 'overdue-books':
                if ($current_user['is_admin']) {
                    include 'pages/admin/overdue-books.php';
                } else {
                    include 'pages/403.php';
                }
                break;
            case 'browse-books':
                include 'pages/browse-books.php';
                break;
            case 'book-details':
                include 'pages/book-details.php';
                break;
            case 'my-borrowings':
                include 'pages/user/my-borrowings.php';
                break;
            case 'profile':
                include 'pages/profile.php';
                break;
            default:
                include 'pages/404.php';
                break;
        }
        ?>
    </main>

    <!-- Footer -->
    <footer class="bg-dark text-light py-6 mt-8">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="text-light"><?php echo APP_NAME; ?></h5>
                    <p class="mb-0 text-muted">Your digital library management solution</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0 text-muted">Version <?php echo APP_VERSION; ?></p>
                    <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> Mobile Library. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="js/app.js"></script>
</body>
</html>

