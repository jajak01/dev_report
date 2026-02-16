<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

$currentUser = getCurrentUser();
checkSession();
requireLogin();
requireAdmin();

// Get all reports with pagination
$page = !empty($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = !empty($_GET['limit']) ? (int)$_GET['limit'] : 50;
$sortBy = !empty($_GET['sort_by']) ? $_GET['sort_by'] : 'created_at';
$sortOrder = !empty($_GET['sort_order']) ? $_GET['sort_order'] : 'DESC';

// Get filter values
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';
$search = trim($_GET['search'] ?? '');

try {
    $offset = ($page - 1) * $limit;

    $sql = 'SELECT
        r.*,
        u.username,
        u.full_name,
        u.role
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

    $sql .= " ORDER BY $sortBy $sortOrder LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();

    // Get total count
    $countSql = str_replace(
        ['SELECT r.*, u.username, u.full_name, u.role', 'LIMIT ? OFFSET ?'],
        ['SELECT COUNT(*)', ''],
        $sql
    );

    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute(array_slice($params, 0, count($params) - 2));
    $total = $countStmt->fetchColumn();

} catch (PDOException $e) {
    error_log("Admin dashboard error: " . $e->getMessage());
    $reports = [];
    $total = 0;
}
?>

<div class="admin-header">
    <div class="welcome-message">
        <h1>Admin Dashboard</h1>
        <p>Overview of all developer reports</p>
    </div>
    <div class="admin-info">
        <span class="badge"><?php echo $total; ?> Total Reports</span>
    </div>
</div>

<div class="filters-container">
    <div class="filters-grid">
        <!-- Search -->
        <div class="filter-item">
            <label for="search">
                <i class="fas fa-search"></i>
                Search
            </label>
            <input
                type="text"
                id="search"
                name="search"
                value="<?php echo htmlspecialchars($search); ?>"
                placeholder="Search reports..."
                onkeyup="if(event.key === 'Enter') applyFilters()"
            >
        </div>

        <!-- Date Range -->
        <div class="filter-item">
            <label for="start_date">
                <i class="fas fa-calendar-plus"></i>
                From Date
            </label>
            <input
                type="date"
                id="start_date"
                name="start_date"
                value="<?php echo htmlspecialchars($startDate); ?>"
            >
        </div>

        <div class="filter-item">
            <label for="end_date">
                <i class="fas fa-calendar-minus"></i>
                To Date
            </label>
            <input
                type="date"
                id="end_date"
                name="end_date"
                value="<?php echo htmlspecialchars($endDate); ?>"
            >
        </div>

        <!-- Sort -->
        <div class="filter-item">
            <label for="sort_by">
                <i class="fas fa-sort"></i>
                Sort By
            </label>
            <select id="sort_by" name="sort_by" onchange="applyFilters()">
                <option value="report_date" <?php echo $sortBy === 'report_date' ? 'selected' : ''; ?>>Date</option>
                <option value="created_at" <?php echo $sortBy === 'created_at' ? 'selected' : ''; ?>>Created</option>
                <option value="username" <?php echo $sortBy === 'username' ? 'selected' : ''; ?>>Developer</option>
                <option value="full_name" <?php echo $sortBy === 'full_name' ? 'selected' : ''; ?>>Full Name</option>
            </select>
        </div>

        <div class="filter-item">
            <label for="sort_order">
                <i class="fas fa-arrow-down"></i>
                Order
            </label>
            <select id="sort_order" name="sort_order" onchange="applyFilters()">
                <option value="DESC" <?php echo $sortOrder === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                <option value="ASC" <?php echo $sortOrder === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
            </select>
        </div>
    </div>

    <!-- Export Buttons -->
    <div class="export-buttons">
        <button class="btn btn-secondary" onclick="exportCSV()">
            <i class="fas fa-file-csv"></i>
            Export CSV
        </button>
        <button class="btn btn-secondary" onclick="exportHTML()">
            <i class="fas fa-file-code"></i>
            Export HTML
        </button>
        <button class="btn btn-secondary" onclick="resetFilters()">
            <i class="fas fa-redo"></i>
            Reset Filters
        </button>
    </div>
</div>

<div class="table-container">
    <table class="reports-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Developer</th>
                <th>What's Done Today</th>
                <th>Result</th>
                <th>Note</th>
                <th>Obstacle</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reports)): ?>
                <tr>
                    <td colspan="7" class="text-center">No reports found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($reports as $report): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($report['report_date']); ?></td>
                        <td>
                            <div class="developer-info">
                                <span class="username"><?php echo htmlspecialchars($report['username']); ?></span>
                                <span class="full-name"><?php echo htmlspecialchars($report['full_name']); ?></span>
                            </div>
                        </td>
                        <td class="report-cell"><?php echo htmlspecialchars($report['what_done']); ?></td>
                        <td class="report-cell"><?php echo htmlspecialchars($report['result']); ?></td>
                        <td class="report-cell"><?php echo htmlspecialchars($report['note']); ?></td>
                        <td class="report-cell <?php echo $report['obstacle'] ? 'obstacle-cell' : ''; ?>">
                            <?php echo htmlspecialchars($report['obstacle']); ?>
                        </td>
                        <td>
                            <div class="attachment-cell">
                                <?php if (!empty($report['attachments'])): ?>
                                    <?php foreach ($report['attachments'] as $attachment): ?>
                                        <a href="api/get_image.php?id=<?php echo $attachment['id']; ?>"
                                           target="_blank"
                                           class="view-attachment-btn">
                                            <i class="fas fa-image"></i>
                                            View
                                        </a>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($attachment['original_filename']); ?>
                                        </small>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total > 0): ?>
    <div class="pagination">
        <div class="pagination-info">
            Showing <?php echo (($page - 1) * $limit) + 1; ?> to <?php echo min($page * $limit, $total); ?> of <?php echo $total; ?> reports
        </div>
        <div class="pagination-controls">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>&limit=<?php echo $limit; ?>&start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>&search=<?php echo urlencode($search); ?>&sort_by=<?php echo $sortBy; ?>&sort_order=<?php echo $sortOrder; ?>" class="btn btn-secondary">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
            <?php endif; ?>

            <?php
            $pages = ceil($total / $limit);
            $startPage = max(1, $page - 2);
            $endPage = min($pages, $page + 2);

            for ($i = $startPage; $i <= $endPage; $i++):
            ?>
                <a href="?page=<?php echo $i; ?>&limit=<?php echo $limit; ?>&start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>&search=<?php echo urlencode($search); ?>&sort_by=<?php echo $sortBy; ?>&sort_order=<?php echo $sortOrder; ?>"
                   class="btn btn-secondary <?php echo $i === $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $pages): ?>
                <a href="?page=<?php echo $page + 1; ?>&limit=<?php echo $limit; ?>&start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>&search=<?php echo urlencode($search); ?>&sort_by=<?php echo $sortBy; ?>&sort_order=<?php echo $sortOrder; ?>" class="btn btn-secondary">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<script>
function applyFilters() {
    const search = document.getElementById('search').value;
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    const sortBy = document.getElementById('sort_by').value;
    const sortOrder = document.getElementById('sort_order').value;

    const url = new URL(window.location);
    url.searchParams.set('search', search);
    url.searchParams.set('start_date', startDate);
    url.searchParams.set('end_date', endDate);
    url.searchParams.set('sort_by', sortBy);
    url.searchParams.set('sort_order', sortOrder);
    url.searchParams.set('page', '1');

    window.location.href = url.toString();
}

function resetFilters() {
    window.location.href = '?page=1&limit=50';
}

function exportCSV() {
    const search = document.getElementById('search').value;
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;

    const url = new URL(window.location);
    url.searchParams.set('export', 'csv');
    url.searchParams.set('search', search);
    url.searchParams.set('start_date', startDate);
    url.searchParams.set('end_date', endDate);

    window.location.href = url.toString();
}

function exportHTML() {
    const search = document.getElementById('search').value;
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;

    const url = new URL(window.location);
    url.searchParams.set('export', 'html');
    url.searchParams.set('search', search);
    url.searchParams.set('start_date', startDate);
    url.searchParams.set('end_date', endDate);

    window.location.href = url.toString();
}
</script>

<?php require_once '../includes/footer.php'; ?>
