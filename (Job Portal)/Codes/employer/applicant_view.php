<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Employer');

$app_id = intval($_GET['id'] ?? 0);
if(!$app_id) redirect('employer/applicants.php');

$uid = $_SESSION['user_id'];
$emp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Employer_Id FROM Employer WHERE User_Id=$uid LIMIT 1"));
$emp_id = $emp['Employer_Id'];

$applicant = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT a.*, j.Title AS Job_Title, j.Job_Code, j.Job_Id, j.Vacancy_Count,
           js.*, u.Email AS JS_Email
    FROM Applications a
    JOIN Jobs j ON a.Job_Id = j.Job_Id
    JOIN JobSeeker js ON a.JobSeeker_Id = js.JobSeeker_Id
    JOIN Users u ON js.User_Id = u.User_Id
    WHERE a.Application_Id = $app_id AND j.Employer_Id = $emp_id
    LIMIT 1
"));
if(!$applicant) redirect('employer/applicants.php');

$page_title = htmlspecialchars($applicant['First_Name'].' '.$applicant['Last_Name']).' | WorkBridge';

$js_id = $applicant['JobSeeker_Id'];
$job_id = $applicant['Job_Id'];

$skills = mysqli_query($conn, "
    SELECT s.Skill_Name, jss.Level
    FROM JobSeeker_Skills jss
    JOIN Skills s ON jss.Skill_Id = s.Skill_Id
    WHERE jss.JobSeeker_Id = $js_id
");

$experiences = mysqli_query($conn, "SELECT * FROM WorkExperience WHERE JobSeeker_Id=$js_id ORDER BY Start_Date DESC");
$certificates = mysqli_query($conn, "SELECT * FROM Certificates WHERE JobSeeker_Id=$js_id ORDER BY Issue_Date DESC");

$profile_pic = DEFAULT_PHOTO;
if(!empty($applicant['Profile_Picture'])){
    $check_path = __DIR__ . '/../uploads/profiles/' . $applicant['Profile_Picture'];
    if(file_exists($check_path)){
        $profile_pic = BASE_URL . 'uploads/profiles/' . $applicant['Profile_Picture'];
    }
}

if(isset($_GET['action'])){
    $action = clean_input($_GET['action']);
    $vacancy_count = intval($applicant['Vacancy_Count'] ?? 1);
    $accepted_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE Job_Id=$job_id AND Application_Status='Accepted'"))['c'];
    
    if($action === 'Accepted' && $accepted_count >= $vacancy_count && $applicant['Application_Status'] !== 'Accepted'){
        $_SESSION['error'] = 'ظرفیت پذیرش تکمیل شده است.';
    } elseif(in_array($action, ['Accepted','Rejected'])){
        mysqli_query($conn, "UPDATE Applications SET Application_Status='$action' WHERE Application_Id=$app_id");
        $_SESSION['success'] = $action === 'Accepted' ? 'متقاضی پذیرفته شد.' : 'متقاضی رد شد.';
        redirect("employer/applicant_view.php?id=$app_id");
    }
}

include __DIR__.'/../includes/header.php';
?>

<div class="container py-4">

    <!-- <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?php echo BASE_URL; ?>employer/dashboard.php" class="text-primary-light small text-decoration-none">داشبورد</a>
        <i class="bi bi-chevron-left small text-muted"></i>
        <a href="<?php echo BASE_URL; ?>employer/applicants.php" class="text-primary-light small text-decoration-none">متقاضیان</a>
        <i class="bi bi-chevron-left small text-muted"></i>
        <span class="small fw-bold"><?php echo htmlspecialchars($applicant['First_Name'].' '.$applicant['Last_Name']); ?></span>
    </div> -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>employer/dashboard.php">داشبورد</a></li>
            <li class="breadcrumb-item active"><a href="<?php echo BASE_URL; ?>employer/applicants.php">متقاضیان</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($applicant['First_Name'].' '.$applicant['Last_Name']); ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        
        <div class="col-lg-4">
            
            <div class="card border-0 shadow-sm mb-3" id="profile">
                <div class="card-body p-4 text-center">
                    <img src="<?php echo $profile_pic; ?>" class="rounded-circle mb-3" width="80" height="80" style="object-fit:cover;border:2px solid var(--wb-border);" onerror="this.src='<?php echo DEFAULT_PHOTO; ?>'">
                    <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($applicant['First_Name'].' '.$applicant['Last_Name']); ?></h5>
                    <p class="text-muted small mb-1"><?php echo htmlspecialchars($applicant['Title'] ?? 'بدون عنوان'); ?></p>
                    <p class="text-muted small mb-3"><?php echo htmlspecialchars($applicant['JS_Email']); ?></p>
                    
                    <p class="text-muted small mb-3">
                        برای: <?php echo htmlspecialchars($applicant['Job_Title']); ?>
                        <br>
                        <?php echo status_badge($applicant['Application_Status']); ?>
                        &middot; <?php echo time_ago($applicant['Applied_At']); ?>
                    </p>
                    
                    <?php if($applicant['Application_Status'] === 'Pending'): ?>
                    <div class="d-flex gap-2 justify-content-center mb-3">
                        <a href="applicant_view.php?id=<?php echo $app_id; ?>&action=Accepted" class="btn btn-outline-secondary btn-sm rounded-pill px-4">پذیرش</a>
                        <a href="applicant_view.php?id=<?php echo $app_id; ?>&action=Rejected" class="btn btn-outline-accent btn-sm rounded-pill px-4">رد</a>
                    </div>
                    <?php endif; ?>

                    <?php if($applicant['CV_URL']): ?>
                        <a href="<?php echo (strpos($applicant['CV_URL'], 'http') === 0) ? $applicant['CV_URL'] : BASE_URL.'uploads/cvs/'.$applicant['CV_URL']; ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-4 w-100">
                            <i class="bi bi-file-text me-1"></i>مشاهده رزومه
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <div class="col-lg-8">
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 pt-3 px-4 pb-0">
                    <h6 class="fw-bold mb-0">اطلاعات فردی</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <small class="text-muted d-block">نام</small>
                            <span class="fw-semibold"><?php echo htmlspecialchars($applicant['First_Name']); ?></span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">تخلص</small>
                            <span class="fw-semibold"><?php echo htmlspecialchars($applicant['Last_Name']); ?></span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">ایمیل</small>
                            <span class="fw-semibold"><?php echo htmlspecialchars($applicant['JS_Email']); ?></span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">تلفن</small>
                            <span class="fw-semibold"><?php echo htmlspecialchars($applicant['Phone'] ?? '-'); ?></span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">جنسیت</small>
                            <span class="fw-semibold"><?php echo htmlspecialchars($applicant['Gender'] ?? '-'); ?></span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">تاریخ تولد</small>
                            <span class="fw-semibold"><?php echo $applicant['Date_of_Birth'] ? format_date($applicant['Date_of_Birth']) : '-'; ?></span>
                        </div>
                        <div class="col-12">
                            <small class="text-muted d-block">آدرس</small>
                            <span class="fw-semibold"><?php echo htmlspecialchars($applicant['Address'] ?? '-'); ?></span>
                        </div>
                        <?php if($applicant['Biography']): ?>
                        <div class="col-12">
                            <small class="text-muted d-block">بیوگرافی</small>
                            <p class="text-muted small mb-0"><?php echo nl2br(htmlspecialchars($applicant['Biography'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if(mysqli_num_rows($skills) > 0): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 pt-3 px-4 pb-0">
                    <h6 class="fw-bold mb-0">مهارت‌ها</h6>
                </div>
                <div class="card-body px-4 pb-4 pt-3">
                    <div class="d-flex flex-wrap gap-2">
                        <?php while($sk = mysqli_fetch_assoc($skills)): 
                            $lv = $sk['Level']=='Advanced'?'پیشرفته':($sk['Level']=='Intermediate'?'متوسط':'مبتدی');
                        ?>
                            <span class="badge bg-light text-dark rounded-pill px-3 py-2 fw-normal border">
                                <?php echo htmlspecialchars($sk['Skill_Name']); ?>
                                <span class="me-1 text-muted"><?php echo $lv; ?></span>
                            </span>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if(mysqli_num_rows($experiences) > 0): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 pt-3 px-4 pb-0">
                    <h6 class="fw-bold mb-0">سوابق کاری</h6>
                </div>
                <div class="card-body px-4 pb-4 pt-3">
                    <?php while($exp = mysqli_fetch_assoc($experiences)): ?>
                        <div class="pb-3 mb-3" style="border-bottom:1px solid var(--wb-border);">
                            <div class="fw-semibold small"><?php echo htmlspecialchars($exp['Position']); ?></div>
                            <div class="text-muted small"><?php echo htmlspecialchars($exp['Company_Name']); ?></div>
                            <div class="text-muted mt-1" style="font-size:11px;">
                                <?php echo format_date($exp['Start_Date']); ?> - <?php echo $exp['End_Date'] ? format_date($exp['End_Date']) : 'تاکنون'; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if(mysqli_num_rows($certificates) > 0): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-3 px-4 pb-0">
                    <h6 class="fw-bold mb-0">گواهینامه‌ها</h6>
                </div>
                <div class="card-body px-4 pb-4 pt-3">
                    <?php while($cert = mysqli_fetch_assoc($certificates)): ?>
                        <div class="pb-3 mb-3" style="border-bottom:1px solid var(--wb-border);">
                            <div class="fw-semibold small"><?php echo htmlspecialchars($cert['Certificate_Name']); ?></div>
                            <div class="text-muted small"><?php echo htmlspecialchars($cert['Issuing_Organization']); ?></div>
                            <div class="text-muted mt-1" style="font-size:11px;"><?php echo format_date($cert['Issue_Date']); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>