<?php
require_once 'admin_auth.php';
checkAdminAuth();

$exam_id      = intval($_POST['exam_id'] ?? 0);
$file_type    = $_POST['file_type']    ?? 'attachment';
$title        = trim($_POST['title']   ?? '');
$download_when= $_POST['download_when']?? 'after_exam';

if (!$exam_id) { echo json_encode(['error'=>'شناسه آزمون نامعتبر']); exit; }
if (empty($_FILES['file'])) { echo json_encode(['error'=>'فایلی ارسال نشده']); exit; }

$file     = $_FILES['file'];
$allowed  = ['pdf','zip','doc','docx','xlsx','jpg','jpeg','png'];
$ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed)) {
    echo json_encode(['error'=>'نوع فایل مجاز نیست. فرمت‌های مجاز: '.implode(', ',$allowed)]);
    exit;
}
if ($file['size'] > 50 * 1024 * 1024) { // 50MB
    echo json_encode(['error'=>'حجم فایل بیش از ۵۰ مگابایت است']);
    exit;
}

$upload_dir = '../uploads/exams/' . $exam_id . '/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

$filename  = $file_type . '_' . time() . '.' . $ext;
$dest      = $upload_dir . $filename;
$file_path = 'uploads/exams/' . $exam_id . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    echo json_encode(['error'=>'خطا در آپلود فایل']);
    exit;
}

$valid_types  = ['questions_pdf','answers_pdf','attachment'];
$valid_when   = ['always','after_exam','after_results','participants_only','disabled'];
if (!in_array($file_type, $valid_types))    $file_type     = 'attachment';
if (!in_array($download_when, $valid_when)) $download_when = 'after_exam';

$stmt = $conn->prepare("INSERT INTO exam_files (exam_id, title, file_path, file_type, download_when) VALUES(?,?,?,?,?)");
$stmt->bind_param("issss", $exam_id, $title, $file_path, $file_type, $download_when);
if ($stmt->execute()) {
    // اگر PDF سوالات بود، مسیر را در جدول exams هم ذخیره کن
    if ($file_type === 'questions_pdf') {
        $upd=$conn->prepare("UPDATE exams SET pdf_questions=? WHERE id=?");
        $upd->bind_param("si",$file_path,$exam_id); $upd->execute(); $upd->close();
    } elseif ($file_type === 'answers_pdf') {
        $upd=$conn->prepare("UPDATE exams SET pdf_answers=? WHERE id=?");
        $upd->bind_param("si",$file_path,$exam_id); $upd->execute(); $upd->close();
    }
    echo json_encode(['success'=>true,'file_path'=>$file_path,'message'=>'فایل آپلود شد','id'=>$conn->insert_id]);
} else {
    unlink($dest);
    echo json_encode(['error'=>'خطا در ذخیره اطلاعات فایل: '.$stmt->error]);
}
$stmt->close();
