MYSTUDENTAID - PHP, MYSQL AND XAMPP

INSTALLATION
1. Extract the MyStudentAid-Simplified folder into C:\xampp\htdocs\
2. Open XAMPP Control Panel.
3. Start Apache and MySQL.
4. Open http://localhost/phpmyadmin
5. Create a database named mystudentaid.
6. Select the mystudentaid database and import database/mystudentaid.sql.
7. Open http://localhost/MyStudentAid-Simplified/setup.php once. This creates or refreshes the two main demo accounts and adds the larger sample dataset (student profiles, aid programmes, eligibility rules and application outcomes). It does not delete existing applications or uploaded evidence.
8. Open http://localhost/MyStudentAid-Simplified/index.php

DEMO ACCOUNTS
Student: aina.rahman@student.utem.edu.my
Password: Student@12345

Admin: admin@utem.edu.my
Password: Admin@12345

Additional sample student accounts (all use the same password):
Password: Demo@12345
Emails: danish.azlan@demo.mystudentaid.local, izzati.hamdan@demo.mystudentaid.local, amirul.rosli@demo.mystudentaid.local, hajar.zulkifli@demo.mystudentaid.local, farhan.abdullah@demo.mystudentaid.local, syafiqah.ismail@demo.mystudentaid.local, daniel.tan@demo.mystudentaid.local, aisyah.mohamad@demo.mystudentaid.local, firdaus.yusof@demo.mystudentaid.local, jia.hui.lee@demo.mystudentaid.local, amalina.saad@demo.mystudentaid.local, arif.danish@demo.mystudentaid.local, kavitha.rajan@demo.mystudentaid.local, nurul.ain@demo.mystudentaid.local, haziq.mustaffa@demo.mystudentaid.local, mei.ling.chong@demo.mystudentaid.local, afiqah.omar@demo.mystudentaid.local, syed.amir@demo.mystudentaid.local, nadia.kamarudin@demo.mystudentaid.local, ravi.kumar@demo.mystudentaid.local

The records prefixed [DEMO] and the sample eligibility limits are fictional demonstration data. Verify official programme criteria and deadlines before using real applicants.

UPDATING AN EXISTING INSTALLATION
If you already installed the previous MyStudentAid version, keep your existing mystudentaid
database. Do NOT create another database and do NOT import the initial SQL file again. Replace
the old project folder with this updated folder, then open the website. The code will add only
the missing review fields to your existing applications table automatically.

DATABASE UPDATE
This updated version keeps using the SAME mystudentaid database and the existing tables.
When the website connects, php/db.php checks for the additional application-review columns
and adds only missing columns to the existing applications table. It does not create a second
database and does not delete existing student, programme or application records.
Make a backup in phpMyAdmin before replacing an older project folder.

NEW / IMPROVED FUNCTIONS
- Students must attach proof when recording a new application.
- Students can request a status update and must attach proof and an explanation.
- Administrators can open uploaded proof, review requests and update the application status.
- Administrators can save agency contact details, email or call the agency, and record the
  verification result and notes. The system does not contact the agency automatically.
- Eligibility checks now handle missing profile information, unsupported rules and programmes
  without rules instead of incorrectly presenting them as eligible.
- Admin analytics and printable reports include application and verification information.
- Long student names wrap correctly in the sidebar and dashboard greeting.

UPLOADS
Evidence files are stored in the uploads folder. Direct folder access is blocked. Files are
opened through view_evidence.php, which checks whether the logged-in user owns the application
or is an administrator.

SUPPORTED EVIDENCE
PDF, JPG and PNG files up to 5MB.

IMPORTANT
This is a student project. The eligibility checker is an initial guide only. The aid provider
makes the final eligibility and award decision. Agency verification must be performed by the
administrator using the official contact details and then recorded in the application review.


Additional improvements:
- Login statistics now come from the active programme/provider records in MySQL instead of fixed numbers. The login heading is role-neutral and redirects each account to the correct dashboard.
- Running setup.php again synchronizes the published demo login details, which fixes old demo password hashes left in an existing database. This resets only the two named demo accounts.
- Admin eligibility rules support full create, read, update and delete operations. Admins can change the programme, condition type, value and description; student checks use the saved changes.
- Student eligibility checker assesses every active programme in one view and links to each programme's application section.
- Student and admin dashboards include a programme-selectable application status graph and approval rate.
- Admin analytics and printable reports can show all programmes or one selected programme.
- Admin can edit programme details as well as remove programmes from the active directory.

DEMO DATASET
The setup page can be run again to add any missing demo rows. It does not delete existing users, programmes, rules, applications or uploaded evidence. The sample dataset includes 20 additional student accounts, 10 clearly labelled demonstration programmes, their sample eligibility rules and varied application statuses for dashboard charts.
