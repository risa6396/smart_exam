# Smart Exam

Smart Exam is a role-based online examination application built with PHP and MySQL. It supports student, teacher, and admin workflows.

## Features

- Registration and login with password hashing
- Teacher question bank and exam creation
- Student exam attempts and timed submission
- Automatic MCQ and true/false grading
- Exam attempt history and results
- Admin user overview

## Project structure

```text
smart_exam/
|-- app/
|   |-- config.php
|   |-- db.php
|   `-- helpers.php
|-- database/
|   `-- schema.sql
|-- public/
|   |-- assets/
|   |   `-- css/
|   |-- *.php
|-- docs/
`-- README.md
```

`public/` is the web root. `app/` contains shared configuration and application helpers. `database/schema.sql` contains the complete MySQL schema.

## Requirements

- PHP 8.0 or newer
- PHP PDO MySQL extension
- MySQL 8 or MariaDB 10.4+
- A local PHP server or Apache

## Setup

### XAMPP or WAMP

1. Copy or place this repository inside the server's web directory (for example, `htdocs/smart_exam`).
2. Start Apache and MySQL.
3. Import `database/schema.sql` with phpMyAdmin or MySQL.
4. Serve `public/` as the document root, or open:

   ```text
   http://localhost/smart_exam/public/
   ```

### PHP development server

From the repository root:

```powershell
php -S localhost:8000 -t public
```

Then open `http://localhost:8000/`.

## Database configuration

The defaults in `app/config.php` are:

| Setting | Default |
|---|---|
| Host | `localhost` |
| Database | `smart_exam` |
| User | `root` |
| Password | empty |

Environment variables can override these values:

```powershell
$env:DB_HOST="localhost"
$env:DB_NAME="smart_exam"
$env:DB_USER="root"
$env:DB_PASS="your-password"
php -S localhost:8000 -t public
```

Keep database credentials in environment variables or a local `.env` file; do not commit real credentials. These local credential files are excluded by `.gitignore`. User account passwords are stored as PHP `password_hash()` hashes and verified with `password_verify()`; plaintext passwords are not stored.

## Usage

1. Open the application and register an account.
2. Select **Teacher** to create questions and exams.
3. Select **Student** to take an available exam and view the result.
4. Admin dashboards require a user record with the `admin` role.
