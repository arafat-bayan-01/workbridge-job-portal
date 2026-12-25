<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Admin');

$eid = intval($_GET['id'] ?? 0);
if(!$eid) redirect('admin/employers.php');

$emp = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT u.*, e.*, i.Industry_Name
    FROM Users u
    JOIN Employer e ON u.User_Id = e.User_Id
    LEFT JOIN Industries i ON e.Industry_Id = i.Industry_Id
    WHERE e.Employer_Id = $eid
    LIMIT 1
"));
if(!$emp) redirect('admin/employers.php');

$company_logo = DEFAULT_LOGO;
if(!empty($emp['Logo'])){
    $check_path = __DIR__ . '/../uploads/profiles/' . $emp['Logo'];
    if(file_exists($check_path)){
        $company_logo = BASE_URL . 'uploads/profiles/' . $emp['Logo'];
    }
}

$page_title = htmlspecialchars($emp['Company_Name'] ?? 'کارفرما').' | WorkBridge';

$jobs_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs WHERE Employer_Id=$eid"))['c'];
$active_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs WHERE Employer_Id=$eid AND Approval_Status='Approved'"))['c'];

$recent_jobs = mysqli_query($conn, "SELECT * FROM Jobs WHERE Employer_Id=$eid ORDER BY Posted_Date DESC LIMIT 5");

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
        <!-- <a href="employers.php" class="btn btn-sm btn-outline-danger mb-3"><i class="bi bi-arrow-right ms-1"></i>بازگشت به لیست</a> -->

        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="employers.php">لیست کارفرمایان</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($emp['Company_Name']); ?></li>
            </ol>
        </nav>
        
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <img src="<?php echo $company_logo; ?>" style="width:72px;height:72px;border-radius:var(--wb-radius-sm);object-fit:cover;border:1px solid var(--wb-border);margin-bottom:.75rem;">
                        <h5 class="fw-bold"><?php echo htmlspecialchars($emp['Company_Name'] ?? '---'); ?></h5>
                        <p class="text-muted small"><?php echo $emp['Industry_Name'] ?? '---'; ?></p>
                        <span class="badge <?php echo $emp['Is_Active']?'bg-primary-soft text-primary':'bg-secondary-soft text-secondary'; ?> px-3 py-2 fw-normal"><?php echo $emp['Is_Active']?'فعال':'غیرفعال'; ?></span>
                        <div class="mt-2"><?php echo status_badge($emp['Verification_Status']); ?></div>
                    </div>
                </div>
                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">آمار</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">کل فرصت‌ها</span>
                            <span class="fw-bold"><?php echo $jobs_count; ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted small">فرصت‌های فعال</span>
                            <span class="fw-bold"><?php echo $active_jobs; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">اطلاعات شرکت</h6>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <small class="text-muted d-block">ایمیل</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($emp['Email']); ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">تلفن</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($emp['Phone'] ?? '-'); ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">وبسایت</small>
                                <span class="fw-semibold"><?php echo $emp['Website'] ? '<a href="'.htmlspecialchars($emp['Website']).'" target="_blank">'.htmlspecialchars($emp['Website']).'</a>' : '-'; ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">سال تأسیس</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($emp['Founded_Year'] ?? '-'); ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">صنعت</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($emp['Industry_Name'] ?? '-'); ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">تاریخ ثبت‌نام</small>
                                <span class="fw-semibold"><?php echo format_date($emp['Created_At']); ?></span>
                            </div>
                            <div class="col-12">
                                <small class="text-muted d-block">آدرس</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($emp['Address'] ?? '-'); ?></span>
                            </div>
                            <?php if($emp['Description']): ?>
                            <div class="col-12">
                                <small class="text-muted d-block">توضیحات</small>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($emp['Description'])); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if($emp['Verification_Documents']): ?>
                                <div class="col-12" id="profile">
                                    <small class="text-muted d-block">مدارک تأیید</small>
                                    <a href="<?php echo BASE_URL; ?>uploads/profiles/<?php echo htmlspecialchars($emp['Verification_Documents']); ?>" target="_blank" class="btn btn-sm btn-outline-primary mt-1"><i class="bi bi-file-earmark-text me-1"></i>مشاهده مدارک</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- <div class="card border-0 shadow-sm mt-3">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">فرصت‌های شغلی</h6>
                        <?php if(mysqli_num_rows($recent_jobs)>0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>عنوان</th>
                                        <th>کد</th>
                                        <th>وضعیت</th>
                                        <th>تاریخ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($j = mysqli_fetch_assoc($recent_jobs)): ?>
                                    <tr>
                                        <td class="small fw-semibold"><?php echo htmlspecialchars($j['Title']); ?></td>
                                        <td class="small text-muted"><?php echo htmlspecialchars($j['Job_Code'] ?? '-'); ?></td>
                                        <td><?php echo status_badge($j['Approval_Status']); ?></td>
                                        <td class="small text-muted"><?php echo time_ago($j['Posted_Date']); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted small mb-0">هیچ فرصت شغلی ثبت نشده است.</p>
                        <?php endif; ?>
                    </div>
                </div> -->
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