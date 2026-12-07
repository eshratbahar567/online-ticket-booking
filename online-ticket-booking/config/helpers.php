<?php
// Safe HTML output helper (prevents XSS)
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Build full app URL
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// Redirect helper
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// Store or read a one-time flash message
function flash(?string $type = null, ?string $message = null): ?array
{
    if ($type !== null && $message !== null) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        return null;
    }
    if (!empty($_SESSION['flash'])) {
        $msg = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $msg;
    }
    return null;
}

// Auth state helpers
function isLoggedIn(): bool
{
    return !empty($_SESSION['user']);
}

function isAdmin(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        flash('warning', 'Please login first to continue.');
        redirect('auth/login.php');
    }
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        flash('danger', 'Admin access required.');
        redirect('index.php');
    }
}

// CSRF token helpers
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        die('Invalid CSRF token. Please go back and refresh the page.');
    }
}

// Regex validation helpers
function valid_email(string $email): bool
{
    return (bool) preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email);
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9+\-\s]{7,20}$/', $phone);
}
