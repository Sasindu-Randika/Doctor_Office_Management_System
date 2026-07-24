# DocManage - Doctor's Office Management System v2.0

A comprehensive, professional Doctor's Office Management System built with PHP and MySQL.

## Features

- **Role-Based Access**: Admin, Doctor, and Patient portals
- **Appointment Management**: Schedule, confirm, complete, cancel
- **Patient Records**: Full medical history, allergies, emergency contacts
- **Prescriptions**: Digital prescriptions with dosage and instructions
- **Lab Tests**: Order and track lab results
- **Financial Management**: Invoices, payments, insurance claims
- **Inventory Tracking**: Medicine, supplies, equipment stock management
- **Telemedicine**: Virtual session scheduling
- **Emergency Cases**: Severity-based case management
- **Feedback System**: Patient satisfaction ratings
- **Notifications**: Email, SMS, and system notifications
- **Analytics Dashboard**: Real-time charts and statistics with Chart.js
- **PDF Generation**: Print prescriptions, invoices, lab reports
- **Batch Email Reminders**: Automated appointment reminders
- **CSRF Protection**: Security against cross-site request forgery
- **Password Hashing**: Modern PHP password_hash() security

## System Requirements

- PHP 8.0+
- MySQL 5.7+
- MySQL Port: 3307 (configurable in config.php)
- Web Server: Apache/Nginx

## Installation

1. **Clone the project** to your web root (e.g., `C:\xampp\htdocs\doctor_office_management`)

2. **Import the database**:
   ```sql
   mysql -u root -P 3307 < database.sql
   ```

3. **Configure database connection** in `config.php`:
   - `DB_HOST` - Database host (default: localhost)
   - `DB_PORT` - Database port (default: 3307)
   - `DB_USER` - Database user (default: root)
   - `DB_PASS` - Database password (default: empty)
   - `DB_NAME` - Database name (default: doctor_office_management)

4. **Migrate passwords** (required for sample data login):
   ```bash
   php migrate_passwords.php
   ```

5. **Access the system** at: `http://localhost/doctor_office_management`

## Sample Login Credentials

| Role    | Email                  | Password     |
|---------|------------------------|--------------|
| Admin   | admin@docmanage.com    | admin123     |
| Doctor  | dr.smith@docmanage.com | doctor123    |
| Patient | jane@example.com       | patient123   |

## Project Structure

```
/
├── config.php           # Configuration & utility functions
├── database.sql         # Database schema with sample data
├── migrate_passwords.php# Password migration tool
├── index.php            # Landing page
├── login.php            # Authentication
├── register.php         # Patient registration
├── logout.php           # Logout handler
├── test.php             # Connection test
├── composer.json        # PHP dependencies
├── README.md            # This file
│
├── includes/            # Template system
│   ├── header.php       # HTML header
│   ├── footer.php       # HTML footer
│   ├── navbar.php       # Public navbar
│   ├── admin_sidebar.php
│   ├── doctor_sidebar.php
│   ├── patient_sidebar.php
│   ├── alerts.php       # Flash messages
│   └── init.php         # Path initialization
│
├── services/            # Business logic services
│   ├── EmailService.php # Email notifications
│   └── PDFService.php   # PDF generation
│
├── admin/               # Admin modules (16)
├── doctor/              # Doctor modules (7)
├── patient/             # Patient modules (9)
├── css/                 # Stylesheets
├── js/                  # JavaScript
└── assets/              # Images & icons
```

## Admin Modules

1. Dashboard (with Chart.js analytics)
2. Patients Management
3. Appointments
4. Financials
5. Reports
6. Prescriptions
7. Staff & Roles
8. Notifications
9. Inventory
10. Feedback
11. Lab Tests
12. Bookings
13. Emergency
14. Insurance
15. Schedule
16. Telemedicine
17. Analytics

## Doctor Modules

1. Dashboard
2. Patients
3. Appointments
4. Prescriptions
5. Lab Tests
6. Schedule
7. Telemedicine
8. Feedback

## Patient Modules

1. Dashboard
2. Book Appointment
3. Prescriptions
4. Lab Reports
5. Feedback
6. Notifications
7. Telemedicine
8. Insurance

## Recent Improvements (v2.0)

### Bug Fixes
- ✅ Fixed doctor/patient ID mapping in login (was using wrong foreign key)
- ✅ Added password migration script for PHP password_hash() compatibility
- ✅ Removed redundant static HTML files

### Professional Upgrades
- ✅ **Template System**: DRY includes for header, footer, sidebars, alerts
- ✅ **Chart.js Integration**: Interactive doughnut chart on admin dashboard
- ✅ **Email Service**: PHPMailer-ready notification service with welcome emails, appointment reminders, lab result notifications
- ✅ **PDF Service**: Print-ready PDF generation for prescriptions, invoices, lab reports
- ✅ **UI Polish**: Borderless cards, better spacing, consistent styling
- ✅ **Project Standardization**: composer.json, README, proper versioning
- ✅ **Batch Reminders**: Automated appointment reminder email queue

## Database

17 tables with 2 views, proper indexes, foreign key constraints, and sample data.

## Security

- CSRF token protection on all forms
- Session-based authentication
- Role-based access control (`requireRole()`)
- Prepared statements (PDO) - SQL injection prevention
- Input sanitization via `htmlspecialchars()` + `strip_tags()`
- Modern `password_hash()` / `password_verify()` authentication
- Activity logging for audit trail

## License

MIT License
