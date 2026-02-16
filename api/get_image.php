<?php
// Get Image API
require_once '../includes/auth.php';
require_once '../config/database.php';

// Don't output HTML header
header_remove();

requireAdmin();

$attachmentId = !empty($_GET['id']) ? (int)$_GET['id'] : null;

if (!$attachmentId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Attachment ID is required']);
    exit;
}

try {
    $stmt = $pdo->prepare('
        SELECT a.*,
               r.user_id,
               u.username,
               u.full_name,
               r.report_date
        FROM attachments a
        INNER JOIN reports r ON a.report_id = r.id
        INNER JOIN users u ON r.user_id = u.id
        WHERE a.id = ?
    ');
    $stmt->execute([$attachmentId]);
    $attachment = $stmt->fetch();

    if (!$attachment) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Attachment not found']);
        exit;
    }

    // Check if file exists
    if (!file_exists($attachment['file_path'])) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Image file not found']);
        exit;
    }

    // Get file size
    $fileSize = filesize($attachment['file_path']);

    // Set appropriate headers based on file type
    $mimeType = mime_content_type($attachment['file_path']);
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . $fileSize);
    header('Content-Disposition: inline; filename="' . $attachment['original_filename'] . '"');
    header('Cache-Control: public, max-age=86400');

    // Output file content
    readfile($attachment['file_path']);
    exit;

} catch (PDOException $e) {
    error_log("Get image error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to retrieve image']);
}
?>
