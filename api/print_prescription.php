<?php
/**
 * api/print_prescription.php - Prescription Print/PDF Generator
 * Doctor's Office Management System
 */
require_once '../config.php';
requireLogin();

$db = getDBConnection();
$prescriptionId = (int)($_GET['id'] ?? 0);

if (empty($prescriptionId)) {
    die('Prescription ID is required');
}

try {
    // Get prescription
    $stmt = $db->prepare("
        SELECT p.*, u.full_name as patient_name, u.date_of_birth as patient_dob,
               du.full_name as doctor_name, d.specialization, d.consultation_fee
        FROM prescriptions p
        JOIN patients pt ON p.patient_id = pt.id
        JOIN users u ON pt.user_id = u.id
        JOIN doctors d ON p.doctor_id = d.id
        JOIN users du ON d.user_id = du.id
        WHERE p.id = ?
    ");
    $stmt->execute([$prescriptionId]);
    $prescription = $stmt->fetch();

    if (!$prescription) {
        die('Prescription not found');
    }

    require_once __DIR__ . '/../services/PDFService.php';
    $pdf = new PDFService();
    
    $patient = [
        'full_name' => $prescription['patient_name'],
        'date_of_birth' => $prescription['patient_dob']
    ];
    
    $doctor = [
        'full_name' => $prescription['doctor_name'],
        'specialization' => $prescription['specialization']
    ];
    
    $html = $pdf->generatePrescriptionPDF($prescription, $patient, $doctor);
    $pdf->outputPDF($html);
    
} catch (Exception $e) {
    error_log("Prescription print error: " . $e->getMessage());
    die('Failed to generate prescription PDF');
}