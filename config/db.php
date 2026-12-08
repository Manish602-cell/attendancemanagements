<?php
// config/db.php - Database Connection Handler with MySQL & SQLite Auto-Setup Fallback

$host = '127.0.0.1';
$db_name = 'student_attendance_management';
$username = 'root';
$password = ''; // Default XAMPP password is empty

$pdo = null;

try {
    // Attempt Primary MySQL Connection
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // If MySQL connection fails (or DB isn't created yet), use robust SQLite local file connection
    $db_file = __DIR__ . '/../database/attendance.sqlite';
    $db_dir = dirname($db_file);
    if (!is_dir($db_dir)) {
        mkdir($db_dir, 0777, true);
    }
    
    $is_new_sqlite = !file_exists($db_file);
    
    try {
        $pdo = new PDO("sqlite:" . $db_file, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        if ($is_new_sqlite) {
            init_sqlite_db($pdo);
        }
    } catch (PDOException $ex) {
        die("Database Connection Error: " . $ex->getMessage());
    }
}

/**
 * Initialize SQLite tables and sample records if MySQL is offline
 */
function init_sqlite_db($pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE,
            email TEXT UNIQUE,
            password TEXT,
            role TEXT DEFAULT 'student',
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS teachers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NULL,
            teacher_id TEXT UNIQUE,
            name TEXT,
            username TEXT UNIQUE,
            password TEXT,
            photo TEXT DEFAULT 'default_avatar.png',
            email TEXT,
            phone TEXT,
            department TEXT,
            qualification TEXT,
            joining_date DATE,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS classes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            class_name TEXT,
            section TEXT,
            academic_year TEXT,
            teacher_id INTEGER NULL,
            room_no TEXT,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NULL,
            student_id TEXT UNIQUE,
            roll_no TEXT,
            name TEXT,
            username TEXT UNIQUE,
            password TEXT,
            photo TEXT DEFAULT 'default_avatar.png',
            gender TEXT,
            dob DATE,
            email TEXT,
            phone TEXT,
            address TEXT,
            guardian_name TEXT,
            guardian_phone TEXT,
            class_id INTEGER,
            section TEXT,
            admission_date DATE,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS subjects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            subject_code TEXT UNIQUE,
            subject_name TEXT,
            class_id INTEGER,
            teacher_id INTEGER NULL,
            description TEXT,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS attendance (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER,
            class_id INTEGER,
            subject_id INTEGER,
            teacher_id INTEGER NULL,
            attendance_date DATE,
            status TEXT DEFAULT 'Present',
            remarks TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(student_id, class_id, subject_id, attendance_date)
        );

        CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NULL,
            title TEXT,
            message TEXT,
            type TEXT DEFAULT 'info',
            is_read INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            setting_key TEXT UNIQUE,
            setting_value TEXT
        );
    ");

    // Insert Default Seed Users (Password: password123)
    $pwd_hash = password_hash('password123', PASSWORD_DEFAULT);
    
    // Only Admin in users table
    $pdo->exec("INSERT INTO users (id, username, email, password, role, status) VALUES
        (1, 'admin', 'admin@college.edu', '$pwd_hash', 'admin', 'active')
    ");

    // Teachers with their own credentials
    $pdo->exec("INSERT INTO teachers (id, user_id, teacher_id, name, username, password, photo, email, phone, department, qualification, joining_date, status) VALUES
        (1, NULL, 'TCH-1001', 'Dr. Rajesh Sharma', 'dr_sharma', '$pwd_hash', 'teacher1.jpg', 'teacher@college.edu', '+91 98765 43210', 'Computer Science', 'Ph.D. in Computer Science', '2020-08-15', 'active'),
        (2, NULL, 'TCH-1002', 'Prof. Sunita Verma', 'prof_verma', '$pwd_hash', 'teacher2.jpg', 'verma@college.edu', '+91 98765 43211', 'Information Technology', 'M.Tech in IT', '2021-01-10', 'active')
    ");

    $pdo->exec("INSERT INTO classes (id, class_name, section, academic_year, teacher_id, room_no, status) VALUES
        (1, 'B.Tech CSE', 'A', '2025-2026', 1, 'Lab 301', 'active'),
        (2, 'B.Tech CSE', 'B', '2025-2026', 2, 'Room 204', 'active'),
        (3, 'B.Tech IT', 'A', '2025-2026', 2, 'Lab 102', 'active')
    ");

    // Students with their own credentials
    $pdo->exec("INSERT INTO students (id, user_id, student_id, roll_no, name, username, password, photo, gender, dob, email, phone, address, guardian_name, guardian_phone, class_id, section, admission_date, status) VALUES
        (1, NULL, 'STU-2025-01', '101', 'Aarav Kumar', 'aarav_kumar', '$pwd_hash', 'student1.jpg', 'Male', '2004-05-12', 'student@college.edu', '+91 98123 45678', '42 MG Road, Bengaluru', 'Suresh Kumar', '+91 98123 00001', 1, 'A', '2023-07-15', 'active'),
        (2, NULL, 'STU-2025-02', '102', 'Ananya Singh', 'ananya_singh', '$pwd_hash', 'student2.jpg', 'Female', '2004-08-20', 'ananya@college.edu', '+91 98123 45679', '15 Park Street, Mumbai', 'Rajesh Singh', '+91 98123 00002', 1, 'A', '2023-07-15', 'active'),
        (3, NULL, 'STU-2025-03', '103', 'Rohan Mehta', 'rohan_mehta', '$pwd_hash', 'student3.jpg', 'Male', '2003-11-04', 'rohan@college.edu', '+91 98123 45680', '88 Ring Road, Delhi', 'Vipul Mehta', '+91 98123 00003', 1, 'A', '2023-07-15', 'active'),
        (4, NULL, 'STU-2025-04', '104', 'Priya Sharma', 'priya_sharma', '$pwd_hash', 'student4.jpg', 'Female', '2004-02-14', 'priya@college.edu', '+91 98123 45681', '7 FC Road, Pune', 'Mahesh Sharma', '+91 98123 00004', 1, 'A', '2023-07-15', 'active'),
        (5, NULL, 'STU-2025-05', '105', 'Vivaan Gupta', 'vivaan_gupta', '$pwd_hash', 'student5.jpg', 'Male', '2004-09-30', 'vivaan@college.edu', '+91 98123 45682', '12 Jubilee Hills, Hyderabad', 'Amit Gupta', '+91 98123 00005', 2, 'B', '2023-07-15', 'active')
    ");

    $pdo->exec("INSERT INTO subjects (id, subject_code, subject_name, class_id, teacher_id, description, status) VALUES
        (1, 'CS-301', 'Database Management Systems', 1, 1, 'Relational Database Design, SQL, Transactions & Normalization', 'active'),
        (2, 'CS-302', 'Web Technologies (PHP & MySQL)', 1, 1, 'Frontend HTML/CSS/JS with Backend PHP Development', 'active'),
        (3, 'CS-303', 'Data Structures & Algorithms', 1, 2, 'Trees, Graphs, Sorting Algorithms & Complexity Analysis', 'active'),
        (4, 'IT-201', 'Object Oriented Programming', 2, 2, 'Java / C++ OOP Principles, Inheritance & Polymorphism', 'active')
    ");

    $today = date('Y-m-d');
    $d1 = date('Y-m-d', strtotime('-1 day'));
    $d2 = date('Y-m-d', strtotime('-2 day'));
    $d3 = date('Y-m-d', strtotime('-3 day'));
    $d4 = date('Y-m-d', strtotime('-4 day'));

    $pdo->exec("INSERT INTO attendance (student_id, class_id, subject_id, teacher_id, attendance_date, status, remarks) VALUES
        (1, 1, 1, 1, '$d4', 'Present', 'On time'),
        (2, 1, 1, 1, '$d4', 'Present', 'On time'),
        (3, 1, 1, 1, '$d4', 'Absent', 'Medical leave'),
        (4, 1, 1, 1, '$d4', 'Present', 'On time'),
        (1, 1, 1, 1, '$d3', 'Present', 'On time'),
        (2, 1, 1, 1, '$d3', 'Present', 'On time'),
        (3, 1, 1, 1, '$d3', 'Late', '10 mins late'),
        (4, 1, 1, 1, '$d3', 'Present', 'On time'),
        (1, 1, 1, 1, '$d2', 'Present', 'On time'),
        (2, 1, 1, 1, '$d2', 'Leave', 'Approved leave'),
        (3, 1, 1, 1, '$d2', 'Present', 'On time'),
        (4, 1, 1, 1, '$d2', 'Present', 'On time'),
        (1, 1, 1, 1, '$d1', 'Present', 'On time'),
        (2, 1, 1, 1, '$d1', 'Present', 'On time'),
        (3, 1, 1, 1, '$d1', 'Present', 'On time'),
        (4, 1, 1, 1, '$d1', 'Absent', 'Uninformed'),
        (1, 1, 1, 1, '$today', 'Present', 'On time'),
        (2, 1, 1, 1, '$today', 'Present', 'On time'),
        (3, 1, 1, 1, '$today', 'Present', 'On time'),
        (4, 1, 1, 1, '$today', 'Late', 'Traffic delay')
    ");

    $pdo->exec("INSERT INTO settings (setting_key, setting_value) VALUES
        ('institution_name', 'National Institute of Technology & Management'),
        ('academic_session', '2025-2026'),
        ('min_attendance_percentage', '75'),
        ('date_format', 'Y-m-d'),
        ('system_email', 'admin@college.edu'),
        ('contact_phone', '+91 11 2345 6789'),
        ('address', 'College Campus, Sector 4, Tech City, India')
    ");
}

return $pdo;
