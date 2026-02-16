<?php
// Image Upload API
header('Content-Type: application/json');
require_once '../includes/auth.php';
require_once '../config/database.php';

// Don't output HTML header
header_remove();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();

// Check if report_id is provided
$reportId = !empty($_POST['report_id']) ? (int)$_POST['report_id'] : null;

if (!$reportId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Report ID is required']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No image uploaded or upload error']);
    exit;
}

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

    // Get the attachment ID
    $attachmentId = $pdo->lastInsertId();

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Image uploaded successfully',
        'attachment' => [
            'id' => $attachmentId,
            'filename' => $uniqueName,
            'original_filename' => $file['name'],
            'file_path' => $uploadPath,
            'file_size' => $file['size'],
            'file_type' => $file['type'],
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);

} catch (PDOException $e) {
    error_log("Upload image error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save image information']);
}
?>
