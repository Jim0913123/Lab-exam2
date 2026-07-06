<?php
require_once 'security.php';
require_once 'db.php';

require_login();
send_security_headers();
log_activity('view_activity_log', 'Viewed activity log.');

$page = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1);
$per_page = 50;
$offset = ($page - 1) * $per_page;
$total = 0;
$result = null;

try {
    $count_result = mysqli_query($conn, 'SELECT COUNT(*) AS cnt FROM activity_log');
    $total = (int)mysqli_fetch_assoc($count_result)['cnt'];
} catch (mysqli_sql_exception $e) {
    $total = 0;
}

$total_pages = max(1, (int)ceil($total / $per_page));

try {
    $stmt = mysqli_prepare(
        $conn,
        'SELECT id, user_id, username, action, details, ip_address, created_at
         FROM activity_log
         ORDER BY id DESC
         LIMIT ? OFFSET ?'
    );
    mysqli_stmt_bind_param($stmt, 'ii', $per_page, $offset);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} catch (mysqli_sql_exception $e) {
    $result = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Log — Student Record Manager</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<a class="skip-link" href="#main-content">Skip to main content</a>

<nav class="navbar" aria-label="Main navigation">
    <div class="navbar-inner">
        <a href="dashboard.php" class="navbar-brand">&#x1F393; SRM</a>
        <div class="navbar-links">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="logout.php" class="nav-link nav-link-logout">Log out</a>
        </div>
    </div>
</nav>

<main id="main-content">
    <div class="wrapper">
        <div class="page-header">
            <h2>Activity Log</h2>
            <p><a href="dashboard.php">&larr; Back to dashboard</a></p>
        </div>

        <div class="card">
            <div class="table-container">
                <table class="table-responsive">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>IP Address</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && mysqli_num_rows($result) > 0):
                            while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td data-label="User"><?php echo h($row['username']); ?></td>
                            <td data-label="Action"><span class="badge badge-primary"><?php echo h($row['action']); ?></span></td>
                            <td data-label="Details"><?php echo h($row['details']); ?></td>
                            <td data-label="IP Address"><code style="font-size:0.8125rem"><?php echo h($row['ip_address']); ?></code></td>
                            <td data-label="Timestamp"><?php echo h($row['created_at']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="5" class="table-empty">
                                <p>No activity logged yet.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                <span class="pagination-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?> (<?php echo $total; ?> entries)</span>
                <span>
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>">&larr; Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>">Next &rarr;</a>
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </div>
</main>

</body>
</html>
