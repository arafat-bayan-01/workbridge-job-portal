<?php
require_once __DIR__.'/../config/db_conn.php';
session_destroy();
header("Location: ".BASE_URL."auth/login.php"); exit;
