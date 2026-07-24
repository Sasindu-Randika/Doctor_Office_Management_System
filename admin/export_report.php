<?php
// admin/export_report.php - Generate PDF and CSV Exports
require_once '../config.php';
requireRole(['admin']);

$db = getDBConnection();
$type = $_GET['type'] ?? 'monthly';
$format = $_GET['format'] ?? 'excel';

// Helper function to fetch data based on type
function getReportData($db, $type) {
    if ($type === 'monthly') {
        $headers = ['Year', 'Month', 'Revenue', 'Invoice Count'];
        $stmt = $db->query("
            SELECT YEAR(created_at) as year, MONTH(created_at) as month, SUM(final_amount) as revenue, COUNT(*) as invoice_count
            FROM invoices WHERE status = 'paid' GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY year DESC, month DESC
        ");
        $data = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $data[] = [$row['year'], $row['month'], '$' . number_format($row['revenue'], 2), $row['invoice_count']];
        }
        return ['headers' => $headers, 'data' => $data, 'title' => 'Monthly Revenue Report'];
    } elseif ($type === 'patients') {
        $headers = ['Patient Name', 'Email', 'Phone', 'Date Joined'];
        $stmt = $db->query("SELECT u.full_name, u.email, u.phone, p.created_at FROM patients p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
        $data = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $data[] = [$row['full_name'], $row['email'], $row['phone'], date('Y-m-d', strtotime($row['created_at']))];
        }
        return ['headers' => $headers, 'data' => $data, 'title' => 'Patients List'];
    } elseif ($type === 'doctors') {
        $headers = ['Doctor Name', 'Specialization', 'Total Appointments', 'Total Revenue'];
        $stmt = $db->query("
            SELECT u.full_name, d.specialization, COUNT(a.id) as total_appointments, SUM(i.final_amount) as total_revenue
            FROM doctors d JOIN users u ON d.user_id = u.id LEFT JOIN appointments a ON d.id = a.doctor_id LEFT JOIN invoices i ON a.id = i.appointment_id AND i.status = 'paid'
            GROUP BY d.id ORDER BY total_revenue DESC
        ");
        $data = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $data[] = [$row['full_name'], $row['specialization'], $row['total_appointments'], '$' . number_format((float)$row['total_revenue'], 2)];
        }
        return ['headers' => $headers, 'data' => $data, 'title' => 'Doctors Performance Report'];
    }
    return null;
}

$reportData = getReportData($db, $type);
if (!$reportData) {
    die("Unknown report type");
}

if ($format === 'pdf') {
    // Generate a simple HTML page optimized for printing
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title><?php echo $reportData['title']; ?></title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h2 { text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            @media print {
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="no-print" style="margin-bottom: 20px;">
            <button onclick="window.print()" style="padding: 10px 20px; font-size: 16px; cursor: pointer;">Print to PDF</button>
            <button onclick="window.history.back()" style="padding: 10px 20px; font-size: 16px; cursor: pointer;">Back</button>
        </div>
        <h2><?php echo $reportData['title']; ?></h2>
        <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
        <table>
            <thead>
                <tr>
                    <?php foreach ($reportData['headers'] as $header): ?>
                        <th><?php echo htmlspecialchars($header); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData['data'] as $row): ?>
                    <tr>
                        <?php foreach ($row as $cell): ?>
                            <td><?php echo htmlspecialchars($cell); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <script>
            // Automatically prompt print dialog
            window.onload = function() { window.print(); }
        </script>
    </body>
    </html>
    <?php
    exit;
} else {
    // Default to CSV (Excel format fallback)
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=report_' . $type . '_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, $reportData['headers']);
    foreach ($reportData['data'] as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}
