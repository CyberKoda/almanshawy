<?php
require_once 'assets/includes/condb.php';
include 'function.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$is_admin = ($_SESSION['role'] === 'admin');
$is_managing_user = ($is_admin && isset($_GET['id']) && ($_GET['mode'] ?? '') === 'manage');

if ($is_managing_user) {
    $target_id = (int) $_GET['id'];
} else {
    $target_id = (int) $_SESSION['user_id'];
}

$stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$target_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("المستخدم غير موجود!");
}

$buildings = [];
$user_buildings = [];
if ($is_admin) {
    $sql = $db->prepare('SELECT * FROM buildings');
    $sql->execute();
    $buildings = $sql->fetchAll(PDO::FETCH_ASSOC);

    if ($user['role'] === 'supervisor') {
        $sb_stmt = $db->prepare("SELECT building_id FROM supervisor_buildings WHERE supervisor_id = ?");
        $sb_stmt->execute([$target_id]);
        $user_buildings = $sb_stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_admin) {
        // === حالة غير الأدمن (فني / مشرف / عميل) ===
        $new_password     = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $user_img         = $user['user_img'];

        // 1. التحقق من كلمة المرور (إذا أدخلها المستخدم)
        $hashed_password = $user['user_password'];
        if (!empty($new_password)) {
            if (strlen($new_password) < 4) {
                $msg = "يرجى إدخال كلمة مرور جديدة لا تقل عن 4 أحرف.";
                $color = "red";
            } elseif ($new_password !== $confirm_password) {
                $msg = "كلمتا المرور غير متطابقتين!";
                $color = "red";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            }
        }

        // 2. التحقق من الصورة الشخصية (مسموح للفني والمشرف فقط، وليس العميل)
        if (!isset($msg) && $_SESSION['role'] !== 'client' && isset($_FILES['user_img']) && $_FILES['user_img']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploaded_img = uploadImage("user_img", "uploads/users_img/");
            if ($uploaded_img === false) {
                $msg = "عذراً، الملف المرفوع غير صالح. يرجى اختيار صورة صحيحة.";
                $color = "red";
            } elseif ($uploaded_img !== null) {
                $user_img = $uploaded_img;
            }
        }

        // 3. تنفيذ التحديث
        if (!isset($msg)) {
            $upd = $db->prepare("UPDATE users SET user_password = ?, user_img = ? WHERE user_id = ?");
            $upd->execute([$hashed_password, $user_img, $target_id]);

            $stmt->execute([$target_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            $msg = "✅ تم تحديث بيانات الحساب بنجاح!";
            $color = "green";
        }
    } else {
        // === حالة الأدمن: تعديل جميع البيانات ===
        $user_name   = trim($_POST['user_name']);
        $user_number = trim($_POST['user_number']);
        $building_id = !empty($_POST['building_id']) ? $_POST['building_id'] : null;
        $unit_number = !empty($_POST['unit_number']) ? trim($_POST['unit_number']) : null;
        $specialty   = !empty($_POST['specialty'])   ? $_POST['specialty']         : null;
        $hourly_rate = !empty($_POST['hourly_rate']) ? $_POST['hourly_rate']       : null;
        $selected_buildings = $_POST['buildings'] ?? [];

        // كلمة المرور: إذا تركها الأدمن فارغة نُبقي القديمة كما هي
        if (!empty($_POST['user_password'])) {
            $user_password = password_hash($_POST['user_password'], PASSWORD_DEFAULT);
        } else {
            $user_password = $user['user_password'];
        }

        // الصورة الشخصية: إذا لم يرفع صورة جديدة نُبقي القديمة
        $uploaded_img = uploadImage("user_img", "uploads/users_img/");
        if ($uploaded_img === false) {
            $msg = "عذراً، الملف المرفوع غير صالح. يرجى اختيار صورة صحيحة.";
            $color = "red";
        } elseif ($uploaded_img === null) {
            $user_img = $user['user_img'];
        } else {
            $user_img = $uploaded_img;
        }

        if (!isset($msg)) {
            if ($user['role'] === 'supervisor' && empty($selected_buildings)) {
                $msg = "يرجى اختيار مبنى واحد على الأقل للمشرف.";
                $color = "red";
            } else {
                $UPDATE = $db->prepare("UPDATE users SET 
                    user_name = ?, 
                    user_number = ?, 
                    user_password = ?, 
                    building_id = ?, 
                    unit_number = ?, 
                    specialty = ?, 
                    hourly_rate = ?, 
                    user_img = ? 
                    WHERE user_id = ?");
                $UPDATE->execute([$user_name, $user_number, $user_password, $building_id, $unit_number, $specialty, $hourly_rate, $user_img, $target_id]);

                // تحديث مباني المشرف
                if ($user['role'] === 'supervisor') {
                    $db->prepare("DELETE FROM supervisor_buildings WHERE supervisor_id = ?")->execute([$target_id]);
                    $INSERT_buildings = $db->prepare("INSERT INTO supervisor_buildings (supervisor_id, building_id) VALUES (?, ?)");
                    foreach ($selected_buildings as $b_id) {
                        $INSERT_buildings->execute([$target_id, $b_id]);
                    }
                    $user_buildings = $selected_buildings;
                }

                // إعادة جلب البيانات المحدثة لعرضها فوراً في الفورم
                $stmt->execute([$target_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                $msg = "✅ تم حفظ التعديلات بنجاح!";
                $color = "green";
            }
        }
    }
}

if ($is_managing_user) {
    $back_url = 'admin/users.php';
} else {
    $back_url = match ($_SESSION['role']) {
        'admin'      => 'admin/dashboard.php',
        'supervisor' => 'supervisor/dashboard.php',
        'technician' => 'technician/dashboard.php',
        'client'     => 'client/dashboard.php',
        default      => 'index.php',
    };
}

$link_css = "root_path.css";
$hide_nav = true;
include 'assets/includes/header.php';
?>



<div class="ticket-container">
    <form action="" method="POST" enctype="multipart/form-data" class="ticket-form">
        <a href="<?= $back_url ?>" class="btn-back">رجوع</a>
        <h2><?= $is_managing_user ? 'تعديل بيانات المستخدم' : ($is_admin ? 'تعديل بيانات الحساب' : 'إعدادات الحساب') ?></h2>

        <?php if (isset($msg)): ?>
            <p style="color: <?= $color ?? '#0F2544' ?>;" class="form-msg"><?= $msg ?></p>
        <?php endif; ?>

        <?php if (!$is_admin): ?>
            <!-- === واجهة غير الأدمن (فني / مشرف / عميل) === -->
            <div class="form-row">
                <div class="input-group">
                    <label>الاسم الكامل</label>
                    <input type="text" value="<?= htmlspecialchars($user['user_name']) ?>" disabled style="background-color: #f1f5f9;">
                </div>

                <div class="input-group">
                    <label>رقم الهاتف (اسم الدخول)</label>
                    <input type="text" value="<?= htmlspecialchars($user['user_number']) ?>" disabled style="background-color: #f1f5f9;">
                </div>
            </div>

            <div class="form-row">
                <div class="input-group">
                    <label for="new_password">كلمة المرور الجديدة <?= ($_SESSION['role'] !== 'client') ? '(اتركها فارغة لعدم التغيير)' : '' ?></label>
                    <input type="password" id="new_password" name="new_password" placeholder="أدخل كلمة المرور الجديدة" <?= ($_SESSION['role'] === 'client') ? 'required' : '' ?>>
                </div>

                <div class="input-group">
                    <label for="confirm_password">تأكيد كلمة المرور الجديدة</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="أعد إدخال كلمة المرور" <?= ($_SESSION['role'] === 'client') ? 'required' : '' ?>>
                </div>
            </div>

            <?php if ($_SESSION['role'] !== 'client'): ?>
                <!-- يظهر للفني والمشرف فقط -->
                <div class="input-group">
                    <label for="user_img">تغيير الصورة الشخصية (اختياري)</label>
                    <input type="file" id="user_img" name="user_img" accept="image/*">
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn-submit">حفظ التغييرات</button>
            </div>

        <?php else: ?>
            <!-- === واجهة الأدمن (تعديل كافة البيانات بدون JS) === -->
            <div class="form-row">
                <div class="input-group">
                    <label for="user_name">الاسم الكامل</label>
                    <input type="text" id="user_name" name="user_name" value="<?= htmlspecialchars($user['user_name']) ?>" required>
                </div>

                <div class="input-group">
                    <label for="user_number">رقم الهاتف (اسم الدخول)</label>
                    <input type="tel" id="user_number" name="user_number" value="<?= htmlspecialchars($user['user_number']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="input-group">
                    <label for="user_password">كلمة المرور الجديدة (اتركها فارغة للإبقاء على الحالية)</label>
                    <input type="text" id="user_password" name="user_password" placeholder="أدخل كلمة مرور جديدة فقط إذا أردت تغييرها">
                </div>

                <div class="input-group">
                    <label for="user_img">تغيير الصورة الشخصية (اختياري)</label>
                    <input type="file" id="user_img" name="user_img" accept="image/*">
                </div>
            </div>



            <?php if ($user['role'] === 'client'): ?>
                <!-- حقول العميل فقط -->
                <div class="input-group">
                    <label for="building_id">المبنى التابع له</label>
                    <select id="building_id" name="building_id">
                        <option value="">-- اختر المبنى --</option>
                        <?php foreach ($buildings as $b): ?>
                            <option value="<?= $b['building_id'] ?>" <?= ($user['building_id'] == $b['building_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b['building_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-group">
                    <label for="unit_number">رقم الوحدة / الشقة</label>
                    <input type="text" id="unit_number" name="unit_number" value="<?= htmlspecialchars($user['unit_number'] ?? '') ?>" placeholder="مثال: شقة 101">
                </div>
            <?php endif; ?>

            <?php if ($user['role'] === 'technician'): ?>
                <!-- حقول الفني فقط -->
                <?php
                $specialties = [
                    "سباكة",
                    "كهرباء",
                    "تكييف وتبريد",
                    "نجارة",
                    "ألوميتال وزجاج",
                    "دهانات ونقاشة",
                    "سيراميك وبلاط",
                    "مصاعد (أسانسيرات)",
                    "كاميرات مراقبة وأنظمة أمنية",
                    "إنذار وإطفاء حريق",
                    "شبكات وإنترنت",
                    "نظافة ومكافحة حشرات",
                    "صيانة عامة (أخرى)"
                ];
                ?>
                <div class="input-group">
                    <label for="specialty">التخصص</label>
                    <select id="specialty" name="specialty">
                        <option value="">-- اختر التخصص --</option>
                        <?php foreach ($specialties as $spec): ?>
                            <option value="<?= $spec ?>" <?= ($user['specialty'] === $spec) ? 'selected' : '' ?>><?= $spec ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-group">
                    <label for="hourly_rate">سعر المصنعية / تكلفة الساعة (ج.م)</label>
                    <input type="number" id="hourly_rate" name="hourly_rate" step="0.01" min="0" value="<?= htmlspecialchars($user['hourly_rate'] ?? '') ?>" placeholder="مثال: 150.00">
                </div>
            <?php endif; ?>

            <?php if ($user['role'] === 'supervisor'): ?>
                <!-- حقول المشرف فقط (مفتوحة مباشرة بدون JS) -->
                <div class="input-group">
                    <label>المباني التي يشرف عليها:</label>
                    <div class="dropdown-list" style="display: block; position: static; max-height: 200px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px;">
                        <?php foreach ($buildings as $b): ?>
                            <label class="dropdown-item" style="display: flex; align-items: center; gap: 8px; padding: 5px 0;">
                                <input type="checkbox" name="buildings[]" value="<?= $b['building_id'] ?>" <?= in_array($b['building_id'], $user_buildings) ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars($b['building_name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn-submit">حفظ التعديلات</button>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php
include 'assets/includes/footer.php';
?>