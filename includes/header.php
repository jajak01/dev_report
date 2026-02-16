<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Developer Reporting System</title>
    <link rel="stylesheet" href="/styles/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-chart-line"></i>
                    <h1>DevReport</h1>
                </div>
                <nav class="nav">
                    <?php if (isLoggedIn()): ?>
                        <span class="user-info">
                            <i class="fas fa-user-circle"></i>
                            <?php echo htmlspecialchars($currentUser['full_name'] ?? 'User'); ?>
                            <span class="role-badge <?php echo $currentUser['role'] ?? 'developer'; ?>">
                                <?php echo strtoupper($currentUser['role'] ?? 'DEVELOPER'); ?>
                            </span>
                        </span>
                        <div class="nav-links">
                            <?php if ($currentUser['role'] === 'administrator'): ?>
                                <a href="/admin_dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                            <?php else: ?>
                                <a href="/dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-home"></i> Dashboard
                                </a>
                            <?php endif; ?>
                            <a href="/api/logout.php" class="btn btn-danger">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    <?php else: ?>
                        <a href="/login.php" class="btn btn-primary">Login</a>
                    <?php endif; ?>
                </nav>
            </div>
        </header>
        <main class="main-content">
