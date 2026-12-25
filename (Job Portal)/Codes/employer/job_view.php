<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Employer');

$jid = intval($_GET['id'] ?? 0);
if(!$jid) redirect('employer/manage_jobs.php');

$uid = $_SESSION['user_id'];
$emp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Employer_Id FROM Employer WHERE User_Id=$uid LIMIT 1"));
$emp_id = $emp['Employer_Id'];

$job = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT j.*, i.Industry_Name
    FROM Jobs j
    LEFT JOIN Industries i ON j.Industry_Id = i.Industry_Id
    WHERE j.Job_Id = $jid AND j.Employer_Id = $emp_id
    LIMIT 1
"));
if(!$job) redirect('employer/manage_jobs.php');

$page_title = htmlspecialchars($job['Title']).' | WorkBridge';

$industries = mysqli_query($conn, "SELECT * FROM Industries ORDER BY Industry_Name");

$app_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE Job_Id=$jid"))['c'];
$accepted_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE Job_Id=$jid AND Application_Status='Accepted'"))['c'];
$pending_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM Applications WHERE Job_Id=$jid AND Application_Status='Pending'"))['c'];
$vacancy_count = intval($job['Vacancy_Count'] ?? 1);

if(isset($_POST['update_job'])){
    $title = mysqli_real_escape_string($conn, clean_input($_POST['title']));
    $industry_id = intval($_POST['industry_id']);
    $job_type = mysqli_real_escape_string($conn, clean_input($_POST['job_type']));
    $location = mysqli_real_escape_string($conn, clean_input($_POST['location']));
    $min_salary = intval($_POST['min_salary']);
    $max_salary = intval($_POST['max_salary']);
    $salary_type = mysqli_real_escape_string($conn, clean_input($_POST['salary_type']));
    $education_level = mysqli_real_escape_string($conn, clean_input($_POST['education_level']));
    $experience_years = intval($_POST['experience_years']);
    $vacancy = intval($_POST['vacancy_count']);
    $deadline = $_POST['application_deadline'];
    $description = mysqli_real_escape_string($conn, clean_input($_POST['description']));

    $deadline_sql = !empty($deadline) ? "'$deadline'" : "NULL";
    $industry_sql = $industry_id > 0 ? $industry_id : "NULL";
    $education_sql = !empty($education_level) ? "'$education_level'" : "NULL";

    mysqli_query($conn, "
        UPDATE Jobs SET 
        Title='$title',
        Industry_Id=$industry_sql,
        Job_Type='$job_type',
        Location='$location',
        Min_Salary=$min_salary,
        Max_Salary=$max_salary,
        Salary_Type='$salary_type',
        Education_Level=$education_sql,
        Experience_Years=$experience_years,
        Vacancy_Count=$vacancy,
        Application_Deadline=$deadline_sql,
        Description='$description'
        WHERE Job_Id=$jid AND Employer_Id=$emp_id
    ");

    $_SESSION['success'] = 'آگهی با موفقیت به‌روزرسانی شد.';
    redirect("employer/job_view.php?id=$jid");
}

include __DIR__.'/../includes/header.php';
?>

<div class="container py-4">

    <!-- <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?php echo BASE_URL; ?>employer/dashboard.php" class="text-primary-light small text-decoration-none">داشبورد</a>
        <i class="bi bi-chevron-left small text-muted"></i>
        <a href="<?php echo BASE_URL; ?>employer/manage_jobs.php" class="text-primary-light small text-decoration-none">آگهی‌های من</a>
        <i class="bi bi-chevron-left small text-muted"></i>
        <span class="small fw-bold"><?php echo htmlspecialchars($job['Title']); ?></span>
    </div> -->

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>employer/dashboard.php">داشبورد</a></li>
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>employer/manage_jobs.php">مدیریت آگهی‌ها</a></li>
            <li class="breadcrumb-item"><?php echo htmlspecialchars($job['Title']); ?></li>
        </ol>
    </nav>


    <!-- STATS -->
    <div class="row g-2 g-md-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $app_count; ?></div>
                <small class="text-muted">کل درخواست‌ها</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $pending_count; ?></div>
                <small class="text-muted">در انتظار</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $accepted_count; ?></div>
                <small class="text-muted">پذیرفته شده</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold fs-5"><?php echo $vacancy_count; ?></div>
                <small class="text-muted">ظرفیت کل</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        
        <div class="col-lg-4">
            
            <div class="card border-0 shadow-sm mb-3" id="profile">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">وضعیت آگهی</h6>
                    <div class="d-flex justify-content-between mb-2 pb-2" style="border-bottom:1px solid var(--wb-border);">
                        <span class="text-muted small">کد آگهی</span>
                        <span class="fw-semibold small"><?php echo htmlspecialchars($job['Job_Code'] ?? '-'); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 pb-2" style="border-bottom:1px solid var(--wb-border);">
                        <span class="text-muted small">وضعیت</span>
                        <?php echo status_badge($job['Approval_Status']); ?>
                    </div>
                    <div class="d-flex justify-content-between mb-2 pb-2" style="border-bottom:1px solid var(--wb-border);">
                        <span class="text-muted small">تاریخ ثبت</span>
                        <span class="fw-semibold small"><?php echo format_date($job['Posted_Date']); ?></span>
                    </div>
                    <?php if($job['Application_Deadline']): ?>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted small">مهلت</span>
                        <span class="fw-semibold small"><?php echo format_date($job['Application_Deadline']); ?></span>
                    </div>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>employer/applicants.php?job_id=<?php echo $jid; ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 w-100">
                        <i class="bi bi-people-fill me-1"></i>مشاهده متقاضیان
                    </a>
                </div>
            </div>

        </div>

        <div class="col-lg-8">
            
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-3 px-4 pb-0">
                    <h6 class="fw-bold mb-0">ویرایش آگهی</h6>
                </div>
                <div class="card-body p-4">
                    
                    <form method="POST">
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold">عنوان شغلی</label>
                            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($job['Title']); ?>" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">نوع همکاری</label>
                                <select name="job_type" class="form-select" required>
                                    <option value="تمام‌وقت" <?php echo $job['Job_Type']=='تمام‌وقت'?'selected':''; ?>>تمام‌وقت</option>
                                    <option value="پاره‌وقت" <?php echo $job['Job_Type']=='پاره‌وقت'?'selected':''; ?>>پاره‌وقت</option>
                                    <option value="قراردادی" <?php echo $job['Job_Type']=='قراردادی'?'selected':''; ?>>قراردادی</option>
                                    <option value="دورکاری" <?php echo $job['Job_Type']=='دورکاری'?'selected':''; ?>>دورکاری</option>
                                    <option value="کارآموزی" <?php echo $job['Job_Type']=='کارآموزی'?'selected':''; ?>>کارآموزی</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">موقعیت</label>
                                <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($job['Location']); ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">صنعت</label>
                                <select name="industry_id" class="form-select">
                                    <option value="">انتخاب کنید</option>
                                    <?php mysqli_data_seek($industries, 0); while($ind = mysqli_fetch_assoc($industries)): ?>
                                        <option value="<?php echo $ind['Industry_Id']; ?>" <?php echo $job['Industry_Id']==$ind['Industry_Id']?'selected':''; ?>><?php echo htmlspecialchars($ind['Industry_Name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">تحصیلات</label>
                                <select name="education_level" class="form-select">
                                    <option value="">مهم نیست</option>
                                    <option value="دیپلم" <?php echo $job['Education_Level']=='دیپلم'?'selected':''; ?>>دیپلم</option>
                                    <option value="لیسانس" <?php echo $job['Education_Level']=='لیسانس'?'selected':''; ?>>لیسانس</option>
                                    <option value="فوق لیسانس" <?php echo $job['Education_Level']=='فوق لیسانس'?'selected':''; ?>>فوق لیسانس</option>
                                    <option value="دکتری" <?php echo $job['Education_Level']=='دکتری'?'selected':''; ?>>دکتری</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">سابقه (سال)</label>
                                <input type="number" name="experience_years" class="form-control" value="<?php echo $job['Experience_Years']; ?>" min="0">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">حداقل حقوق</label>
                                <input type="number" name="min_salary" class="form-control" value="<?php echo $job['Min_Salary']; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">حداکثر حقوق</label>
                                <input type="number" name="max_salary" class="form-control" value="<?php echo $job['Max_Salary']; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">نوع پرداخت</label>
                                <select name="salary_type" class="form-select">
                                    <option value="ماهانه" <?php echo $job['Salary_Type']=='ماهانه'?'selected':''; ?>>ماهانه</option>
                                    <option value="ساعتی" <?php echo $job['Salary_Type']=='ساعتی'?'selected':''; ?>>ساعتی</option>
                                    <option value="پروژه‌ای" <?php echo $job['Salary_Type']=='پروژه‌ای'?'selected':''; ?>>پروژه‌ای</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">تعداد نیرو</label>
                                <input type="number" name="vacancy_count" class="form-control" value="<?php echo $vacancy_count; ?>" min="1">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">مهلت ارسال درخواست</label>
                            <input type="date" name="application_deadline" class="form-control" value="<?php echo $job['Application_Deadline']; ?>">
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold">توضیحات شغل</label>
                            <textarea name="description" class="form-control" rows="6" required><?php echo htmlspecialchars($job['Description']); ?></textarea>
                        </div>

                        <div class="text-center">
                            <button type="submit" name="update_job" class="btn btn-accent rounded-pill px-5 fw-bold">
                                <i class="bi bi-check-lg ms-1"></i>ذخیره تغییرات
                            </button>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>