<?php
// admin/prescriptions.php - Admin Prescriptions Management
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Get inventory items for dispense modal
$stmt = $db->query("SELECT id, item_name, current_stock FROM inventory_items WHERE current_stock > 0 ORDER BY item_name ASC");
$inventoryItems = $stmt->fetchAll();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'dispense') {
        $prescriptionId = (int)($_POST['prescription_id'] ?? 0);
        $itemIds = $_POST['item_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        
        if ($prescriptionId > 0) {
            try {
                $db->beginTransaction();
                
                // Process each item
                for ($i = 0; $i < count($itemIds); $i++) {
                    $itemId = (int)$itemIds[$i];
                    $qty = (int)$quantities[$i];
                    
                    if ($itemId > 0 && $qty > 0) {
                        // Deduct stock
                        $stmt = $db->prepare("UPDATE inventory_items SET current_stock = current_stock - ? WHERE id = ? AND current_stock >= ?");
                        $stmt->execute([$qty, $itemId, $qty]);
                        
                        if ($stmt->rowCount() > 0) {
                            // Add transaction
                            $stmt = $db->prepare("INSERT INTO inventory_transactions (item_id, transaction_type, quantity, reason, created_by) VALUES (?, 'dispense', ?, ?, ?)");
                            $stmt->execute([$itemId, $qty, "Prescription #$prescriptionId", $_SESSION['user_id']]);
                        }
                    }
                }
                
                // Update prescription status
                $stmt = $db->prepare("UPDATE prescriptions SET status = 'completed' WHERE id = ?");
                $stmt->execute([$prescriptionId]);
                
                $db->commit();
                setMessage('Prescription dispensed and inventory updated successfully!', 'success');
            } catch (Exception $e) {
                $db->rollBack();
                setMessage('Failed to dispense prescription.', 'error');
            }
        }
        redirectTo('admin/prescriptions.php');
    }
}

// Get prescriptions with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE u.full_name LIKE ? OR p.medicines LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm];
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM prescriptions p
    JOIN patients pt ON p.patient_id = pt.id
    JOIN users u ON pt.user_id = u.id
    JOIN doctors d ON p.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get prescriptions
$sql = "
    SELECT p.*, u.full_name as patient_name, du.full_name as doctor_name, d.specialization
    FROM prescriptions p
    JOIN patients pt ON p.patient_id = pt.id
    JOIN users u ON pt.user_id = u.id
    JOIN doctors d ON p.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
    ORDER BY p.prescription_date DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$prescriptions = $stmt->fetchAll();
?>
<?php
$pageTitle = 'Admin - Prescriptions';
require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/admin_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Prescriptions</span>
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
                    <h5 class="fw-bold">Prescription List</h5>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient or medicine..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Medicines</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($prescriptions as $prescription): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($prescription['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($prescription['doctor_name']); ?></td>
                                        <td>
                                            <span class="text-truncate d-inline-block" style="max-width: 200px;" title="<?php echo htmlspecialchars($prescription['medicines']); ?>">
                                                <?php echo htmlspecialchars($prescription['medicines']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($prescription['prescription_date']); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($prescription['status']) {
                                                'active' => 'bg-success',
                                                'completed' => 'bg-info',
                                                'cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($prescription['status']); ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewPrescription(<?php echo $prescription['id']; ?>)" title="View"><i class="fa fa-eye"></i></button>
                                            <?php if ($prescription['status'] === 'active'): ?>
                                                <button class="btn btn-sm btn-warning" onclick="openDispenseModal(<?php echo $prescription['id']; ?>)" title="Dispense"><i class="fa fa-pills"></i></button>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-success" onclick="printPrescription(<?php echo $prescription['id']; ?>)" title="Print"><i class="fa fa-print"></i></button>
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
                
                <!-- View Prescription Modal -->
                <div class="modal fade" id="viewPrescriptionModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-light">
                                <h5 class="modal-title"><i class="fa fa-file-medical text-primary me-2"></i> Prescription Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" id="printablePrescriptionArea">
                                <div class="text-center mb-4 border-bottom pb-3">
                                    <h4 class="fw-bold text-primary mb-0">DocManage Clinic</h4>
                                    <p class="text-muted small mb-0">123 Medical Street, Health City &bull; +1 800 123 4567</p>
                                </div>
                                <div class="row mb-4">
                                    <div class="col-sm-6">
                                        <h6 class="text-muted mb-1">Patient</h6>
                                        <strong class="fs-5" id="viewPatientName"></strong>
                                    </div>
                                    <div class="col-sm-6 text-sm-end">
                                        <h6 class="text-muted mb-1">Doctor</h6>
                                        <strong class="fs-5">Dr. <span id="viewDoctorName"></span></strong>
                                        <div class="small text-muted" id="viewDoctorSpec"></div>
                                    </div>
                                </div>
                                <div class="row mb-4 bg-light p-3 rounded">
                                    <div class="col-sm-6">
                                        <span class="text-muted me-2">Date:</span> <strong id="viewDate"></strong>
                                    </div>
                                    <div class="col-sm-6 text-sm-end">
                                        <span class="text-muted me-2">Status:</span> <span class="badge bg-success" id="viewStatus"></span>
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold border-bottom pb-2 mb-3">Rx (Medications)</h6>
                                <p class="fs-5 mb-1" id="viewMedicines"></p>
                                
                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <h6 class="text-muted small mb-1">Dosage:</h6>
                                        <p id="viewDosage"></p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="text-muted small mb-1">Instructions:</h6>
                                        <p id="viewInstructions"></p>
                                    </div>
                                </div>
                                
                                <div class="mt-5 pt-3 border-top text-end">
                                    <p class="text-muted small mb-5">Doctor's Signature</p>
                                    <div style="width: 200px; border-bottom: 1px solid #ccc; display: inline-block;"></div>
                                </div>
                            </div>
                            <div class="modal-footer d-print-none">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-success" id="modalPrintBtn"><i class="fa fa-print me-2"></i>Print</button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Dispense Prescription Modal -->
                <div class="modal fade" id="dispenseModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Dispense Prescription</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="dispense">
                                <input type="hidden" name="prescription_id" id="dispense_prescription_id">
                                <div class="modal-body">
                                    <div class="alert alert-info">
                                        <h6 class="alert-heading">Prescribed Medicines:</h6>
                                        <p class="mb-0" id="dispenseMedicinesText"></p>
                                    </div>
                                    <h6 class="mb-3">Select Inventory Items to Deduct:</h6>
                                    <div id="dispenseItemsContainer">
                                        <div class="row mb-2 dispense-item-row">
                                            <div class="col-md-8">
                                                <select class="form-select" name="item_id[]" required>
                                                    <option value="">Select Item</option>
                                                    <?php foreach ($inventoryItems as $item): ?>
                                                        <option value="<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['item_name']); ?> (Stock: <?php echo $item['current_stock']; ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <input type="number" class="form-control" name="quantity[]" min="1" placeholder="Qty" required>
                                            </div>
                                            <div class="col-md-1">
                                                <button type="button" class="btn btn-danger btn-sm mt-1" onclick="this.closest('.dispense-item-row').remove()"><i class="fa fa-times"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addDispenseItemRow()"><i class="fa fa-plus me-1"></i> Add Another Item</button>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-warning"><i class="fa fa-pills me-1"></i> Dispense</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
    <script>
        const prescriptionsData = <?php echo json_encode($prescriptions); ?>;
        
        function getPrescriptionById(id) {
            return prescriptionsData.find(p => p.id == id);
        }
        
        function populateModal(p) {
            document.getElementById('viewPatientName').textContent = p.patient_name;
            document.getElementById('viewDoctorName').textContent = p.doctor_name;
            document.getElementById('viewDoctorSpec').textContent = p.specialization;
            document.getElementById('viewDate').textContent = new Date(p.prescription_date).toLocaleDateString();
            document.getElementById('viewStatus').textContent = p.status.toUpperCase();
            document.getElementById('viewMedicines').textContent = p.medicines;
            document.getElementById('viewDosage').textContent = p.dosage || 'N/A';
            document.getElementById('viewInstructions').textContent = p.instructions || 'N/A';
            
            // Set print button handler
            document.getElementById('modalPrintBtn').onclick = function() {
                printPrescription(p.id);
            };
        }
        
        function viewPrescription(prescriptionId) {
            const p = getPrescriptionById(prescriptionId);
            if(p) {
                populateModal(p);
                new bootstrap.Modal(document.getElementById('viewPrescriptionModal')).show();
            }
        }
        
        function printPrescription(prescriptionId) {
            const p = getPrescriptionById(prescriptionId);
            if(p) {
                populateModal(p);
                
                // Get modal content
                const printContent = document.getElementById('printablePrescriptionArea').innerHTML;
                const originalContent = document.body.innerHTML;
                
                // Temporarily replace body content with just the prescription for perfect printing
                document.body.innerHTML = printContent;
                window.print();
                
                // Restore body content and re-attach events by reloading (simplest reliable way)
                window.location.reload();
            }
        }
        
        function openDispenseModal(prescriptionId) {
            const p = getPrescriptionById(prescriptionId);
            if(p) {
                document.getElementById('dispense_prescription_id').value = p.id;
                document.getElementById('dispenseMedicinesText').textContent = p.medicines + (p.dosage ? '\nDosage: ' + p.dosage : '');
                
                // Keep only first row empty
                const container = document.getElementById('dispenseItemsContainer');
                const rows = container.querySelectorAll('.dispense-item-row');
                for(let i=1; i<rows.length; i++) rows[i].remove();
                
                const firstRow = container.querySelector('.dispense-item-row');
                if(firstRow) {
                    firstRow.querySelector('select').value = '';
                    firstRow.querySelector('input').value = '';
                }
                
                new bootstrap.Modal(document.getElementById('dispenseModal')).show();
            }
        }
        
        function addDispenseItemRow() {
            const container = document.getElementById('dispenseItemsContainer');
            const row = container.querySelector('.dispense-item-row');
            if(row) {
                const clone = row.cloneNode(true);
                clone.querySelector('select').value = '';
                clone.querySelector('input').value = '';
                container.appendChild(clone);
            }
        }
    </script>
<?php require_once '../includes/footer.php'; ?>


