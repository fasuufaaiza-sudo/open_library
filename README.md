# RSU Library â€“ Red Sea University Library

Existing plain PHP, MySQL/PDO, HTML, CSS, and JavaScript library system for XAMPP. No framework or alternate database is used.

## Update an existing installation

1. Start MySQL and Apache in XAMPP.
2. Open phpMyAdmin and export a backup of the existing `open_library` database.
3. Select `open_library`, open **Import**, and import `database/rsu_library_migration.sql`.
4. Visit the existing project URL. Student accounts and borrowing history remain in place. If there is no administrator account, opening `admin/login.php` provisions the initial admin account.

The migration adds administrator usernames, student activation and first-login password-change columns, guarantor and borrowing duration columns, and the return-request status. It creates the requested categories and adds requested titles without duplicating existing title/author or ISBN records. It does not drop existing users, books, or borrowing history. Existing books in retired categories are retained and associated with General Knowledge; existing category rows are retained.

## XAMPP setup for a new database

For a brand-new empty local database only, import `database/open_library.sql` using phpMyAdmin. It creates the `open_library` database and sample data. It is a fresh-install SQL file and includes destructive table recreation; never import it into a database containing existing records. Configure the credentials in `config/database.php` if your local MySQL settings differ from the XAMPP defaults, then open the project folder through `http://localhost/`.

## RSU Library features

- Student registration stores full name, one of the seven approved departments, Student ID, phone, email, and a hashed initial password derived as Student ID + 123. Students must change it on first sign-in; email and Student ID must be unique.
- Students can browse, search, and filter books, request loans for 7, 14, 21, or 30 days, supply a university guarantor, view borrowing history, and request a return. An administrator confirms returns before inventory is increased.
- Administrators can manage books and categories, search students, activate or deactivate student accounts, approve/reject borrowing requests, confirm returns, and view inventory and status reports. Available copies are calculated as total copies minus borrowed copies and updated in transactions.
- The public About section introduces Red Sea University and explains the library's academic role. Contact fields remain editable placeholders until verified university details are provided.

Public registration creates student accounts only. The first visit to `admin/login.php` creates a hashed default administrator only if the database has no admin accounts. For an existing installation with an admin account, its role is retained; an unassigned admin username is set to `admin` if available.

## Migration script

Use `database/rsu_library_migration.sql` for the existing database. Back up the database first. The script is designed to be rerun and does not replace MySQL or the project's PHP/PDO connection.

## Separate portals and first sign-in

- Student sign-in: `login.php`; authenticate with Student ID and password. New registrations receive the initial password Student ID + `123` and must change it before entering the portal. The value is stored only as a PHP password hash.
- Administrator sign-in: `admin/login.php`; administrators sign in with their username only. For a newly provisioned database, initial credentials are username `admin` and password `admin123`. Change this password immediately from Admin → Settings. Existing admin accounts retain their existing password; the first existing admin account is assigned username `admin` when it does not already exist.
- Admin and student pages verify the account role against MySQL. Students are redirected away from admin pages; admin accounts are routed to the admin dashboard.
- Inactive student accounts cannot sign in or continue using an existing session.
- Students can update their password from the dashboard or profile. Password changes require the current password, a matching confirmation, and at least 10 characters.

Fresh install: import `database/open_library.sql` into an empty environment, then import `database/rsu_library_migration.sql` to add the RSU-specific catalog additions. Do not import the fresh-install SQL into an existing database.
