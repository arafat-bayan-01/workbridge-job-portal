<?php
$DB_HOST = 'localhost';
$DB_NAME = 'JobPortal';
$DB_USER = 'root';
$DB_PASS = '';

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (mysqli_connect_errno()) {
    die("خطا در اتصال به دیتابیس. لطفاً بعداً تلاش کنید.");
}
mysqli_set_charset($conn, 'utf8mb4');

session_start();

define('BASE_URL', 'http://localhost:801/My Projects/Graduation%20Project%20(Job%20Portal)/Codes/');
define('DEFAULT_PHOTO', 'http://localhost:801/My Projects/Graduation%20Project%20(Job%20Portal)/Photos/default.png');
define('DEFAULT_LOGO', 'http://localhost:801/My Projects/Graduation%20Project%20(Job%20Portal)/Photos/Logo.png');
