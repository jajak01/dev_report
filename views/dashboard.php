<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

$currentUser = getCurrentUser();
checkSession();
requireLogin();
requireDeveloper();

// Check if there's a report for today
$today = date('Y-m-d');
$stmt = $pdo->prepare('SELECT * FROM reports WHERE user_id = ? AND report_date = ?');
$stmt->execute([$currentUser['id'], $today]);
$existingReport = $stmt->fetch();

// Handle form submission
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $whatDone = trim($_POST['what_done'] ?? '');
    $result = trim($_POST['result'] ?? '');
    $note = trim($_POST['note'] ?? '');
    $obstacle = trim($_POST['obstacle'] ?? '');

    if (empty($whatDone)) {
        $message = 'What\'s done today is required';
        $messageType = 'error';
    } else {
        try {
            // Check if report already exists
            $checkStmt = $pdo->prepare('SELECT id FROM reports WHERE user_id = ? AND report_date = ?');
            $checkStmt->execute([$currentUser['id'], $today]);
            $existing = $checkStmt->fetch();

            if ($existing) {
                // Update
                $updateStmt = $pdo->prepare('
                    UPDATE reports
                    SET what_done = ?, result = ?, note = ?, obstacle = ?
                    WHERE id = ?
                ');
                $updateStmt->execute([$whatDone, $result, $note, $obstacle, $existing['id']]);
                $message = 'Report updated successfully';
            } else {
                // Create new
                $insertStmt = $pdo->prepare('
                    INSERT INTO reports (user_id, report_date, what_done, result, note, obstacle)
                    VALUES (?, ?, ?, ?, ?, ?)
                ');
                $insertStmt->execute([$currentUser['id'], $today, $whatDone, $result, $note, $obstacle]);
                $message = 'Report submitted successfully';
            }
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to save report: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get user's reports
$userReports = [];
$stmt = $pdo->prepare('
    SELECT r.*, u.full_name
    FROM reports r
    INNER JOIN users u ON r.user_id = u.id
    WHERE r.user_id = ?
    ORDER BY r.report_date DESC
    LIMIT 10
');
$stmt->execute([$currentUser['id']]);
$userReports = $stmt->fetchAll();

// Get user's attachments
$attachments = [];
if (!empty($userReports)) {
    $reportIds = array_column($userReports, 'id');
    $placeholders = str_repeat('?,', count($reportIds) - 1) . '?';
    $attachmentStmt = $pdo->prepare("
        SELECT a.*, r.report_date
        FROM attachments a
        INNER JOIN reports r ON a.report_id = r.id
        WHERE a.report_id IN ($placeholders)
    ");
    $attachmentStmt->execute($reportIds);
    $allAttachments = $attachmentStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($allAttachments as $attachment) {
        $reports[$attachment['report_id'] - 1]['attachments'][] = $attachment;
    }
}
?>

<div class="dashboard-header">
    <div class="welcome-message">
        <h1>Welcome, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</h1>
        <p>Developer IT Dashboard</p>
    </div>
    <div class="date-display">
        <i class="fas fa-calendar-alt"></i>
        <?php echo date('l, F j, Y'); ?>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <span><?php echo htmlspecialchars($message); ?></span>
    </div>
<?php endif; ?>

<div class="dashboard-grid">
    <!-- Report Form -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-file-alt"></i>
            <h2><?php echo $existingReport ? 'Update Today\'s Report' : 'Submit Daily Report'; ?></h2>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="what_done">
                        <i class="fas fa-tasks"></i>
                        What's done today <span class="required">*</span>
                    </label>
                    <textarea
                        id="what_done"
                        name="what_done"
                        rows="4"
                        required
                        placeholder="Describe what you've accomplished today..."
                    ><?php echo isset($_POST['what_done']) ? htmlspecialchars($_POST['what_done']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="result">
                        <i class="fas fa-check-double"></i>
                        Result
                    </label>
                    <textarea
                        id="result"
                        name="result"
                        rows="2"
                        placeholder="Describe the outcomes or results..."
                    ><?php echo isset($_POST['result']) ? htmlspecialchars($_POST['result']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="note">
                        <i class="fas fa-sticky-note"></i>
                        Note
                    </label>
                    <textarea
                        id="note"
                        name="note"
                        rows="2"
                        placeholder="Any additional notes..."
                    ><?php echo isset($_POST['note']) ? htmlspecialchars($_POST['note']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="obstacle">
                        <i class="fas fa-exclamation-triangle"></i>
                        Obstacle
                    </label>
                    <textarea
                        id="obstacle"
                        name="obstacle"
                        rows="2"
                        placeholder="Any obstacles or blockers..."
                    ><?php echo isset($_POST['obstacle']) ? htmlspecialchars($_POST['obstacle']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image">
                        <i class="fas fa-image"></i>
                        Attach Image (Optional)
                    </label>
                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept="image/jpeg,image/png,image/gif,image/webp"
                        class="form-control-file"
                        onchange="previewImage(this)"
                    >
                    <small class="form-text text-muted">
                        Max file size: 5MB. Supported formats: JPEG, PNG, GIF, WebP
                    </small>
                    <div id="image-preview" class="image-preview-container"></div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i>
                    <?php echo $existingReport ? 'Update Report' : 'Submit Report'; ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Recent Reports -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-history"></i>
            <h2>Recent Reports</h2>
        </div>
        <div class="card-body">
            <?php if (empty($userReports)): ?>
                <p class="text-muted">No reports submitted yet.</p>
            <?php else: ?>
                <div class="reports-list">
                    <?php foreach ($userReports as $report): ?>
                        <div class="report-item">
                            <div class="report-date">
                                <i class="fas fa-calendar"></i>
                                <?php echo htmlspecialchars($report['report_date']); ?>
                            </div>
                            <div class="report-content">
                                <p class="report-what-done"><?php echo htmlspecialchars($report['what_done']); ?></p>
                                <?php if ($report['result']): ?>
                                    <p class="report-result"><strong>Result:</strong> <?php echo htmlspecialchars($report['result']); ?></p>
                                <?php endif; ?>
                                <?php if ($report['obstacle']): ?>
                                    <p class="report-obstacle"><strong>Obstacle:</strong> <?php echo htmlspecialchars($report['obstacle']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
