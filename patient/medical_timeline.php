<?php
// patient/medical_timeline.php - Patient Medical Timeline
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Get all medical events chronologically
$events = [];

// Appointments
$stmt = $db->prepare("
    SELECT a.appointment_date as date, a.appointment_time as time, a.status, a.reason,
           'appointment' as type, u.full_name as doctor_name, d.specialization
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE a.patient_id = ?
    UNION ALL
    SELECT p.prescription_date as date, NULL as time, p.status, p.medicines as reason,
           'prescription' as type, u.full_name as doctor_name, d.specialization
    FROM prescriptions p
    JOIN doctors d ON p.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE p.patient_id = ?
    UNION ALL
    SELECT lt.test_date as date, NULL as time, lt.status, lt.test_name as reason,
           'lab_test' as type, u.full_name as doctor_name, d.specialization
    FROM lab_tests lt
    JOIN doctors d ON lt.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE lt.patient_id = ?
    ORDER BY date DESC, time DESC
    LIMIT 100
");
$stmt->execute([$patientId, $patientId, $patientId]);
$rawEvents = $stmt->fetchAll();

// Format events
foreach ($rawEvents as $event) {
    $events[] = [
        'date' => $event['date'] . (!empty($event['time']) ? ' ' . $event['time'] : ''),
        'date_only' => $event['date'],
        'time' => $event['time'] ?? null,
        'type' => $event['type'],
        'status' => $event['status'],
        'title' => match($event['type']) {
            'appointment' => 'Appointment with Dr. ' . $event['doctor_name'],
            'prescription' => 'Prescription from Dr. ' . $event['doctor_name'],
            'lab_test' => 'Lab Test: ' . $event['reason'],
            default => 'Medical Event'
        },
        'description' => $event['reason'],
        'doctor' => $event['doctor_name'],
        'specialization' => $event['specialization'],
        'icon' => match($event['type']) {
            'appointment' => 'fa-calendar-check',
            'prescription' => 'fa-file-medical',
            'lab_test' => 'fa-vials',
            default => 'fa-circle'
        },
        'color' => match($event['type']) {
            'appointment' => 'primary',
            'prescription' => 'success',
            'lab_test' => 'info',
            default => 'secondary'
        },
        'status_color' => match($event['status']) {
            'completed' => 'success',
            'scheduled' => 'primary',
            'confirmed' => 'info text-dark',
            'active' => 'success',
            'cancelled' => 'danger',
            'pending' => 'warning text-dark',
            'requires_review' => 'info text-dark',
            'no_show' => 'secondary',
            default => 'secondary'
        }
    ];
}

// Group by date
$groupedEvents = [];
foreach ($events as $event) {
    $groupedEvents[$event['date_only']][] = $event;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Timeline | DocManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .timeline {
            position: relative;
            padding: 20px 0;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
            transform: translateX(-50%);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }
        
        .timeline-content {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            position: relative;
            width: 45%;
        }
        
        .timeline-item:nth-child(odd) .timeline-content {
            margin-left: auto;
        }
        
        .timeline-dot {
            position: absolute;
            left: 50%;
            top: 20px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #0d6efd;
            border: 3px solid white;
            box-shadow: 0 0 0 2px #0d6efd;
            transform: translateX(-50%);
            z-index: 1;
        }
        
        .timeline-date {
            position: absolute;
            top: 15px;
            width: 45%;
            font-weight: 600;
            color: #495057;
        }
        
        .timeline-item:nth-child(odd) .timeline-date {
            left: 0;
            text-align: right;
            padding-right: 30px;
        }
        
        .timeline-item:nth-child(even) .timeline-date {
            right: 0;
            text-align: left;
            padding-left: 30px;
        }
        
        .timeline-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }
        
        .timeline-icon.primary { background: #cfe2ff; color: #0d6efd; }
        .timeline-icon.success { background: #d1e7dd; color: #198754; }
        .timeline-icon.info { background: #cff4fc; color: #0dcaf0; }
        
        @media (max-width: 768px) {
            .timeline::before {
                left: 20px;
            }
            
            .timeline-content,
            .timeline-item:nth-child(odd) .timeline-content {
                width: calc(100% - 50px);
                margin-left: 50px;
            }
            
            .timeline-dot {
                left: 20px;
            }
            
            .timeline-date,
            .timeline-item:nth-child(odd) .timeline-date,
            .timeline-item:nth-child(even) .timeline-date {
                position: relative;
                width: auto;
                text-align: left;
                padding: 0;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php require_once '../includes/patient_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Medical Timeline</span>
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
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="fw-bold mb-4"><i class="fa fa-timeline me-2"></i>Your Medical Journey</h5>
                        
                        <?php if (empty($events)): ?>
                            <div class="text-center py-5">
                                <i class="fa fa-clipboard-list fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No medical events recorded yet.</p>
                                <a href="book_appointment.php" class="btn btn-primary">Book Your First Appointment</a>
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($groupedEvents as $date => $dateEvents): ?>
                                    <?php foreach ($dateEvents as $index => $event): ?>
                                        <div class="timeline-item">
                                            <div class="timeline-date">
                                                <?php echo formatDate($event['date_only']); ?>
                                                <?php if ($event['time']): ?>
                                                    at <?php echo date('g:i A', strtotime($event['time'])); ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="timeline-dot"></div>
                                            <div class="timeline-content">
                                                <div class="timeline-icon <?php echo $event['color']; ?>">
                                                    <i class="fa <?php echo $event['icon']; ?>"></i>
                                                </div>
                                                <h6 class="fw-bold mb-2"><?php echo htmlspecialchars($event['title']); ?></h6>
                                                <p class="text-muted small mb-2">
                                                    <i class="fa fa-user-md me-1"></i>Dr. <?php echo htmlspecialchars($event['doctor']); ?> - <?php echo htmlspecialchars($event['specialization']); ?>
                                                </p>
                                                <p class="mb-2"><?php echo htmlspecialchars($event['description']); ?></p>
                                                <span class="badge bg-<?php echo $event['color']; ?>"><?php echo ucfirst($event['type']); ?></span>
                                                <span class="badge bg-<?php echo $event['status_color']; ?> ms-1"><?php echo ucfirst($event['status']); ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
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
</body>
</html>