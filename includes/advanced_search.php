<?php
/**
 * includes/advanced_search.php - Advanced Search & Filtering Component
 * Doctor's Office Management System
 * 
 * Include this on any admin list page that needs date range and multi-filter search.
 * Set these variables before including:
 *   $searchFields = ['patient_name', 'doctor_name', 'date', 'status'] (which fields to show)
 *   $searchUrl = 'appointments.php' (current page URL)
 *   $statuses = ['scheduled', 'completed', 'cancelled'] (available status filters)
 */
?>
<div class="card shadow-sm border-0 mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted">Search</label>
                <input type="text" class="form-control form-control-sm" name="search" 
                       placeholder="Search..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
            </div>
            
            <?php if (in_array('date_from', $searchFields ?? ['date_from'])): ?>
            <div class="col-md-2">
                <label class="form-label small text-muted">From Date</label>
                <input type="date" class="form-control form-control-sm" name="date_from" 
                       value="<?php echo htmlspecialchars($_GET['date_from'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">To Date</label>
                <input type="date" class="form-control form-control-sm" name="date_to" 
                       value="<?php echo htmlspecialchars($_GET['date_to'] ?? ''); ?>">
            </div>
            <?php endif; ?>
            
            <?php if (in_array('status', $searchFields ?? ['status'])): ?>
            <div class="col-md-2">
                <label class="form-label small text-muted">Status</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="">All Statuses</option>
                    <?php foreach ($statuses ?? [] as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo (($_GET['status'] ?? '') === $s) ? 'selected' : ''; ?>>
                            <?php echo ucfirst($s); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <?php if (in_array('doctor', $searchFields ?? [])): ?>
            <div class="col-md-2">
                <label class="form-label small text-muted">Doctor</label>
                <select class="form-select form-select-sm" name="doctor_id">
                    <option value="">All Doctors</option>
                    <?php foreach ($doctorList ?? [] as $doc): ?>
                        <option value="<?php echo $doc['id']; ?>" <?php echo ((int)($_GET['doctor_id'] ?? 0) === $doc['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($doc['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fa fa-search"></i></button>
            </div>
            <div class="col-md-1">
                <a href="<?php echo $searchUrl ?? basename($_SERVER['PHP_SELF']); ?>" class="btn btn-outline-secondary btn-sm w-100"><i class="fa fa-times"></i></a>
            </div>
        </form>
    </div>
