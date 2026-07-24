<?php
// admin/notifications.php - Admin Notifications Management
require_once '../config.php';
require_once '../includes/mailer.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete_notification') {
        $notificationId = (int)($_POST['notification_id'] ?? 0);
        if ($notificationId > 0) {
            $db->prepare("DELETE FROM notifications WHERE id = ?")->execute([$notificationId]);
            setMessage('Notification cancelled/deleted successfully!', 'success');
        }
        redirectTo('admin/notifications.php');
    }
    
    if ($action === 'send_notification') {
        $recipientStr = $_POST['user_id'] ?? '';
        $title = sanitizeInput($_POST['title'] ?? '');
        $messageText = sanitizeInput($_POST['message'] ?? '');
        $type = sanitizeInput($_POST['type'] ?? '');
        $scheduledAt = $_POST['scheduled_at'] ?? null;
        if (empty($scheduledAt)) $scheduledAt = null;
        
        if (empty($recipientStr) || empty($title) || empty($messageText) || empty($type)) {
            setMessage('All fields are required.', 'error');
        } else {
            try {
                $db->beginTransaction();
                $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, scheduled_at) VALUES (?, ?, ?, ?, ?)");
                
                $targetUsers = [];
                if ($recipientStr === 'all') {
                    $targetUsers = $db->query("SELECT id, email, full_name FROM users WHERE status='active'")->fetchAll();
                } elseif ($recipientStr === 'patients') {
                    $targetUsers = $db->query("SELECT id, email, full_name FROM users WHERE role='patient' AND status='active'")->fetchAll();
                } elseif ($recipientStr === 'doctors') {
                    $targetUsers = $db->query("SELECT id, email, full_name FROM users WHERE role='doctor' AND status='active'")->fetchAll();
                } else {
                    $uStmt = $db->prepare("SELECT id, email, full_name FROM users WHERE id = ?");
                    $uStmt->execute([(int)$recipientStr]);
                    $targetUsers = $uStmt->fetchAll();
                }
                
                $emailsSent = 0;
                $emailFailed = 0;

                foreach ($targetUsers as $u) {
                    // 1. Save to database
                    $stmt->execute([$u['id'], $title, $messageText, $type, $scheduledAt]);
                    
                    // 2. Dispatch email via SMTP if type is email
                    if ($type === 'email' && !empty($u['email'])) {
                        // Construct HTML Email
                        $htmlMessage = "
                        <div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>
                            <h2>{$title}</h2>
                            <p>Dear {$u['full_name']},</p>
                            <div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;'>
                                " . nl2br(htmlspecialchars($messageText)) . "
                            </div>
                            <p style='color: #6c757d; font-size: 12px;'>This is an automated message from DocManage. Please do not reply.</p>
                        </div>";
                        
                        $success = send_email($u['email'], $title, $htmlMessage);
                        if ($success) {
                            $emailsSent++;
                        } else {
                            $emailFailed++;
                        }
                    }
                }
                
                $db->commit();
                
                $successMsg = 'Notification logged for ' . count($targetUsers) . ' user(s).';
                if ($type === 'email') {
                    if (!MAIL_ENABLED) {
                        $successMsg .= ' (Emails simulated locally because MAIL_ENABLED is false).';
                    } else {
                        $successMsg .= " SMTP Sent: {$emailsSent}. Failed: {$emailFailed}.";
                    }
                }
                setMessage($successMsg, 'success');
            } catch (PDOException $e) {
                $db->rollBack();
                setMessage('Failed to send notification.', 'error');
            }
        }
        redirectTo('admin/notifications.php');
    }
}

// Get notifications with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE u.full_name LIKE ? OR n.title LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm];
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM notifications n
    JOIN users u ON n.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get notifications
$sql = "
    SELECT n.*, u.full_name as user_name, u.email as user_email
    FROM notifications n
    JOIN users u ON n.user_id = u.id
    $whereClause
    ORDER BY n.created_at DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// Get all users for dropdown
$stmt = $db->query("SELECT id, full_name, email, role FROM users ORDER BY full_name");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Notifications | DocManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="d-flex">
        <nav class="sidebar p-3 vh-100 flex-shrink-0 d-none d-md-block" style="min-width:230px;">
            <a class="navbar-brand fw-bold fs-4 mb-3 d-block text-white" href="dashboard.php"><i class="fa-solid fa-stethoscope me-2"></i>Admin</a>
            <ul class="nav nav-pills flex-column mb-auto">
                <li><a href="dashboard.php" class="nav-link"><i class="fa fa-home me-2"></i>Dashboard</a></li>
                <li><a href="patients.php" class="nav-link"><i class="fa fa-user-injured me-2"></i>Patients</a></li>
                <li><a href="appointments.php" class="nav-link"><i class="fa fa-calendar-check me-2"></i>Appointments</a></li>
                <li><a href="financials.php" class="nav-link"><i class="fa fa-dollar-sign me-2"></i>Financials</a></li>
                <li><a href="reports.php" class="nav-link"><i class="fa fa-chart-bar me-2"></i>Reports</a></li>
                <li><a href="prescriptions.php" class="nav-link"><i class="fa fa-file-medical me-2"></i>Prescriptions</a></li>
                <li><a href="staff.php" class="nav-link"><i class="fa fa-user-md me-2"></i>Staff & Roles</a></li>
                <li><a href="notifications.php" class="nav-link active"><i class="fa fa-bell me-2"></i>Notifications</a></li>
                <li><a href="inventory.php" class="nav-link"><i class="fa fa-pills me-2"></i>Inventory</a></li>
                <li><a href="feedback.php" class="nav-link"><i class="fa fa-comment-medical me-2"></i>Feedback</a></li>
                <li><a href="lab_tests.php" class="nav-link"><i class="fa fa-vials me-2"></i>Lab Tests</a></li>
                <li><a href="booking.php" class="nav-link"><i class="fa fa-calendar-alt me-2"></i>Bookings</a></li>
                <li><a href="emergency.php" class="nav-link"><i class="fa fa-ambulance me-2"></i>Emergency</a></li>
                <li><a href="insurance.php" class="nav-link"><i class="fa fa-shield-alt me-2"></i>Insurance</a></li>
                <li><a href="schedule.php" class="nav-link"><i class="fa fa-clock me-2"></i>Schedule</a></li>
                <li><a href="telemedicine.php" class="nav-link"><i class="fa fa-video me-2"></i>Telemedicine</a></li>
                <li><a href="analytics.php" class="nav-link"><i class="fa fa-chart-pie me-2"></i>Analytics</a></li>
            </ul>
            <hr class="bg-white">
            <a href="../logout.php" class="btn btn-outline-light w-100"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
        </nav>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Notifications Management</span>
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
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendNotificationModal"><i class="fa fa-paper-plane me-1"></i> Send Notification</button>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by user or title..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>User</th>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($notifications as $notification): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($notification['user_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($notification['user_email']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="text-truncate d-inline-block" style="max-width: 200px;" title="<?php echo htmlspecialchars($notification['title']); ?>">
                                                <?php echo htmlspecialchars($notification['title']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $typeClass = match($notification['type']) {
                                                'email' => 'bg-primary',
                                                'sms' => 'bg-info',
                                                'system' => 'bg-secondary',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $typeClass; ?>"><?php echo ucfirst($notification['type']); ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            $statusClass = match($notification['status']) {
                                                'sent' => 'bg-success',
                                                'pending' => 'bg-warning text-dark',
                                                'failed' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($notification['status']); ?></span>
                                        </td>
                                        <td><?php echo formatDateTime($notification['created_at']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewNotification(<?php echo $notification['id']; ?>)" title="View Details"><i class="fa fa-eye"></i></button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this notification?');">
                                                <input type="hidden" name="action" value="delete_notification">
                                                <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Cancel/Delete"><i class="fa fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                <nav aria-label="Page navigation" class="mt-3">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagination['has_prev']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                
                <!-- Send Notification Modal -->
                <div class="modal fade" id="sendNotificationModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Send Notification</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="send_notification">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="user_id" class="form-label">Recipient</label>
                                                <select class="form-select" id="user_id" name="user_id" required>
                                                    <option value="">Select Recipient</option>
                                                    <optgroup label="Broadcasts">
                                                        <option value="all">Everyone (All Active Users)</option>
                                                        <option value="patients">All Patients</option>
                                                        <option value="doctors">All Doctors</option>
                                                    </optgroup>
                                                    <optgroup label="Individuals">
                                                        <?php foreach ($users as $user): ?>
                                                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['full_name'] . ' (' . ucfirst($user['role']) . ')'); ?></option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="type" class="form-label">Type</label>
                                                <select class="form-select" id="type" name="type" required>
                                                    <option value="">Select Type</option>
                                                    <option value="email">Email</option>
                                                    <option value="system">System</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="template" class="form-label">Use a Template (Optional)</label>
                                        <select class="form-select" id="template" onchange="applyTemplate(this.value)">
                                            <option value="">No Template (Type Custom Message)</option>
                                            <option value="clinic_closed">Clinic Closure / Holiday</option>
                                            <option value="flu_shots">Flu Shots Available</option>
                                            <option value="maintenance">System Maintenance</option>
                                            <option value="feedback">Feedback Request</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="title" name="title" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="message" class="form-label">Message</label>
                                        <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="scheduled_at" class="form-label">Schedule (Optional)</label>
                                        <input type="datetime-local" class="form-control" id="scheduled_at" name="scheduled_at">
                                        <small class="text-muted">Leave empty to send immediately</small>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Send</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                </div>
                
                <!-- View Notification Modal -->
                <div class="modal fade" id="viewNotificationModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-light">
                                <h5 class="modal-title"><i class="fa fa-bell text-primary me-2"></i> Notification Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3 border-bottom pb-2">
                                    <h6 class="text-muted mb-1">To:</h6>
                                    <strong class="fs-5" id="viewRecipient"></strong>
                                </div>
                                <div class="mb-3 border-bottom pb-2">
                                    <h6 class="text-muted mb-1">Subject:</h6>
                                    <strong class="fs-5" id="viewTitle"></strong>
                                </div>
                                <div class="mb-3 border-bottom pb-2">
                                    <h6 class="text-muted mb-1">Message:</h6>
                                    <p class="mb-0" id="viewMessage" style="white-space: pre-wrap;"></p>
                                </div>
                                <div class="row bg-light p-2 rounded mx-0 mt-3">
                                    <div class="col-6">
                                        <small class="text-muted d-block">Type</small>
                                        <span class="badge" id="viewType"></span>
                                    </div>
                                    <div class="col-6 text-end">
                                        <small class="text-muted d-block">Status</small>
                                        <span class="badge" id="viewStatus"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
    <script>
        const notificationsData = <?php echo json_encode($notifications); ?>;
        
        function viewNotification(id) {
            const notif = notificationsData.find(n => n.id == id);
            if (notif) {
                document.getElementById('viewRecipient').textContent = notif.user_name + ' (' + notif.user_email + ')';
                document.getElementById('viewTitle').textContent = notif.title;
                document.getElementById('viewMessage').textContent = notif.message;
                
                const typeBadge = document.getElementById('viewType');
                typeBadge.textContent = notif.type.toUpperCase();
                typeBadge.className = 'badge ' + (notif.type === 'email' ? 'bg-primary' : (notif.type === 'sms' ? 'bg-info' : 'bg-secondary'));
                
                const statusBadge = document.getElementById('viewStatus');
                statusBadge.textContent = notif.status.toUpperCase();
                statusBadge.className = 'badge ' + (notif.status === 'sent' ? 'bg-success' : (notif.status === 'failed' ? 'bg-danger' : 'bg-warning text-dark'));
                
                new bootstrap.Modal(document.getElementById('viewNotificationModal')).show();
            }
        }
        
        function applyTemplate(templateId) {
            const titleInput = document.getElementById('title');
            const messageInput = document.getElementById('message');
            
            switch (templateId) {
                case 'clinic_closed':
                    titleInput.value = 'Notice: Clinic Closure / Holiday';
                    messageInput.value = 'Dear patient, please note that the clinic will be closed for the upcoming holiday. If you have an appointment, our staff will contact you to reschedule. In case of emergency, please visit the nearest hospital.';
                    break;
                case 'flu_shots':
                    titleInput.value = 'Flu Shots Now Available';
                    messageInput.value = 'Flu season is approaching! We now have flu vaccines in stock. Walk-ins are welcome, or you can book an appointment through the portal to skip the wait.';
                    break;
                case 'maintenance':
                    titleInput.value = 'System Maintenance Alert';
                    messageInput.value = 'The DocManage patient portal will undergo scheduled maintenance tonight from 11 PM to 2 AM. You will not be able to book appointments during this time.';
                    break;
                case 'feedback':
                    titleInput.value = 'We Value Your Feedback!';
                    messageInput.value = 'Thank you for choosing DocManage Clinic. We strive to provide the best care. Please take a moment to leave us some feedback on your recent visit in the portal.';
                    break;
                default:
                    titleInput.value = '';
                    messageInput.value = '';
                    break;
            }
        }
    </script>
</body>
</html>


