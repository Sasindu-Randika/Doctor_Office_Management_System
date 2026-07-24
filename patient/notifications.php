<?php
// patient/notifications.php - Patient Notifications View
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Get notifications with pagination
$page = (int)($_GET['page'] ?? 1);
$recordsPerPage = 10;

// Get total count
$stmt = $db->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ?");
$stmt->execute([$patientId]);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get notifications
$sql = "
    SELECT * FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute([$patientId]);
$notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications | DocManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="d-flex">
        <?php require_once '../includes/patient_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">My Notifications</span>
                </div>
            </nav>
            
            <?php if ($message): ?>
                <div class="container mt-3">
                    <div class="alert alert-<?php echo $message['type'] === 'error' ? 'danger' : $message['type']; ?> alert-dismissible fade show">
                        <?php echo $message['message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="container py-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Notifications</h5>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary" onclick="markAllRead()">Mark All Read</button>
                        <button class="btn btn-outline-secondary" onclick="clearAll()">Clear All</button>
                    </div>
                </div>
                
                <?php if (empty($notifications)): ?>
                    <div class="card shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fa fa-bell-slash fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No notifications</h5>
                            <p class="text-muted">You don't have any notifications yet.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card shadow-sm">
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php foreach ($notifications as $notification): ?>
                                <div class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                        <small class="text-muted"><?php echo formatDateTime($notification['created_at']); ?></small>
                                    </div>
                                    <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small>
                                            <?php
                                            $typeClass = match($notification['type']) {
                                                'email' => 'text-primary',
                                                'sms' => 'text-info',
                                                'system' => 'text-secondary',
                                                default => 'text-secondary'
                                            };
                                            ?>
                                            <i class="fa fa-<?php echo $notification['type'] === 'email' ? 'envelope' : ($notification['type'] === 'sms' ? 'sms' : 'bell'); ?> <?php echo $typeClass; ?> me-1"></i>
                                            <?php echo ucfirst($notification['type']); ?>
                                        </small>
                                        <div>
                                            <?php
                                            $statusClass = match($notification['status']) {
                                                'sent' => 'bg-success',
                                                'pending' => 'bg-warning text-dark',
                                                'failed' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($notification['status']); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                    <nav aria-label="Page navigation" class="mt-3">
                        <ul class="pagination justify-content-center">
                            <?php if ($pagination['has_prev']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>">Previous</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($pagination['has_next']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
    <script>
        function markAllRead() {
            if (!confirm('Mark all notifications as read?')) return;
            
            const formData = new FormData();
            formData.append('action', 'mark_all_read');
            
            showLoading();
            fetch('../api/patient_actions.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        showToast('success', 'All notifications marked as read');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast('error', data.message || 'Operation failed');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to mark notifications as read.');
                });
        }
        
        function clearAll() {
            if (!confirm('Clear all notifications? This action cannot be undone.')) return;
            
            const formData = new FormData();
            formData.append('action', 'clear_all');
            
            showLoading();
            fetch('../api/patient_actions.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        showToast('success', 'All notifications cleared');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast('error', data.message || 'Operation failed');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to clear notifications.');
                });
        }
    </script>
</body>
</html>


