<?php
function redirect($path) {
    header('Location: ' . BASE_URL . $path);
    exit();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function user_type() {
    return $_SESSION['user_type'] ?? null;
}

function user_name() {
    return $_SESSION['user_name'] ?? 'کاربر';
}

function format_date($date) {
    if (!$date || $date == '0000-00-00') return '-';
    return date('j F Y', strtotime($date));
}

function require_login() {
    if (!is_logged_in()) {
        $_SESSION['error'] = 'لطفاً اول وارد حساب کاربری خود شوید.';
        redirect('auth/login.php');
    }
}

function require_role($role) {
    require_login();
    if (user_type() !== $role) {
        $_SESSION['error'] = 'شما دسترسی به این صفحه را ندارید.';
        redirect('index.php');
    }
}

function clean_input($str) {
    return trim($str);
}

function status_badge($status) {
    $map = [
        'Pending' => 'bg-accent-soft text-accent',
        'Approved' => 'bg-success-soft text-success',
        'Rejected' => 'bg-accent-soft text-accent',
        'Accepted' => 'bg-primary-soft text-primary',
        'Cancelled' => 'bg-accent-soft text-accent'
    ];
    $labels = [
        'Pending' => 'در انتظار',
        'Approved' => 'تایید شده',
        'Rejected' => 'رد شده',
        'Accepted' => 'پذیرفته شده',
        'Cancelled' => 'لغو شده'
    ];
    $class = $map[$status] ?? 'bg-secondary';
    $label = $labels[$status] ?? htmlspecialchars($status);
    return '<span class="badge ' . $class . ' px-3 py-2 rounded-pill">' . $label . '</span>';
}

function job_type_badge($type) {
    $colors = [
        'تمام‌وقت' => 'bg-primary-soft text-primary',
        'پاره‌وقت' => 'bg-primary-soft text-primary',
        'قراردادی' => 'bg-accent-soft text-accent',
        'کارآموزی' => 'bg-success-soft text-success',
        'دورکاری' => 'bg-success-soft text-success'
    ];
    $color = $colors[$type] ?? 'bg-secondary';
    return '<span class="badge ' . $color . ' px-3 py-2 rounded-pill">' . htmlspecialchars($type) . '</span>';
}

function job_type_label($type) {
    $labels = [
        'تمام‌وقت' => 'تمام‌وقت',
        'پاره‌وقت' => 'پاره‌وقت',
        'قراردادی' => 'قراردادی',
        'کارآموزی' => 'کارآموزی',
        'دورکاری' => 'دورکاری'
    ];
    return $labels[$type] ?? $type;
}

function time_ago($date) {
    if (!$date) return '-';
    $timestamp = strtotime($date);
    $diff = time() - $timestamp;
    if ($diff < 60) return 'لحظاتی پیش';
    if ($diff < 3600) return floor($diff / 60) . ' دقیقه پیش';
    if ($diff < 86400) return floor($diff / 3600) . ' ساعت پیش';
    if ($diff < 2592000) return floor($diff / 86400) . ' روز پیش';
    return date('j F Y', $timestamp);
}
