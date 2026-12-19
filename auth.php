<?php
// includes/auth.php - semakan akses mengikut peranan (Student, Lecturer, Admin)
require_once __DIR__ . '/functions.php';

if (!function_exists('require_role')) {
    function require_role(string $role): void {
        $u = current_user();

        // Belum log masuk -> ke halaman login
        if (!$u) {
            if (function_exists('set_flash')) set_flash('warning', 'Please log in to continue.');
            header('Location: ../login.php');
            exit;
        }

        // Peranan tidak sepadan -> tolak
        if (($u['role'] ?? '') !== $role) {
            http_response_code(403);
            exit('You do not have permission to access this page.');
        }
    }
}

if (!function_exists('require_student')) {
    function require_student(): void { require_role('Student'); }
}

if (!function_exists('require_lecturer')) {
    function require_lecturer(): void { require_role('Lecturer'); }
}

if (!function_exists('require_admin')) {
    function require_admin(): void { require_role('Admin'); }
}
