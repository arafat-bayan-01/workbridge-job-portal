<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Employer');

$page_title = 'ایجاد آگهی شغلی | WorkBridge';

$uid = $_SESSION['user_id'];
$emp = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT e.* FROM Employer e
    WHERE e.User_Id = $uid LIMIT 1
"));
$emp_id = $emp['Employer_Id'];

$industries = mysqli_query($conn, "SELECT * FROM Industries ORDER BY Industry_Name");

$error = '';

if(isset($_POST['post_job'])){
    $title = mysqli_real_escape_string($conn, clean_input($_POST['title']));
    $industry_id = intval($_POST['industry_id']);
    $job_type = mysqli_real_escape_string($conn, clean_input($_POST['job_type']));
    $location = mysqli_real_escape_string($conn, clean_input($_POST['location']));
    $min_salary = intval($_POST['min_salary']);
    $max_salary = intval($_POST['max_salary']);
    $salary_type = mysqli_real_escape_string($conn, clean_input($_POST['salary_type']));
    $education_level = mysqli_real_escape_string($conn, clean_input($_POST['education_level']));
    $experience_years = intval($_POST['experience_years']);
    $vacancy_count = intval($_POST['vacancy_count']);
    $deadline = $_POST['application_deadline'];
    $description = mysqli_real_escape_string($conn, clean_input($_POST['description']));
    $skills_text = mysqli_real_escape_string($conn, clean_input($_POST['skills_text']));
    $job_code = 'WB-' . strtoupper(substr(md5(uniqid()), 0, 8));

    if(empty($title) || empty($job_type) || empty($location) || empty($description)){
        $error = 'لطفا فیلدهای ضروری را پر کنید.';
    } elseif($emp['Verification_Status'] !== 'Approved'){
        $error = 'پروفایل شرکت شما هنوز تایید نشده است.';
    } else {
        $deadline_sql = !empty($deadline) ? "'$deadline'" : "NULL";
        $industry_sql = $industry_id > 0 ? $industry_id : "NULL";
        $education_sql = !empty($education_level) ? "'$education_level'" : "NULL";

        mysqli_query($conn, "
            INSERT INTO Jobs (Employer_Id, Industry_Id, Job_Code, Title, Description, Location, Job_Type, 
                            Min_Salary, Max_Salary, Salary_Type, Education_Level, Experience_Years, 
                            Vacancy_Count, Application_Deadline)
            VALUES ($emp_id, $industry_sql, '$job_code', '$title', '$description', '$location', '$job_type',
                    $min_salary, $max_salary, '$salary_type', $education_sql, $experience_years,
                    $vacancy_count, $deadline_sql)
        ");
        
        $job_id = mysqli_insert_id($conn);

        if(!empty($skills_text) && $job_id){
            $skill_names = explode(',', $skills_text);
            foreach($skill_names as $name){
                $name = trim($name);
                if(!empty($name)){
                    $name = mysqli_real_escape_string($conn, $name);
                    $check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Skill_Id FROM Skills WHERE Skill_Name='$name'"));
                    if($check){
                        $skill_id = $check['Skill_Id'];
                    } else {
                        mysqli_query($conn, "INSERT INTO Skills (Skill_Name) VALUES ('$name')");
                        $skill_id = mysqli_insert_id($conn);
                    }
                    mysqli_query($conn, "INSERT IGNORE INTO JobSkills (Job_Id, Skill_Id) VALUES ($job_id, $skill_id)");
                }
            }
        }

        $_SESSION['success'] = 'آگهی شغلی با موفقیت ثبت شد و پس از تایید منتشر خواهد شد.';
        redirect('employer/manage_jobs.php');
    }
}

include __DIR__.'/../includes/header.php';
?>

<div class="container py-4">

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>employer/dashboard.php">داشبورد</a></li>
            <li class="breadcrumb-item active">ایجاد آگهی جدید</li>
        </ol>
    </nav>


    <div class="row justify-content-center">
        <div class="col-lg-8">
            
            <?php if($emp['Verification_Status'] !== 'Approved'): ?>
            <div class="bg-white rounded-3 shadow-sm p-4 mb-4 text-center">
                <div class="text-warning mb-3"><i class="bi bi-shield-exclamation" style="font-size:3rem;"></i></div>
                <h6 class="fw-bold">پروفایل شرکت تایید نشده است</h6>
                <p class="text-muted small mb-3">برای انتشار آگهی شغلی باید پروفایل شرکت شما توسط مدیر سایت تایید شود.</p>
                <a href="<?php echo BASE_URL; ?>employer/company_profile.php" class="btn btn-primary rounded-pill px-4">تکمیل پروفایل شرکت</a>
            </div>
            <?php else: ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    
                    <div class="text-center mb-4">
                        <div class="rounded-circle bg-primary-soft text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width:64px;height:64px;font-size:1.8rem;">
                            <i class="bi bi-briefcase"></i>
                        </div>
                        <h5 class="fw-bold">ایجاد فرصت شغلی جدید</h5>
                        <p class="text-muted small">اطلاعات موقعیت شغلی مورد نظر را وارد کنید</p>
                    </div>

                    <?php if($error): ?>
                        <div class="alert alert-danger small py-2 rounded-3"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        
                        <div class="mb-4">
                            <label class="form-label small fw-bold">عنوان شغلی</label>
                            <input type="text" name="title" class="form-control form-control-lg" placeholder="مثال: توسعه‌دهنده ارشد PHP" required>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">نوع همکاری</label>
                                <select name="job_type" class="form-select" required>
                                    <option value="">انتخاب کنید</option>
                                    <option value="تمام‌وقت">تمام‌وقت</option>
                                    <option value="پاره‌وقت">پاره‌وقت</option>
                                    <option value="قراردادی">قراردادی</option>
                                    <option value="دورکاری">دورکاری</option>
                                    <option value="کارآموزی">کارآموزی</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">موقعیت</label>
                                <input type="text" name="location" class="form-control" placeholder="کابل، هرات، مزار شریف..." required>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">صنعت</label>
                                <select name="industry_id" class="form-select">
                                    <option value="">انتخاب کنید</option>
                                    <?php mysqli_data_seek($industries, 0); while($ind = mysqli_fetch_assoc($industries)): ?>
                                        <option value="<?php echo $ind['Industry_Id']; ?>"><?php echo htmlspecialchars($ind['Industry_Name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">تحصیلات</label>
                                <select name="education_level" class="form-select">
                                    <option value="">مهم نیست</option>
                                    <option value="دیپلم">دیپلم</option>
                                    <option value="لیسانس">لیسانس</option>
                                    <option value="فوق لیسانس">فوق لیسانس</option>
                                    <option value="دکتری">دکتری</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">سابقه (سال)</label>
                                <input type="number" name="experience_years" class="form-control" placeholder="۰" min="0">
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">حداقل حقوق</label>
                                <input type="number" name="min_salary" class="form-control" placeholder="۰">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">حداکثر حقوق</label>
                                <input type="number" name="max_salary" class="form-control" placeholder="۰">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">نوع پرداخت</label>
                                <select name="salary_type" class="form-select">
                                    <option value="ماهانه">ماهانه</option>
                                    <option value="ساعتی">ساعتی</option>
                                    <option value="پروژه‌ای">پروژه‌ای</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">تعداد نیرو</label>
                                <input type="number" name="vacancy_count" class="form-control" value="1" min="1">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold">مهلت ارسال درخواست</label>
                            <input type="date" name="application_deadline" class="form-control">
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold">مهارت‌های مورد نیاز</label>
                            <input type="text" name="skills_text" class="form-control" placeholder="مهارت‌ها را با کاما جدا کنید. مثال: PHP, Laravel, MySQL">
                            <small class="text-muted">مهارت‌های جدید به صورت خودکار اضافه می‌شوند.</small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold">توضیحات شغل</label>
                            <textarea name="description" class="form-control" rows="6" placeholder="شرح کامل موقعیت شغلی، وظایف، شرایط احراز و مزایا..." required></textarea>
                        </div>

                        <div class="text-center">
                            <button type="submit" name="post_job" class="btn btn-accent rounded-pill px-5 py-2 fw-bold">
                                <i class="bi bi-check-lg ms-1"></i>انتشار آگهی
                            </button>
                        </div>

                    </form>

                </div>
            </div>

            <?php endif; ?>

        </div>
    </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>