-- Doctor's Office Management System Database
-- Created for PHP/MySQL Integration
-- Version: 1.0

-- Drop existing database if it exists
DROP DATABASE IF EXISTS doctor_office_management;
CREATE DATABASE doctor_office_management;
USE doctor_office_management;

-- =============================================
-- CORE USER TABLES
-- =============================================

-- 1. Users table (Main user table)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    gender ENUM('Male', 'Female', 'Other'),
    date_of_birth DATE,
    role ENUM('admin', 'doctor', 'patient') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Doctors table (Doctor-specific info)
CREATE TABLE doctors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    specialization VARCHAR(100),
    license_number VARCHAR(50),
    experience_years INT,
    consultation_fee DECIMAL(10,2),
    bio TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 3. Patients table (Patient-specific info)
CREATE TABLE patients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    emergency_contact VARCHAR(100),
    emergency_phone VARCHAR(20),
    insurance_provider VARCHAR(100),
    insurance_policy_number VARCHAR(50),
    medical_history TEXT,
    allergies TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- APPOINTMENT MANAGEMENT
-- =============================================

-- 4. Appointments table
CREATE TABLE appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration_minutes INT DEFAULT 30,
    status ENUM('scheduled', 'confirmed', 'completed', 'cancelled', 'no_show') DEFAULT 'scheduled',
    reason TEXT,
    diagnosis TEXT NULL,
    prescription_notes TEXT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- 5. Doctor schedules table
CREATE TABLE doctor_schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    doctor_id INT NOT NULL,
    day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- =============================================
-- MEDICAL RECORDS
-- =============================================

-- 6. Prescriptions table
CREATE TABLE prescriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_id INT,
    prescription_date DATE NOT NULL,
    medicines TEXT NOT NULL,
    dosage TEXT,
    instructions TEXT,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- 7. Lab tests table
CREATE TABLE lab_tests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_id INT,
    test_name VARCHAR(100) NOT NULL,
    test_date DATE NOT NULL,
    result TEXT,
    status ENUM('pending', 'completed', 'requires_review') DEFAULT 'pending',
    lab_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- =============================================
-- FINANCIAL MANAGEMENT
-- =============================================

-- 8. Invoices table
CREATE TABLE invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(20) UNIQUE NOT NULL,
    patient_id INT NOT NULL,
    appointment_id INT,
    total_amount DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    final_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'paid', 'overdue', 'cancelled') DEFAULT 'pending',
    due_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- 9. Payments table
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'insurance', 'online') NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    transaction_id VARCHAR(100),
    notes TEXT,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
);

-- =============================================
-- INVENTORY MANAGEMENT
-- =============================================

-- 10. Inventory items table
CREATE TABLE inventory_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    item_name VARCHAR(100) NOT NULL,
    category ENUM('medicine', 'supplies', 'equipment') NOT NULL,
    description TEXT,
    current_stock INT NOT NULL DEFAULT 0,
    minimum_stock INT NOT NULL DEFAULT 10,
    unit_price DECIMAL(10,2),
    supplier VARCHAR(100),
    expiry_date DATE,
    status ENUM('available', 'low_stock', 'out_of_stock', 'expired') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 11. Inventory transactions table
CREATE TABLE inventory_transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    item_id INT NOT NULL,
    transaction_type ENUM('in', 'out', 'adjustment') NOT NULL,
    quantity INT NOT NULL,
    reason VARCHAR(200),
    reference_id INT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES inventory_items(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- COMMUNICATION & FEEDBACK
-- =============================================

-- 12. Notifications table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('email', 'sms', 'system') NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    scheduled_at TIMESTAMP,
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 13. Feedback table
CREATE TABLE feedback (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    appointment_id INT,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    message TEXT,
    status ENUM('submitted', 'reviewed', 'replied') DEFAULT 'submitted',
    admin_reply TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- =============================================
-- TELEMEDICINE
-- =============================================

-- 14. Telemedicine sessions table
CREATE TABLE telemedicine_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_id INT,
    session_date DATE NOT NULL,
    session_time TIME NOT NULL,
    duration_minutes INT DEFAULT 30,
    meeting_url VARCHAR(500),
    status ENUM('scheduled', 'active', 'completed', 'cancelled') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- =============================================
-- INSURANCE & CLAIMS
-- =============================================

-- 15. Insurance claims table
CREATE TABLE insurance_claims (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    invoice_id INT NOT NULL,
    insurance_provider VARCHAR(100) NOT NULL,
    policy_number VARCHAR(50) NOT NULL,
    claim_amount DECIMAL(10,2) NOT NULL,
    status ENUM('submitted', 'approved', 'rejected', 'pending') DEFAULT 'submitted',
    submission_date DATE NOT NULL,
    response_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
);

-- =============================================
-- EMERGENCY MANAGEMENT
-- =============================================

-- 16. Emergency cases table
CREATE TABLE emergency_cases (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT,
    emergency_type VARCHAR(100) NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') NOT NULL,
    description TEXT NOT NULL,
    status ENUM('active', 'resolved', 'transferred') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL
);

-- =============================================
-- SYSTEM SETTINGS
-- =============================================

-- 17. System settings table
CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================
-- SAMPLE DATA INSERTION
-- =============================================

-- IMPORTANT: Sample passwords below use MD5() for SQL-only seeding.
-- After importing this SQL, you MUST run: php migrate_passwords.php
-- This will re-hash all passwords to use PHP's password_hash() for login compatibility.
-- Sample passwords: admin123, doctor123, doctor456, doctor789, patient123, patient456, patient789, patient101

-- Insert admin user
INSERT INTO users (full_name, email, password, role) VALUES 
('Admin User', 'admin@docmanage.com', MD5('admin123'), 'admin');

-- Insert sample doctors
INSERT INTO users (full_name, email, password, phone, gender, role) VALUES 
('Dr. John Smith', 'dr.smith@docmanage.com', MD5('doctor123'), '555-0101', 'Male', 'doctor'),
('Dr. Emily Johnson', 'dr.johnson@docmanage.com', MD5('doctor456'), '555-0102', 'Female', 'doctor'),
('Dr. Michael Brown', 'dr.brown@docmanage.com', MD5('doctor789'), '555-0103', 'Male', 'doctor');

INSERT INTO doctors (user_id, specialization, license_number, experience_years, consultation_fee) VALUES 
(2, 'General Medicine', 'MD12345', 10, 150.00),
(3, 'Cardiology', 'MD12346', 8, 200.00),
(4, 'Pediatrics', 'MD12347', 12, 180.00);

-- Insert sample patients
INSERT INTO users (full_name, email, password, phone, gender, date_of_birth, role) VALUES 
('Jane Doe', 'jane@example.com', MD5('patient123'), '555-0201', 'Female', '1990-06-09', 'patient'),
('John Lee', 'john@example.com', MD5('patient456'), '555-0202', 'Male', '1986-02-15', 'patient'),
('Mary King', 'mary@example.com', MD5('patient789'), '555-0203', 'Female', '1992-11-22', 'patient'),
('Robert Wilson', 'robert@example.com', MD5('patient101'), '555-0204', 'Male', '1988-08-14', 'patient');

INSERT INTO patients (user_id, emergency_contact, emergency_phone, insurance_provider, insurance_policy_number) VALUES 
(5, 'John Doe', '555-0301', 'HealthSecure', 'HS-102548'),
(6, 'Sarah Lee', '555-0302', 'SafeLife', 'SL-982014'),
(7, 'David King', '555-0303', 'MediCare Plus', 'MP-456789'),
(8, 'Lisa Wilson', '555-0304', 'HealthGuard', 'HG-789123');

-- Insert sample appointments
INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, reason) VALUES 
(1, 1, '2025-10-24', '09:00:00', 'completed', 'Regular checkup'),
(2, 2, '2025-10-24', '11:45:00', 'completed', 'Heart consultation'),
(3, 3, '2025-10-25', '14:30:00', 'scheduled', 'Child vaccination'),
(4, 1, '2025-10-26', '10:15:00', 'scheduled', 'Follow-up visit'),
(1, 2, '2025-10-27', '15:00:00', 'scheduled', 'Cardiology follow-up');

-- Insert sample prescriptions
INSERT INTO prescriptions (patient_id, doctor_id, appointment_id, prescription_date, medicines, dosage, instructions) VALUES 
(1, 1, 1, '2025-10-24', 'Ibuprofen, Paracetamol', '200mg, 500mg', 'Take with food twice daily'),
(2, 2, 2, '2025-10-24', 'Amoxicillin', '500mg', 'Take three times daily for 7 days'),
(3, 3, 3, '2025-10-25', 'Vitamin D, Calcium', '1000IU, 500mg', 'Take once daily with breakfast');

-- Insert sample lab tests
INSERT INTO lab_tests (patient_id, doctor_id, appointment_id, test_name, test_date, result, status) VALUES 
(1, 1, 1, 'Blood Count', '2025-10-22', 'Normal', 'completed'),
(2, 2, 2, 'X-Ray Chest', '2025-10-21', 'Requires Review', 'pending'),
(3, 3, 3, 'Urine Test', '2025-10-23', 'Normal', 'completed');

-- Insert sample invoices
INSERT INTO invoices (invoice_number, patient_id, appointment_id, total_amount, final_amount, status, due_date) VALUES 
('INV1001', 1, 1, 230.00, 230.00, 'paid', '2025-11-24'),
('INV1002', 2, 2, 180.00, 180.00, 'paid', '2025-11-24'),
('INV1003', 3, 3, 150.00, 150.00, 'pending', '2025-11-25'),
('INV1004', 4, 4, 200.00, 200.00, 'pending', '2025-11-26');

-- Insert sample payments
INSERT INTO payments (invoice_id, amount, payment_method, transaction_id) VALUES 
(1, 230.00, 'card', 'TXN001'),
(2, 180.00, 'insurance', 'TXN002');

-- Insert sample inventory items
INSERT INTO inventory_items (item_name, category, current_stock, minimum_stock, unit_price, supplier, status) VALUES 
('Paracetamol', 'medicine', 260, 50, 0.50, 'MedSupply Co.', 'available'),
('Thermometers', 'supplies', 12, 20, 25.00, 'MedEquip Ltd.', 'low_stock'),
('Surgical Gloves', 'supplies', 0, 100, 0.25, 'SafeMed Inc.', 'out_of_stock'),
('Ibuprofen', 'medicine', 150, 30, 0.75, 'MedSupply Co.', 'available'),
('Blood Pressure Monitor', 'equipment', 5, 3, 150.00, 'MedEquip Ltd.', 'available');

-- Insert sample notifications
INSERT INTO notifications (user_id, title, message, type, status) VALUES 
(5, 'Appointment Reminder', 'Your appointment with Dr. Smith is tomorrow at 9:00 AM', 'email', 'sent'),
(6, 'Prescription Ready', 'Your prescription is ready for pickup', 'sms', 'pending'),
(7, 'Lab Results Available', 'Your lab test results are now available', 'system', 'sent');

-- Insert sample feedback
INSERT INTO feedback (patient_id, appointment_id, rating, message, status) VALUES 
(1, 1, 5, 'Great service and friendly staff!', 'reviewed'),
(2, 2, 4, 'Quick appointments, but waiting time could be better.', 'submitted'),
(3, 3, 5, 'Dr. Johnson was excellent with my child.', 'reviewed');

-- Insert sample telemedicine sessions
INSERT INTO telemedicine_sessions (patient_id, doctor_id, appointment_id, session_date, session_time, status) VALUES 
(1, 1, 1, '2025-10-29', '14:30:00', 'scheduled'),
(2, 2, 2, '2025-10-30', '11:00:00', 'completed');

-- Insert sample insurance claims
INSERT INTO insurance_claims (patient_id, invoice_id, insurance_provider, policy_number, claim_amount, status, submission_date) VALUES 
(1, 1, 'HealthSecure', 'HS-102548', 230.00, 'approved', '2025-10-24'),
(2, 2, 'SafeLife', 'SL-982014', 180.00, 'pending', '2025-10-24');

-- Insert sample emergency cases
INSERT INTO emergency_cases (patient_id, doctor_id, emergency_type, severity, description, status) VALUES 
(1, 1, 'Workplace Injury', 'medium', 'Patient fell at work, minor cuts and bruises', 'resolved'),
(2, 2, 'Heart Attack', 'critical', 'Patient experiencing chest pain and shortness of breath', 'resolved');

-- Insert sample doctor schedules
INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time) VALUES 
(1, 'Monday', '09:00:00', '17:00:00'),
(1, 'Tuesday', '09:00:00', '17:00:00'),
(1, 'Wednesday', '09:00:00', '17:00:00'),
(1, 'Thursday', '09:00:00', '17:00:00'),
(1, 'Friday', '09:00:00', '17:00:00'),
(2, 'Monday', '08:00:00', '16:00:00'),
(2, 'Tuesday', '08:00:00', '16:00:00'),
(2, 'Wednesday', '08:00:00', '16:00:00'),
(2, 'Thursday', '08:00:00', '16:00:00'),
(2, 'Friday', '08:00:00', '16:00:00'),
(3, 'Monday', '10:00:00', '18:00:00'),
(3, 'Tuesday', '10:00:00', '18:00:00'),
(3, 'Wednesday', '10:00:00', '18:00:00'),
(3, 'Thursday', '10:00:00', '18:00:00'),
(3, 'Friday', '10:00:00', '18:00:00');

-- Insert sample system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES 
('clinic_name', 'DocManage Medical Center', 'Name of the medical center'),
('clinic_address', '123 Medical Street, Health City', 'Address of the medical center'),
('clinic_phone', '+1 800 123 4567', 'Main phone number'),
('clinic_email', 'contact@docmanage.com', 'Main email address'),
('appointment_duration', '30', 'Default appointment duration in minutes'),
('currency', 'USD', 'Default currency for billing'),
('timezone', 'America/New_York', 'System timezone');

-- =============================================
-- INDEXES FOR PERFORMANCE
-- =============================================

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_appointments_date ON appointments(appointment_date);
CREATE INDEX idx_appointments_doctor ON appointments(doctor_id);
CREATE INDEX idx_appointments_patient ON appointments(patient_id);
CREATE INDEX idx_invoices_patient ON invoices(patient_id);
CREATE INDEX idx_invoices_status ON invoices(status);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_status ON notifications(status);

-- =============================================
-- VIEWS FOR COMMON QUERIES
-- =============================================

-- View for appointment details with patient and doctor names
CREATE VIEW appointment_details AS
SELECT 
    a.id,
    a.appointment_date,
    a.appointment_time,
    a.status,
    a.reason,
    p.user_id as patient_user_id,
    pu.full_name as patient_name,
    pu.email as patient_email,
    pu.phone as patient_phone,
    d.user_id as doctor_user_id,
    du.full_name as doctor_name,
    d.specialization
FROM appointments a
JOIN patients p ON a.patient_id = p.id
JOIN users pu ON p.user_id = pu.id
JOIN doctors d ON a.doctor_id = d.id
JOIN users du ON d.user_id = du.id;

-- View for invoice details with patient information
CREATE VIEW invoice_details AS
SELECT 
    i.id,
    i.invoice_number,
    i.total_amount,
    i.final_amount,
    i.status,
    i.due_date,
    i.created_at,
    p.user_id as patient_user_id,
    u.full_name as patient_name,
    u.email as patient_email,
    u.phone as patient_phone
FROM invoices i
JOIN patients p ON i.patient_id = p.id
JOIN users u ON p.user_id = u.id;

-- =============================================
-- END OF DATABASE SETUP
-- =============================================

-- Display completion message
SELECT 'Doctor Office Management System Database Created Successfully!' as Status;


