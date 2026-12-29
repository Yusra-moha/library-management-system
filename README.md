# Library Management System



## Group 11

| Role   | Name                   | ID       |
|--------|------------------------|----------|
| Leader | Yusro Mohamed Ahmed    | C1230154 |
| Member | Faizo Mohamed Abuukar  | C1230431 |
| Member | Fatxi Omar Ibrahim     | C1230115 |

## Project Description
A web system for managing a library. Admins manage books, categories,
members, users and borrowings. Users search for books, request to borrow
and return them, and update their profile.

## Technologies
PHP 8.0, MySQLi, MySQL, HTML, CSS, JavaScript and XAMPP.

## Features
- Registration, login, remember me and logout
- Session expires after 15 minutes of inactivity
- Insert, update, delete and search records
- Borrow and return requests with admin approval
- Borrowing reports
- PHP and JavaScript form validation
- Prepared statements, CSRF protection and password hashing
- Role-based access (admin and user)

## Installation
1. Copy the project folder to `C:\xampp\htdocs\library_management`.
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/phpmyadmin
4. Import `database/library_management.sql`.
   Use a computer that has no `library_management` tables yet.
5. Open http://localhost/library_management

## Test Accounts
| Role  | Username | Password |
|-------|----------|----------|
| Admin | admin    | admin123 |
| User  | student  | user123  |

## User Roles
- **Admin:** manages all records, approves or rejects requests,
  confirms returns and views reports.
- **User:** searches books, requests borrowing and returns,
  views own history and updates own profile.

A visitor who registers as admin stays inactive until an admin approves.

## Project Structure
- `index.php`, `login.php`, `register.php`, `logout.php`
- `auth.php`, `session_check.php`
- `admin/` - dashboard and management pages
- `user/` - user dashboard
- `config/` - database connection
- `includes/` - shared admin layout
- `assets/` - external stylesheet
- `scripts/` - JavaScript
- `database/` - SQL file
- `uploads/` - profile pictures