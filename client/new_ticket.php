<?php
require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "client") {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$sql =  $db->query("SELECT * FROM users WHERE user_id = $user_id");
$user = $sql->fetch(PDO::FETCH_ASSOC);
$building_id = $user['building_id'];

$sql2 = $db->query("SELECT building_name FROM buildings WHERE building_id = $building_id");
$building = $sql2->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') :
    $building_name = $_POST['building_name'];
    $unit_number = $_POST['unit_number'];
    $category = $_POST['category'];
    $phone = $_POST['phone'];
    $description = $_POST['description'];
    include '../function.php';
    $img1 = uploadImage("image_1", "../uploads/ticket_img/");

    if ($img1 === false) {
        $msg =  "عذراً، أحد الملفات المرفوعة غير صالح أو حجمه كبير جداً.";
    } else {
        if ($img1 === null) {
            $img1 = "default.png";
        }
        $sql_insert = $db->prepare("INSERT INTO tickets (client_id, building_id, unit_number, contact_phone, category, description, image_1) VALUES (?, ?, ?, ?, ?, ?, ?)");

        $sql_insert->execute([
            $user_id,
            $building_id,
            $unit_number,
            $phone,
            $category,
            trim($description),
            $img1

        ]);

        $msg = "   تم إرسال البلاغ بنجاح! ✅✅";
    }

endif;





$link_css = "client.css";
$hide_nav = true;
include '../assets/includes/header.php';
?>



<div class="ticket-container">
    <form action="" method="POST" enctype="multipart/form-data" class="ticket-form">
        <h2>إرسال بلاغ صيانة جديد</h2>

        <!-- مكان عرض رسائل النجاح أو الخطأ -->
        <?php if (isset($msg)): ?>
            <p style="margin-bottom: 10px; color:red; font-weight: bold;" class="form-msg"><?= $msg ?></p>
        <?php endif; ?>

        <div class="form-row">
            <div class="input-group">
                <label for="building_name">اسم المبنى</label>
                <input type="text" id="building_name" name="building_name" value="<?= $building['building_name'] ?>" readonly>
            </div>

            <div class="input-group">
                <label for="unit_number">رقم الوحدة</label>
                <input type="text" id="unit_number" name="unit_number" value="<?= $user['unit_number'] ?>" readonly>
            </div>
        </div>

        <div class="form-row">
            <div class="input-group">
                <label for="category">نوع العطل</label>
                <select id="category" name="category" required>
                    <option value="">-- اختر نوع العطل --</option>
                    <option value="سباكة">سباكة</option>
                    <option value="كهرباء">كهرباء</option>
                    <option value="تكييف وتبريد">تكييف وتبريد</option>
                    <option value="نجارة">نجارة</option>
                    <option value="ألوميتال وزجاج">ألوميتال وزجاج</option>
                    <option value="دهانات ونقاشة">دهانات ونقاشة</option>
                    <option value="سيراميك وبلاط">سيراميك وبلاط</option>
                    <option value="مصاعد (أسانسيرات)">مصاعد (أسانسيرات)</option>
                    <option value="كاميرات مراقبة وأنظمة أمنية">كاميرات مراقبة وأنظمة أمنية</option>
                    <option value="إنذار وإطفاء حريق">إنذار وإطفاء حريق</option>
                    <option value="شبكات وإنترنت">شبكات وإنترنت</option>
                    <option value="نظافة ومكافحة حشرات">نظافة ومكافحة حشرات</option>
                    <option value="صيانة عامة (أخرى)">صيانة عامة (أخرى)</option>
                </select>

            </div>

            <div class="input-group">
                <label for="phone">رقم الهاتف للتواصل</label>
                <input type="tel" id="phone" name="phone" value="<?= $user['user_number'] ?>" placeholder="أدخل رقم الهاتف" required>
            </div>
        </div>

        <div class="input-group">
            <label for="description">وصف المشكلة</label>
            <textarea id="description" name="description" rows="4" placeholder="اكتب تفاصيل العطل هنا..." required></textarea>
        </div>

        <div class="form-row">
            <div class="input-group">
                <label for="image_1">صورة العطل (اختياري)</label>
                <input type="file" id="image_1" name="image_1" accept="image/*">
            </div>


        </div>


        <div class="form-actions">
            <button type="submit" name="submit_ticket" class="btn-submit">إرسال البلاغ</button>
            <a href="dashboard.php" class="btn-back">رجوع</a>
        </div>
    </form>
</div>




<?php
include '../assets/includes/footer.php';
