<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Admin');

$page_title = 'مدیریت کارجویان | WorkBridge';

// Toggle active
if(isset($_GET['toggle']) && isset($_GET['uid'])){
    $uid = intval($_GET['uid']);
    $current = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Is_Active FROM Users WHERE User_Id=$uid LIMIT 1"));
    if($current){
        $new = $current['Is_Active'] ? 0 : 1;
        mysqli_query($conn, "UPDATE Users SET Is_Active=$new WHERE User_Id=$uid");
        $_SESSION['success'] = $new ? 'کارجو فعال شد.' : 'کارجو غیرفعال شد.';
    }
    redirect('admin/jobseekers.php');
}

// Delete
if(isset($_GET['delete']) && isset($_GET['uid'])){
    $uid = intval($_GET['uid']);
    mysqli_query($conn, "DELETE FROM Users WHERE User_Id=$uid");
    $_SESSION['success'] = 'کارجو حذف شد.';
    redirect('admin/jobseekers.php');
}

$search = clean_input($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

$where = "WHERE u.User_Type='JobSeeker'";
if($search !== ''){
    $safe = mysqli_real_escape_string($conn, $search);
    $where .= " AND (u.Email LIKE '%$safe%' OR js.First_Name LIKE '%$safe%' OR js.Last_Name LIKE '%$safe%' OR js.Phone LIKE '%$safe%')";
}

$count_result = mysqli_query($conn, "
    SELECT COUNT(*) AS c FROM Users u
    JOIN JobSeeker js ON u.User_Id = js.User_Id
    $where
");
$total = mysqli_fetch_assoc($count_result)['c'];
$total_pages = max(1, ceil($total / $limit));

$result = mysqli_query($conn, "
    SELECT u.*, js.*
    FROM Users u
    JOIN JobSeeker js ON u.User_Id = js.User_Id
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
        <a href="<?php echo BASE_URL; ?>admin/index.php" class="nav-link"><i class="bi bi-speedometer2"></i>داشبورد</a>
        <a href="<?php echo BASE_URL; ?>admin/users.php" class="nav-link"><i class="bi bi-people"></i>کاربران</a>
        <a href="<?php echo BASE_URL; ?>admin/jobseekers.php" class="nav-link active"><i class="bi bi-person-badge"></i>کارجویان</a>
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
                <h4 class="fw-bold mb-0">کارجویان</h4>
                <small class="text-muted"><?php echo number_format($total); ?> کارجو</small>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-4">
            <div class="col-8 col-md-4">
                <input type="text" name="search" class="form-control" placeholder="جستجوی نام، ایمیل، تلفن..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-4 col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
            </div>
            <?php if($search): ?>
            <div class="col-12 col-md-2">
                <a href="<?php echo BASE_URL; ?>admin/jobseekers.php" class="btn btn-outline-accent w-100">پاک کردن</a>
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
                                <th>نام</th>
                                <th>ایمیل</th>
                                <th>تلفن</th>
                                <th>تاریخ ثبت</th>
                                <th>وضعیت</th>
                                <th>عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($js = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="small text-muted"><?php echo $js['JobSeeker_Id']; ?></td>
                                <td class="fw-semibold small"><?php echo htmlspecialchars($js['First_Name'].' '.$js['Last_Name']); ?></td>
                                <td class="small"><?php echo htmlspecialchars($js['Email']); ?></td>
                                <td class="small"><?php echo htmlspecialchars($js['Phone'] ?? '-'); ?></td>
                                <td class="small text-muted"><?php echo format_date($js['Created_At']); ?></td>
                                <td>
                                    <span class="badge <?php echo $js['Is_Active']?'bg-primary-soft text-primary':'bg-secondary-soft text-secondary'; ?> px-3 py-2 fw-normal">
                                        <?php echo $js['Is_Active']?'فعال':'غیرفعال'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="jobseeker_view.php?id=<?php echo $js['JobSeeker_Id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i>
                                            <span class="d-none d-md-inline ms-1">مشاهده</span>
                                        </a>
                                        <a href="?toggle=1&uid=<?php echo $js['User_Id']; ?>" class="btn btn-sm <?php echo $js['Is_Active']?'btn-outline-accent':'btn-outline-primary'; ?>" data-bs-confirm="<?php echo $js['Is_Active']?'غیرفعال کردن این کارجو؟':'فعال کردن این کارجو؟'; ?>">
                                            <i class="bi <?php echo $js['Is_Active']?'bi-pause-circle':'bi-play-circle'; ?>"></i>
                                            <span class="d-none d-md-inline ms-1"><?php echo $js['Is_Active']?'غیرفعال':'فعال'; ?></span>
                                        </a>
                                        <a href="?delete=1&uid=<?php echo $js['User_Id']; ?>" class="btn btn-sm btn-outline-danger" data-bs-confirm="حذف این کارجو؟ این عمل قابل بازگشت نیست.">
                                            <i class="bi bi-trash"></i>
                                            <span class="d-none d-md-inline ms-1">حذف</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center py-4 mb-0">هیچ کارجویی یافت نشد.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if($total_pages>1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page<=1?'disabled':''; ?>">
                    <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>">قبلی</a>
                </li>
                <?php for($i=1; $i<=$total_pages; $i++): ?>
                <li class="page-item <?php echo $i==$page?'active':''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $page>=$total_pages?'disabled':''; ?>">
                    <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>">بعدی</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<nav class="admin-bottom-nav">
    <a href="<?php echo BASE_URL; ?>admin/index.php" class="bottom-nav-item"><i class="bi bi-speedometer2"></i>داشبورد</a>
    <a href="<?php echo BASE_URL; ?>admin/users.php" class="bottom-nav-item"><i class="bi bi-people"></i>کاربران</a>
    <a href="<?php echo BASE_URL; ?>admin/jobseekers.php" class="bottom-nav-item active"><i class="bi bi-person-badge"></i>کارجویان</a>
    <a href="<?php echo BASE_URL; ?>admin/employers.php" class="bottom-nav-item"><i class="bi bi-building"></i>کارفرمایان</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs.php" class="bottom-nav-item"><i class="bi bi-briefcase"></i>کارها</a>
    <a href="<?php echo BASE_URL; ?>admin/jobs_approval.php" class="bottom-nav-item"><i class="bi bi-check-circle"></i>تایید</a>
    <a href="<?php echo BASE_URL; ?>admin/page_content.php" class="bottom-nav-item"><i class="bi bi-file-earmark-text"></i>محتوا</a>
    <a href="<?php echo BASE_URL; ?>admin/backup.php" class="bottom-nav-item"><i class="bi bi-download"></i>پشتیبان</a>
</nav>

<?php include __DIR__.'/../includes/footer.php'; ?>
