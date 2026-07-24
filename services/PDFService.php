<?php
/**
 * services/PDFService.php - PDF Generation Service
 * Doctor's Office Management System
 * 
 * Generates PDF documents for:
 * - Prescription printouts
 * - Invoices and receipts
 * - Lab report certificates
 * - Patient history summaries
 * 
 * Uses a pure PHP approach with HTML-to-PDF rendering.
 * For production, consider using TCPDF, Dompdf, or mPDF libraries.
 */

class PDFService {
    
    /**
     * Generate a prescription PDF
     * @param array $prescription Prescription data
     * @param array $patient Patient info
     * @param array $doctor Doctor info
     * @return string HTML content that can be printed as PDF via browser print
     */
    public function generatePrescriptionPDF($prescription, $patient, $doctor) {
        $html = $this->getPDFHeader('Prescription');
        $html .= "
        <div class='container'>
            <div class='header'>
                <h1>" . SITE_NAME . " Medical Center</h1>
                <p>" . SITE_DESCRIPTION . "</p>
                <p><strong>Prescription #:</strong> " . htmlspecialchars($prescription['id'] ?? 'N/A') . "</p>
                <p><strong>Date:</strong> " . formatDate($prescription['prescription_date'] ?? date('Y-m-d')) . "</p>
            </div>
            <hr>
            <table class='info-table'>
                <tr>
                    <td><strong>Patient:</strong> " . htmlspecialchars($patient['full_name'] ?? 'N/A') . "</td>
                    <td><strong>Doctor:</strong> " . htmlspecialchars($doctor['full_name'] ?? 'N/A') . "</td>
                </tr>
                <tr>
                    <td><strong>DOB:</strong> " . htmlspecialchars($patient['date_of_birth'] ?? 'N/A') . "</td>
                    <td><strong>Specialization:</strong> " . htmlspecialchars($doctor['specialization'] ?? 'N/A') . "</td>
                </tr>
            </table>
            <hr>
            <h3>Medications</h3>
            <table class='data-table'>
                <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Dosage</th>
                        <th>Instructions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>" . nl2br(htmlspecialchars($prescription['medicines'] ?? 'N/A')) . "</td>
                        <td>" . nl2br(htmlspecialchars($prescription['dosage'] ?? 'N/A')) . "</td>
                        <td>" . nl2br(htmlspecialchars($prescription['instructions'] ?? 'N/A')) . "</td>
                    </tr>
                </tbody>
            </table>
            <hr>
            <div class='footer'>
                <p><strong>Status:</strong> " . ucfirst($prescription['status'] ?? 'Active') . "</p>
                <p class='disclaimer'>This is a computer-generated prescription. Valid only with doctor's signature.</p>
                <div class='signature-line'>
                    <p>_________________________</p>
                    <p>Doctor's Signature</p>
                </div>
            </div>
        </div>
        " . $this->getPDFFooter();
        
        return $html;
    }
    
    /**
     * Generate an invoice PDF
     * @param array $invoice Invoice data
     * @param array $patient Patient info
     * @param array $items Line items
     * @return string HTML content
     */
    public function generateInvoicePDF($invoice, $patient, $items = []) {
        $html = $this->getPDFHeader('Invoice');
        $html .= "
        <div class='container'>
            <div class='header'>
                <h1>" . SITE_NAME . " Medical Center</h1>
                <p>" . SITE_DESCRIPTION . "</p>
                <p><strong>Invoice #:</strong> " . htmlspecialchars($invoice['invoice_number'] ?? 'N/A') . "</p>
                <p><strong>Date:</strong> " . formatDate($invoice['created_at'] ?? date('Y-m-d')) . "</p>
                <p><strong>Due Date:</strong> " . formatDate($invoice['due_date'] ?? 'N/A') . "</p>
            </div>
            <hr>
            <table class='info-table'>
                <tr>
                    <td><strong>Bill To:</strong><br>
                        " . htmlspecialchars($patient['full_name'] ?? 'N/A') . "<br>
                        " . htmlspecialchars($patient['email'] ?? '') . "<br>
                        " . htmlspecialchars($patient['phone'] ?? '') . "
                    </td>
                    <td><strong>Status:</strong> " . ucfirst($invoice['status'] ?? 'Pending') . "</td>
                </tr>
            </table>
            <hr>
            <table class='data-table'>
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Medical Consultation</td>
                        <td>$" . number_format($invoice['total_amount'] ?? 0, 2) . "</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td><strong>$" . number_format($invoice['total_amount'] ?? 0, 2) . "</strong></td>
                    </tr>
                    <tr>
                        <td>Discount</td>
                        <td>-$" . number_format($invoice['discount_amount'] ?? 0, 2) . "</td>
                    </tr>
                    <tr>
                        <td>Tax</td>
                        <td>$" . number_format($invoice['tax_amount'] ?? 0, 2) . "</td>
                    </tr>
                    <tr class='total-row'>
                        <td><strong>Final Amount</strong></td>
                        <td><strong>$" . number_format($invoice['final_amount'] ?? 0, 2) . "</strong></td>
                    </tr>
                </tfoot>
            </table>
            <hr>
            <div class='footer'>
                <p class='disclaimer'>Thank you for choosing " . SITE_NAME . ".</p>
            </div>
        </div>
        " . $this->getPDFFooter();
        
        return $html;
    }
    
    /**
     * Generate a lab report PDF
     * @param array $test Lab test data
     * @param array $patient Patient info
     * @param array $doctor Doctor info
     * @return string HTML content
     */
    public function generateLabReportPDF($test, $patient, $doctor) {
        $html = $this->getPDFHeader('Lab Report');
        $html .= "
        <div class='container'>
            <div class='header'>
                <h1>" . SITE_NAME . " Medical Center</h1>
                <p>Clinical Laboratory Report</p>
                <p><strong>Report #:</strong> " . htmlspecialchars($test['id'] ?? 'N/A') . "</p>
                <p><strong>Test Date:</strong> " . formatDate($test['test_date'] ?? date('Y-m-d')) . "</p>
            </div>
            <hr>
            <table class='info-table'>
                <tr>
                    <td><strong>Patient:</strong> " . htmlspecialchars($patient['full_name'] ?? 'N/A') . "</td>
                    <td><strong>Ordered By:</strong> " . htmlspecialchars($doctor['full_name'] ?? 'N/A') . "</td>
                </tr>
            </table>
            <hr>
            <h3>Test: " . htmlspecialchars($test['test_name'] ?? 'N/A') . "</h3>
            <table class='data-table'>
                <tr>
                    <th>Result</th>
                    <td>" . nl2br(htmlspecialchars($test['result'] ?? 'Pending')) . "</td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td><span class='status-" . ($test['status'] ?? 'pending') . "'>" . ucfirst($test['status'] ?? 'Pending') . "</span></td>
                </tr>
                <tr>
                    <th>Lab Notes</th>
                    <td>" . nl2br(htmlspecialchars($test['lab_notes'] ?? 'N/A')) . "</td>
                </tr>
            </table>
            <hr>
            <div class='footer'>
                <p class='disclaimer'>This report is for informational purposes only. Consult your physician for interpretation.</p>
            </div>
        </div>
        " . $this->getPDFFooter();
        
        return $html;
    }
    
    /**
     * Get PDF HTML header with styles
     * @param string $title Document title
     * @return string HTML header
     */
    private function getPDFHeader($title) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>{$title} - " . SITE_NAME . "</title>
            <style>
                @page { margin: 20mm; }
                body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12pt; color: #333; line-height: 1.6; }
                .container { max-width: 800px; margin: 0 auto; padding: 20px; }
                .header { text-align: center; margin-bottom: 20px; }
                .header h1 { color: #0d6efd; margin: 0; font-size: 22pt; }
                .header p { margin: 5px 0; color: #666; }
                .info-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                .info-table td { padding: 8px; vertical-align: top; }
                .data-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                .data-table th, .data-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
                .data-table th { background: #f8f9fa; font-weight: bold; }
                .data-table tfoot td { border-top: 2px solid #333; }
                .total-row { background: #f0f0f0; }
                .footer { margin-top: 30px; text-align: center; }
                .disclaimer { font-size: 9pt; color: #999; margin-top: 20px; }
                .signature-line { margin-top: 40px; text-align: right; }
                .status-completed { color: #198754; font-weight: bold; }
                .status-pending { color: #ffc107; font-weight: bold; }
                .status-cancelled { color: #dc3545; font-weight: bold; }
                @media print {
                    .no-print { display: none; }
                    body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
                }
                .print-btn { background: #0d6efd; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 12pt; }
            </style>
        </head>
        <body>
            <div class='no-print' style='text-align: center; margin-bottom: 20px;'>
                <button class='print-btn' onclick='window.print()'><i class='fa fa-print'></i> Print / Save as PDF</button>
                <hr>
            </div>
        ";
    }
    
    /**
     * Get PDF HTML footer
     * @return string HTML footer
     */
    private function getPDFFooter() {
        return "
            <div class='no-print' style='text-align: center; margin-top: 20px;'>
                <hr>
                <button class='print-btn' onclick='window.print()'>Print / Save as PDF</button>
            </div>
            <script>
                window.onafterprint = function() { window.close(); };
            </script>
        </body>
        </html>";
    }
    
    /**
     * Output HTML as a printable page (opens in browser print dialog)
     * @param string $html The HTML content to print
     */
    public function outputPDF($html) {
        echo $html;
        exit;
    }
}
