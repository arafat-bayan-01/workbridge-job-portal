<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('Employer');

$page_title = 'پروفایل شرکت | WorkBridge';

$uid = $_SESSION['user_id'];
$emp = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT e.*, u.Email FROM Employer e
    JOIN Users u ON e.User_Id = u.User_Id
    WHERE e.User_Id = $uid LIMIT 1
"));
$emp_id = $emp['Employer_Id'];

$industries = mysqli_query($conn, "SELECT * FROM Industries ORDER BY Industry_Name");

if(isset($_POST['update_profile'])){
    $company_name = mysqli_real_escape_string($conn, clean_input($_POST['company_name']));
    $phone = mysqli_real_escape_string($conn, clean_input($_POST['phone']));
    $website = mysqli_real_escape_string($conn, clean_input($_POST['website']));
    $address = mysqli_real_escape_string($conn, clean_input($_POST['address']));
    $description = mysqli_real_escape_string($conn, clean_input($_POST['description']));
    $industry_id = intval($_POST['industry_id']);
    $founded_year = intval($_POST['founded_year']);

    $logo = $emp['Logo'];
    if(isset($_FILES['logo']) && $_FILES['logo']['error'] === 0){
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, $allowed) && $_FILES['logo']['size'] < 2097152){
            $new_name = 'employer_' . $emp_id . '_' . time() . '.' . $ext;
            $upload_path = __DIR__ . '/../uploads/profiles/' . $new_name;
            if(move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)){
                if(!empty($emp['Logo'])){
                    $old_path = __DIR__ . '/../uploads/profiles/' . $emp['Logo'];
                    if(file_exists($old_path)) unlink($old_path);
                }
                $logo = $new_name;
            }
        }
    }

    $verification_docs = $emp['Verification_Documents'];
    if(isset($_FILES['verification_docs']) && $_FILES['verification_docs']['error'] === 0){
        $allowed = ['pdf','jpg','jpeg','png'];
        $ext = strtolower(pathinfo($_FILES['verification_docs']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, $allowed) && $_FILES['verification_docs']['size'] < 5242880){
            $new_name = 'verify_' . $emp_id . '_' . time() . '.' . $ext;
            $upload_path = __DIR__ . '/../uploads/profiles/' . $new_name;
            if(move_uploaded_file($_FILES['verification_docs']['tmp_name'], $upload_path)){
                if(!empty($emp['Verification_Documents'])){
                    $old_path = __DIR__ . '/../uploads/profiles/' . $emp['Verification_Documents'];
                    if(file_exists($old_path)) unlink($old_path);
                }
                $verification_docs = $new_name;
            }
        }
    }

    $founded_year_sql = ($founded_year > 0 && $founded_year >= 1901) ? $founded_year : "NULL";

    mysqli_query($conn, "
        UPDATE Employer SET 
        Company_Name='$company_name',
        Phone='$phone',
        Website='$website',
        Address='$address',
        Description='$description',
        Industry_Id=".($industry_id > 0 ? $industry_id : "NULL").",
        Founded_Year=$founded_year_sql,
        Logo='$logo',
        Verification_Documents='$verification_docs',
        Verification_Status='Pending'
        WHERE Employer_Id=$emp_id
    ");

    $_SESSION['success'] = 'پروفایل شرکت با موفقیت به‌روزرسانی شد.';
    redirect('employer/company_profile.php');
}

$logo = DEFAULT_LOGO;
if(!empty($emp['Logo'])){
    $check_path = __DIR__ . '/../uploads/profiles/' . $emp['Logo'];
    if(file_exists($check_path)){
        $logo = BASE_URL . 'uploads/profiles/' . $emp['Logo'];
    }
}

include __DIR__.'/../includes/header.php';
?>

<div class="container py-4">

    <!-- <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?php echo BASE_URL; ?>employer/dashboard.php" class="text-primary-light small text-decoration-none">داشبورد</a>
        <i class="bi bi-chevron-left small text-muted"></i>
        <span class="small fw-bold">ویرایش پروفایل شرکت</span>
    </div> -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>employer/dashboard.php">داشبورد</a></li>
            <li class="breadcrumb-item active">ویرایش پروفایل شرکت</li>
        </ol>
    </nav>

    <div class="row g-4">
        
        <div class="col-lg-4">
            
            <div class="card border-0 shadow-sm mb-4" id="profile">
                <div class="card-body p-4 text-center">
                    <img src="<?php echo $logo; ?>" width="100" height="100" class="rounded-2 mb-3" style="object-fit:cover;border:2px solid var(--wb-border);" onerror="this.src='<?php echo DEFAULT_LOGO; ?>'">
                    <h5 class="fw-bold"><?php echo htmlspecialchars($emp['Company_Name'] ?? 'بدون نام'); ?></h5>
                    <p class="text-muted small"><?php echo htmlspecialchars($emp['Email']); ?></p>
                    <?php if($emp['Verification_Status'] === 'Approved'): ?>
                        <span class="badge bg-success-soft text-success rounded-pill px-3 py-1">تایید شده</span>
                    <?php elseif($emp['Verification_Status'] === 'Pending'): ?>
                        <span class="badge bg-warning-soft text-warning rounded-pill px-3 py-1">در انتظار تایید</span>
                    <?php else: ?>
                        <span class="badge bg-danger-soft text-danger rounded-pill px-3 py-1">رد شده</span>
                    <?php endif; ?>
                    
                    <?php if($emp['Verification_Documents']): ?>
                        <div class="mt-3">
                            <a href="<?php echo BASE_URL; ?>uploads/profiles/<?php echo $emp['Verification_Documents']; ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                <i class="bi bi-file-text me-1"></i>مدرک تایید
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($emp['Verification_Status'] !== 'Approved'): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-2">وضعیت تایید</h6>
                    <p class="text-muted small mb-0">پروفایل شرکت شما هنوز تایید نشده است. لطفا اطلاعات خود را تکمیل و مدرک تایید را آپلود کنید. پس از تایید، می‌توانید آگهی شغلی منتشر کنید.</p>
                </div>
            </div>
            <?php endif; ?>

        </div>

        <div class="col-lg-8">
            
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-3 px-3 px-md-4 pb-0">
                    <h6 class="fw-bold mb-0">اطلاعات شرکت</h6>
                </div>
                <div class="card-body p-3 p-md-4">
                    
                    <form method="POST" enctype="multipart/form-data">
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold">نام شرکت</label>
                            <input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars($emp['Company_Name']); ?>" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">شماره تماس</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($emp['Phone']); ?>" placeholder="۰۷۰۰۱۲۳۴۵۶">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">وب‌سایت</label>
                                <input type="text" name="website" class="form-control" value="<?php echo htmlspecialchars($emp['Website']); ?>" placeholder="www.example.com">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">صنعت</label>
                                <select name="industry_id" class="form-select" style="width:100%;min-width:100%;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                    <option value="">انتخاب کنید</option>
                                    <?php mysqli_data_seek($industries, 0); while($ind = mysqli_fetch_assoc($industries)): ?>
                                        <option value="<?php echo $ind['Industry_Id']; ?>" <?php echo $emp['Industry_Id'] == $ind['Industry_Id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($ind['Industry_Name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">سال تاسیس</label>
                                <input type="number" name="founded_year" class="form-control" value="<?php echo $emp['Founded_Year']; ?>" placeholder="۱۳۹۰" min="1901" max="2155">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">آدرس</label>
                            <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($emp['Address']); ?>" placeholder="کابل، افغانستان">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">درباره شرکت</label>
                            <textarea name="description" class="form-control" rows="5" placeholder="توضیحاتی درباره شرکت، خدمات و فعالیت‌ها..."><?php echo htmlspecialchars($emp['Description']); ?></textarea>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">لوگوی شرکت</label>
                                <input type="file" name="logo" class="form-control" accept="image/*">
                                <small class="text-muted">JPG, PNG, WebP - حداکثر ۲ مگابایت</small>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">مدرک تایید</label>
                                <input type="file" name="verification_docs" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                <small class="text-muted">PDF, JPG, PNG - حداکثر ۵ مگابایت</small>
                            </div>
                        </div>

                        <button type="submit" name="update_profile" class="btn btn-accent rounded-pill px-5">
                            <i class="bi bi-check-lg ms-1"></i>ذخیره تغییرات
                        </button>

                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>