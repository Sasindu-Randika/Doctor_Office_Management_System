<?php
// admin/inventory.php - Admin Inventory Management
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_item') {
        $itemName = sanitizeInput($_POST['item_name'] ?? '');
        $category = sanitizeInput($_POST['category'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $currentStock = (int)($_POST['current_stock'] ?? 0);
        $minimumStock = (int)($_POST['minimum_stock'] ?? 0);
        $unitPrice = (float)($_POST['unit_price'] ?? 0);
        $supplier = sanitizeInput($_POST['supplier'] ?? '');
        $expiryDate = $_POST['expiry_date'] ?? null;
        
        if (empty($itemName) || empty($category)) {
            setMessage('Item name and category are required.', 'error');
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO inventory_items (item_name, category, description, current_stock, minimum_stock, unit_price, supplier, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$itemName, $category, $description, $currentStock, $minimumStock, $unitPrice, $supplier, $expiryDate]);
                setMessage('Inventory item added successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to add inventory item.', 'error');
            }
        }
        redirectTo('admin/inventory.php');
    }
    
    if ($action === 'update_stock') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $newStock = (int)($_POST['new_stock'] ?? 0);
        $reason = sanitizeInput($_POST['reason'] ?? '');
        
        if ($itemId > 0) {
            try {
                // Update stock
                $stmt = $db->prepare("UPDATE inventory_items SET current_stock = ? WHERE id = ?");
                $stmt->execute([$newStock, $itemId]);
                
                // Add transaction record
                $stmt = $db->prepare("INSERT INTO inventory_transactions (item_id, transaction_type, quantity, reason, created_by) VALUES (?, 'adjustment', ?, ?, ?)");
                $stmt->execute([$itemId, $newStock, $reason, $_SESSION['user_id']]);
                
                setMessage('Stock updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update stock.', 'error');
            }
        }
        redirectTo('admin/inventory.php');
    }
    
    if ($action === 'edit_item') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $itemName = sanitizeInput($_POST['item_name'] ?? '');
        $category = sanitizeInput($_POST['category'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $minimumStock = (int)($_POST['minimum_stock'] ?? 0);
        $unitPrice = (float)($_POST['unit_price'] ?? 0);
        $supplier = sanitizeInput($_POST['supplier'] ?? '');
        $expiryDate = $_POST['expiry_date'] ?? null;
        
        if ($itemId > 0 && !empty($itemName) && !empty($category)) {
            try {
                $stmt = $db->prepare("UPDATE inventory_items SET item_name = ?, category = ?, description = ?, minimum_stock = ?, unit_price = ?, supplier = ?, expiry_date = ? WHERE id = ?");
                $stmt->execute([$itemName, $category, $description, $minimumStock, $unitPrice, $supplier, $expiryDate, $itemId]);
                setMessage('Inventory item updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update inventory item.', 'error');
            }
        }
        redirectTo('admin/inventory.php');
    }
}

// Get inventory items with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE item_name LIKE ? OR category LIKE ? OR supplier LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Get total count
$countSql = "SELECT COUNT(*) as total FROM inventory_items $whereClause";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get inventory items
$sql = "
    SELECT * FROM inventory_items
    $whereClause
    ORDER BY item_name ASC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Get low stock items
$stmt = $db->query("SELECT * FROM inventory_items WHERE current_stock <= minimum_stock ORDER BY current_stock ASC");
$lowStockItems = $stmt->fetchAll();

// Get expiring soon items (within 30 days)
$stmt = $db->query("SELECT * FROM inventory_items WHERE expiry_date IS NOT NULL AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND expiry_date >= CURDATE() ORDER BY expiry_date ASC");
$expiringItems = $stmt->fetchAll();
?>
<?php
$pageTitle = 'Admin - Inventory';
require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/admin_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Inventory Management</span>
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
                <!-- Low Stock Alert -->
                <?php if (!empty($lowStockItems)): ?>
                <div class="alert alert-warning alert-dismissible fade show mb-3">
                    <h6 class="alert-heading"><i class="fa fa-exclamation-triangle me-2"></i>Low Stock Alert</h6>
                    <p class="mb-1">The following items are running low on stock:</p>
                    <ul class="mb-0">
                        <?php foreach ($lowStockItems as $item): ?>
                            <li><?php echo htmlspecialchars($item['item_name']); ?> - <?php echo $item['current_stock']; ?> remaining (min: <?php echo $item['minimum_stock']; ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Expiring Soon Alert -->
                <?php if (!empty($expiringItems)): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-3">
                    <h6 class="alert-heading"><i class="fa fa-clock me-2"></i>Expiring Soon Alert</h6>
                    <p class="mb-1">The following items are expiring within the next 30 days:</p>
                    <ul class="mb-0">
                        <?php foreach ($expiringItems as $item): ?>
                            <li><?php echo htmlspecialchars($item['item_name']); ?> - Expires on: <strong><?php echo formatDate($item['expiry_date']); ?></strong> (Stock: <?php echo $item['current_stock']; ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Inventory Items</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="fa fa-plus me-1"></i> Add Item</button>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by name, category, or supplier..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Item Name</th>
                                        <th>Category</th>
                                        <th>Current Stock</th>
                                        <th>Min Stock</th>
                                        <th>Unit Price</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                                        <td><?php echo $item['current_stock']; ?></td>
                                        <td><?php echo $item['minimum_stock']; ?></td>
                                        <td>$<?php echo number_format($item['unit_price'], 2); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($item['status']) {
                                                'available' => 'bg-success',
                                                'low_stock' => 'bg-warning text-dark',
                                                'out_of_stock' => 'bg-danger',
                                                'expired' => 'bg-secondary',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $item['status'])); ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewItem(<?php echo $item['id']; ?>)"><i class="fa fa-eye"></i></button>
                                            <button class="btn btn-sm btn-warning" onclick="editItem(<?php echo $item['id']; ?>)"><i class="fa fa-edit"></i></button>
                                            <button class="btn btn-sm btn-success" onclick="updateStock(<?php echo $item['id']; ?>, '<?php echo $item['item_name']; ?>', <?php echo $item['current_stock']; ?>)"><i class="fa fa-boxes"></i></button>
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
                
                <!-- Add Item Modal -->
                <div class="modal fade" id="addItemModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Add Inventory Item</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_item">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="item_name" class="form-label">Item Name</label>
                                                <input type="text" class="form-control" id="item_name" name="item_name" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="category" class="form-label">Category</label>
                                                <select class="form-select" id="category" name="category" required>
                                                    <option value="">Select Category</option>
                                                    <option value="medicine">Medicine</option>
                                                    <option value="supplies">Supplies</option>
                                                    <option value="equipment">Equipment</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="current_stock" class="form-label">Current Stock</label>
                                                <input type="number" class="form-control" id="current_stock" name="current_stock" min="0" value="0">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="minimum_stock" class="form-label">Minimum Stock</label>
                                                <input type="number" class="form-control" id="minimum_stock" name="minimum_stock" min="0" value="10">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="unit_price" class="form-label">Unit Price</label>
                                                <input type="number" class="form-control" id="unit_price" name="unit_price" min="0" step="0.01">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="supplier" class="form-label">Supplier</label>
                                                <input type="text" class="form-control" id="supplier" name="supplier">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="expiry_date" class="form-label">Expiry Date</label>
                                                <input type="date" class="form-control" id="expiry_date" name="expiry_date">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Update Stock Modal -->
                <div class="modal fade" id="updateStockModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Update Stock</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_stock">
                                <input type="hidden" name="item_id" id="update_item_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Item</label>
                                        <input type="text" class="form-control" id="update_item_name" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label for="new_stock" class="form-label">New Stock Quantity</label>
                                        <input type="number" class="form-control" id="new_stock" name="new_stock" min="0" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="reason" class="form-label">Reason</label>
                                        <textarea class="form-control" id="reason" name="reason" rows="2" placeholder="Reason for stock adjustment"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Update</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- Edit Item Modal -->
                <div class="modal fade" id="editItemModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Inventory Item</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="edit_item">
                                <input type="hidden" name="item_id" id="edit_item_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_item_name" class="form-label">Item Name</label>
                                                <input type="text" class="form-control" id="edit_item_name" name="item_name" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_category" class="form-label">Category</label>
                                                <select class="form-select" id="edit_category" name="category" required>
                                                    <option value="medicine">Medicine</option>
                                                    <option value="supplies">Supplies</option>
                                                    <option value="equipment">Equipment</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_description" class="form-label">Description</label>
                                        <textarea class="form-control" id="edit_description" name="description" rows="2"></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_minimum_stock" class="form-label">Minimum Stock</label>
                                                <input type="number" class="form-control" id="edit_minimum_stock" name="minimum_stock" min="0">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_unit_price" class="form-label">Unit Price</label>
                                                <input type="number" class="form-control" id="edit_unit_price" name="unit_price" min="0" step="0.01">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_supplier" class="form-label">Supplier</label>
                                                <input type="text" class="form-control" id="edit_supplier" name="supplier">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_expiry_date" class="form-label">Expiry Date</label>
                                                <input type="date" class="form-control" id="edit_expiry_date" name="expiry_date">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- View Item Modal -->
                <div class="modal fade" id="viewItemModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Item Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <h4 id="view_item_name" class="fw-bold mb-3"></h4>
                                <table class="table table-bordered">
                                    <tbody>
                                        <tr><th width="35%">Category</th><td id="view_category"></td></tr>
                                        <tr><th>Current Stock</th><td id="view_current_stock"></td></tr>
                                        <tr><th>Min Stock</th><td id="view_minimum_stock"></td></tr>
                                        <tr><th>Unit Price</th><td id="view_unit_price"></td></tr>
                                        <tr><th>Supplier</th><td id="view_supplier"></td></tr>
                                        <tr><th>Expiry Date</th><td id="view_expiry_date"></td></tr>
                                        <tr><th>Description</th><td id="view_description"></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            
    <script>
        const inventoryData = <?php echo json_encode($items); ?>;
        
        function getItem(id) {
            return inventoryData.find(item => item.id == id);
        }
        
        function viewItem(itemId) {
            const item = getItem(itemId);
            if(item) {
                document.getElementById('view_item_name').textContent = item.item_name;
                document.getElementById('view_category').textContent = item.category;
                document.getElementById('view_current_stock').textContent = item.current_stock;
                document.getElementById('view_minimum_stock').textContent = item.minimum_stock;
                document.getElementById('view_unit_price').textContent = '$' + parseFloat(item.unit_price).toFixed(2);
                document.getElementById('view_supplier').textContent = item.supplier || 'N/A';
                document.getElementById('view_expiry_date').textContent = item.expiry_date || 'N/A';
                document.getElementById('view_description').textContent = item.description || 'N/A';
                new bootstrap.Modal(document.getElementById('viewItemModal')).show();
            }
        }
        
        function editItem(itemId) {
            const item = getItem(itemId);
            if(item) {
                document.getElementById('edit_item_id').value = item.id;
                document.getElementById('edit_item_name').value = item.item_name;
                document.getElementById('edit_category').value = item.category;
                document.getElementById('edit_description').value = item.description;
                document.getElementById('edit_minimum_stock').value = item.minimum_stock;
                document.getElementById('edit_unit_price').value = item.unit_price;
                document.getElementById('edit_supplier').value = item.supplier;
                document.getElementById('edit_expiry_date').value = item.expiry_date;
                new bootstrap.Modal(document.getElementById('editItemModal')).show();
            }
        }
        
        function updateStock(itemId, itemName, currentStock) {
            document.getElementById('update_item_id').value = itemId;
            document.getElementById('update_item_name').value = itemName;
            document.getElementById('new_stock').value = currentStock;
            new bootstrap.Modal(document.getElementById('updateStockModal')).show();
        }
    </script>
<?php require_once '../includes/footer.php'; ?>


