<?php
// config/auth.php - Authentication & Role-Based Access Control System

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

/**
 * Check if user is currently authenticated
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Enforce role access control. Redirects to login if unauthenticated or unauthorized.
 */
function requireRole($allowed_roles = []) {
    if (!isLoggedIn()) {
        header("Location: " . getBaseUrl() . "login.php?error=" . urlencode("Please log in to access this page."));
        exit;
    }

    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }

    $user_role = $_SESSION['user_role'] ?? '';

    if (!empty($allowed_roles) && !in_array($user_role, $allowed_roles)) {
        // Redirect user to their appropriate dashboard if accessing unauthorized route
        if ($user_role === 'admin') {
            header("Location: " . getBaseUrl() . "admin/dashboard.php");
        } elseif ($user_role === 'teacher') {
            header("Location: " . getBaseUrl() . "teacher/dashboard.php");
        } elseif ($user_role === 'student') {
            header("Location: " . getBaseUrl() . "student/dashboard.php");
        } else {
            header("Location: " . getBaseUrl() . "login.php");
        }
        exit;
    }
}

/**
 * Return current logged in user metadata
 */
function getCurrentUser() {
    global $pdo;
    if (!isLoggedIn()) return null;

    $role = $_SESSION['user_role'] ?? 'admin';
    if ($role === 'teacher') {
        $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } elseif ($role === 'student') {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
}

/**
 * Get dynamic base URL for links and static asset imports
 */
function getBaseUrl() {
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    // Detect subfolders like /mini project/ or /student-attendance-management/
    if (strpos($script_name, '/admin/') !== false) {
        return '../';
    } elseif (strpos($script_name, '/teacher/') !== false) {
        return '../';
    } elseif (strpos($script_name, '/student/') !== false) {
        return '../';
    }
    return './';
}

/**
 * Input sanitization helper
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Fetch system settings array
 */
function getSystemSettings() {
    global $pdo;
    $settings = [];
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $e) {
        // Fallback default settings
        $settings = [
            'institution_name' => 'National Institute of Technology & Management',
            'academic_session' => '2025-2026',
            'min_attendance_percentage' => '75',
            'date_format' => 'Y-m-d'
        ];
    }
    return $settings;
}
