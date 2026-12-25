<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('JobSeeker');

$page_title = 'درخواست‌های من | WorkBridge';

$uid = $_SESSION['user_id'];
$js = mysqli_fetch_assoc(mysqli_query($conn, "SELECT JobSeeker_Id FROM JobSeeker WHERE User_Id=$uid LIMIT 1"));
$js_id = $js['JobSeeker_Id'];

$status_filter = clean_input($_GET['status'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$where = "WHERE a.JobSeeker_Id = $js_id";
if($status_filter !== ''){
    $safe = mysqli_real_escape_string($conn, $status_filter);
    $where .= " AND a.Application_Status='$safe'";
}

$count_result = mysqli_query($conn, "
    SELECT COUNT(*) AS c FROM Applications a
    JOIN Jobs j ON a.Job_Id = j.Job_Id
    JOIN Employer e ON j.Employer_Id = e.Employer_Id
    $where
");
$total = mysqli_fetch_assoc($count_result)['c'];
$total_pages = max(1, ceil($total / $limit));

$applications = mysqli_query($conn, "
    SELECT a.*, j.Title AS Job_Title, j.Job_Code, j.Location, j.Job_Type, e.Company_Name, e.Logo
    FROM Applications a
    JOIN Jobs j ON a.Job_Id = j.Job_Id
    JOIN Employer e ON j.Employer_Id = e.Employer_Id
    $where
    ORDER BY a.Applied_At DESC
    LIMIT $limit OFFSET $offset
");

$pending_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE JobSeeker_Id=$js_id AND Application_Status='Pending'"))['c'];
$accepted_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE JobSeeker_Id=$js_id AND Application_Status='Accepted'"))['c'];
$rejected_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE JobSeeker_Id=$js_id AND Application_Status='Rejected'"))['c'];

include __DIR__.'/../includes/header.php';
?>

<div class="container py-4">

    <!-- <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?php echo BASE_URL; ?>jobseeker/dashboard.php" class="text-primary-light small text-decoration-none">داشبورد</a>
        <i class="bi bi-chevron-left small text-muted"></i>
        <span class="small fw-bold">درخواست‌های من</span>
    </div> -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>jobseeker/dashboard.php">داشبورد</a></li>
            <li class="breadcrumb-item active">درخواست‌های من</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4" id="profile">
        <div>
            <h5 class="fw-bold mb-1">درخواست‌های من</h5>
            <p class="text-muted small mb-0"><?php echo number_format($total); ?> درخواست</p>
        </div>
        <a href="<?php echo BASE_URL; ?>jobs/listing.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
            <i class="bi bi-search me-1"></i>جستجوی کار
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3 px-4 pb-0">
            <div class="d-flex gap-2 flex-wrap">
                <a href="applications.php" class="btn btn-sm rounded-pill px-3 <?php echo $status_filter==='' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                    همه (<?php echo $total; ?>)
                </a>
                <a href="applications.php?status=Pending" class="btn btn-sm rounded-pill px-3 <?php echo $status_filter==='Pending' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                    در انتظار (<?php echo $pending_count; ?>)
                </a>
                <a href="applications.php?status=Accepted" class="btn btn-sm rounded-pill px-3 <?php echo $status_filter==='Accepted' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                    پذیرفته شده (<?php echo $accepted_count; ?>)
                </a>
                <a href="applications.php?status=Rejected" class="btn btn-sm rounded-pill px-3 <?php echo $status_filter==='Rejected' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                    رد شده (<?php echo $rejected_count; ?>)
                </a>
            </div>
        </div>
        
        <div class="card-body p-0 pt-3">
            <?php if(mysqli_num_rows($applications) > 0): ?>
                <?php while($a = mysqli_fetch_assoc($applications)): ?>
                    <a href="<?php echo BASE_URL; ?>jobs/detail.php?id=<?php echo $a['Job_Id']; ?>" class="text-decoration-none text-dark">
                        <div class="d-flex align-items-center gap-3 p-3 applications-application" style="border-bottom:1px solid var(--wb-border);">
                            <img src="<?php echo $a['Logo'] ? BASE_URL.'uploads/profiles/'.$a['Logo'] : DEFAULT_LOGO; ?>" width="44" height="44" class="rounded-2 flex-shrink-0" style="object-fit:cover;" onerror="this.src='<?php echo DEFAULT_LOGO; ?>'">
                            <div class="flex-fill">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-semibold small"><?php echo htmlspecialchars($a['Job_Title']); ?></div>
                                        <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($a['Company_Name']); ?></div>
                                    </div>
                                    <?php echo status_badge($a['Application_Status']); ?>
                                </div>
                                <div class="d-flex gap-3 mt-1">
                                    <?php if($a['Location']): ?>
                                        <span class="text-muted" style="font-size:11px;"><i class="bi bi-geo-alt-fill me-1"></i><?php echo htmlspecialchars($a['Location']); ?></span>
                                    <?php endif; ?>
                                    <span class="text-muted" style="font-size:11px;"><?php echo time_ago($a['Applied_At']); ?></span>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
                
                <?php if($total_pages > 1): ?>
                <div class="p-3">
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?php echo $page<=1?'disabled':''; ?>">
                                <a class="page-link" href="?page=<?php echo $page-1; ?>&status=<?php echo urlencode($status_filter); ?>">قبلی</a>
                            </li>
                            <?php for($i=1; $i<=$total_pages; $i++): ?>
                            <li class="page-item <?php echo $i==$page?'active':''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>"><?php echo $i; ?></a>
                            </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page>=$total_pages?'disabled':''; ?>">
                                <a class="page-link" href="?page=<?php echo $page+1; ?>&status=<?php echo urlencode($status_filter); ?>">بعدی</a>
                            </li>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="text-center py-5">
                    <p class="text-muted small mb-3"><?php echo $status_filter ? 'درخواستی با این وضعیت یافت نشد.' : 'هنوز درخواستی ثبت نکرده‌اید.'; ?></p>
                    <a href="<?php echo BASE_URL; ?>jobs/listing.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">جستجوی فرصت‌های شغلی</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>