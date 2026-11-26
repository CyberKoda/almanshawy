<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['user_id']) || $_SESSION["role"] !== "admin") {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $part_name        = trim($_POST['part_name']);
    $specialty        = trim($_POST['specialty']);
    $unit_price       = (float) $_POST['unit_price'];
    $stock_quantity   = (float) $_POST['stock_quantity'];
    $measurement_unit = trim($_POST['measurement_unit']);

    $insert = $db->prepare("INSERT INTO spare_parts 
        (part_name, specialty, unit_price, stock_quantity, measurement_unit) 
        VALUES (?, ?, ?, ?, ?)");

    $insert->execute([
        $part_name,
        $specialty,
        $unit_price,
        $stock_quantity,
        $measurement_unit
    ]);

    $msg = "✅ تم إضافة قطعة الغيار الجديدة إلى المخزن بنجاح!";
    $color = "green";
}

$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';
?>

<div class="ticket-container">
    <form action="" method="POST" class="ticket-form">
        <a href="spare_parts.php" class="btn-back">رجوع</a>
        <h2>➕ إضافة قطعة غيار جديدة</h2>

        <?php if (isset($msg)): ?>
            <p style="color: <?= $color ?? '#0F2544' ?>;" class="form-msg"><?= $msg ?></p>
        <?php
            header("Refresh: 2; url=" . $_SERVER['REQUEST_URI']);


        endif; ?>

        <div class="form-row">
            <div class="input-group">
                <label for="part_name">اسم القطعة</label>
                <input type="text" id="part_name" name="part_name" placeholder="مثال: مفتاح كهرباء 16 أمبير" required>
            </div>

            <div class="input-group">
                <label for="specialty">التخصص</label>
                <select id="specialty" name="specialty" required>
                    <option value="">-- اختر التخصص --</option>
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
        </div>

        <div class="form-row">
            <div class="input-group">
                <label for="unit_price">سعر الوحدة (ج.م)</label>
                <input type="number" id="unit_price" name="unit_price" step="0.01" min="0" placeholder="0.00" required>
            </div>

            <div class="input-group">
                <label for="stock_quantity">الكمية المتاحة بالمخزن</label>
                <input type="number" id="stock_quantity" name="stock_quantity" step="0.01" min="0" placeholder="مثال: 50" required>
            </div>
        </div>

        <div class="input-group">
            <label for="measurement_unit">وحدة القياس</label>
            <input type="text" id="measurement_unit" name="measurement_unit" placeholder="مثال: قطعة، متر، لفة، علبة..." required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-submit">حفظ القطعة بالمخزن</button>
        </div>
    </form>
</div>

<?php
include '../assets/includes/footer.php';
?>