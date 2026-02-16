<?php
// Create Report API
header('Content-Type: application/json');
require_once '../includes/auth.php';
require_once '../includes/header.php'; // We don't actually use header here, but required for compatibility
require_once '../config/database.php';

// Don't output HTML header
header_remove();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();

// Get JSON input
$data = json_decode(file_get_contents('php://input'), true);

$whatDone = trim($data['what_done'] ?? '');
$result = trim($data['result'] ?? '');
$note = trim($data['note'] ?? '');
$obstacle = trim($data['obstacle'] ?? '');
$reportDate = !empty($data['report_date']) ? $data['report_date'] : date('Y-m-d');

// Validate required fields
if (empty($whatDone)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'What\'s done today is required']);
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportDate)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
    exit;
}

// Check if image was uploaded
$attachmentId = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['image'];

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPEG, PNG, GIF, and WebP images are allowed.']);
        exit;
    }

    // Validate file size (max 5MB)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit.']);
        exit;
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $uniqueName = uniqid('img_' . $reportId . '_', true) . '.' . $extension;
    $uploadPath = __DIR__ . '/../uploads/' . $uniqueName;

    // Create uploads directory if it doesn't exist
    if (!is_dir(__DIR__ . '/../uploads')) {
        mkdir(__DIR__ . '/../uploads', 0755, true);
    }

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
        exit;
    }

    try {
        // Save attachment metadata to database
        $stmt = $pdo->prepare('
            INSERT INTO attachments (report_id, filename, original_filename, file_path, file_size, file_type)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $reportId,
            $uniqueName,
            $file['name'],
            $uploadPath,
            $file['size'],
            $file['type']
        ]);

        $attachmentId = $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Create attachment error: " . $e->getMessage());
        // Don't fail the report submission if image attachment fails
        $attachmentId = null;
    }
}

try {
    // Check if report already exists for today
    $checkStmt = $pdo->prepare('SELECT id FROM reports WHERE user_id = ? AND report_date = ?');
    $checkStmt->execute([$_SESSION['user_id'], $reportDate]);
    $existingReport = $checkStmt->fetch();

    if ($existingReport) {
        // Update existing report
        $stmt = $pdo->prepare('
            UPDATE reports
            SET what_done = ?, result = ?, note = ?, obstacle = ?
            WHERE id = ?
        ');
        $stmt->execute([$whatDone, $result, $note, $obstacle, $existingReport['id']]);

        $message = 'Report updated successfully';
    } else {
        // Create new report
        $stmt = $pdo->prepare('
            INSERT INTO reports (user_id, report_date, what_done, result, note, obstacle)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$_SESSION['user_id'], $reportDate, $whatDone, $result, $note, $obstacle]);

        $message = 'Report submitted successfully';
    }

    echo json_encode([
        'success' => true,
        'message' => $message
    ]);

} catch (PDOException $e) {
    error_log("Create report error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save report. Please try again later.']);
}
?>
