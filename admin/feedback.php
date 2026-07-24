<?php
// admin/feedback.php - Admin Feedback Management
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'reply_feedback') {
        $feedbackId = (int)($_POST['feedback_id'] ?? 0);
        $adminReply = sanitizeInput($_POST['admin_reply'] ?? '');
        
        if ($feedbackId > 0 && !empty($adminReply)) {
            try {
                $db->beginTransaction();
                
                // Get patient user details
                $stmt = $db->prepare("
                    SELECT f.message, p.user_id, u.email, u.full_name
                    FROM feedback f
                    JOIN patients p ON f.patient_id = p.id
                    JOIN users u ON p.user_id = u.id
                    WHERE f.id = ?
                ");
                $stmt->execute([$feedbackId]);
                $feedbackData = $stmt->fetch();
                
                if ($feedbackData) {
                    $stmt = $db->prepare("UPDATE feedback SET admin_reply = ?, status = 'replied' WHERE id = ?");
                    $stmt->execute([$adminReply, $feedbackId]);
                    
                    // Create in-app notification
                    $notifMsg = "The administration has replied to your feedback: '" . substr($feedbackData['message'], 0, 30) . "...'";
                    $stmt = $db->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'system')");
                    $stmt->execute([$feedbackData['user_id'], $notifMsg]);
                }
                
                $db->commit();
                setMessage('Reply sent and patient notified successfully!', 'success');
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                setMessage('Failed to send reply.', 'error');
            }
        }
        redirectTo('admin/feedback.php');
    }
}

// Get feedback with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$statusFilter = sanitizeInput($_GET['status'] ?? 'all');
$recordsPerPage = 10;

$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(u.full_name LIKE ? OR f.message LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($statusFilter !== 'all') {
    $whereConditions[] = "f.status = ?";
    $params[] = $statusFilter;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM feedback f
    JOIN patients p ON f.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get feedback
$sql = "
    SELECT f.*, u.full_name as patient_name, u.email as patient_email
    FROM feedback f
    JOIN patients p ON f.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    $whereClause
    ORDER BY f.created_at DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$feedback = $stmt->fetchAll();
?>
<?php
$pageTitle = 'Admin - Feedback';
require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/admin_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Feedback Management</span>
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
                    <h5 class="fw-bold">Patient Feedback</h5>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary" onclick="filterFeedback('submitted')">New</button>
                        <button class="btn btn-outline-primary" onclick="filterFeedback('reviewed')">Reviewed</button>
                        <button class="btn btn-outline-primary" onclick="filterFeedback('replied')">Replied</button>
                        <button class="btn btn-outline-primary" onclick="filterFeedback('all')">All</button>
                    </div>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient or message..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Patient</th>
                                        <th>Rating</th>
                                        <th>Message</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($feedback as $item): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($item['patient_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($item['patient_email']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($item['rating']): ?>
                                                <div class="d-flex">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fa fa-star <?php echo $i <= $item['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">No rating</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="text-truncate d-inline-block" style="max-width: 200px;" title="<?php echo htmlspecialchars($item['message']); ?>">
                                                <?php echo htmlspecialchars($item['message']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $statusClass = match($item['status']) {
                                                'submitted' => 'bg-warning text-dark',
                                                'reviewed' => 'bg-info',
                                                'replied' => 'bg-success',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($item['status']); ?></span>
                                        </td>
                                        <td><?php echo formatDate($item['created_at']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewFeedback(<?php echo $item['id']; ?>)"><i class="fa fa-eye"></i></button>
                                            <?php if ($item['status'] !== 'replied'): ?>
                                                <button class="btn btn-sm btn-primary" onclick="replyFeedback(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['patient_name']); ?>')"><i class="fa fa-reply"></i></button>
                                            <?php endif; ?>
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
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                
                <!-- Reply Feedback Modal -->
                <div class="modal fade" id="replyModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Reply to Feedback</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="reply_feedback">
                                <input type="hidden" name="feedback_id" id="reply_feedback_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Patient</label>
                                        <input type="text" class="form-control" id="reply_patient_name" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label for="admin_reply" class="form-label">Admin Reply</label>
                                        <textarea class="form-control" id="admin_reply" name="admin_reply" rows="4" placeholder="Enter your reply to the patient" required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Send Reply</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- View Feedback Modal -->
                <div class="modal fade" id="viewFeedbackModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">View Feedback Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <h5 id="view_f_patient_name" class="fw-bold mb-3"></h5>
                                <p><strong>Email:</strong> <span id="view_f_patient_email"></span></p>
                                <p><strong>Date:</strong> <span id="view_f_date"></span></p>
                                <p><strong>Rating:</strong> <span id="view_f_rating"></span> / 5</p>
                                <div class="mt-3 p-3 bg-light rounded">
                                    <strong>Message:</strong>
                                    <p id="view_f_message" class="mb-0 mt-2"></p>
                                </div>
                                <div class="mt-3 p-3 bg-success text-white rounded d-none" id="view_f_reply_container">
                                    <strong>Admin Reply:</strong>
                                    <p id="view_f_reply" class="mb-0 mt-2"></p>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            
    <script>
        const feedbackData = <?php echo json_encode($feedback); ?>;
        
        function getFeedback(id) {
            return feedbackData.find(f => f.id == id);
        }
        
        function viewFeedback(feedbackId) {
            const f = getFeedback(feedbackId);
            if(f) {
                document.getElementById('view_f_patient_name').textContent = f.patient_name;
                document.getElementById('view_f_patient_email').textContent = f.patient_email;
                document.getElementById('view_f_date').textContent = new Date(f.created_at).toLocaleString();
                document.getElementById('view_f_rating').textContent = f.rating ? f.rating : 'N/A';
                document.getElementById('view_f_message').textContent = f.message;
                
                const replyContainer = document.getElementById('view_f_reply_container');
                if (f.admin_reply) {
                    document.getElementById('view_f_reply').textContent = f.admin_reply;
                    replyContainer.classList.remove('d-none');
                } else {
                    replyContainer.classList.add('d-none');
                }
                
                new bootstrap.Modal(document.getElementById('viewFeedbackModal')).show();
            }
        }
        
        function replyFeedback(feedbackId, patientName) {
            document.getElementById('reply_feedback_id').value = feedbackId;
            document.getElementById('reply_patient_name').value = patientName;
            new bootstrap.Modal(document.getElementById('replyModal')).show();
        }
        
        function filterFeedback(filter) {
            window.location.href = '?status=' + filter;
        }
    </script>
<?php require_once '../includes/footer.php'; ?>


