<?php
function uploadImage($input_name, $target_dir)
{
    // 1. إذا لم يرفع المستخدم ملفاً
    if ($_FILES[$input_name]['error'] === 4) {
        return null;
    }

    // 2. إذا رُفع الملف بنجاح وكان صورة حقيقية
    if ($_FILES[$input_name]['error'] === 0 && getimagesize($_FILES[$input_name]['tmp_name'])) {
        $ext = pathinfo($_FILES[$input_name]['name'], PATHINFO_EXTENSION);
        $new_name = uniqid('img_') . '.' . $ext;

        if (move_uploaded_file($_FILES[$input_name]['tmp_name'], $target_dir . $new_name)) {
            return $new_name;
        }
    }

    // 3. في أي حالة أخرى (حجم كبير أو ملف مزيف)
    return false;
}
