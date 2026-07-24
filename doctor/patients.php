<?php
// doctor/patients.php - Doctor Patient Management
require_once '../config.php';
requireRole(['doctor']);

$db = getDBConnection();
$doctorId = $_SESSION['doctor_id'];
$message = getMessage();

// Get doctor's patients with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;
$patientFilter = $_GET['patient_filter'] ?? '';

$orderBy = 'u.full_name ASC';
if ($patientFilter === 'recent') {
    $orderBy = 'last_appointment DESC';
} elseif ($patientFilter === 'frequent') {
    $orderBy = 'appointment_count DESC';
}

$whereClause = "WHERE EXISTS (SELECT 1 FROM appointments a WHERE a.patient_id = p.id AND a.doctor_id = ?)";
$params = [$doctorId];

if (!empty($search)) {
    $whereClause .= " AND u.full_name LIKE ?";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM patients p
    JOIN users u ON p.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get patients
$sql = "
    SELECT p.*, u.full_name, u.email, u.phone, u.gender, u.date_of_birth,
           COUNT(a.id) as appointment_count,
           MAX(a.appointment_date) as last_appointment
    FROM patients p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN appointments a ON p.id = a.patient_id AND a.doctor_id = ?
    $whereClause
    GROUP BY p.id, u.full_name, u.email, u.phone, u.gender, u.date_of_birth
    ORDER BY $orderBy
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute(array_merge([$doctorId], $params));
$patients = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor - Patients | DocManage</title>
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
                    <span class="navbar-brand fw-bold">My Patients</span>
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
                    <h5 class="fw-bold">Patient List</h5>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary" onclick="filterPatients('recent')">Recent</button>
                        <button class="btn btn-outline-primary" onclick="filterPatients('frequent')">Frequent</button>
                        <button class="btn btn-outline-primary" onclick="filterPatients('all')">All</button>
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
                                        <th>Contact</th>
                                        <th>Age</th>
                                        <th>Appointments</th>
                                        <th>Last Visit</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($patients as $patient): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($patient['full_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($patient['gender']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <small class="text-muted"><?php echo htmlspecialchars($patient['email']); ?></small>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($patient['phone']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            $age = $patient['date_of_birth'] ? date_diff(date_create($patient['date_of_birth']), date_create('today'))->y : 'N/A';
                                            echo $age;
                                            ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $patient['appointment_count']; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($patient['last_appointment']): ?>
                                                <?php echo formatDate($patient['last_appointment']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">No visits</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewPatient(<?php echo $patient['id']; ?>)"><i class="fa fa-eye"></i></button>
                                            <button class="btn btn-sm btn-primary" onclick="bookAppointment(<?php echo $patient['id']; ?>)"><i class="fa fa-calendar-plus"></i></button>
                                            <button class="btn btn-sm btn-success" onclick="viewHistory(<?php echo $patient['id']; ?>)"><i class="fa fa-history"></i></button>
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
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
        <!-- Patient Detail Modal -->
        <div class="modal fade" id="patientDetailModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="patientModalTitle">Patient Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="patientModalBody">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" id="bookApptFromModal">Book Appointment</button>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        function viewPatient(patientId) {
            const modal = new bootstrap.Modal(document.getElementById('patientDetailModal'));
            document.getElementById('patientModalTitle').textContent = 'Loading Patient...';
            document.getElementById('patientModalBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
            modal.show();
            
            fetch(`../api/patient_actions.php?action=view_patient&patient_id=${patientId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const p = data.patient;
                        document.getElementById('patientModalTitle').textContent = p.full_name;
                        
                        let html = `
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h6 class="fw-bold">Contact Information</h6>
                                    <p class="mb-1"><i class="fa fa-envelope me-2"></i>${p.email}</p>
                                    <p class="mb-1"><i class="fa fa-phone me-2"></i>${p.phone || 'N/A'}</p>
                                    <p class="mb-1"><i class="fa fa-venus-mars me-2"></i>${p.gender || 'N/A'}</p>
                                    <p class="mb-1"><i class="fa fa-calendar me-2"></i>DOB: ${p.date_of_birth || 'N/A'}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-bold">Medical Info</h6>
                                    <p class="mb-1"><i class="fa fa-notes-medical me-2"></i>Allergies: ${p.allergies || 'None recorded'}</p>
                                    <p class="mb-1"><i class="fa fa-history me-2"></i>Medical History: ${p.medical_history || 'None recorded'}</p>
                                    <p class="mb-1"><i class="fa fa-shield-alt me-2"></i>Insurance: ${p.insurance_provider || 'N/A'}</p>
                                </div>
                            </div>
                            <hr>
                            <h6 class="fw-bold mb-3">Recent Appointments</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Status</th>
                                            <th>Reason</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;
                        
                        if (data.appointments && data.appointments.length > 0) {
                            data.appointments.forEach(apt => {
                                html += `<tr>
                                    <td>${apt.appointment_date}</td>
                                    <td>${apt.appointment_time}</td>
                                    <td><span class="badge bg-${apt.status === 'completed' ? 'success' : apt.status === 'scheduled' ? 'warning' : 'danger'}">${apt.status}</span></td>
                                    <td>${apt.reason || '-'}</td>
                                </tr>`;
                            });
                        } else {
                            html += '<tr><td colspan="4" class="text-muted">No appointments found</td></tr>';
                        }
                        
                        html += `
                                    </tbody>
                                </table>
                            </div>
                            <hr>
                            <h6 class="fw-bold mb-3">Recent Prescriptions</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Medicines</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;
                        
                        if (data.prescriptions && data.prescriptions.length > 0) {
                            data.prescriptions.forEach(rx => {
                                html += `<tr>
                                    <td>${rx.prescription_date}</td>
                                    <td>${rx.medicines.substring(0, 50)}${rx.medicines.length > 50 ? '...' : ''}</td>
                                    <td><span class="badge bg-${rx.status === 'active' ? 'success' : 'secondary'}">${rx.status}</span></td>
                                </tr>`;
                            });
                        } else {
                            html += '<tr><td colspan="3" class="text-muted">No prescriptions found</td></tr>';
                        }
                        
                        html += `
                                    </tbody>
                                </table>
                            </div>
                        `;
                        
                        document.getElementById('patientModalBody').innerHTML = html;
                        document.getElementById('bookApptFromModal').onclick = function() {
                            window.location.href = 'appointments.php?patient_id=' + patientId;
                        };
                    } else {
                        document.getElementById('patientModalBody').innerHTML = '<div class="alert alert-danger">Failed to load patient details.</div>';
                    }
                })
                .catch(error => {
                    document.getElementById('patientModalBody').innerHTML = '<div class="alert alert-danger">An error occurred while loading patient details.</div>';
                });
        }
        
        function bookAppointment(patientId) {
            window.location.href = 'appointments.php?patient_id=' + patientId;
        }
        
        function viewHistory(patientId) {
            viewPatient(patientId);
        }
        
        function filterPatients(filter) {
            const url = new URL(window.location.href);
            if (filter === 'recent') {
                url.searchParams.set('patient_filter', 'recent');
            } else if (filter === 'frequent') {
                url.searchParams.set('patient_filter', 'frequent');
            } else {
                url.searchParams.delete('patient_filter');
            }
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }
    </script>
</body>
</html>


