<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';

$page_title = 'فرصت‌های شغلی | WorkBridge';

$deadlineUpdater = mysqli_query($conn, 'UPDATE jobs SET Is_Active = 0 WHERE Application_Deadline < NOW()');

$search = clean_input($_GET['search'] ?? '');
$job_type = clean_input($_GET['job_type'] ?? '');
$location = clean_input($_GET['location'] ?? '');
$industry = intval($_GET['industry'] ?? 0);
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

$where = "WHERE j.Approval_Status='Approved' AND j.Is_Active=1";

if($search !== ''){
    $safe = mysqli_real_escape_string($conn, $search);
    $where .= " AND (j.Title LIKE '%$safe%' OR j.Description LIKE '%$safe%' OR e.Company_Name LIKE '%$safe%')";
}
if($job_type !== ''){
    $safe = mysqli_real_escape_string($conn, $job_type);
    $where .= " AND j.Job_Type='$safe'";
}
if($location !== ''){
    $safe = mysqli_real_escape_string($conn, $location);
    $where .= " AND j.Location LIKE '%$safe%'";
}
if($industry > 0){
    $where .= " AND j.Industry_Id = $industry";
}

$count_result = mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs j JOIN Employer e ON j.Employer_Id = e.Employer_Id $where");
$total = mysqli_fetch_assoc($count_result)['c'];
$total_pages = max(1, ceil($total / $limit));

$jobs_result = mysqli_query($conn, "
    SELECT j.*, e.Company_Name, e.Logo
    FROM Jobs j
    JOIN Employer e ON j.Employer_Id = e.Employer_Id
    $where
    ORDER BY j.Posted_Date DESC
    LIMIT $limit OFFSET $offset
");

$job_types = mysqli_query($conn, "SELECT DISTINCT Job_Type FROM Jobs WHERE Approval_Status='Approved' AND Job_Type IS NOT NULL AND Job_Type != ''");
$locations = mysqli_query($conn, "SELECT DISTINCT Location FROM Jobs WHERE Approval_Status='Approved' AND Location IS NOT NULL AND Location != ''");
$industries = mysqli_query($conn, "SELECT * FROM Industries ORDER BY Industry_Name");

$query_params = $_GET;
unset($query_params['page']);
$base_qs = http_build_query($query_params);

include __DIR__.'/../includes/header.php';
?>

<section class="py-4">
<div class="container">

    <div class="text-center">
        <h2 class="section-title">فرصت‌های شغلی</h2>
        <p class="section-subtitle"><?php echo number_format($total); ?> فرصت شغلی موجود برای شما</p>
    </div>

    <?php if(is_logged_in() && user_type() === 'Employer'): ?>
    <div class="text-center mb-4">
        <a href="<?php echo BASE_URL; ?>employer/post_job.php" class="btn btn-accent px-4 py-2 fw-bold rounded-pill">
            <i class="bi bi-plus-lg ms-1"></i>ایجاد آگهی جدید
        </a>
    </div>
    <?php endif; ?>

    <div class="row g-4" id="filters">
        
        <div class="col-lg-3 order-lg-1">
            <div class="card shadow-sm p-1">
                <div class="card-header bg-white border-0 pt-3 px-4 pb-0">
                    <h6 class="fw-bold mb-0"><i class="bi bi-funnel me-1"></i>فیلترها</h6>
                </div>
                <div class="card-body px-4 pb-4 pt-3">
                    <form method="GET">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">جستجو</label>
                            <input type="text" name="search" class="form-control" placeholder="عنوان یا شرکت..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">صنعت</label>
                            <select name="industry" class="form-select" style="width:100%;max-width:100%;text-overflow:ellipsis;">
                                <option value="">همه</option>
                                <?php mysqli_data_seek($industries, 0); while($ind = mysqli_fetch_assoc($industries)): ?>
                                <option value="<?php echo $ind['Industry_Id']; ?>" <?php echo $industry==$ind['Industry_Id']?'selected':''; ?>><?php echo htmlspecialchars($ind['Industry_Name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">نوع کار</label>
                            <select name="job_type" class="form-select">
                                <option value="">همه</option>
                                <?php while($jt = mysqli_fetch_assoc($job_types)): ?>
                                <option value="<?php echo htmlspecialchars($jt['Job_Type']); ?>" <?php echo $job_type===$jt['Job_Type']?'selected':''; ?>><?php echo htmlspecialchars($jt['Job_Type']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">موقعیت</label>
                            <select name="location" class="form-select">
                                <option value="">همه</option>
                                <?php while($loc = mysqli_fetch_assoc($locations)): ?>
                                <option value="<?php echo htmlspecialchars($loc['Location']); ?>" <?php echo $location===$loc['Location']?'selected':''; ?>><?php echo htmlspecialchars($loc['Location']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-bold rounded-pill w-100">اعمال فیلتر</button>
                        <?php if($search || $job_type || $location || $industry): ?>
                        <a href="<?php echo BASE_URL; ?>jobs/listing.php" class="btn btn-accent w-100 rounded-pill mt-2">پاک کردن</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-9 order-lg-2">
            
            <?php if(mysqli_num_rows($jobs_result) > 0):  ?>
                <div class="row g-3">
                    <?php while($job = mysqli_fetch_assoc($jobs_result)): ?>
                    <div class="col-md-6">
                        <a href="<?php echo BASE_URL; ?>jobs/detail.php?id=<?php echo $job['Job_Id']; ?>" class="text-decoration-none text-dark">
                            <div class="bg-white p-4 h-100 job-listing-card">
                                <div class="d-flex align-items-start gap-3 mb-3">
                                    <img src="<?php echo $job['Logo'] ? BASE_URL.'uploads/profiles/'.$job['Logo'] : DEFAULT_LOGO; ?>" width="52" height="52" class="rounded-2 flex-shrink-0" style="object-fit:cover;" onerror="this.src='<?php echo DEFAULT_LOGO; ?>'">
                                    <div>
                                        <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($job['Title']); ?></h6>
                                        <p class="text-muted small mb-0"><?php echo htmlspecialchars($job['Company_Name']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                    <?php if($job['Job_Type']): ?>
                                        <?php echo job_type_badge($job['Job_Type']); ?>
                                    <?php endif; ?>
                                    <?php if($job['Location']): ?>
                                        <span class="small text-dark"><i class="bi bi-geo-alt-fill me-1"></i><?php echo htmlspecialchars($job['Location']); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if($job['Min_Salary']): ?>
                                <div class="mb-3">
                                    <span class="small text-secondary"><?php echo number_format($job['Min_Salary']) > 0 ? number_format($job['Min_Salary']) : '<p class="d-inline">Unknown</p>'; ?>
                                     - <?php echo number_format($job['Max_Salary']) > 0 ? number_format($job['Max_Salary']) : '<p class="d-inline">Unknown</p>'; ?>
                                     <?php echo number_format($job['Min_Salary']) > 0 ? 'افغانی' : '';?></span>
                                    <span class="text-muted small me-2">/ <?php echo htmlspecialchars($job['Salary_Type'] ?? 'ماهانه'); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="d-flex justify-content-between align-items-center pt-3" style="border-top:1px solid var(--wb-border);">
                                    <small class="text-muted fw-bold"><i class="bi bi-clock-fill me-1"></i><?php echo time_ago($job['Posted_Date']); ?></small>
                                    <?php if($job['Application_Deadline']): ?>
                                        <small class="text-muted fw-bold"><i class="bi bi-calendar3 me-1"></i>مهلت: <?php echo $job['Application_Deadline']; ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endwhile; ?>
                </div>

                <?php if($total_pages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page<=1?'disabled':''; ?>">
                            <a class="page-link" href="?page=<?php echo $page-1; ?>&<?php echo $base_qs; ?>">قبلی</a>
                        </li>
                        <?php for($i=1; $i<=$total_pages; $i++): ?>
                        <li class="page-item <?php echo $i==$page?'active':''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo $base_qs; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $page>=$total_pages?'disabled':''; ?>">
                            <a class="page-link" href="?page=<?php echo $page+1; ?>&<?php echo $base_qs; ?>">بعدی</a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-briefcase"></i>
                    <h5>هیچ فرصت شغلی یافت نشد</h5>
                    <p class="text-muted">معیارهای جستجوی خود را تغییر دهید.</p>
                </div>
            <?php endif; ?>

        </div>

    </div>
</div>
</section>

<?php include __DIR__.'/../includes/footer.php'; ?>