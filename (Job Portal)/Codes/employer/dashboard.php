<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Employer');

$page_title = 'داشبورد کارفرما | WorkBridge';

$uid = $_SESSION['user_id'];
$emp = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT e.*, u.Email, u.Created_At FROM Employer e
    JOIN Users u ON e.User_Id = u.User_Id
    WHERE e.User_Id = $uid LIMIT 1
"));
$emp_id = $emp['Employer_Id'];

$total_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs WHERE Employer_Id=$emp_id"))['c'];
$active_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs WHERE Employer_Id=$emp_id AND Is_Active=1 AND Approval_Status='Approved'"))['c'];
$pending_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs WHERE Employer_Id=$emp_id AND Approval_Status='Pending'"))['c'];
$total_apps = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications a JOIN Jobs j ON a.Job_Id=j.Job_Id WHERE j.Employer_Id=$emp_id"))['c'];

$recent_jobs = mysqli_query($conn, "
    SELECT j.*, 
    (SELECT COUNT(*) FROM Applications WHERE Job_Id=j.Job_Id) AS app_count
    FROM Jobs j
    WHERE j.Employer_Id = $emp_id
    ORDER BY j.Posted_Date DESC LIMIT 3
");

$recent_applicants = mysqli_query($conn, "
    SELECT a.*, j.Title AS Job_Title, js.First_Name, js.Last_Name
    FROM Applications a
    JOIN Jobs j ON a.Job_Id = j.Job_Id
    JOIN JobSeeker js ON a.JobSeeker_Id = js.JobSeeker_Id
    WHERE j.Employer_Id = $emp_id
    ORDER BY a.Applied_At DESC LIMIT 3
");

$logo = DEFAULT_LOGO;
if(!empty($emp['Logo'])){
    $check_path = __DIR__ . '/../uploads/profiles/' . $emp['Logo'];
    if(file_exists($check_path)){
        $logo = BASE_URL . 'uploads/profiles/' . $emp['Logo'];
    }
}

include __DIR__.'/../includes/header.php';
?>

<div class="container py-4">

    <!-- PROFILE -->
    <div class="bg-white rounded-3 shadow-sm p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="<?php echo $logo; ?>" width="56" height="56" class="rounded-2 flex-shrink-0" style="object-fit:cover;border:2px solid var(--wb-border);" onerror="this.src='<?php echo DEFAULT_LOGO; ?>'">
                <div>
                    <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($emp['Company_Name'] ?? 'بدون نام'); ?></h5>
                    <p class="text-muted small mb-1"><?php echo htmlspecialchars($emp['Email']); ?></p>
                    <?php if($emp['Verification_Status'] === 'Approved'): ?>
                        <span class="badge bg-success-soft text-success rounded-pill px-3 py-1">تایید شده</span>
                    <?php elseif($emp['Verification_Status'] === 'Pending'): ?>
                        <span class="badge bg-warning-soft text-warning rounded-pill px-3 py-1">در انتظار تایید</span>
                    <?php else: ?>
                        <span class="badge bg-danger-soft text-danger rounded-pill px-3 py-1">رد شده</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="ms-md-auto" id="profile">
                <a href="<?php echo BASE_URL; ?>employer/company_profile.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                    <i class="bi bi-pencil me-1"></i> ویرایش پروفایل
                </a>
            </div>
        </div>
    </div>

    <!-- EMPLOYER TOOLS BAR -->
    <div class="employer-tools-bar mb-4">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <a href="<?php echo BASE_URL; ?>employer/post_job.php" class="tool-item bg-white rounded-2">
                    <div class="tool-icon bg-primary-soft text-primary">
                        <i class="bi bi-plus-circle-fill"></i>
                    </div>
                    <div class="tool-info">
                        <span class="tool-title">ایجاد آگهی</span>
                        <span class="tool-desc">انتشار فرصت شغلی</span>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="<?php echo BASE_URL; ?>employer/manage_jobs.php" class="tool-item bg-white rounded-2">
                    <div class="tool-icon bg-primary-soft text-primary">
                        <span class="fw-bold"><?php echo $total_jobs; ?></span>
                    </div>
                    <div class="tool-info">
                        <span class="tool-title">آگهی‌های من</span>
                        <span class="tool-desc">مدیریت آگهی‌ها</span>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="<?php echo BASE_URL; ?>employer/applicants.php" class="tool-item bg-white rounded-2">
                    <div class="tool-icon bg-accent-soft text-accent">
                        <span class="fw-bold"><?php echo $total_apps; ?></span>
                    </div>
                    <div class="tool-info">
                        <span class="tool-title">متقاضیان</span>
                        <span class="tool-desc">بررسی درخواست‌ها</span>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="<?php echo BASE_URL; ?>employer/company_profile.php" class="tool-item bg-white rounded-2">
                    <div class="tool-icon bg-accent-soft text-accent">
                        <i class="bi bi-building-fill"></i>
                    </div>
                    <div class="tool-info">
                        <span class="tool-title">پروفایل شرکت</span>
                        <span class="tool-desc">ویرایش اطلاعات</span>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="row g-2 g-md-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $total_jobs; ?></div>
                <small class="text-muted">کل آگهی‌ها</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $active_jobs; ?></div>
                <small class="text-muted">فعال</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $pending_jobs; ?></div>
                <small class="text-muted">در انتظار</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $total_apps; ?></div>
                <small class="text-muted">درخواست‌ها</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        
        <div class="col-lg-8">
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 pt-3 px-3 px-md-4 pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">آگهی‌های اخیر</h6>
                    <a href="<?php echo BASE_URL; ?>employer/manage_jobs.php" class="text-primary fw-bold small text-decoration-none">مدیریت<i class="bi bi-chevron-left ms-1"></i></a>
                </div>
                <div class="card-body px-3 px-md-4 pb-3 pt-2">
                    <?php if(mysqli_num_rows($recent_jobs) > 0): ?>
                        <?php while($job = mysqli_fetch_assoc($recent_jobs)): ?>
                            <div class="p-2 p-md-3 rounded-3 mb-2 recent-applications-js" id="profile" style="border:1px solid var(--wb-border);">
                                <div class="fw-semibold small mb-2"><?php echo htmlspecialchars($job['Title']); ?></div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <?php echo status_badge($job['Approval_Status']); ?>
                                    <span class="text-muted" style="font-size:11px;"><?php echo $job['app_count']; ?> درخواست</span>
                                    <span class="text-muted" style="font-size:11px;"><?php echo time_ago($job['Posted_Date']); ?></span>
                                    <a href="<?php echo BASE_URL; ?>employer/applicants.php?job_id=<?php echo $job['Job_Id']; ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 ms-auto">
                                        متقاضیان
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p class="text-muted small mb-3">هنوز آگهی شغلی ثبت نکرده‌اید</p>
                            <a href="<?php echo BASE_URL; ?>employer/post_job.php" class="btn btn-primary btn-sm rounded-pill px-3">ایجاد آگهی جدید</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-3 px-3 px-md-4 pb-0">
                    <h6 class="fw-bold mb-0">متقاضیان اخیر</h6>
                </div>
                <div class="card-body px-3 px-md-4 pb-3 pt-2">
                    <?php if(mysqli_num_rows($recent_applicants) > 0): ?>
                        <?php while($app = mysqli_fetch_assoc($recent_applicants)): ?>
                            <div class="d-flex align-items-start gap-2 p-2 p-md-3 rounded-3 mb-2" style="border:1px solid var(--wb-border);">
                                <div class="rounded-circle bg-primary-soft text-primary d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width:36px;height:36px;font-size:13px;">
                                    <?php echo mb_substr($app['First_Name'], 0, 1) . mb_substr($app['Last_Name'], 0, 1); ?>
                                </div>
                                <div class="flex-fill min-width-0">
                                    <div class="fw-semibold small"><?php echo htmlspecialchars($app['First_Name'].' '.$app['Last_Name']); ?></div>
                                    <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($app['Job_Title']); ?></div>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <?php echo status_badge($app['Application_Status']); ?>
                                        <span class="text-muted" style="font-size:11px;"><?php echo time_ago($app['Applied_At']); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted small text-center py-3 mb-0">هیچ متقاضی‌ای ثبت نشده است.</p>
                    <?php endif; ?>
                </div>
            </div> -->

        </div>

        <div class="col-lg-4">
            
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-3 px-3 px-md-4 pb-0">
                    <h6 class="fw-bold mb-0">اطلاعات شرکت</h6>
                </div>
                <div class="card-body px-3 px-md-4 pb-4 pt-3">
                    <?php if($emp['Description']): ?>
                        <p class="text-muted small mb-3"><?php echo htmlspecialchars(mb_substr($emp['Description'], 0, 200)); ?><?php echo mb_strlen($emp['Description']) > 200 ? '...' : ''; ?></p>
                    <?php else: ?>
                        <p class="text-muted small mb-3">توضیحاتی ثبت نشده است.</p>
                    <?php endif; ?>
                    <div class="d-flex flex-column gap-2">
                        <?php if($emp['Website']): ?>
                            <span class="text-muted small"><i class="bi bi-globe me-1"></i><?php echo htmlspecialchars($emp['Website']); ?></span>
                        <?php endif; ?>
                        <?php if($emp['Phone']): ?>
                            <span class="text-muted small"><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($emp['Phone']); ?></span>
                        <?php endif; ?>
                        <?php if($emp['Address']): ?>
                            <span class="text-muted small"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($emp['Address']); ?></span>
                        <?php endif; ?>
                        <?php if($emp['Founded_Year']): ?>
                            <span class="text-muted small"><i class="bi bi-calendar3 me-1"></i>تاسیس: <?php echo $emp['Founded_Year']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>