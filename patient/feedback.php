<?php
// patient/feedback.php - Patient Feedback Submission
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'submit_feedback') {
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $messageText = sanitizeInput($_POST['message'] ?? '');
        
        if (empty($rating) || empty($messageText)) {
            setMessage('Rating and message are required.', 'error');
        } else {
            try {
                $doctorId = null;
                if ($appointmentId > 0) {
                    $stmt = $db->prepare("SELECT doctor_id FROM appointments WHERE id = ?");
                    $stmt->execute([$appointmentId]);
                    $doctorId = $stmt->fetchColumn() ?: null;
                }
                
                $stmt = $db->prepare("INSERT INTO feedback (patient_id, appointment_id, doctor_id, rating, message) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$patientId, $appointmentId ?: null, $doctorId, $rating, $messageText]);
                setMessage('Feedback submitted successfully! Thank you for your input.', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to submit feedback.', 'error');
            }
        }
        redirectTo('patient/feedback.php');
    }
}

// Get patient's appointments for dropdown
$stmt = $db->prepare("
    SELECT a.id, a.appointment_date, a.appointment_time, u.full_name as doctor_name
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE a.patient_id = ? AND a.status = 'completed'
    ORDER BY a.appointment_date DESC
");
$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll();

// Get patient's previous feedback
$stmt = $db->prepare("
    SELECT f.*, u.full_name as doctor_name
    FROM feedback f
    LEFT JOIN appointments a ON f.appointment_id = a.id
    LEFT JOIN doctors d ON a.doctor_id = d.id
    LEFT JOIN users u ON d.user_id = u.id
    WHERE f.patient_id = ?
    ORDER BY f.created_at DESC
");
$stmt->execute([$patientId]);
$previousFeedback = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Feedback | DocManage</title>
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
                    <span class="navbar-brand fw-bold">Submit Feedback</span>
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
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="fw-bold mb-3">Submit New Feedback</h5>
                                <form method="POST">
                                    <input type="hidden" name="action" value="submit_feedback">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    
                                    <div class="mb-3">
                                        <label for="appointment_id" class="form-label">Appointment (Optional)</label>
                                        <select class="form-select" id="appointment_id" name="appointment_id">
                                            <option value="">Select Appointment</option>
                                            <?php foreach ($appointments as $appointment): ?>
                                                <option value="<?php echo $appointment['id']; ?>">
                                                    <?php echo formatDate($appointment['appointment_date']); ?> - Dr. <?php echo htmlspecialchars($appointment['doctor_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Rating</label>
                                        <div class="rating-input">
                                            <input type="radio" id="star5" name="rating" value="5" required>
                                            <label for="star5" class="star"><i class="fa fa-star"></i></label>
                                            <input type="radio" id="star4" name="rating" value="4">
                                            <label for="star4" class="star"><i class="fa fa-star"></i></label>
                                            <input type="radio" id="star3" name="rating" value="3">
                                            <label for="star3" class="star"><i class="fa fa-star"></i></label>
                                            <input type="radio" id="star2" name="rating" value="2">
                                            <label for="star2" class="star"><i class="fa fa-star"></i></label>
                                            <input type="radio" id="star1" name="rating" value="1">
                                            <label for="star1" class="star"><i class="fa fa-star"></i></label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="message" class="form-label">Your Feedback</label>
                                        <textarea class="form-control" id="message" name="message" rows="4" placeholder="Please share your experience and suggestions..." required></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100">Submit Feedback</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="fw-bold mb-3">Previous Feedback</h5>
                                <?php if (empty($previousFeedback)): ?>
                                    <p class="text-muted">No feedback submitted yet.</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($previousFeedback as $item): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1">
                                                    <?php if ($item['doctor_name']): ?>
                                                        Dr. <?php echo htmlspecialchars($item['doctor_name']); ?>
                                                    <?php else: ?>
                                                        General Feedback
                                                    <?php endif; ?>
                                                </h6>
                                                <small class="text-muted"><?php echo formatDate($item['created_at']); ?></small>
                                            </div>
                                            <div class="mb-1">
                                                <div class="d-flex">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fa fa-star <?php echo $i <= $item['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <p class="mb-1"><?php echo htmlspecialchars($item['message']); ?></p>
                                            <?php if ($item['admin_reply']): ?>
                                                <div class="mt-2 p-2 bg-light rounded">
                                                    <small class="text-muted">Admin Reply:</small>
                                                    <p class="mb-0"><?php echo htmlspecialchars($item['admin_reply']); ?></p>
                                                </div>
                                            <?php endif; ?>
                                            <div class="mt-2">
                                                <?php
                                                $statusClass = match($item['status']) {
                                                    'submitted' => 'bg-warning text-dark',
                                                    'reviewed' => 'bg-info',
                                                    'replied' => 'bg-success',
                                                    default => 'bg-secondary'
                                                };
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($item['status']); ?></span>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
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
    <style>
        .rating-input {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }
        
        .rating-input input {
            display: none;
        }
        
        .rating-input label {
            font-size: 1.5rem;
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s;
        }
        
        .rating-input input:checked ~ label,
        .rating-input label:hover,
        .rating-input label:hover ~ label {
            color: #ffc107;
        }
    </style>
</body>
</html>


