<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Admin');

$js_id = intval($_GET['id'] ?? 0);
if(!$js_id) redirect('admin/jobseekers.php');

$js = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT u.*, js.*
    FROM Users u
    JOIN JobSeeker js ON u.User_Id = js.User_Id
    WHERE js.JobSeeker_Id = $js_id
    LIMIT 1
"));
if(!$js) redirect('admin/jobseekers.php');

$profile_pic = DEFAULT_PHOTO;
if(!empty($js['Profile_Picture'])){
    $check_path = __DIR__ . '/../uploads/profiles/' . $js['Profile_Picture'];
    if(file_exists($check_path)){
        $profile_pic = BASE_URL . 'uploads/profiles/' . $js['Profile_Picture'];
    }
}

$page_title = htmlspecialchars($js['First_Name'].' '.$js['Last_Name']).' | WorkBridge';

$app_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE JobSeeker_Id=$js_id"))['c'];
$accepted_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE JobSeeker_Id=$js_id AND Application_Status='Accepted'"))['c'];

$applications = mysqli_query($conn, "
    SELECT a.*, j.Title AS Job_Title, j.Job_Code, e.Company_Name
    FROM Applications a
    JOIN Jobs j ON a.Job_Id = j.Job_Id
    JOIN Employer e ON j.Employer_Id = e.Employer_Id
    WHERE a.JobSeeker_Id = $js_id
    ORDER BY a.Applied_At DESC LIMIT 10
");

include __DIR__.'/../includes/header.php';
?>

<div class="admin-wrap">
    <div class="admin-sidebar">
        <div class="sidebar-header">
            <h6>پنل مدیریت</h6>
            <small><?php echo htmlspecialchars(user_name()); ?></small>
        </div>
        <a href="<?php echo BASE_URL; ?>admin/index.php" class="nav-link"><i class="bi bi-speedometer2"></i>داشبورد</a>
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
        <!-- <a href="jobseekers.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-right ms-1"></i>بازگشت به لیست</a> -->
         <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="jobseekers.php">لیست کارجویان</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($js['First_Name']. ' ' .$js['Last_Name']); ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <img src="<?php echo $profile_pic; ?>" class="rounded-circle mb-3" width="72" height="72" style="object-fit:cover;border:2px solid var(--wb-border);">
                        <h5 class="fw-bold"><?php echo htmlspecialchars($js['First_Name'].' '.$js['Last_Name']); ?></h5>
                        <p class="text-muted small"><?php echo htmlspecialchars($js['Title'] ?? 'بدون عنوان'); ?></p>
                        <span class="badge <?php echo $js['Is_Active']?'bg-primary-soft text-primary':'bg-secondary-soft text-secondary'; ?> px-3 py-2 fw-normal"><?php echo $js['Is_Active']?'فعال':'غیرفعال'; ?></span>
                    </div>
                </div>
                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">آمار</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">تعداد درخواست‌ها</span>
                            <span class="fw-bold"><?php echo $app_count; ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted small">پذیرفته شده</span>
                            <span class="fw-bold"><?php echo $accepted_count; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">اطلاعات کاربری</h6>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <small class="text-muted d-block">ایمیل</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($js['Email']); ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">تلفن</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($js['Phone'] ?? '-'); ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">جنسیت</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($js['Gender'] ?? '-'); ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">تاریخ تولد</small>
                                <span class="fw-semibold"><?php echo $js['Date_of_Birth'] ? format_date($js['Date_of_Birth']) : '-'; ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">عنوان</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($js['Title'] ?? '-'); ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">تاریخ ثبت‌نام</small>
                                <span class="fw-semibold"><?php echo format_date($js['Created_At']); ?></span>
                            </div>
                            <div class="col-12">
                                <small class="text-muted d-block">آدرس</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($js['Address'] ?? '-'); ?></span>
                            </div>
                            <?php if($js['Biography']): ?>
                            <div class="col-12">
                                <small class="text-muted d-block">بیوگرافی</small>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($js['Biography'])); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if($js['CV_URL']): ?>
                            <div class="col-12" id="profile">
                                <a href="<?php echo BASE_URL ?>uploads/cvs/<?php echo htmlspecialchars($js['CV_URL']); ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-text me-1"></i>مشاهده رزومه</a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- <div class="card border-0 shadow-sm mt-3">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">درخواست‌های اخیر</h6>
                        <?php if(mysqli_num_rows($applications)>0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>فرصت</th>
                                        <th>شرکت</th>
                                        <th>کد</th>
                                        <th>وضعیت</th>
                                        <th>تاریخ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($a = mysqli_fetch_assoc($applications)): ?>
                                    <tr>
                                        <td class="small fw-semibold"><?php echo htmlspecialchars($a['Job_Title']); ?></td>
                                        <td class="small"><?php echo htmlspecialchars($a['Company_Name']); ?></td>
                                        <td class="small text-muted"><?php echo htmlspecialchars($a['Job_Code'] ?? '-'); ?></td>
                                        <td><?php echo status_badge($a['Application_Status']); ?></td>
                                        <td class="small text-muted"><?php echo time_ago($a['Applied_At']); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted small mb-0">هیچ درخواستی ثبت نشده است.</p>
                        <?php endif; ?>
                    </div> -->
                </div>
            </div>
        </div>
    </div>
</div>

<nav class="admin-bottom-nav">
    <a href="<?php echo BASE_URL; ?>admin/index.php" class="bottom-nav-item"><i class="bi bi-speedometer2"></i>داشبورد</a>
    <a href="<?php echo BASE_URL; ?>admin/users.php" class="bottom-nav-item"><i class="bi bi-people"></i>کاربران</a>
    <a href="<?php echo BASE_URL; ?>admin/jobseekers.php" class="bottom-nav-item"><i class="bi bi-person-badge"></i>کارجویان</a>
    <a href="<?php echo BASE_URL; ?>admin/employers.php" class="bottom-nav-item"><i class="bi bi-building"></i>کارفرمایان</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs.php" class="bottom-nav-item"><i class="bi bi-briefcase"></i>کارها</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs_approval.php" class="bottom-nav-item"><i class="bi bi-check-circle"></i>تایید</a>
    <a href="<?php echo BASE_URL; ?>admin/page_content.php" class="bottom-nav-item"><i class="bi bi-file-earmark-text"></i>محتوا</a>
    <a href="<?php echo BASE_URL; ?>admin/backup.php" class="bottom-nav-item"><i class="bi bi-download"></i>پشتیبان</a>
</nav>

<?php include __DIR__.'/../includes/footer.php'; ?>