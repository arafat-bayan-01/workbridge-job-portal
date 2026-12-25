<?php
require_once __DIR__.'/config/db_conn.php';
require_once __DIR__.'/includes/functions.php';

$page_title = 'WorkBridge - پلی بین استعداد و فرصت';

$deadlineUpdater = mysqli_query($conn, 'UPDATE jobs SET Is_Active = 0 WHERE Application_Deadline < NOW()');


$total_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Jobs WHERE Approval_Status='Approved'"))['c'];
$total_companies = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT Employer_Id) AS c FROM Jobs WHERE Approval_Status='Approved'"))['c'];
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Users"))['c'];
$hot_industries = mysqli_fetch_all(mysqli_query($conn, "SELECT COUNT(*), i.Industry_Name, i.Industry_Id From industries i JOIN jobs j ON i.Industry_Id = j.Industry_Id GROUP BY i.Industry_Name HAVING COUNT(*) > 1 LIMIT 5"), MYSQLI_ASSOC);

$latest_jobs = mysqli_query($conn, "
    SELECT j.*, e.Company_Name, e.Logo
    FROM Jobs j
    JOIN Employer e ON j.Employer_Id = e.Employer_Id
    WHERE j.Approval_Status='Approved' AND j.Is_Active = '1'
    ORDER BY j.Posted_Date DESC
    LIMIT 6
");

$hero_content = mysqli_query($conn, "
    SELECT * FROM Hero_Content
    ORDER BY Hero_Content_Id DESC
    LIMIT 1
");


$about_cards = mysqli_query($conn, "
    SELECT * FROM About_Cards
");

include __DIR__.'/includes/header.php';
?>

<!-- Hero -->
<section class="hero-section">
<div class="container hero-content">
    <div class="hero-top-tag">
        <span class="hero-badge"><i class="bi bi-people ms-1"></i><?php echo number_format($total_users); ?> کاربر</span>
        <span class="hero-badge"><i class="bi bi-briefcase ms-1"></i><?php echo number_format($total_jobs); ?> فرصت شغلی</span>
    </div>
    
    <?php if(mysqli_num_rows($hero_content)>0): ?>
        <?php while($hero_content_result = mysqli_fetch_assoc($hero_content)): 
        $hero_title = $hero_content_result['Hero_Title'];
        $hero_title = str_replace('{accent}', '<span class="text-accent">', $hero_title);
        $hero_title = str_replace('{/accent}', '</span>', $hero_title);    
        ?>
            <!-- <h1 class="hero-title">پلی بین <span class="text-accent">استعداد</span> و فرصت</h1> -->
            <h1 class="hero-title"><?php echo $hero_title ?></h1>
            
            <div class="hero-bar"></div>
            <!-- <p class="hero-subtitle">به بزرگترین پلتفرم کاریابی افغانستان بپیوندید. هزاران فرصت شغلی از معتبرترین شرکت‌ها.</p> -->
            <p class="hero-subtitle"><?php echo $hero_content_result['Hero_Text']; ?></p>
        <?php endwhile; ?>
    <?php endif; ?>
    <form action="<?php echo BASE_URL; ?>jobs/listing.php" method="GET" class="hero-search d-flex flex-column flex-sm-row gap-1">
        <div class="flex-fill position-relative">
            <i class="bi bi-search position-absolute top-50 translate-middle-y text-white-50" style="right:1.2rem;"></i>
            <input type="text" name="search" class="form-control" placeholder="عنوان شغل، مهارت یا شرکت...">
        </div>
        <button type="submit" class="btn btn-accent px-4 fw-bold flex-shrink-0">جستجو</button>
    </form>
    <div class="hero-tags">
        <?php foreach($hot_industries as $hot_ind) {?>
        <a href="jobs/listing.php?industry=<?php echo $hot_ind['Industry_Id']?>" class="hero-tag"><?php echo $hot_ind['Industry_Name']?></a>
        <?php }?>
    </div>
</div>
</section>

<!-- Stats -->
<div class="container">
<div class="stats-bar row g-0">
    <div class="col-4 stat-item">
        <div class="stat-value">+<?php echo number_format($total_jobs); ?></div>
        <div class="stat-label">فرصت شغلی</div>
    </div>
    <div class="col-4 stat-item">
        <div class="stat-value">+<?php echo number_format($total_companies); ?></div>
        <div class="stat-label">شرکت</div>
    </div>
    <div class="col-4 stat-item">
        <div class="stat-value">+<?php echo number_format($total_users); ?></div>
        <div class="stat-label">کاربر</div>
    </div>
</div>
</div>

<!-- Latest Jobs -->
<section class="py-5" id="latestJobs">
<div class="container">
    <div class="text-center mb-5">
        <h2 class="section-title">آخرین فرصت‌های شغلی</h2>
        <p class="section-subtitle">جدیدترین موقعیت‌های شغلی از معتبرترین شرکت‌ها</p>
    </div>
    <?php if(mysqli_num_rows($latest_jobs)>0): ?>
    <div class="row g-3">
        <?php while($job = mysqli_fetch_assoc($latest_jobs)): ?>
        <div class="col-md-6 col-lg-4">
            <a href="<?php echo BASE_URL; ?>jobs/detail.php?id=<?php echo $job['Job_Id']; ?>" class="card py-3 job-card h-100 shadow-none">
                <div class="card-body p-3 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <!-- <img src="<?php echo $job['Logo'] ?: DEFAULT_LOGO; ?>" alt="" class="company-logo" onerror="this.src='<?php echo DEFAULT_LOGO; ?>'"> -->
                        <img src="<?php echo $job['Logo'] ? BASE_URL.'uploads/profiles/'.$job['Logo'] : DEFAULT_LOGO; ?>" class="company-logo" onerror="this.src='<?php echo DEFAULT_LOGO; ?>'">
                        <h6 class="job-title mb-0"><?php echo htmlspecialchars($job['Title']); ?></h6>
                    </div>
                    <p class="small text-muted mb-2"><?php echo htmlspecialchars($job['Company_Name']); ?></p>
                    <div class="d-flex flex-wrap align-items-center gap-1 mt-auto">
                        <?php if($job['Location']): ?>
                            <span class="small text-muted"><i class="bi bi-geo-alt-fill me-1"></i><?php echo htmlspecialchars($job['Location']); ?></span>
                            <?php endif; ?>
                        <span class="small fw-bold text-dark me-auto"><?php echo time_ago($job['Posted_Date']); ?></span>
                        <?php if($job['Job_Type']): ?>
                            <?php echo job_type_badge($job['Job_Type']); ?>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
        </div>
        <?php endwhile; ?>
    </div>
    <div class="text-center mt-4">
        <a href="<?php echo BASE_URL; ?>jobs/listing.php" class="btn btn-outline-primary px-3">مشاهده همه فرصت‌ها <i class="bi bi-arrow-left ms-1"></i></a>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="bi bi-briefcase"></i>
        <h5>هنوز هیچ شغلی ثبت نشده است</h5>
        <p class="text-muted">به زودی فرصت‌های شغلی اضافه خواهد شد.</p>
    </div>
    <?php endif; ?>
</div>
</section>

<!-- Features -->
<section class="py-5 bg-white">
<div class="container">
    <div class="text-center mb-5">
        <h2 class="section-title">چرا WorkBridge؟</h2>
        <p class="section-subtitle">ما پل ارتباطی بین شما و آینده شغلی‌تان هستیم</p>
    </div>
    <div class="row g-4">
    <?php if(mysqli_num_rows($about_cards)>1): ?>
        <?php while($about_cards_result = mysqli_fetch_assoc($about_cards)): 
        $color = $about_cards_result['Icon_Color'];
        $icon = $about_cards_result['Card_Icon'];
        ?>
            
        <div class="col-md-4">
            <div class="feature-card">
                <div class="feature-icon bg-<?php echo $color; ?>-soft"><i class="<?php echo $icon; ?> fs-4 text-<?php echo $color; ?>"></i></div>
                <h5 class="fw-bold"><?php echo $about_cards_result['Card_Title']?></h5>
                <p class="small text-muted mb-0"><?php echo $about_cards_result['Card_Text']; ?></p>
            </div>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
        <!-- <div class="col-md-4">
            <div class="feature-card">
                <div class="feature-icon bg-accent-soft"><i class="bi bi-shield-check fs-4 text-accent"></i></div>
                <h5 class="fw-bold">اعتبارسنجی</h5>
                <p class="small text-muted mb-0">همه شرکت‌ها و فرصت‌های شغلی تأیید شده‌اند.</p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="feature-card">
                <div class="feature-icon bg-success-soft"><i class="bi bi-graph-up-arrow fs-4 text-success"></i></div>
                <h5 class="fw-bold">پیشرفت شغلی</h5>
                <p class="small text-muted mb-0">بهترین فرصت‌ها برای رشد حرفه‌ای شما.</p>
            </div>
        </div> -->

    </div>
</div>
</section>

<!-- CTA -->
<section class="py-5">
<div class="container">
    <div class="cta-section bg-primary p-5 text-center text-white">
        <img src="<?php echo DEFAULT_LOGO; ?>" alt="" class="company-logo rounded p-0 mb-3" height="100" width="130" style="background: rgba(255, 255, 255, 0.44); object-fit: cover;">
        <h2 class="fw-bold mb-2">آماده شروع هستید؟</h2>
        <p class="text-white-50 mb-4">همین حالا ثبت‌نام کنید و آینده شغلی خود را بسازید.</p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="<?php echo BASE_URL; ?>auth/register.php" class="btn btn-accent px-5 py-2 fw-bold">ثبت‌نام رایگان</a>
            <a href="<?php echo BASE_URL; ?>jobs/listing.php" class="btn btn-outline-light px-5 py-2 fw-bold">مشاهده فرصت‌ها</a>
        </div>
    </div>
</div>
</section>
<?php include __DIR__.'/includes/footer.php'; ?>
