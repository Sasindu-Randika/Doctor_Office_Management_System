<?php
/**
 * includes/alerts.php - Flash Message Display
 * Doctor's Office Management System
 */
$message = getMessage();
if ($message): ?>
<div class="container mt-3">
    <div class="alert alert-<?php echo $message['type'] === 'error' ? 'danger' : $message['type']; ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($message['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
</div>
<?php endif; ?>
