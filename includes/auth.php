<?php
// Admin session guard + CSRF helpers. Requires config.php already loaded (session started).

function require_admin(): void
{
    if (empty($_SESSION['is_admin'])) {
        redirect('login.php');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Invalid request, please go back and try again. / अमान्य अनुरोध, कृपया पछाडि गएर पुनः प्रयास गर्नुहोस्।');
    }
}
