<?php
// Database configuration. SQLite is the default local backend; set DB_DRIVER=mysql
// and DB_* environment variables to use MySQL instead.
define('DB_DRIVER', strtolower(getenv('DB_DRIVER') ?: 'sqlite'));
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'college_portal');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        if (DB_DRIVER === 'mysql') {
            $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
            $username = DB_USER;
            $password = DB_PASS;
        } else {
            $databaseFile = __DIR__.'/college_portal.sqlite';
            $dsn = 'sqlite:'.$databaseFile;
            $username = null;
            $password = null;
        }
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if (DB_DRIVER === 'sqlite') {
            initializeSqlite($pdo);
        }
    }
    return $pdo;
}

function initializeSqlite(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS Courses (
            course_id INTEGER PRIMARY KEY AUTOINCREMENT,
            course_name TEXT NOT NULL UNIQUE,
            total_fee DECIMAL(10,2) NOT NULL
        );
        CREATE TABLE IF NOT EXISTS Students (
            student_id INTEGER PRIMARY KEY AUTOINCREMENT,
            register_no TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            course_id INTEGER NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (course_id) REFERENCES Courses(course_id)
        );
        CREATE TABLE IF NOT EXISTS Admissions (
            admission_id INTEGER PRIMARY KEY AUTOINCREMENT,
            reference_no TEXT NOT NULL UNIQUE,
            student_id INTEGER NOT NULL,
            qualifying_exam TEXT NOT NULL,
            percentage DECIMAL(5,2) NOT NULL,
            study_mode TEXT NOT NULL,
            status TEXT DEFAULT 'Pending',
            applied_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS StudentProfiles (
            profile_id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER NOT NULL UNIQUE,
            dob DATE NOT NULL,
            gender TEXT NOT NULL,
            mobile TEXT NOT NULL,
            address TEXT NOT NULL,
            FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS FeePayments (
            payment_id INTEGER PRIMARY KEY AUTOINCREMENT,
            receipt_no TEXT NOT NULL UNIQUE,
            student_id INTEGER NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            method TEXT NOT NULL,
            paid_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS LeaveApplications (
            leave_id INTEGER PRIMARY KEY AUTOINCREMENT,
            reference_no TEXT NOT NULL UNIQUE,
            student_id INTEGER NOT NULL,
            leave_type TEXT NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            reason TEXT NOT NULL,
            status TEXT DEFAULT 'Pending',
            applied_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE CASCADE
        );
    ");

    $courses = [
        ['B.E. Computer Science & Engineering', 150000],
        ['B.E. Electronics & Communication', 140000],
        ['B.E. Mechanical Engineering', 130000],
        ['MBA', 180000],
        ['BCA', 90000],
    ];
    $insertCourse = $pdo->prepare("INSERT OR IGNORE INTO Courses (course_name,total_fee) VALUES (?,?)");
    foreach ($courses as $course) {
        $insertCourse->execute($course);
    }

    $demo = $pdo->prepare("SELECT student_id FROM Students WHERE register_no=?");
    $demo->execute(['JIT2026001']);
    if (!$demo->fetch()) {
        $courseId = $pdo->query("SELECT course_id FROM Courses WHERE course_name='B.E. Computer Science & Engineering'")->fetchColumn();
        $pdo->prepare("INSERT INTO Students (student_id,register_no,name,email,course_id) VALUES (1,?,?,?,?)")
            ->execute(['JIT2026001','Demo Student','demo@jit.edu',$courseId]);
        $pdo->prepare("INSERT INTO StudentProfiles (student_id,dob,gender,mobile,address) VALUES (1,?,?,?,?)")
            ->execute(['2005-05-15','Male','9876543210','Bengaluru, Karnataka']);
        $pdo->prepare("INSERT INTO Admissions (reference_no,student_id,qualifying_exam,percentage,study_mode,status) VALUES (?,?,?,?,?,?)")
            ->execute(['APP2026-0001',1,'PUC / 12th',88.50,'Full-time','Approved']);
    }
}
