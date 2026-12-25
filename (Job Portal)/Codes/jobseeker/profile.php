<?php
require_once __DIR__.'/../config/db_conn.php';
require_once __DIR__.'/../includes/functions.php';
require_role('JobSeeker');

$page_title = 'پروفایل | WorkBridge';

$uid = $_SESSION['user_id'];
$js = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT js.*, u.Email FROM JobSeeker js
    JOIN Users u ON js.User_Id = u.User_Id
    WHERE js.User_Id = $uid LIMIT 1
"));
$js_id = $js['JobSeeker_Id'];

$error = '';

if(isset($_POST['update_profile'])){
    $first_name = mysqli_real_escape_string($conn, clean_input($_POST['first_name']));
    $last_name = mysqli_real_escape_string($conn, clean_input($_POST['last_name']));
    $title = mysqli_real_escape_string($conn, clean_input($_POST['title']));
    $phone = mysqli_real_escape_string($conn, clean_input($_POST['phone']));
    $gender = mysqli_real_escape_string($conn, clean_input($_POST['gender']));
    $dob = $_POST['date_of_birth'];
    $address = mysqli_real_escape_string($conn, clean_input($_POST['address']));
    $biography = mysqli_real_escape_string($conn, clean_input($_POST['biography']));

    // Profile Picture Upload
    $profile_picture = $js['Profile_Picture'];
    if(isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0){
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, $allowed) && $_FILES['profile_picture']['size'] < 2097152){
            $new_name = 'profile_' . $js_id . '_' . time() . '.' . $ext;
            $upload_path = __DIR__ . '/../uploads/profiles/' . $new_name;
            if(move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)){
                if(!empty($js['Profile_Picture'])){
                    $old_path = __DIR__ . '/../uploads/profiles/' . $js['Profile_Picture'];
                    if(file_exists($old_path)) unlink($old_path);
                }
                $profile_picture = $new_name;
            }
        }
    }

    // CV Upload
    $cv_url = $js['CV_URL'];
    if(isset($_FILES['cv']) && $_FILES['cv']['error'] === 0){
        $allowed = ['pdf','doc','docx'];
        $ext = strtolower(pathinfo($_FILES['cv']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, $allowed) && $_FILES['cv']['size'] < 5242880){
            $new_name = 'cv_' . $js_id . '_' . time() . '.' . $ext;
            $upload_path = __DIR__ . '/../uploads/cvs/' . $new_name;
            if(move_uploaded_file($_FILES['cv']['tmp_name'], $upload_path)){
                if(!empty($js['CV_URL'])){
                    $old_path = __DIR__ . '/../uploads/cvs/' . basename($js['CV_URL']);
                    if(file_exists($old_path)) unlink($old_path);
                }
                $cv_url = $new_name;
            }
        }
    }

    mysqli_query($conn, "
        UPDATE JobSeeker SET 
        First_Name='$first_name',
        Last_Name='$last_name',
        Title='$title',
        Phone='$phone',
        Gender='$gender',
        Date_of_Birth=".($dob ? "'$dob'" : "NULL").",
        Address='$address',
        Biography='$biography',
        Profile_Picture='$profile_picture',
        CV_URL='$cv_url'
        WHERE JobSeeker_Id=$js_id
    ");

    $_SESSION['user_name'] = $first_name . ' ' . $last_name;
    $_SESSION['success'] = 'پروفایل با موفقیت به‌روزرسانی شد.';
    redirect('jobseeker/profile.php');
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

    <!-- <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?php echo BASE_URL; ?>jobseeker/dashboard.php" class="text-primary-light small text-decoration-none">داشبورد</a>
        <i class="bi bi-chevron-left small text-muted"></i>
        <span class="small fw-bold">ویرایش پروفایل</span>
    </div> -->

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>jobseeker/dashboard.php">داشبورد</a></li>
            <li class="breadcrumb-item active">ویرایش پروفایل</li>
        </ol>
    </nav>

    <div class="row g-4">
        
        <div class="col-lg-4">
            
            <div class="card border-0 shadow-sm mb-4" id="profile">
                <div class="card-body p-4 text-center">
                    <img src="<?php echo $profile_pic; ?>" class="rounded-circle mb-3" width="100" height="100" style="object-fit:cover;outline:3px solid var(--wb-border);">
                    <h5 class="fw-bold"><?php echo htmlspecialchars($js['First_Name'].' '.$js['Last_Name']); ?></h5>
                    <p class="text-muted small"><?php echo htmlspecialchars($js['Email']); ?></p>
                    <?php if($js['CV_URL']): ?>
                        <a href="<?php echo BASE_URL; ?>uploads/cvs/<?php echo $js['CV_URL']; ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3 mt-2">
                            <i class="bi bi-file-text me-1"></i>مشاهده رزومه
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <div class="col-lg-8">
            
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-3 px-4 pb-0">
                    <h6 class="fw-bold mb-0">اطلاعات پروفایل</h6>
                </div>
                <div class="card-body p-4">
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger small py-2 rounded-3"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">نام</label>
                                <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($js['First_Name']); ?>" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">تخلص</label>
                                <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($js['Last_Name']); ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">عنوان شغلی</label>
                            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($js['Title']); ?>" placeholder="مثال: توسعه‌دهنده وب">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">شماره تماس</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($js['Phone']); ?>" placeholder="۰۷۰۰۱۲۳۴۵۶">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">جنسیت</label>
                                <select name="gender" class="form-select">
                                    <option value="">انتخاب کنید</option>
                                    <option value="مرد" <?php echo $js['Gender']=='مرد'?'selected':''; ?>>مرد</option>
                                    <option value="زن" <?php echo $js['Gender']=='زن'?'selected':''; ?>>زن</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">تاریخ تولد</label>
                            <input type="date" name="date_of_birth" class="form-control" value="<?php echo $js['Date_of_Birth']; ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">آدرس</label>
                            <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($js['Address']); ?>" placeholder="کابل، افغانستان">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">بیوگرافی</label>
                            <textarea name="biography" class="form-control" rows="4" placeholder="چند خط درباره خودتان بنویسید..."><?php echo htmlspecialchars($js['Biography']); ?></textarea>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">عکس پروفایل</label>
                                <input type="file" name="profile_picture" class="form-control" accept="image/*">
                                <small class="text-muted">JPG, PNG, WebP - حداکثر ۲ مگابایت</small>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">رزومه (CV)</label>
                                <input type="file" name="cv" class="form-control" accept=".pdf,.doc,.docx">
                                <small class="text-muted">PDF, DOC, DOCX - حداکثر ۵ مگابایت</small>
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