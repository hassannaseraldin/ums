# UniFlow University Management System

A WAMP-ready PHP + MySQL university management website with four roles:
- System Administrator
- Registrar
- Instructor
- Student

## Included features
- Secure login with password hashing
- Role-based dashboards
- Admin user management, announcements, logs, settings
- Registrar course, section, enrollment, and attestation management
- Instructor attendance, grades, materials, announcements, student email links
- Student courses, schedule, attendance, grades, materials, announcements
- New: colored GPA graph for students
- New: student payment tracking with course fees and payment history
- New: instructor compensation visibility
- New: admin finance and parking management page
- New: university-style attestation request workflow with multiple attestation types
- Responsive premium dashboard design

## Attestation module added
Students can now submit official attestation requests from **Student → Attestations**.
The system supports multiple attestation types, including:
- Enrollment Certificate
- Transcript Attestation
- Tuition Payment Certificate
- Graduation Attestation
- Attendance Attestation
- Expected Graduation Certificate

Registrar staff can review these requests from **Registrar → Attestations**, update the workflow status, add notes, and issue reference codes.

## WAMP setup
1. Copy the folder `university-system` into your `www` directory.
2. Open **phpMyAdmin**.
3. In phpMyAdmin, create a database named `university_system`.
4. Select that database, open the **Import** tab, and import `database.sql`.
5. Start **Apache** and **MySQL** in WAMP.
6. Open:
   - `http://localhost/university-system/`

## Default database config
File: `includes/db.php`
- host: `localhost`
- database: `university_system`
- user: `root`
- password: `` (empty)

Change these values if your WAMP setup is different.

## Starter accounts
All starter accounts use this password:
- `password123`

Accounts:
- Admin: `admin@uniflow.test`
- Registrar: `registrar@uniflow.test`
- Instructor: `instructor@uniflow.test`
- Student: `student@uniflow.test`

## Notes
- Keep the project folder name as `university-system`, or update links if you rename it.
- Material links can be replaced with local uploads or direct public URLs.
- The instructor “Email all students” feature uses the default mail application via `mailto:`.
- If you already imported an older database, re-import `database.sql` so the new finance, payments, parking, and attestation tables are added cleanly.
- The app also contains a safety migration in `includes/db.php` that creates the new attestation tables automatically if you open the updated project on top of an older database.

## If you see a database error
- Confirm the database name is exactly `university_system`.
- Import `database.sql` into that database, not into another one.
- If you imported an older version before, drop the old `university_system` database and re-import the new SQL file.
