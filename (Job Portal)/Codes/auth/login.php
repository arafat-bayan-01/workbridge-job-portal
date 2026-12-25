<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';

if(is_logged_in()){
    $dashboards = ['Admin'=>'admin/index.php','Employer'=>'employer/dashboard.php','JobSeeker'=>'jobseeker/dashboard.php'];
    $url = BASE_URL.($dashboards[$_SESSION['user_type']] ?? 'index.php');
    header("Location: $url"); exit;
}

$page_title = 'ورود | WorkBridge';

$email = $_POST['email'] ?? '';
$error = '';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $email = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if($email==='' || $password===''){
        $error = 'لطفاً ایمیل و رمز عبور را وارد کنید.';
    } else {
        $safe_email = mysqli_real_escape_string($conn, $email);
        $result = mysqli_query($conn, "SELECT * FROM Users WHERE Email='$safe_email' LIMIT 1");
        if(mysqli_num_rows($result)===0){
            $error = 'ایمیل یا رمز عبور اشتباه است.';
        } else {
            $user = mysqli_fetch_assoc($result);
            if(!password_verify($password, $user['Password_Hash'])){
                $error = 'ایمیل یا رمز عبور اشتباه است.';
            } elseif(!$user['Is_Active']){
                $error = 'حساب کاربری شما غیرفعال شده است.';
            } elseif($user['User_Type']==='Employer'){
                $emp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Verification_Status FROM Employer WHERE User_Id={$user['User_Id']} LIMIT 1"));
                if($emp && $emp['Verification_Status']==='Rejected'){
                    $error = 'حساب کارفرمای شما رد شده است. لطفاً با پشتیبانی تماس بگیرید.';
                }
            }
            if(!$error){
                $name = $user['Email'];
                if($user['User_Type']==='JobSeeker'){
                    $js = mysqli_fetch_assoc(mysqli_query($conn, "SELECT First_Name, Last_Name FROM JobSeeker WHERE User_Id={$user['User_Id']} LIMIT 1"));
                    if($js) $name = trim($js['First_Name'].' '.$js['Last_Name']);
                } elseif($user['User_Type']==='Employer'){
                    $emp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Company_Name FROM Employer WHERE User_Id={$user['User_Id']} LIMIT 1"));
                    if($emp) $name = $emp['Company_Name'];
                }
                $_SESSION['user_id'] = $user['User_Id'];
                $_SESSION['user_type'] = $user['User_Type'];
                $_SESSION['user_email'] = $user['Email'];
                $_SESSION['user_name'] = $name;
                $dashboards = ['Admin'=>'admin/index.php','Employer'=>'employer/dashboard.php','JobSeeker'=>'jobseeker/dashboard.php'];
                $redirect = $dashboards[$user['User_Type']] ?? 'index.php';
                header("Location: ".BASE_URL.$redirect); exit;
            }
        }
    }
}

include __DIR__.'/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-sidebar" style="background:linear-gradient(rgba(6,31,79,0.75),rgba(6,31,79,0.85)),url('<?php echo BASE_URL; ?>../Photos/pexels-qasimmirzaie-18924822.jpg') center/cover no-repeat;">
        <div class="sidebar-inner">
            <div class="sidebar-logo text-start">
                <img src="<?php echo DEFAULT_LOGO; ?>" alt="WorkBridge">
            </div>
            <h2>خوش آمدید</h2>
            <p>وارد حساب کاربری خود شوید و به فرصت‌های شغلی دسترسی پیدا کنید.</p>
            <ul class="feature-list">
                <li><i class="bi bi-check2-circle"></i> دسترسی به هزاران فرصت شغلی</li>
                <li><i class="bi bi-check2-circle"></i> شرکت‌های معتبر و تأیید شده</li>
                <li><i class="bi bi-check2-circle"></i> پیگیری لحظه‌ای وضعیت درخواست‌ها</li>
                <li><i class="bi bi-check2-circle"></i> پروفایل حرفه‌ای و رزومه‌ساز</li>
            </ul>
        </div>
    </div>

    <div class="auth-form-container">
        <div class="auth-form-inner">
            <div class="auth-logo">
                <img src="<?php echo DEFAULT_LOGO; ?>" alt="WorkBridge">
            </div>
            <div class="auth-back">
                <a href="<?php echo BASE_URL; ?>index.php"><i class="bi bi-arrow-right"></i> بازگشت به صفحه اصلی</a>
            </div>
            <h3>ورود به حساب</h3>
            <p class="text-muted mb-4">ایمیل و رمز عبور خود را وارد کنید.</p>

            <?php if($error): ?>
            <div class="alert alert-danger rounded-3 border-0 shadow-sm"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="input-group-custom">
                    <i class="bi bi-envelope input-icon"></i>
                    <input type="email" name="email" class="form-control" placeholder="آدرس ایمیل" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                <div class="input-group-custom">
                    <i class="bi bi-lock input-icon"></i>
                    <input type="password" name="password" class="form-control" placeholder="رمز عبور" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 mt-2 fw-bold">ورود</button>
            </form>

            <div class="mt-4 text-center">
                <p class="text-muted small">حساب کاربری ندارید؟ <a href="<?php echo BASE_URL; ?>auth/register.php" class="fw-bold text-primary">ثبت‌نام کنید</a></p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>