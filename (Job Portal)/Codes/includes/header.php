<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?php echo $page_title ?? 'WorkBridge - پلی بین استعداد و فرصت'; ?></title>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/bootstrap/css/bootstrap.rtl.min.css">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/bootstrap-icons/bootstrap-icons.css">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>

<body>

<nav class="navbar navbar-expand-lg sticky-top" id="mainNav">
<div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 py-0" href="<?php echo BASE_URL; ?>index.php">
        <img src="<?php echo DEFAULT_LOGO; ?>" alt="WorkBridge" height="70">
        <span class="fw-bold brand-text">WorkBridge</span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
        <i class="bi me-1 bi-list"></i>
    </button>
    <div class="collapse navbar-collapse" id="navbarContent">
        <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
            <li class="nav-item"><a class="nav-link px-3 <?php echo strpos($_SERVER['PHP_SELF'],'Codes/index.php')!==false?'active':''; ?>" href="<?php echo BASE_URL; ?>index.php"><i class="bi me-1 bi-house ms-1"></i>صفحه اصلی</a></li>
            <li class="nav-item"><a class="nav-link px-3 <?php echo strpos($_SERVER['PHP_SELF'],'jobs/')!==false?'active':''; ?>" href="<?php echo BASE_URL; ?>jobs/listing.php"><i class="bi me-1 bi-briefcase ms-1"></i>کارها</a></li>
            <?php if(is_logged_in()): ?>
                <?php if(user_type()==='Admin'): ?>
                <li class="nav-item"><a class="nav-link px-3 <?php echo strpos($_SERVER['PHP_SELF'],'admin/')!==false?'active':''; ?>" href="<?php echo BASE_URL; ?>admin/index.php"><i class="bi me-1 bi-shield-lock ms-1"></i>پنل مدیریت</a></li>
                <?php elseif(user_type()==='Employer'): ?>
                <li class="nav-item"><a class="nav-link px-3 <?php echo strpos($_SERVER['PHP_SELF'],'employer/')!==false?'active':''; ?>" href="<?php echo BASE_URL; ?>employer/dashboard.php"><i class="bi me-1 bi-building ms-1"></i>داشبورد کارفرما</a></li>
                <?php elseif(user_type()==='JobSeeker'): ?>
                <li class="nav-item"><a class="nav-link px-3 <?php echo strpos($_SERVER['PHP_SELF'],'jobseeker/')!==false?'active':''; ?>" href="<?php echo BASE_URL; ?>jobseeker/dashboard.php"><i class="bi me-1 bi-speedometer2 ms-1"></i>داشبورد</a></li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
        <div class="d-flex gap-2 align-items-center nav-auth-buttons">
            <?php if(is_logged_in()): ?>
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle px-3 d-flex align-items-center gap-2 border" type="button" data-bs-toggle="dropdown">
                    <i class="bi me-1 bi-person-circle"></i>
                    <span class="d-none d-md-inline"><?php echo htmlspecialchars(user_name()); ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
                    <li><span class="dropdown-item-text text-muted small"><?php echo htmlspecialchars($_SESSION['user_email']??''); ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <?php if(user_type()==='JobSeeker'): ?>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>jobseeker/profile.php"><i class="bi me-1 bi-person ms-2"></i>پروفایل</a></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>jobseeker/applications.php"><i class="bi me-1 bi-send ms-2"></i>درخواست‌ها</a></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>jobseeker/saved_jobs.php"><i class="bi me-1 bi-bookmark ms-2"></i>ذخیره شده‌ها</a></li>
                    <?php elseif(user_type()==='Employer'): ?>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>employer/company_profile.php"><i class="bi me-1 bi-building ms-2"></i>پروفایل شرکت</a></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>employer/post_job.php"><i class="bi me-1 bi-plus-circle ms-2"></i>ایجاد کار</a></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>employer/manage_jobs.php"><i class="bi me-1 bi-list-task ms-2"></i>مدیریت کارها</a></li>
                    <?php elseif(user_type()==='Admin'): ?>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/users.php"><i class="bi me-1 bi-people ms-2"></i>کاربران</a></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/jobs_approval.php"><i class="bi me-1 bi-check-circle ms-2"></i>تایید کارها</a></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/index.php"><i class="bi me-1 bi-speedometer2 ms-2"></i>داشبورد</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>auth/logout.php"><i class="bi me-1 bi-box-arrow-right ms-2"></i>خروج</a></li>
                </ul>
            </div>
            <?php else: ?>
            <a href="<?php echo BASE_URL; ?>auth/login.php" class="btn btn-outline-primary px-3"><i class="bi me-1 bi-box-arrow-in-right ms-1"></i>ورود</a>
            <a href="<?php echo BASE_URL; ?>auth/register.php" class="btn btn-primary px-3"><i class="bi me-1 bi-person-plus ms-1"></i>ثبت‌نام</a>
            <?php endif; ?>
        </div>
    </div>
</div>
</nav>

<main class="main-content">
<?php
if(isset($_SESSION['success'])){
    echo '<div class="container mt-3"><div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm">'.htmlspecialchars($_SESSION['success']).'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>';
    unset($_SESSION['success']);
}
if(isset($_SESSION['error'])){
    echo '<div class="container mt-3"><div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm">'.htmlspecialchars($_SESSION['error']).'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>';
    unset($_SESSION['error']);
}
if(isset($_SESSION['warning'])){
    echo '<div class="container mt-3"><div class="alert alert-warning alert-dismissible fade show rounded-3 border-0 shadow-sm">'.htmlspecialchars($_SESSION['warning']).'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>';
    unset($_SESSION['warning']);
}
?>
