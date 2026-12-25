<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Admin');

$page_title = 'مدیریت کارفرمایان | WorkBridge';

// Verify employer
if(isset($_GET['verify']) && isset($_GET['eid'])){
    $eid = intval($_GET['eid']);
    $status = clean_input($_GET['verify']);
    if(in_array($status, ['Approved','Rejected'])){
        mysqli_query($conn, "UPDATE Employer SET Verification_Status='$status' WHERE Employer_Id=$eid");
        $_SESSION['success'] = $status==='Approved' ? 'کارفرما تأیید شد.' : 'کارفرما رد شد.';
    }
    redirect('admin/employers.php');
}

// Toggle active
if(isset($_GET['toggle']) && isset($_GET['uid'])){
    $uid = intval($_GET['uid']);
    $current = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Is_Active FROM Users WHERE User_Id=$uid LIMIT 1"));
    if($current){
        $new = $current['Is_Active'] ? 0 : 1;
        mysqli_query($conn, "UPDATE Users SET Is_Active=$new WHERE User_Id=$uid");
        $_SESSION['success'] = $new ? 'کارفرما فعال شد.' : 'کارفرما غیرفعال شد.';
    }
    redirect('admin/employers.php');
}

// Delete
if(isset($_GET['delete']) && isset($_GET['uid'])){
    $uid = intval($_GET['uid']);
    mysqli_query($conn, "DELETE FROM Users WHERE User_Id=$uid");
    $_SESSION['success'] = 'کارفرما حذف شد.';
    redirect('admin/employers.php');
}

$search = clean_input($_GET['search'] ?? '');
$status_filter = clean_input($_GET['status'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

$where = "WHERE u.User_Type='Employer'";
if($search !== ''){
    $safe = mysqli_real_escape_string($conn, $search);
    $where .= " AND (u.Email LIKE '%$safe%' OR e.Company_Name LIKE '%$safe%' OR e.Phone LIKE '%$safe%')";
}
if($status_filter !== ''){
    $safe = mysqli_real_escape_string($conn, $status_filter);
    $where .= " AND e.Verification_Status='$safe'";
}

$count_result = mysqli_query($conn, "
    SELECT COUNT(*) AS c FROM Users u
    JOIN Employer e ON u.User_Id = e.User_Id
    $where
");
$total = mysqli_fetch_assoc($count_result)['c'];
$total_pages = max(1, ceil($total / $limit));

$result = mysqli_query($conn, "
    SELECT u.*, e.*
    FROM Users u
    JOIN Employer e ON u.User_Id = e.User_Id
    $where
    ORDER BY u.Created_At DESC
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
        <a href="<?php echo BASE_URL; ?>admin/index.php" class="nav-link "><i class="bi bi-speedometer2"></i>داشبورد</a>
        <a href="<?php echo BASE_URL; ?>admin/users.php" class="nav-link"><i class="bi bi-people"></i>کاربران</a>
        <a href="<?php echo BASE_URL; ?>admin/jobseekers.php" class="nav-link"><i class="bi bi-person-badge"></i>کارجویان</a>
        <a href="<?php echo BASE_URL; ?>admin/employers.php" class="nav-link active"><i class="bi bi-building"></i>کارفرمایان</a>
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
                <h4 class="fw-bold mb-0">کارفرمایان</h4>
                <small class="text-muted"><?php echo number_format($total); ?> کارفرما</small>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-4">
            <div class="col-6 col-md-3">
                <input type="text" name="search" class="form-control" placeholder="جستجوی نام شرکت، ایمیل..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-4 col-md-2">
                <select name="status" class="form-select">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="Pending" <?php echo $status_filter==='Pending'?'selected':''; ?>>در انتظار</option>
                    <option value="Approved" <?php echo $status_filter==='Approved'?'selected':''; ?>>تأیید شده</option>
                    <option value="Rejected" <?php echo $status_filter==='Rejected'?'selected':''; ?>>رد شده</option>
                </select>
            </div>
            <div class="col-2 col-md-1">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
            </div>
            <?php if($search || $status_filter): ?>
            <div class="col-12 col-md-2">
                <a href="<?php echo BASE_URL; ?>admin/employers.php" class="btn btn-outline-accent w-100">پاک کردن</a>
            </div>
            <?php endif; ?>
        </form>

        <div class="card border-0 shadow-sm p-3" id="profile">
            <div class="card-body p-0">
                <?php if(mysqli_num_rows($result)>0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>نام شرکت</th>
                                <th>ایمیل</th>
                                <th>تلفن</th>
                                <th>تأیید</th>
                                <th>وضعیت</th>
                                <th>عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($emp = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="small text-muted"><?php echo $emp['Employer_Id']; ?></td>
                                <td class="fw-semibold small"><?php echo htmlspecialchars($emp['Company_Name'] ?? '---'); ?></td>
                                <td class="small"><?php echo htmlspecialchars($emp['Email']); ?></td>
                                <td class="small"><?php echo htmlspecialchars($emp['Phone'] ?? '-'); ?></td>
                                <td><?php echo status_badge($emp['Verification_Status']); ?></td>
                                <td>
                                    <span class="badge <?php echo $emp['Is_Active']?'bg-primary-soft text-primary':'bg-secondary-soft text-secondary'; ?> px-3 py-2 fw-normal">
                                        <?php echo $emp['Is_Active']?'فعال':'غیرفعال'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="employer_view.php?id=<?php echo $emp['Employer_Id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i>
                                            <span class="d-none d-md-inline ms-1">مشاهده</span>
                                        </a>
                                        <?php if($emp['Verification_Status']==='Pending'): ?>
                                        <a href="?verify=Approved&eid=<?php echo $emp['Employer_Id']; ?>" class="btn btn-sm btn-outline-accent" data-bs-confirm="تأیید این کارفرما؟">
                                            <i class="bi bi-check-circle"></i>
                                            <span class="d-none d-md-inline ms-1">تأیید</span>
                                        </a>
                                        <a href="?verify=Rejected&eid=<?php echo $emp['Employer_Id']; ?>" class="btn btn-sm btn-outline-danger" data-bs-confirm="رد این کارفرما؟">
                                            <i class="bi bi-x-circle"></i>
                                            <span class="d-none d-md-inline ms-1">رد نمودن</span>
                                        </a>
                                        <?php endif; ?>
                                        <?php if($emp['Verification_Status']==='Approved'): ?>
                                        <a href="?toggle=1&uid=<?php echo $emp['User_Id']; ?>" class="btn btn-sm <?php echo $emp['Is_Active']?'btn-outline-accent':'btn-outline-primary'; ?>" data-bs-confirm="<?php echo $emp['Is_Active']?'غیرفعال کردن این کارفرما؟':'فعال کردن این کارفرما؟'; ?>">
                                            <i class="bi <?php echo $emp['Is_Active']?'bi-pause-circle':'bi-play-circle'; ?>"></i>
                                            <span class="d-none d-md-inline ms-1"><?php echo $emp['Is_Active']?'غیرفعال':'فعال'; ?></span>
                                        </a>
                                        <a href="?delete=1&uid=<?php echo $emp['User_Id']; ?>" class="btn btn-sm btn-outline-danger" data-bs-confirm="حذف این کارفرما؟ این عمل قابل بازگشت نیست.">
                                            <i class="bi bi-trash"></i>
                                            <span class="d-none d-md-inline ms-1">حذف</span>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center py-4 mb-0">هیچ کارفرمایی یافت نشد.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if($total_pages>1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page<=1?'disabled':''; ?>">
                    <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">قبلی</a>
                </li>
                <?php for($i=1; $i<=$total_pages; $i++): ?>
                <li class="page-item <?php echo $i==$page?'active':''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $page>=$total_pages?'disabled':''; ?>">
                    <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">بعدی</a>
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
    <a href="<?php echo BASE_URL; ?>admin/employers.php" class="bottom-nav-item active"><i class="bi bi-building"></i>کارفرمایان</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs.php" class="bottom-nav-item"><i class="bi bi-briefcase"></i>کارها</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs_approval.php" class="bottom-nav-item"><i class="bi bi-check-circle"></i>تایید</a>
    <a href="<?php echo BASE_URL; ?>admin/page_content.php" class="bottom-nav-item"><i class="bi bi-file-earmark-text"></i>محتوا</a>
    <a href="<?php echo BASE_URL; ?>admin/backup.php" class="bottom-nav-item"><i class="bi bi-download"></i>پشتیبان</a>
</nav>

<?php include __DIR__.'/../includes/footer.php'; ?>
