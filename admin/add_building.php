<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['user_id']) || $_SESSION["role"] !== "admin") {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $building_name = trim($_POST['building_name']);
    $building_type = trim($_POST['building_type']);
    $address       = !empty(trim($_POST['address'])) ? trim($_POST['address']) : null;

    // 1. التحقق من عدم تكرار اسم المبنى مسبقاً (لأنه UNIQUE في الجدول)
    $check = $db->prepare("SELECT building_id FROM buildings WHERE building_name = ?");
    $check->execute([$building_name]);

    if ($check->fetch()) {
        $msg = "⚠️ عذراً، يوجد مبنى مسجل بنفس هذا الاسم بالفعل!";
        $color = "red";
    } else {
        // 2. إدخال المبنى الجديد
        $insert = $db->prepare("INSERT INTO buildings (building_name, building_type, address) VALUES (?, ?, ?)");
        $insert->execute([
            $building_name,
            $building_type,
            $address
        ]);

        $msg = "✅ تم إضافة المبنى الجديد بنجاح!";
        $color = "green";
        header("Refresh: 2; url=add_building.php");
    }
}

$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';
?>

<div class="ticket-container">
    <form action="" method="POST" class="ticket-form">
        <a href="buildings.php" class="btn-back">رجوع</a>
        <h2>🏗️ إضافة مبنى / منشأة جديدة</h2>

        <?php if (isset($msg)): ?>
            <p style="color: <?= $color ?? '#0F2544' ?>;" class="form-msg"><?= $msg ?></p>
        <?php endif; ?>

        <div class="form-row">
            <div class="input-group">
                <label for="building_name">اسم المبنى / البرج</label>
                <input type="text" id="building_name" name="building_name" placeholder="مثال: برج النور - عمارة A1" required>
            </div>

            <div class="input-group">
                <label for="building_type">نوع المبنى</label>
                <select id="building_type" name="building_type" required>
                    <option value="">-- اختر نوع المبنى --</option>
                    <option value="سكني">سكني (عمارة / برج)</option>
                    <option value="إداري">إداري (مكاتب وشركات)</option>
                    <option value="تجاري">تجاري (مول / محلات)</option>
                    <option value="سكني تجاري">سكني تجاري (مختلط)</option>
                    <option value="فيلا / شاليه">فيلا / شاليه</option>
                    <option value="منشأة خدمية">منشأة خدمية / أخرى</option>
                </select>
            </div>
        </div>

        <div class="input-group">
            <label for="address">العنوان أو الموقع التفصيلي (اختياري)</label>
            <input type="text" id="address" name="address" placeholder="مثال: المنطقة الثالثة - بجوار البوابة الرئيسية">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-submit">💾 حفظ المبنى</button>
        </div>
    </form>
</div>

<?php
include '../assets/includes/footer.php';
?>