<?php
// patient/telemedicine.php - Patient Telemedicine Sessions
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Get patient's telemedicine sessions with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = "WHERE ts.patient_id = ?";
$params = [$patientId];

if (!empty($search)) {
    $whereClause .= " AND du.full_name LIKE ?";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM telemedicine_sessions ts
    JOIN doctors d ON ts.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get telemedicine sessions
$sql = "
    SELECT ts.*, du.full_name as doctor_name, d.specialization
    FROM telemedicine_sessions ts
    JOIN doctors d ON ts.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
    ORDER BY ts.session_date DESC, ts.session_time DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$sessions = $stmt->fetchAll();

// Get today's sessions
$stmt = $db->prepare("
    SELECT ts.*, du.full_name as doctor_name
    FROM telemedicine_sessions ts
    JOIN doctors d ON ts.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    WHERE ts.patient_id = ? AND ts.session_date = CURDATE()
    ORDER BY ts.session_time
");
$stmt->execute([$patientId]);
$todaySessions = $stmt->fetchAll();

// Get upcoming sessions
$stmt = $db->prepare("
    SELECT ts.*, du.full_name as doctor_name
    FROM telemedicine_sessions ts
    JOIN doctors d ON ts.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    WHERE ts.patient_id = ? AND ts.session_date > CURDATE() AND ts.status = 'scheduled'
    ORDER BY ts.session_date, ts.session_time
    LIMIT 5
");
$stmt->execute([$patientId]);
$upcomingSessions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Telemedicine Sessions | DocManage</title>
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
                    <span class="navbar-brand fw-bold">My Telemedicine Sessions</span>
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
                    <div class="col-lg-8">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold">All Sessions</h5>
                            <form method="GET" class="d-flex">
                                <input type="text" class="form-control me-2" name="search" placeholder="Search by doctor..." value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-outline-primary">Search</button>
                            </form>
                        </div>
                        
                        <div class="card shadow-sm">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Doctor</th>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Duration</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($sessions as $session): ?>
                                            <tr>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($session['doctor_name']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($session['specialization']); ?></small>
                                                    </div>
                                                </td>
                                                <td><?php echo formatDate($session['session_date']); ?></td>
                                                <td><?php echo date('g:i A', strtotime($session['session_time'])); ?></td>
                                                <td><?php echo $session['duration_minutes']; ?> min</td>
                                                <td>
                                                    <?php
                                                    $statusClass = match($session['status']) {
                                                        'scheduled' => 'bg-warning text-dark',
                                                        'active' => 'bg-info',
                                                        'completed' => 'bg-success',
                                                        'cancelled' => 'bg-danger',
                                                        default => 'bg-secondary'
                                                    };
                                                    ?>
                                                    <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($session['status']); ?></span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-info" onclick="viewSession('Dr. <?php echo htmlspecialchars($session['doctor_name'], ENT_QUOTES); ?>', '<?php echo date('M d, Y', strtotime($session['session_date'])); ?> at <?php echo date('g:i A', strtotime($session['session_time'])); ?>', '<?php echo $session['duration_minutes']; ?>', '<?php echo ucfirst($session['status']); ?>', '<?php echo htmlspecialchars($session['meeting_url'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($session['notes'] ?? '', ENT_QUOTES); ?>')" title="View Details"><i class="fa fa-eye"></i></button>
                                                    <?php if ($session['meeting_url']): ?>
                                                        <button class="btn btn-sm btn-primary" onclick="joinSession('<?php echo htmlspecialchars($session['meeting_url']); ?>')" title="Watch Video / Join Session"><i class="fa fa-video"></i> Watch Video</button>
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
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card shadow-sm mb-3">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Today's Sessions</h6>
                                <?php if (empty($todaySessions)): ?>
                                    <p class="text-muted">No sessions scheduled for today.</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($todaySessions as $session): ?>
                                        <div class="list-group-item px-0">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1">Dr. <?php echo htmlspecialchars($session['doctor_name']); ?></h6>
                                                <small><?php echo date('g:i A', strtotime($session['session_time'])); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo $session['duration_minutes']; ?> minutes</p>
                                            <div class="d-flex justify-content-between">
                                                <span class="badge <?php echo $session['status'] === 'scheduled' ? 'bg-warning text-dark' : ($session['status'] === 'active' ? 'bg-info' : 'bg-success'); ?>">
                                                    <?php echo ucfirst($session['status']); ?>
                                                </span>
                                                <?php if ($session['meeting_url']): ?>
                                                    <button class="btn btn-sm btn-primary" onclick="joinSession('<?php echo htmlspecialchars($session['meeting_url']); ?>')">
                                                        <i class="fa fa-video"></i> Join
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Upcoming Sessions</h6>
                                <?php if (empty($upcomingSessions)): ?>
                                    <p class="text-muted">No upcoming sessions scheduled.</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($upcomingSessions as $session): ?>
                                        <div class="list-group-item px-0">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1">Dr. <?php echo htmlspecialchars($session['doctor_name']); ?></h6>
                                                <small><?php echo formatDate($session['session_date']); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo date('g:i A', strtotime($session['session_time'])); ?></p>
                                            <p class="mb-1"><?php echo $session['duration_minutes']; ?> minutes</p>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- View Session Modal -->
                <div class="modal fade" id="viewSessionModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-info text-white">
                                <h5 class="modal-title">Session Details</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p><strong>Doctor:</strong> <span id="view_doctor"></span></p>
                                <p><strong>Date & Time:</strong> <span id="view_datetime"></span></p>
                                <p><strong>Duration:</strong> <span id="view_duration"></span> mins</p>
                                <p><strong>Status:</strong> <span id="view_status"></span></p>
                                <p><strong>Video/Meeting Link:</strong> <a href="#" id="view_url" target="_blank">Not set</a></p>
                                <hr>
                                <p><strong>Notes:</strong></p>
                                <p id="view_notes" class="bg-light p-2 rounded"></p>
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
        function viewSession(doctor, datetime, duration, status, url, notes) {
            document.getElementById('view_doctor').textContent = doctor;
            document.getElementById('view_datetime').textContent = datetime;
            document.getElementById('view_duration').textContent = duration;
            document.getElementById('view_status').textContent = status;
            
            const urlEl = document.getElementById('view_url');
            if (url) {
                urlEl.href = url;
                urlEl.textContent = url;
                urlEl.className = "";
            } else {
                urlEl.removeAttribute('href');
                urlEl.textContent = 'Not set';
                urlEl.className = "text-muted text-decoration-none";
            }
            
            document.getElementById('view_notes').textContent = notes || 'No notes provided.';
            new bootstrap.Modal(document.getElementById('viewSessionModal')).show();
        }
        
        function joinSession(meetingUrl) {
            if (meetingUrl) {
                window.open(meetingUrl, '_blank');
            } else {
                showToast('error', 'No meeting URL available for this session.');
            }
        }
    </script>
</body>
</html>


