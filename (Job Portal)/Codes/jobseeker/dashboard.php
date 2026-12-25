<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('JobSeeker');

$page_title = 'داشبورد | WorkBridge';

$uid = $_SESSION['user_id'];
$js = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT js.*, u.Email, u.Created_At FROM JobSeeker js
    JOIN Users u ON js.User_Id = u.User_Id
    WHERE js.User_Id = $uid LIMIT 1
"));
$js_id = $js['JobSeeker_Id'];

$app_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE JobSeeker_Id=$js_id"))['c'];
$accepted = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE JobSeeker_Id=$js_id AND Application_Status='Accepted'"))['c'];
$pending_apps = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE JobSeeker_Id=$js_id AND Application_Status='Pending'"))['c'];
$saved_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Saved_Jobs WHERE JobSeeker_Id=$js_id"))['c'];

$my_skills = mysqli_query($conn, "
    SELECT s.Skill_Name, jss.Level
    FROM JobSeeker_Skills jss
    JOIN Skills s ON jss.Skill_Id = s.Skill_Id
    WHERE jss.JobSeeker_Id = $js_id
");

$experiences = mysqli_query($conn, "SELECT * FROM WorkExperience WHERE JobSeeker_Id=$js_id ORDER BY Start_Date DESC");
$certificates = mysqli_query($conn, "SELECT * FROM Certificates WHERE JobSeeker_Id=$js_id ORDER BY Issue_Date DESC");

$recent_apps = mysqli_query($conn, "
    SELECT a.*, j.Title AS Job_Title, e.Company_Name, e.Logo
    FROM Applications a
    JOIN Jobs j ON a.Job_Id = j.Job_Id
    JOIN Employer e ON j.Employer_Id = e.Employer_Id
    WHERE a.JobSeeker_Id = $js_id
    ORDER BY a.Applied_At DESC LIMIT 3
");

// Add Experience
if(isset($_POST['add_experience'])){
    $company = mysqli_real_escape_string($conn, $_POST['company_name']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);
    $start_date = $_POST['start_date'];
    $end_date = !empty($_POST['end_date']) ? "'".mysqli_real_escape_string($conn, $_POST['end_date'])."'" : "NULL";
    
    if(empty($company) || empty($position) || empty($start_date)){
        $exp_error = 'فیلدهای ضروری را پر کنید.';
    } else {
        mysqli_query($conn, "INSERT INTO WorkExperience (JobSeeker_Id, Company_Name, Position, Start_Date, End_Date) 
                            VALUES ($js_id, '$company', '$position', '$start_date', $end_date)");
        header('Location: dashboard.php?ok=exp');
        exit();
    }
}

// Add Certificate
if(isset($_POST['add_certificate'])){
    $cert_name = mysqli_real_escape_string($conn, $_POST['cert_name']);
    $org = mysqli_real_escape_string($conn, $_POST['organization']);
    $issue_date = $_POST['issue_date'];
    $expiry_date = !empty($_POST['expiry_date']) ? "'".mysqli_real_escape_string($conn, $_POST['expiry_date'])."'" : "NULL";
    
    if(empty($cert_name) || empty($org) || empty($issue_date)){
        $cert_error = 'فیلدهای ضروری را پر کنید.';
    } else {
        mysqli_query($conn, "INSERT INTO Certificates (JobSeeker_Id, Certificate_Name, Issuing_Organization, Issue_Date, Expiry_Date) 
                            VALUES ($js_id, '$cert_name', '$org', '$issue_date', $expiry_date)");
        header('Location: dashboard.php?ok=cert');
        exit();
    }
}

// Add Skill
if(isset($_POST['add_skill'])){
    $skill_name = mysqli_real_escape_string($conn, trim($_POST['skill_name']));
    $level = mysqli_real_escape_string($conn, $_POST['level']);
    
    if(!empty($skill_name)){
        $check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Skill_Id FROM Skills WHERE Skill_Name='$skill_name'"));
        if($check){
            $skill_id = $check['Skill_Id'];
        } else {
            mysqli_query($conn, "INSERT INTO Skills (Skill_Name) VALUES ('$skill_name')");
            $skill_id = mysqli_insert_id($conn);
        }
        $dup = mysqli_fetch_assoc(mysqli_query($conn, "SELECT JobSeeker_Skill_Id FROM JobSeeker_Skills WHERE JobSeeker_Id=$js_id AND Skill_Id=$skill_id"));
        if(!$dup){
            mysqli_query($conn, "INSERT INTO JobSeeker_Skills (JobSeeker_Id, Skill_Id, Level) VALUES ($js_id, $skill_id, '$level')");
            header('Location: dashboard.php?ok=skill');
            exit();
        }
    }
}

$profile_pic = DEFAULT_PHOTO;
if(!empty($js['Profile_Picture'])){
    $check_path = __DIR__ . '/../uploads/profiles/' . $js['Profile_Picture'];
    if(file_exists($check_path)){
        $profile_pic = BASE_URL . 'uploads/profiles/' . $js['Profile_Picture'];
    }
}

include __DIR__.'/../includes/header.php';
?>

<div class="container py-4">

    <?php if(isset($_GET['ok'])): ?>
        <div class="alert alert-success border-0 rounded-3 small py-2 px-3 mb-4">با موفقیت اضافه شد.</div>
    <?php endif; ?>

    <!-- PROFILE -->
    <div class="bg-white rounded-3 shadow-sm p-3 p-md-4 mb-4" id="profile">
        <div class="row align-items-center">
            <div class="col-auto">
                <img src="<?php echo $profile_pic; ?>" class="rounded-circle" width="64" height="64" style="object-fit:cover;border:2px solid var(--wb-border);">
            </div>
            <div class="col">
                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars(user_name()); ?></h5>
                <p class="text-muted small mb-1"><?php echo htmlspecialchars($js['Title'] ?? 'بدون عنوان شغلی'); ?> &middot; <?php echo htmlspecialchars($js['Email']); ?></p>
                <?php if(!empty($js['Biography'])): ?>
                    <p class="text-muted small mb-0 d-none d-md-block"><?php echo htmlspecialchars($js['Biography']); ?></p>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-auto mt-2 mt-md-0">
                <a href="<?php echo BASE_URL; ?>jobseeker/profile.php" class="btn btn-outline-primary btn-sm rounded-pill px-3 w-100 w-md-auto">
                    <i class="bi bi-pencil me-1"></i>ویرایش پروفایل
                </a>
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="row g-2 g-md-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $app_count; ?></div>
                <small class="text-muted">درخواست</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $accepted; ?></div>
                <small class="text-muted">پذیرفته</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $pending_apps; ?></div>
                <small class="text-muted">در انتظار</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $saved_count; ?></div>
                <small class="text-muted">ذخیره</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        
        <div class="col-lg-8">
            
            <!-- RECENT APPLICATIONS -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 pt-3 px-3 px-md-4 pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">درخواست‌های اخیر</h6>
                    <?php if($app_count > 0): ?>
                        <a href="<?php echo BASE_URL; ?>jobseeker/applications.php" class="text-primary fw-bold small text-decoration-none">مشاهده همه<i class="bi bi-chevron-left ms-1"></i></a>
                    <?php endif; ?>
                </div>
                <div class="card-body px-3 px-md-4 pb-3 pt-2">
                    <?php if(mysqli_num_rows($recent_apps) > 0): ?>
                        <?php while($a = mysqli_fetch_assoc($recent_apps)): ?>
                            <a href="<?php echo BASE_URL; ?>jobs/detail.php?id=<?php echo $a['Job_Id']; ?>" class="text-decoration-none text-dark">
                                <div class="d-flex align-items-start gap-2 gap-md-3 p-2 p-md-3 rounded-3 mb-2 recent-applications-js" style="border:1px solid var(--wb-border);">
                                    <img src="<?php echo $a['Logo'] ? BASE_URL.'uploads/profiles/'.$a['Logo'] : DEFAULT_LOGO; ?>" width="40" height="40" class="rounded-2 flex-shrink-0 mt-1" style="object-fit:cover;" onerror="this.src='<?php echo DEFAULT_LOGO; ?>'">
                                    <div class="flex-fill min-width-0">
                                        <div class="fw-semibold small text-truncate"><?php echo htmlspecialchars($a['Job_Title']); ?></div>
                                        <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($a['Company_Name']); ?></div>
                                        <div class="d-flex justify-content-between align-items-center mt-1">
                                            <?php echo status_badge($a['Application_Status']); ?>
                                            <span class="text-muted" style="font-size:11px;"><?php echo time_ago($a['Applied_At']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p class="text-muted small mb-3">هنوز درخواستی ثبت نکرده‌اید</p>
                            <a href="<?php echo BASE_URL; ?>jobs/listing.php" class="btn btn-primary btn-sm rounded-pill px-3">جستجوی فرصت‌های شغلی</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SKILLS -->
            <div class="card border-0 shadow-sm" id="profile">
                <div class="card-header bg-white border-0 pt-3 px-3 px-md-4 pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">مهارت‌ها</h6>
                    <button class="btn btn-outline-primary btn-sm rounded-pill py-2 small" data-bs-toggle="modal" data-bs-target="#skillModal">
                        <i class="bi bi-plus-circle-fill me-1"></i>افزودن
                    </button>
                </div>
                <div class="card-body px-3 px-md-4 pb-4 pt-3">
                    <div class="d-flex flex-wrap gap-2">
                        <?php 
                        mysqli_data_seek($my_skills, 0);
                        $cnt = 0;
                        while($ms = mysqli_fetch_assoc($my_skills)): $cnt++;
                            $lv = $ms['Level']=='Advanced'?'پیشرفته':($ms['Level']=='Intermediate'?'متوسط':'مبتدی');
                        ?>
                            <span class="badge bg-light text-dark rounded-pill px-3 py-2 fw-normal border">
                                <?php echo htmlspecialchars($ms['Skill_Name']); ?>
                                <span class="me-1 text-muted"><?php echo $lv; ?></span>
                            </span>
                        <?php endwhile; ?>
                        <?php if($cnt==0): ?>
                            <p class="text-muted small mb-0">مهارتی اضافه نشده است.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <div class="col-lg-4">
            
            <!-- EXPERIENCE -->
            <div class="card border-0 shadow-sm mb-4" id="profile">
                <div class="card-header bg-white border-0 pt-3 px-3 px-md-4 pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">سوابق کاری</h6>
                    <button class="btn btn-outline-primary btn-sm rounded-pill py-1 px-3" data-bs-toggle="modal" data-bs-target="#expModal">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
                <div class="card-body px-3 px-md-4 pb-4 pt-3">
                    <?php if(mysqli_num_rows($experiences) > 0): ?>
                        <?php while($exp = mysqli_fetch_assoc($experiences)): ?>
                            <div class="pb-3 mb-3" style="border-bottom:1px solid var(--wb-border);">
                                <div class="fw-semibold small"><?php echo htmlspecialchars($exp['Position']); ?></div>
                                <div class="text-muted small"><?php echo htmlspecialchars($exp['Company_Name']); ?></div>
                                <div class="text-muted mt-1" style="font-size:11px;">
                                    <?php echo format_date($exp['Start_Date']); ?> - <?php echo $exp['End_Date'] ? format_date($exp['End_Date']) : 'تاکنون'; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted small mb-0">ثبت نشده است.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CERTIFICATES -->
            <div class="card border-0 shadow-sm" id="profile">
                <div class="card-header bg-white border-0 pt-3 px-3 px-md-4 pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">گواهینامه‌ها</h6>
                    <button class="btn btn-outline-primary btn-sm rounded-pill py-1 px-3" data-bs-toggle="modal" data-bs-target="#certModal">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
                <div class="card-body px-3 px-md-4 pb-4 pt-3">
                    <?php if(mysqli_num_rows($certificates) > 0): ?>
                        <?php while($cert = mysqli_fetch_assoc($certificates)): ?>
                            <div class="pb-3 mb-3" style="border-bottom:1px solid var(--wb-border);">
                                <div class="fw-semibold small"><?php echo htmlspecialchars($cert['Certificate_Name']); ?></div>
                                <div class="text-muted small"><?php echo htmlspecialchars($cert['Issuing_Organization']); ?></div>
                                <div class="text-muted mt-1" style="font-size:11px;"><?php echo format_date($cert['Issue_Date']); ?></div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted small mb-0">ثبت نشده است.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Experience Modal -->
<div class="modal fade" id="expModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">افزودن سابقه کاری</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if(isset($exp_error)): ?><div class="alert alert-danger small py-2 rounded-3"><?php echo $exp_error; ?></div><?php endif; ?>
                <div class="mb-3"><label class="form-label small fw-bold">شرکت</label><input type="text" name="company_name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-bold">موقعیت</label><input type="text" name="position" class="form-control" required></div>
                <div class="row">
                    <div class="col-6"><label class="form-label small fw-bold">تاریخ شروع</label><input type="date" name="start_date" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-bold">تاریخ پایان</label><input type="date" name="end_date" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">بستن</button>
                <button type="submit" name="add_experience" class="btn btn-primary rounded-pill px-4">ثبت</button>
            </div>
        </form>
    </div>
</div>

<!-- Certificate Modal -->
<div class="modal fade" id="certModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">افزودن گواهینامه</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if(isset($cert_error)): ?><div class="alert alert-danger small py-2 rounded-3"><?php echo $cert_error; ?></div><?php endif; ?>
                <div class="mb-3"><label class="form-label small fw-bold">نام گواهینامه</label><input type="text" name="cert_name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-bold">سازمان صادر کننده</label><input type="text" name="organization" class="form-control" required></div>
                <div class="row">
                    <div class="col-6"><label class="form-label small fw-bold">تاریخ صدور</label><input type="date" name="issue_date" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-bold">تاریخ انقضا</label><input type="date" name="expiry_date" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">بستن</button>
                <button type="submit" name="add_certificate" class="btn btn-primary rounded-pill px-4">ثبت</button>
            </div>
        </form>
    </div>
</div>

<!-- Skill Modal -->
<div class="modal fade" id="skillModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">افزودن مهارت</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-bold">نام مهارت</label><input type="text" name="skill_name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-bold">سطح مهارت</label>
                    <select name="level" class="form-select">
                        <option value="Beginner">مبتدی</option>
                        <option value="Intermediate" selected>متوسط</option>
                        <option value="Advanced">پیشرفته</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">بستن</button>
                <button type="submit" name="add_skill" class="btn btn-primary rounded-pill px-4">ثبت</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>