<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

if (isLoggedIn()) {
    header('Location: /' . ($currentUser['role'] === 'administrator' ? 'admin_dashboard.php' : 'dashboard.php'));
    exit;
}

// Handle login request
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Set up cURL for API call
    $ch = curl_init();

    $data = json_encode([
        'username' => $_POST['username'] ?? '',
        'password' => $_POST['password'] ?? ''
    ]);

    curl_setopt($ch, CURLOPT_URL, 'http://localhost/api/login.php');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($data)
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $result = json_decode($response, true);
        if ($result['success']) {
            // Login successful, redirect
            header('Location: /' . ($result['user']['role'] === 'administrator' ? 'admin_dashboard.php' : 'dashboard.php'));
            exit;
        } else {
            $error = $result['message'] ?? 'Login failed';
        }
    } else {
        $error = 'Server error. Please try again later.';
    }
}
?>

<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <i class="fas fa-chart-line"></i>
            <h2>DevReport Login</h2>
            <p>Developer Reporting System</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Login successful! Redirecting...</span>
            </div>
        <?php endif; ?>

        <form class="login-form" method="POST" action="">
            <div class="form-group">
                <label for="username">
                    <i class="fas fa-user"></i>
                    Username
                </label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                    placeholder="Enter your username"
                    autocomplete="username"
                    value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                >
            </div>

            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i>
                    Password
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    placeholder="Enter your password"
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-sign-in-alt"></i>
                Login
            </button>
        </form>

        <div class="login-info">
            <div class="info-item">
                <i class="fas fa-code"></i>
                <div>
                    <strong>Developer:</strong><br>
                    Username: dev<br>
                    Password: dev123
                </div>
            </div>
            <div class="info-item">
                <i class="fas fa-user-shield"></i>
                <div>
                    <strong>Administrator:</strong><br>
                    Username: admin<br>
                    Password: admin123
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
