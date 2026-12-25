<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Admin');

$page_title = 'تایید فرصت‌های شغلی | WorkBridge';

// Approve / Reject
if(isset($_GET['approve']) && isset($_GET['jid'])){
    $jid = intval($_GET['jid']);
    $status = clean_input($_GET['approve']);
    if(in_array($status, ['Approved','Rejected'])){
        mysqli_query($conn, "UPDATE Jobs SET Approval_Status='$status' WHERE Job_Id=$jid");
        $_SESSION['success'] = $status==='Approved' ? 'فرصت شغلی تأیید شد.' : 'فرصت شغلی رد شد.';
    }
    redirect('admin/jobs_approval.php');
}

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

$count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs WHERE Approval_Status='Pending'"))['c'];
$total_pages = max(1, ceil($count / $limit));

$result = mysqli_query($conn, "
    SELECT j.*, e.Company_Name, e.Logo
    FROM Jobs j
    JOIN Employer e ON j.Employer_Id = e.Employer_Id
    WHERE j.Approval_Status='Pending'
    ORDER BY j.Posted_Date DESC
    LIMIT $limit OFFSET $offset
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
        <a href="<?php echo BASE_URL; ?>admin/jobs_approval.php" class="nav-link active"><i class="bi bi-check-circle"></i>تایید کارها</a>
        <a href="<?php echo BASE_URL; ?>admin/page_content.php" class="nav-link"><i class="bi bi-file-earmark-text"></i>محتوای صفحات</a>
        <a href="<?php echo BASE_URL; ?>admin/backup.php" class="nav-link"><i class="bi bi-download"></i>پشتیبان‌گیری</a>
        <div style="flex:1;"></div>
        <a href="<?php echo BASE_URL; ?>index.php" class="nav-link" style="border-top:1px solid rgba(255,255,255,0.06);"><i class="bi bi-house"></i>بازگشت به سایت</a>
    </div>

    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2" style="border-bottom:1px solid var(--wb-border);">
            <div>
                <h4 class="fw-bold mb-0">تایید فرصت‌های شغلی</h4>
                <small class="text-muted"><?php echo number_format($count); ?> فرصت در انتظار تایید</small>
            </div>
        </div>

        <div class="card border-0 shadow-sm p-3" id="profile">
            <div class="card-body p-0">
                <?php if(mysqli_num_rows($result)>0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>عنوان</th>
                                <th>شرکت</th>
                                <th>نوع</th>
                                <th>محل</th>
                                <th>تاریخ</th>
                                <th>عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($j = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="small text-muted"><?php echo $j['Job_Id']; ?></td>
                                <td class="fw-semibold small"><?php echo htmlspecialchars($j['Title']); ?></td>
                                <td class="small"><?php echo htmlspecialchars($j['Company_Name']); ?></td>
                                <td><?php echo $j['Job_Type'] ? job_type_badge($j['Job_Type']) : '<span class="text-muted small">---</span>'; ?></td>
                                <td class="small text-muted"><?php echo htmlspecialchars($j['Location'] ?? '-'); ?></td>
                                <td class="small text-muted"><?php echo time_ago($j['Posted_Date']); ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="?approve=Approved&jid=<?php echo $j['Job_Id']; ?>" class="btn btn-sm btn-outline-primary" data-bs-confirm="تأیید این فرصت شغلی؟">
                                            <i class="bi bi-check-circle"></i>
                                            <span class="d-none d-md-inline ms-1">تأیید</span>
                                        </a>
                                        <a href="?approve=Rejected&jid=<?php echo $j['Job_Id']; ?>" class="btn btn-sm btn-outline-accent" data-bs-confirm="رد این فرصت شغلی؟">
                                            <i class="bi bi-x-circle"></i>
                                            <span class="d-none d-md-inline ms-1">رد</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-check-circle text-muted" style="font-size:2.5rem;"></i>
                    <h5 class="fw-bold mt-3">هیچ فرصت شغلی در انتظار تایید نیست</h5>
                    <p class="text-muted small">همه فرصت‌های شغلی بررسی شده‌اند.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if($total_pages>1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page<=1?'disabled':''; ?>">
                    <a class="page-link" href="?page=<?php echo $page-1; ?>">قبلی</a>
                </li>
                <?php for($i=1; $i<=$total_pages; $i++): ?>
                <li class="page-item <?php echo $i==$page?'active':''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $page>=$total_pages?'disabled':''; ?>">
                    <a class="page-link" href="?page=<?php echo $page+1; ?>">بعدی</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<nav class="admin-bottom-nav">
    <a href="<?php echo BASE_URL; ?>admin/index.php" class="bottom-nav-item"><i class="bi bi-speedometer2"></i>داشبورد</a>
    <a href="<?php echo BASE_URL; ?>admin/users.php" class="bottom-nav-item"><i class="bi bi-people"></i>کاربران</a>
    <a href="<?php echo BASE_URL; ?>admin/jobseekers.php" class="bottom-nav-item"><i class="bi bi-person-badge"></i>کارجویان</a>
    <a href="<?php echo BASE_URL; ?>admin/employers.php" class="bottom-nav-item"><i class="bi bi-building"></i>کارفرمایان</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs.php" class="bottom-nav-item"><i class="bi bi-briefcase"></i>کارها</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs_approval.php" class="bottom-nav-item active"><i class="bi bi-check-circle"></i>تایید</a>
    <a href="<?php echo BASE_URL; ?>admin/page_content.php" class="bottom-nav-item"><i class="bi bi-file-earmark-text"></i>محتوا</a>
    <a href="<?php echo BASE_URL; ?>admin/backup.php" class="bottom-nav-item"><i class="bi bi-download"></i>پشتیبان</a>
</nav>

<?php include __DIR__.'/../includes/footer.php'; ?>
