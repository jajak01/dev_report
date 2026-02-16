<?php
// Get Reports API with search, filter, and export options
header('Content-Type: application/json');
require_once '../includes/auth.php';
require_once '../includes/header.php'; // Not used, but required for compatibility
require_once '../config/database.php';

requireAdmin();

// Check for export parameter
$export = $_GET['export'] ?? '';

if ($export === 'csv') {
    exportToCSV();
    exit;
}

if ($export === 'html') {
    exportToHTML();
    exit;
}

// Handle regular API request with search/filter
try {
    // Get filter parameters
    $startDate = !empty($_GET['start_date']) ? $_GET['start_date'] : null;
    $endDate = !empty($_GET['end_date']) ? $_GET['end_date'] : null;
    $search = trim($_GET['search'] ?? '');
    $sortBy = $_GET['sort_by'] ?? 'created_at';
    $sortOrder = $_GET['sort_order'] ?? 'DESC';

    // Build base query
    $sql = 'SELECT
        r.id,
        r.user_id,
        r.report_date,
        r.what_done,
        r.result,
        r.note,
        r.obstacle,
        r.created_at,
        u.username,
        u.full_name,
        u.role
        FROM reports r
        INNER JOIN users u ON r.user_id = u.id
        WHERE 1=1';

    // Get attachment data for each report
    $attachments = [];

    $params = [];

    // Add date filters
    if ($startDate) {
        $sql .= ' AND r.report_date >= ?';
        $params[] = $startDate;
    }

    if ($endDate) {
        $sql .= ' AND r.report_date <= ?';
        $params[] = $endDate;
    }

    // Add search
    if ($search) {
        $sql .= ' AND (
            r.what_done ILIKE ? OR
            r.result ILIKE ? OR
            r.note ILIKE ? OR
            r.obstacle ILIKE ? OR
            u.username ILIKE ? OR
            u.full_name ILIKE ?
        )';
        $searchTerm = "%$search%";
        $params = array_merge($params, array_fill(0, 6, $searchTerm));
    }

    // Add sort
    $allowedSort = ['report_date', 'created_at', 'username', 'full_name'];
    $sortBy = in_array($sortBy, $allowedSort) ? $sortBy : 'created_at';
    $sortOrder = in_array($sortOrder, ['ASC', 'DESC']) ? $sortOrder : 'DESC';

    $sql .= " ORDER BY $sortBy $sortOrder";

    // Add limit for pagination
    $limit = !empty($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $page = !empty($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $limit;

    $sql .= ' LIMIT ? OFFSET ?';
    $params[] = $limit;
    $params[] = $offset;

    // Execute query
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();

    // Get attachment data for each report
    if (!empty($reports)) {
        $reportIds = array_column($reports, 'id');
        $placeholders = str_repeat('?,', count($reportIds) - 1) . '?';
        $attachmentStmt = $pdo->prepare("
            SELECT id, report_id, filename, original_filename, file_size, file_type, created_at
            FROM attachments
            WHERE report_id IN ($placeholders)
            ORDER BY report_id, created_at
        ");
        $attachmentStmt->execute($reportIds);
        $allAttachments = $attachmentStmt->fetchAll(PDO::FETCH_ASSOC);

        // Organize attachments by report ID
        foreach ($allAttachments as $attachment) {
            $reports[$attachment['report_id'] - 1]['attachments'][] = $attachment;
        }
    }

    // Get total count for pagination
    $countSql = str_replace(['SELECT r.id, r.user_id, r.report_date, r.what_done, r.result, r.note, r.obstacle, r.created_at, u.username, u.full_name, u.role'], 'SELECT COUNT(*)', $sql);
    $countSql = preg_replace('/LIMIT \? OFFSET \?$/', '', $countSql);

    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute(array_slice($params, 0, count($params) - 2));
    $total = $countStmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'reports' => $reports,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ],
        'filters' => [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'search' => $search
        ]
    ]);

} catch (PDOException $e) {
    error_log("Get reports error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to fetch reports']);
}

// Export to CSV function
function exportToCSV() {
    require_once '../config/database.php';

    $startDate = $_GET['start_date'] ?? '';
    $endDate = $_GET['end_date'] ?? '';
    $search = trim($_GET['search'] ?? '');

    $sql = 'SELECT
        r.report_date,
        u.username,
        u.full_name,
        r.what_done,
        r.result,
        r.note,
        r.obstacle
        FROM reports r
        INNER JOIN users u ON r.user_id = u.id
        WHERE 1=1';

    $params = [];

    if ($startDate) {
        $sql .= ' AND r.report_date >= ?';
        $params[] = $startDate;
    }

    if ($endDate) {
        $sql .= ' AND r.report_date <= ?';
        $params[] = $endDate;
    }

    if ($search) {
        $sql .= ' AND (
            r.what_done ILIKE ? OR
            r.result ILIKE ? OR
            r.note ILIKE ? OR
            r.obstacle ILIKE ? OR
            u.username ILIKE ? OR
            u.full_name ILIKE ?
        )';
        $searchTerm = "%$search%";
        $params = array_merge($params, array_fill(0, 6, $searchTerm));
    }

    $sql .= ' ORDER BY r.report_date DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();

    // Set headers
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="reports_export_' . date('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Open output stream
    $output = fopen('php://output', 'w');

    // Add BOM for Excel UTF-8 compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Add CSV header
    fputcsv($output, ['Date', 'Username', 'Full Name', 'What\'s Done Today', 'Result', 'Note', 'Obstacle']);

    // Add data rows
    foreach ($reports as $report) {
        fputcsv($output, [
            $report['report_date'],
            $report['username'],
            $report['full_name'],
            $report['what_done'],
            $report['result'],
            $report['note'],
            $report['obstacle']
        ]);
    }

    fclose($output);
    exit;
}

// Export to HTML function
function exportToHTML() {
    require_once '../config/database.php';

    $startDate = $_GET['start_date'] ?? '';
    $endDate = $_GET['end_date'] ?? '';
    $search = trim($_GET['search'] ?? '');

    $sql = 'SELECT
        r.report_date,
        u.username,
        u.full_name,
        r.what_done,
        r.result,
        r.note,
        r.obstacle
        FROM reports r
        INNER JOIN users u ON r.user_id = u.id
        WHERE 1=1';

    $params = [];

    if ($startDate) {
        $sql .= ' AND r.report_date >= ?';
        $params[] = $startDate;
    }

    if ($endDate) {
        $sql .= ' AND r.report_date <= ?';
        $params[] = $endDate;
    }

    if ($search) {
        $sql .= ' AND (
            r.what_done ILIKE ? OR
            r.result ILIKE ? OR
            r.note ILIKE ? OR
            r.obstacle ILIKE ? OR
            u.username ILIKE ? OR
            u.full_name ILIKE ?
        )';
        $searchTerm = "%$search%";
        $params = array_merge($params, array_fill(0, 6, $searchTerm));
    }

    $sql .= ' ORDER BY r.report_date DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();

    // Set headers
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="reports_export_' . date('Y-m-d') . '.html"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Build HTML
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Reports Export</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
        </style>
    </head>
    <body>
        <h1>Reports Export - ' . date('Y-m-d') . '</h1>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>What\'s Done Today</th>
                    <th>Result</th>
                    <th>Note</th>
                    <th>Obstacle</th>
                </tr>
            </thead>
            <tbody>';

    foreach ($reports as $report) {
        echo '<tr>
            <td>' . htmlspecialchars($report['report_date']) . '</td>
            <td>' . htmlspecialchars($report['username']) . '</td>
            <td>' . htmlspecialchars($report['full_name']) . '</td>
            <td>' . htmlspecialchars($report['what_done']) . '</td>
            <td>' . htmlspecialchars($report['result']) . '</td>
            <td>' . htmlspecialchars($report['note']) . '</td>
            <td>' . htmlspecialchars($report['obstacle']) . '</td>
        </tr>';
    }

    echo '</tbody></table></body></html>';

    exit;
}
?>
