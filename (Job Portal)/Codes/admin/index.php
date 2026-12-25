<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Admin');

$page_title = 'داشبورد مدیریت | WorkBridge';

$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Users WHERE User_Type != 'Admin'"))['c'];
$total_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs"))['c'];
$total_employers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Employer"))['c'];
$total_applications = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications"))['c'];

$pending_jobs = mysqli_query($conn, "SELECT j.*, e.Company_Name FROM Jobs j JOIN Employer e ON j.Employer_Id = e.Employer_Id WHERE j.Approval_Status='Pending' ORDER BY j.Posted_Date DESC LIMIT 5");
$pending_employers = mysqli_query($conn, "SELECT e.*, u.Created_At FROM Employer e JOIN Users u ON e.User_Id = u.User_Id WHERE e.Verification_Status='Pending' ORDER BY u.Created_At DESC LIMIT 5");
$pending_jobs_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs WHERE Approval_Status='Pending'"))['c'];
$pending_emp_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Employer WHERE Verification_Status='Pending'"))['c'];

// Chart — users registered per week (last 4 weeks)
$chart_data = [];
$week_labels = ['سه هفته پیش','دو هفته پیش','هفته پیش','این هفته'];
for($w=3; $w>=0; $w--){
    $start = date('Y-m-d', strtotime("monday this week -{$w} week"));
    $end = date('Y-m-d', strtotime("sunday this week -{$w} week"));
    $chart_data[] = ['label'=>$week_labels[3-$w],'start'=>$start,'end'=>$end,'cnt'=>0];
}
$chart_result = mysqli_query($conn, "
    SELECT DATE(Created_At) AS d, COUNT(*) AS cnt
    FROM Users
    WHERE Created_At >= DATE_SUB(NOW(), INTERVAL 4 WEEK)
    GROUP BY DATE(Created_At) ORDER BY d
");
$max_cnt = 1;
$user_counts = [];
while($row = mysqli_fetch_assoc($chart_result)){
    $user_counts[$row['d']] = (int)$row['cnt'];
}
foreach($chart_data as &$c){
    foreach($user_counts as $d=>$cnt){
        if($d >= $c['start'] && $d <= $c['end']){
            $c['cnt'] += $cnt;
        }
    }
    if($c['cnt'] > $max_cnt) $max_cnt = $c['cnt'];
}
unset($c);

// Handle add admin form
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_admin'])){
    $email = mysqli_real_escape_string($conn, clean_input($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if(!$email || !$password || strlen($password)<6){
        $_SESSION['error'] = 'ایمیل و رمز عبور (حداقل ۶ کاراکتر) را وارد کنید.';
    } else {
        $check = mysqli_query($conn, "SELECT User_Id FROM Users WHERE Email='$email' LIMIT 1");
        if(mysqli_num_rows($check)>0){
            $_SESSION['error'] = 'این ایمیل قبلاً ثبت شده است.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($conn, "INSERT INTO Users (Email, Password_Hash, User_Type, Is_Active) VALUES ('$email', '$hash', 'Admin', 1)");
            $_SESSION['success'] = 'مدیر جدید با موفقیت اضافه شد.';
        }
    }
    redirect('admin/index.php');
}

include __DIR__.'/../includes/header.php';
?>

<div class="admin-wrap">
    <div class="admin-sidebar">
        <div class="sidebar-header">
            <h6>پنل مدیریت</h6>
            <small><?php echo htmlspecialchars(user_name()); ?></small>
        </div>
        <a href="<?php echo BASE_URL; ?>admin/index.php" class="nav-link active"><i class="bi bi-speedometer2"></i>داشبورد</a>
        <a href="<?php echo BASE_URL; ?>admin/users.php" class="nav-link"><i class="bi bi-people"></i>کاربران</a>
        <a href="<?php echo BASE_URL; ?>admin/jobseekers.php" class="nav-link"><i class="bi bi-person-badge"></i>کارجویان</a>
        <a href="<?php echo BASE_URL; ?>admin/employers.php" class="nav-link"><i class="bi bi-building"></i>کارفرمایان</a>
        <a href="<?php echo BASE_URL; ?>admin/jobs.php" class="nav-link"><i class="bi bi-briefcase"></i>فرصت‌های شغلی</a>
        <a href="<?php echo BASE_URL; ?>admin/jobs_approval.php" class="nav-link"><i class="bi bi-check-circle"></i>تایید کارها</a>
        <a href="<?php echo BASE_URL; ?>admin/page_content.php" class="nav-link"><i class="bi bi-file-earmark-text"></i>محتوای صفحات</a>
        <a href="<?php echo BASE_URL; ?>admin/backup.php" class="nav-link"><i class="bi bi-download"></i>پشتیبان‌گیری</a>
        <div style="flex:1;"></div>
        <a href="<?php echo BASE_URL; ?>index.php" class="nav-link" style="border-top:1px solid rgba(255,255,255,0.06);"><i class="bi bi-house"></i>بازگشت به سایت</a>
    </div>

    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2" style="border-bottom:1px solid var(--wb-border);">
            <div>
                <h4 class="fw-bold mb-0">داشبورد</h4>
                <small class="text-muted">خلاصه فعالیت‌های سیستم</small>
            </div>
            <div class="d-flex gap-1" id="profile">
                <button type="button" class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#addAdminModal"><i class="bi bi-shield-plus me-1"></i>افزودن مدیر</button>
                <a href="<?php echo BASE_URL; ?>admin/backup.php" class="btn btn-outline-primary"><i class="bi bi-cloud-download me-1"></i>پشتیبان‌گیری</a>
            </div>
        </div>

        <!-- Stat Cards -->
        <div class="row g-4 mb-5">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon bg-primary-soft"><i class="bi bi-people"></i></div>
                    <div class="stat-number"><?php echo number_format($total_users); ?></div>
                    <div class="stat-label">کاربران</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon bg-accent-soft"><i class="bi bi-briefcase"></i></div>
                    <div class="stat-number"><?php echo number_format($total_jobs); ?></div>
                    <div class="stat-label">فرصت‌های شغلی</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon bg-primary-soft"><i class="bi bi-building"></i></div>
                    <div class="stat-number"><?php echo number_format($total_employers); ?></div>
                    <div class="stat-label">کارفرمایان</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon bg-accent-soft"><i class="bi bi-send"></i></div>
                    <div class="stat-number"><?php echo number_format($total_applications); ?></div>
                    <div class="stat-label">درخواست‌ها</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Chart -->
            <div class="col-12" id="chart">
            <div class="card">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-1"><i class="bi bi-bar-chart-fill me-1"></i>ثبت‌نام کاربران</h6>
                    <p class="small text-muted mb-4">تعداد کاربران جدید در ۴ هفته اخیر</p>
                    <div class="d-flex align-items-end gap-2 px-5" style="height:180px;">
                        <?php foreach($chart_data as $c): ?>
                        <?php $pct = $max_cnt > 0 ? max(round(($c['cnt'] / $max_cnt) * 100, 1), 2) : 2; ?>
                        <div class="flex-fill d-flex flex-column align-items-center" style="height:100%;justify-content:flex-end;">
                            <small class="fw-bold mb-1" style="font-size:.7rem;"><?php echo $c['cnt']; ?></small>
                            <div class="w-75 rounded-1" style="height:<?php echo $pct; ?>%;background:var(--wb-primary);min-height:4px;transition:height 0.3s;"></div>
                            <small style="font-size:.6rem;color:var(--wb-text-secondary);margin-top:.25rem;"><?php echo $c['label']; ?></small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Jobs -->
        <div class="col-lg-6 d-flex">
            <div class="card border-0 shadow-sm w-100 p-2">
                <div class="card-header bg-white border-0 pb-0 pt-3 px-4">
                    <h6 class="fw-bold"><i class="bi bi-clock me-1"></i>فرصت‌های در انتظار تایید</h6>
                </div>
                <div class="card-body p-0" style="max-height:300px;overflow-y:auto;">
                    <?php if(mysqli_num_rows($pending_jobs)>0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>عنوان</th>
                                    <th>شرکت</th>
                                    <th>تاریخ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($pj = mysqli_fetch_assoc($pending_jobs)): ?>
                                <tr>
                                    <td class="fw-semibold small"><?php echo htmlspecialchars($pj['Title']); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($pj['Company_Name']); ?></td>
                                    <td class="small text-muted"><?php echo time_ago($pj['Posted_Date']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-muted small text-center py-4 mb-0">هیچ فرصت شغلی در انتظار تایید نیست.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Pending Employers -->
        <div class="col-lg-6 d-flex">
            <div class="card border-0 shadow-sm w-100 p-2">
                <div class="card-header bg-white border-0 pb-0 pt-3 px-4">
                    <h6 class="fw-bold"><i class="bi bi-building me-1"></i>کارفرمایان در انتظار تایید</h6>
                </div>
                <div class="card-body p-0" style="max-height:300px;overflow-y:auto;">
                    <?php if(mysqli_num_rows($pending_employers)>0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>نام شرکت</th>
                                    <th>تاریخ ثبت</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($pe = mysqli_fetch_assoc($pending_employers)): ?>
                                <tr>
                                    <td class="fw-semibold small"><?php echo htmlspecialchars($pe['Company_Name']); ?></td>
                                    <td class="small text-muted"><?php echo time_ago($pe['Created_At']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-muted small text-center py-4 mb-0">هیچ کارفرمایی در انتظار تایید نیست.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
            
        </div>
    </div>
</div>

</div>
</div>

<!-- Add Admin Modal -->
<div class="modal fade" id="addAdminModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content border-0 shadow-lg">
<form method="post">
<div class="modal-header border-0 pb-0">
    <h5 class="fw-bold"><i class="bi bi-shield-plus me-1"></i>افزودن مدیر جدید</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label">ایمیل</label>
        <input type="email" name="email" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">رمز عبور</label>
        <input type="password" name="password" class="form-control" minlength="6" required>
    </div>
</div>
<div class="modal-footer border-0 pt-0" id="profile">
    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">انصراف</button>
    <button type="submit" name="add_admin" class="btn btn-accent fw-bold">افزودن مدیر</button>
</div>
</form>
</div>
</div>
</div>

<!-- Bottom Nav for mobile -->
<nav class="admin-bottom-nav">
    <a href="<?php echo BASE_URL; ?>admin/index.php" class="bottom-nav-item active"><i class="bi bi-speedometer2"></i>داشبورد</a>
    <a href="<?php echo BASE_URL; ?>admin/users.php" class="bottom-nav-item"><i class="bi bi-people"></i>کاربران</a>
    <a href="<?php echo BASE_URL; ?>admin/jobseekers.php" class="bottom-nav-item"><i class="bi bi-person-badge"></i>کارجویان</a>
    <a href="<?php echo BASE_URL; ?>admin/employers.php" class="bottom-nav-item"><i class="bi bi-building"></i>کارفرمایان</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs.php" class="bottom-nav-item"><i class="bi bi-briefcase"></i>کارها</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs_approval.php" class="bottom-nav-item"><i class="bi bi-check-circle"></i>تایید</a>
    <a href="<?php echo BASE_URL; ?>admin/page_content.php" class="bottom-nav-item"><i class="bi bi-file-earmark-text"></i>محتوا</a>
    <a href="<?php echo BASE_URL; ?>admin/backup.php" class="bottom-nav-item"><i class="bi bi-download"></i>پشتیبان</a>
</nav>

<?php include __DIR__.'/../includes/footer.php'; ?>
