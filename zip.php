<?php
// تنظیمات خطا برای نمایش بهتر خطاها
error_reporting(E_ALL);
ini_set('display_errors', 1);

// تابع برای استخراج فایل ZIP
function extractZip($file, $destination) {
    $zip = new ZipArchive;
    $res = $zip->open($file);
    
    if ($res === TRUE) {
        $zip->extractTo($destination);
        $zip->close();
        return true;
    } else {
        return false;
    }
}

// پردازش فرم آپلود
$uploadStatus = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['zip_file'])) {
    $file = $_FILES['zip_file'];
    
    // بررسی خطاهای آپلود
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadStatus = '<div class="alert alert-danger">خطا در آپلود فایل. کد خطا: ' . $file['error'] . '</div>';
    } else {
        // بررسی نوع فایل
        $fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($fileType !== 'zip') {
            $uploadStatus = '<div class="alert alert-danger">لطفاً فقط فایل های ZIP آپلود کنید.</div>';
        } else {
            // مسیر موقت و نهایی
            $uploadDir = __DIR__ . '/';
            $tempFile = $file['tmp_name'];
            $targetFile = $uploadDir . basename($file['name']);
            
            // انتقال فایل به مسیر مورد نظر
            if (move_uploaded_file($tempFile, $targetFile)) {
                // استخراج فایل ZIP
                if (extractZip($targetFile, $uploadDir)) {
                    $uploadStatus = '<div class="alert alert-success">فایل با موفقیت آپلود و استخراج شد.</div>';
                    // حذف فایل ZIP پس از استخراج (اختیاری)
                    unlink($targetFile);
                } else {
                    $uploadStatus = '<div class="alert alert-danger">خطا در استخراج فایل ZIP.</div>';
                }
            } else {
                $uploadStatus = '<div class="alert alert-danger">خطا در انتقال فایل آپلود شده.</div>';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>آپلود و استخراج فایل ZIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            padding: 20px;
            background-color: #f8f9fa;
        }
        .upload-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #0d6efd;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="upload-container">
        <h1>آپلود و استخراج فایل ZIP</h1>
        
        <?php if (!empty($uploadStatus)) echo $uploadStatus; ?>
        
        <form action="" method="post" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="zip_file" class="form-label">فایل ZIP را انتخاب کنید:</label>
                <input class="form-control" type="file" id="zip_file" name="zip_file" accept=".zip" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">آپلود و استخراج</button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>