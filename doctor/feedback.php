<?php
// doctor/feedback.php - Doctor Feedback Management
require_once '../config.php';
requireRole(['doctor']);

$db = getDBConnection();
$doctorId = $_SESSION['doctor_id'];
$message = getMessage();

// Get doctor's feedback with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$ratingFilter = sanitizeInput($_GET['rating_filter'] ?? '');

$whereClause = "WHERE EXISTS (SELECT 1 FROM appointments a WHERE a.id = f.appointment_id AND a.doctor_id = ?)";
$params = [$doctorId];

if (!empty($search)) {
    $whereClause .= " AND u.full_name LIKE ?";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
}

if ($ratingFilter === 'positive') {
    $whereClause .= " AND f.rating >= 4";
} else if ($ratingFilter === 'negative') {
    $whereClause .= " AND f.rating <= 3";
}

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
    SELECT f.*, u.full_name as patient_name, u.email as patient_email,
           a.appointment_date, a.appointment_time
    FROM feedback f
    JOIN patients p ON f.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    LEFT JOIN appointments a ON f.appointment_id = a.id
    $whereClause
    ORDER BY f.created_at DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$feedback = $stmt->fetchAll();

// Get feedback statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_feedback,
        AVG(rating) as avg_rating,
        COUNT(CASE WHEN rating >= 4 THEN 1 END) as positive_feedback,
        COUNT(CASE WHEN rating <= 2 THEN 1 END) as negative_feedback
    FROM feedback f
    JOIN appointments a ON f.appointment_id = a.id
    WHERE a.doctor_id = ?
");
$stmt->execute([$doctorId]);
$feedbackStats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor - Feedback | DocManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="d-flex">
        <?php require_once '../includes/doctor_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Patient Feedback</span>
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
                <!-- Feedback Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-comment-medical fa-2x text-primary mb-2"></i>
                                <h6>Total Feedback</h6>
                                <h3 class="fw-bold"><?php echo $feedbackStats['total_feedback']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-star fa-2x text-warning mb-2"></i>
                                <h6>Average Rating</h6>
                                <h3 class="fw-bold"><?php echo $feedbackStats['avg_rating'] ? number_format($feedbackStats['avg_rating'], 1) : 'N/A'; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-thumbs-up fa-2x text-success mb-2"></i>
                                <h6>Positive</h6>
                                <h3 class="fw-bold"><?php echo $feedbackStats['positive_feedback']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-thumbs-down fa-2x text-danger mb-2"></i>
                                <h6>Negative</h6>
                                <h3 class="fw-bold"><?php echo $feedbackStats['negative_feedback']; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Patient Feedback</h5>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary" onclick="filterFeedback('positive')">Positive</button>
                        <button class="btn btn-outline-primary" onclick="filterFeedback('negative')">Negative</button>
                        <button class="btn btn-outline-primary" onclick="filterFeedback('all')">All</button>
                    </div>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient name..." value="<?php echo htmlspecialchars($search); ?>">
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
                                        <th>Appointment</th>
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
                                            <?php if ($item['appointment_date']): ?>
                                                <?php echo formatDate($item['appointment_date']); ?>
                                                <br><small class="text-muted"><?php echo date('g:i A', strtotime($item['appointment_time'])); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">General feedback</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatDate($item['created_at']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewFeedback(<?php echo $item['id']; ?>)"><i class="fa fa-eye"></i></button>
                                            <?php if ($item['admin_reply']): ?>
                                                <button class="btn btn-sm btn-success" onclick="viewReply(<?php echo $item['id']; ?>)"><i class="fa fa-reply"></i></button>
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
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&rating_filter=<?php echo urlencode($ratingFilter); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&rating_filter=<?php echo urlencode($ratingFilter); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&rating_filter=<?php echo urlencode($ratingFilter); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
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
        function viewFeedback(feedbackId) {
            showLoading();
            fetch(`../api/patient_actions.php?action=view_feedback&feedback_id=${feedbackId}`)
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        const f = data.feedback;
                        let stars = '';
                        for (let i = 1; i <= 5; i++) {
                            stars += i <= f.rating ? '★' : '☆';
                        }
                        let msg = `Patient: ${f.patient_name}\n`;
                        msg += `Rating: ${stars} (${f.rating}/5)\n`;
                        msg += `Message: ${f.message}\n`;
                        if (f.admin_reply) msg += `\nAdmin Reply: ${f.admin_reply}`;
                        alert(msg);
                    } else {
                        showToast('error', 'Failed to load feedback');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to load feedback');
                });
        }
        
        function viewReply(feedbackId) {
            viewFeedback(feedbackId);
        }
        
        function filterFeedback(filter) {
            const url = new URL(window.location.href);
            if (filter === 'positive') {
                url.searchParams.set('rating_filter', 'positive');
            } else if (filter === 'negative') {
                url.searchParams.set('rating_filter', 'negative');
            } else {
                url.searchParams.delete('rating_filter');
            }
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }
    </script>
</body>
</html>


