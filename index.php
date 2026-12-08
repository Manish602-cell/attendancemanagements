<?php
// index.php - Main Application Router
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    $role = $_SESSION['user_role'] ?? 'student';
    if ($role === 'admin') {
        header("Location: admin/dashboard.php");
    } elseif ($role === 'teacher') {
        header("Location: teacher/dashboard.php");
    } else {
        header("Location: student/dashboard.php");
    }
    exit;
}

header("Location: login.php");
exit;
