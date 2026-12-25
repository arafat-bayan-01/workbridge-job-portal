<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';

if(is_logged_in()){
    header("Location: ".BASE_URL."index.php"); exit;
}

$page_title = 'ثبت‌نام | WorkBridge';

$error = '';
$active_tab = $_POST['user_type'] ?? 'JobSeeker';

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['register'])){
    $email = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $user_type = clean_input($_POST['user_type'] ?? '');

    if($email==='' || $password==='' || $confirm_password==='' || $user_type===''){
        $error = 'تمام فیلدهای الزامی را پر کنید.';
    } elseif(!in_array($user_type, ['JobSeeker','Employer'])){
        $error = 'نوع کاربری نامعتبر است.';
    } elseif(strlen($password)<6){
        $error = 'رمز عبور باید حداقل ۶ کاراکتر باشد.';
    } elseif($password!==$confirm_password){
        $error = 'رمز عبور و تکرار آن مطابقت ندارند.';
    } else {
        $safe_email = mysqli_real_escape_string($conn, $email);
        $check = mysqli_query($conn, "SELECT User_Id FROM Users WHERE Email='$safe_email' LIMIT 1");
        if(mysqli_num_rows($check)>0){
            $error = 'این ایمیل قبلاً ثبت شده است.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO Users (Email, Password_Hash, User_Type) VALUES ('$safe_email','$hash','$user_type')";
            if(mysqli_query($conn, $sql)){
                $new_id = mysqli_insert_id($conn);
                if($user_type==='JobSeeker'){
                    $first_name = clean_input($_POST['first_name'] ?? '');
                    $last_name = clean_input($_POST['last_name'] ?? '');
                    $safe_first = mysqli_real_escape_string($conn, $first_name);
                    $safe_last = mysqli_real_escape_string($conn, $last_name);
                    mysqli_query($conn, "INSERT INTO JobSeeker (User_Id, First_Name, Last_Name) VALUES ($new_id, '$safe_first', '$safe_last')");
                } elseif($user_type==='Employer'){
                    $company_name = clean_input($_POST['company_name'] ?? '');
                    $safe_company = mysqli_real_escape_string($conn, $company_name);
                    mysqli_query($conn, "INSERT INTO Employer (User_Id, Company_Name) VALUES ($new_id, '$safe_company')");
                }
                $_SESSION['success'] = 'حساب کاربری شما با موفقیت ایجاد شد. اکنون وارد شوید.';
                header("Location: ".BASE_URL."auth/login.php"); exit;
            } else {
                $error = 'خطایی رخ داد. لطفاً دوباره تلاش کنید.';
            }
        }
    }
}

include __DIR__.'/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-sidebar" style="background:linear-gradient(rgba(6,31,79,0.75),rgba(6,31,79,0.85)),url('<?php echo BASE_URL; ?>../Photos/pexels-qasimmirzaie-18924822.jpg') center/cover no-repeat;">
        <div class="sidebar-inner">
            <div class="sidebar-logo">
                <img src="<?php echo DEFAULT_LOGO; ?>" alt="WorkBridge">
            </div>
            <h2>ایجاد حساب کاربری</h2>
            <p>ثبت‌نام رایگان است. همین حالا شروع کنید و به جمع ما بپیوندید.</p>
            <ul class="feature-list">
                <li><i class="bi bi-check2-circle"></i> ثبت‌نام رایگان و آسان</li>
                <li><i class="bi bi-check2-circle"></i> دسترسی به هزاران فرصت شغلی</li>
                <li><i class="bi bi-check2-circle"></i> شرکت‌های معتبر و تأیید شده</li>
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
            <h3>ایجاد حساب کاربری</h3>
            <p class="text-muted mb-4">اطلاعات خود را وارد کنید.</p>

            <?php if($error): ?>
            <div class="alert alert-danger rounded-3 border-0 shadow-sm"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" action="" novalidate>
                <input type="hidden" name="user_type" value="<?php echo $active_tab; ?>">

                <div class="d-flex gap-2 mb-3">
                    <button type="submit" class="btn btn-light flex-fill py-2 fw-semibold <?php echo $active_tab==='JobSeeker'?'border-primary text-primary':''; ?>" onclick="this.form.user_type.value='JobSeeker';">
                        <i class="bi bi-person-workspace ms-1"></i> کارجو
                    </button>
                    <button type="submit" class="btn btn-light flex-fill py-2 fw-semibold <?php echo $active_tab==='Employer'?'border-primary text-primary':''; ?>" onclick="this.form.user_type.value='Employer';">
                        <i class="bi bi-building ms-1"></i> کارفرما
                    </button>
                </div>

                <?php if($active_tab === 'Employer'): ?>
                <div class="input-group-custom">
                    <i class="bi bi-building input-icon"></i>
                    <input type="text" name="company_name" class="form-control" placeholder="نام شرکت" value="<?php echo htmlspecialchars($_POST['company_name']??''); ?>">
                </div>
                <?php else: ?>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="input-group-custom">
                            <i class="bi bi-person input-icon"></i>
                            <input type="text" name="first_name" class="form-control" placeholder="نام" value="<?php echo htmlspecialchars($_POST['first_name']??''); ?>">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="input-group-custom">
                            <i class="bi bi-person input-icon"></i>
                            <input type="text" name="last_name" class="form-control" placeholder="نام خانوادگی" value="<?php echo htmlspecialchars($_POST['last_name']??''); ?>">
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="input-group-custom mt-2">
                    <i class="bi bi-envelope input-icon"></i>
                    <input type="email" name="email" class="form-control" placeholder="آدرس ایمیل" value="<?php echo htmlspecialchars($_POST['email']??''); ?>">
                </div>
                <div class="input-group-custom">
                    <i class="bi bi-lock input-icon"></i>
                    <input type="password" name="password" class="form-control" placeholder="رمز عبور (حداقل ۶ کاراکتر)">
                </div>
                <div class="input-group-custom">
                    <i class="bi bi-lock-fill input-icon"></i>
                    <input type="password" name="confirm_password" class="form-control" placeholder="تکرار رمز عبور">
                </div>

                <button type="submit" name="register" class="btn btn-primary w-100 py-2 mt-2 fw-bold">ثبت‌نام</button>
            </form>

            <div class="mt-4 text-center">
                <p class="text-muted small">قبلاً ثبت‌نام کرده‌اید؟ <a href="<?php echo BASE_URL; ?>auth/login.php" class="fw-bold text-primary">وارد شوید</a></p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>