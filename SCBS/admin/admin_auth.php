<?php
// Semakan akses untuk halaman Admin
if (!function_exists('require_admin')) {
    function require_admin(): void {
        $u = current_user();
        if (!$u) {
            header('Location: ../login.php');
            exit;
        }
        if (($u['role'] ?? '') !== 'Admin') {
            http_response_code(403);
            exit('You do not have permission to access this page.');
        }
    }
}
// M1: Enforce Admin role check and handle add/remove user actions
