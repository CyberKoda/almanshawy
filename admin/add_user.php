<?php
require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "admin") {
    header("Location: ../index.php");
    exit;
}
include '../function.php';

$sql = $db->prepare('SELECT * FROM buildings');
$sql->execute();
$buildings = $sql->fetchAll(PDO::FETCH_ASSOC);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'];
    $user_name = $_POST['user_name'];
    $user_number = $_POST['user_number'];
    $user_password = password_hash($_POST['user_password'], PASSWORD_DEFAULT);
    $building_id = !empty($_POST['building_id']) ? $_POST['building_id'] : null;
    $unit_number = !empty($_POST['unit_number']) ? trim($_POST['unit_number']) : null;
    $specialty   = !empty($_POST['specialty'])   ? $_POST['specialty']         : null;
    $hourly_rate = !empty($_POST['hourly_rate']) ? $_POST['hourly_rate']       : null;
    $selected_buildings    = $_POST['buildings'] ?? [];
    $user_img =  uploadImage("user_img", "../uploads/users_img/");

    if ($user_img === false) {
        $msg = "عذراً، الملف المرفوع غير صالح. يرجى اختيار صورة صحيحة بصيغة مدعومة.";
        $color = "red";
    } elseif ($user_img === null) {
        $user_img = "icon" . rand(1, 3) . ".png";
    }

    if (!isset($msg)) {
        if ($role === 'supervisor' && empty($selected_buildings)) {
            $msg = "يرجى اختيار مبنى واحد على الأقل للمشرف.";
            $color = "red";
        } else {
            $INSERT = $db->prepare("INSERT INTO users (user_name, user_number, user_password, role, building_id, unit_number, specialty, hourly_rate, user_img, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $INSERT->execute([$user_name, $user_number, $user_password, $role, $building_id, $unit_number, $specialty, $hourly_rate, $user_img]);

            if ($role === 'supervisor' && !empty($selected_buildings)) {
                $new_supervisor_id = $db->lastInsertId();
                $INSERT_buildings = $db->prepare("INSERT INTO supervisor_buildings (supervisor_id, building_id) VALUES (?, ?)");

                foreach ($selected_buildings as $b_id) {
                    $INSERT_buildings->execute([$new_supervisor_id, $b_id]);
                }
            }
            $msg = "✅ تم إنشاء حساب المستخدم بنجاح!";
            $color = "green";
        }
    }
}
$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';



?>

<div class="ticket-container">
    <form action="" method="POST" enctype="multipart/form-data" class="ticket-form">
        <a href="users.php" class="btn-back">رجوع</a>
        <h2>إضافة مستخدم جديد</h2>

        <?php if (isset($msg)): ?>
            <p style="color: <?= $color ?? '#0F2544' ?>;" class="form-msg"><?= $msg ?></p>
        <?php endif; ?>

        <!-- 1. اختيار نوع الحساب أولاً -->
        <div class="input-group">
            <label for="role">اختر نوع المستخدم</label>
            <select id="role" name="role" onchange="showRoleFields()" required>
                <option value="">-- اختر نوع المستخدم --</option>
                <option value="client">عميل (ساكن)</option>
                <option value="technician">فني صيانة</option>
                <option value="supervisor">مشرف </option>
                <option value="admin">مدير عام</option>
            </select>
        </div>

        <!-- 2. الحقول المشتركة (تظهر بمجرد اختيار أي دور) -->
        <div id="common_fields" style="display: none;">
            <div class="form-row">
                <div class="input-group">
                    <label for="user_name">الاسم الكامل</label>
                    <input type="text" id="user_name" name="user_name" placeholder="أدخل الاسم" required>
                </div>

                <div class="input-group">
                    <label for="user_number">رقم الهاتف (اسم الدخول)</label>
                    <input type="tel" id="user_number" name="user_number" placeholder="01xxxxxxxxx" required>
                </div>
            </div>

            <div class="form-row">
                <div class="input-group">
                    <label for="user_password">كلمة المرور</label>
                    <input type="text" id="user_password" name="user_password" placeholder="أدخل كلمة المرور" required>
                </div>

                <div class="input-group">
                    <label for="user_img">الصورة الشخصية (اختياري)</label>
                    <input type="file" id="user_img" name="user_img" accept="image/*">
                </div>
            </div>

            <!-- حقل العميل فقط: اختيار مبنى واحد -->
            <div id="single_building_group" class="input-group" style="display: none;">
                <label for="building_id">المبنى التابع له</label>
                <select id="building_id" name="building_id">
                    <option value="">-- اختر المبنى --</option>
                    <?php foreach ($buildings as $b): ?>
                        <option value="<?= $b['building_id'] ?>"><?= htmlspecialchars($b['building_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- حقل العميل فقط: رقم الوحدة -->
            <div id="client_unit_group" class="input-group" style="display: none;">
                <label for="unit_number">رقم الوحدة / الشقة</label>
                <input type="text" id="unit_number" name="unit_number" placeholder="مثال: شقة 101">
            </div>

            <div id="specialty_group" class="input-group" style="display: none;">
                <label for="specialty">التخصص</label>
                <select id="specialty" name="specialty">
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

            <div id="tech_rate_group" class="input-group" style="display: none;">
                <label for="hourly_rate">سعر المصنعية / تكلفة الساعة (ج.م)</label>
                <input type="number" id="hourly_rate" name="hourly_rate" step="0.01" min="0" placeholder="مثال: 150.00">
            </div>

            <!-- حقول المشرف فقط: قائمة منسدلة قابلة للطي بشريط تمرير -->
            <div id="supervisor_buildings_group" class="input-group" style="display: none;">
                <label>المباني التي يشرف عليها:</label>
                <div class="dropdown-multiselect">
                    <button type="button" class="dropdown-btn" onclick="toggleBuildingsDropdown()">
                        <span id="selected_buildings_text">-- اختر المباني (يمكن اختيار أكثر من مبنى) --</span>
                        <span>▼</span>
                    </button>
                    <div id="buildings_dropdown_list" class="dropdown-list">
                        <?php foreach ($buildings as $b): ?>
                            <label class="dropdown-item">
                                <input type="checkbox" name="buildings[]" value="<?= $b['building_id'] ?>" onchange="updateSelectedCount()">
                                <span><?= htmlspecialchars($b['building_name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" name="add_user" class="btn-submit">إنشاء الحساب</button>

            </div>
        </div>
    </form>
</div>

<script>
    function showRoleFields() {
        const role = document.getElementById('role').value;
        const common = document.getElementById('common_fields');

        // إظهار باقي الفورم بمجرد اختيار أي نوع
        common.style.display = role ? 'block' : 'none';

        // إظهار الحقول المخصصة لكل دور (المبنى للعميل فقط)
        document.getElementById('single_building_group').style.display = (role === 'client') ? 'block' : 'none';
        document.getElementById('client_unit_group').style.display = (role === 'client') ? 'block' : 'none';
        document.getElementById('specialty_group').style.display = (role === 'technician') ? 'block' : 'none';
        document.getElementById('tech_rate_group').style.display = (role === 'technician') ? 'block' : 'none';
        document.getElementById('supervisor_buildings_group').style.display = (role === 'supervisor') ? 'block' : 'none';
    }

    function toggleBuildingsDropdown() {
        const list = document.getElementById('buildings_dropdown_list');
        list.style.display = (list.style.display === 'block') ? 'none' : 'block';
    }

    function updateSelectedCount() {
        const checked = document.querySelectorAll('input[name="buildings[]"]:checked');
        const textSpan = document.getElementById('selected_buildings_text');

        if (checked.length === 0) {
            textSpan.textContent = '-- اختر المباني (يمكن اختيار أكثر من مبنى) --';
        } else {
            textSpan.textContent = 'تم اختيار (' + checked.length + ') مباني';
        }
    }
</script>


<?php

include '../assets/includes/footer.php';
