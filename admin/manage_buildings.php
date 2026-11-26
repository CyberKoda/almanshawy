<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['user_id']) || $_SESSION["role"] !== "admin") {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_building'])) {
    $building_id   = (int) $_POST['building_id'];
    $building_name = trim($_POST['building_name']);
    $building_type = trim($_POST['building_type']);
    $address       = !empty(trim($_POST['address'])) ? trim($_POST['address']) : null;
    $is_active     = isset($_POST['is_active']) ? 1 : 0;

    $check = $db->prepare("SELECT building_id FROM buildings WHERE building_name = ? AND building_id != ?");
    $check->execute([$building_name, $building_id]);

    if ($check->fetch()) {
        $msg = "⚠️ عذراً، يوجد مبنى آخر مسجل بنفس هذا الاسم بالفعل!";
        $msg_type = "error";
    } else {
        $upd = $db->prepare("UPDATE buildings SET 
            building_name = ?, 
            building_type = ?, 
            address = ?, 
            is_active = ? 
            WHERE building_id = ?");

        $upd->execute([
            $building_name,
            $building_type,
            $address,
            $is_active,
            $building_id
        ]);

        $msg = "✅ تم تحديث بيانات المبنى بنجاح!";
        $msg_type = "success";
        header("Refresh: 2; url=manage_buildings.php");
    }
}

$search_term = '';
if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $search_term = trim($_GET['q']);
    $stmt = $db->prepare("SELECT * FROM buildings WHERE building_name LIKE ? ORDER BY building_name ASC");
    $stmt->execute(["%$search_term%"]);
    $buildings_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $db->query("SELECT * FROM buildings ORDER BY created_at DESC LIMIT 5");
    $buildings_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$edit_building = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int) $_GET['edit_id'];
    $edit_stmt = $db->prepare("SELECT * FROM buildings WHERE building_id = ?");
    $edit_stmt->execute([$edit_id]);
    $edit_building = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}

$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';
?>



<div class="manage-parts-container">
    <div class="page-top-header">
        <h2>✏️ تعديل بيانات المباني والمنشآت</h2>
        <a href="buildings.php" class="btn-back-gold">رجوع ←</a>
    </div>

    <?php if (isset($msg)): ?>
        <p class="alert-success-box" style="<?= ($msg_type ?? '') === 'error' ? 'background-color:#fee2e2; color:#991b1b; border-color:#f87171;' : '' ?>">
            <?= $msg ?>
        </p>
    <?php endif; ?>

    <!-- 1. شريط البحث بالاسم -->
    <div class="part-search-box">
        <form action="" method="GET" class="part-search-form">
            <input type="text" name="q" value="<?= htmlspecialchars($search_term) ?>" placeholder="اكتب اسم المبنى أو البرج للبحث عنه..." autocomplete="off" required pattern=".*\S+.*">
            <button type="submit">🔍 بحث</button>
        </form>
    </div>

    <div class="search-results-section">
        <h4><?= ($search_term !== '') ? 'نتائج البحث عن "' . htmlspecialchars($search_term) . '":' : 'أحدث المباني المسجلة (اختر مبنى للتعديل):' ?></h4>

        <?php if (!empty($buildings_list)): ?>
            <div class="results-list">
                <?php foreach ($buildings_list as $b): ?>
                    <div class="result-item-row">
                        <div class="res-info">
                            <strong>
                                <?= htmlspecialchars($b['building_name']) ?>
                                <?php if ($b['is_active'] == 0): ?>
                                    <small style="color: #dc2626; font-weight: bold;">(متوقف)</small>
                                <?php endif; ?>
                            </strong>
                            <span>النوع: <?= htmlspecialchars($b['building_type']) ?> | العنوان: <?= htmlspecialchars($b['address'] ?? 'غير محدد') ?></span>
                        </div>
                        <a href="manage_buildings.php?<?= ($search_term !== '') ? 'q=' . urlencode($search_term) . '&' : '' ?>edit_id=<?= $b['building_id'] ?>" class="btn-select-edit">اختيار للتعديل</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="no-results-msg">لا توجد مبانٍ مسجلة مطابقة لهذا البحث.</p>
        <?php endif; ?>
    </div>
    <!-- 3. فورم التعديل (يظهر عند اختيار أي مبنى) -->
    <?php if ($edit_building): ?>
        <div class="edit-part-card" id="edit_form_box">
            <div class="edit-card-header">
                <h3>🏢 تعديل بيانات: <?= htmlspecialchars($edit_building['building_name']) ?></h3>
                <a href="manage_buildings.php" class="btn-close-edit">إغلاق ✖</a>
            </div>

            <form action="" method="POST" class="ticket-form" style="box-shadow: none; border-top: none; padding: 0;">
                <input type="hidden" name="building_id" value="<?= $edit_building['building_id'] ?>">

                <div class="form-row">
                    <div class="input-group">
                        <label for="building_name">اسم المبنى / البرج</label>
                        <input type="text" id="building_name" name="building_name" value="<?= htmlspecialchars($edit_building['building_name']) ?>" required>
                    </div>

                    <div class="input-group">
                        <label for="building_type">نوع المبنى</label>
                        <?php
                        $types = [
                            "سكني",
                            "إداري",
                            "تجاري",
                            "سكني تجاري",
                            "فيلا / شاليه",
                            "منشأة خدمية"
                        ];
                        ?>
                        <select id="building_type" name="building_type" required>
                            <?php foreach ($types as $t): ?>
                                <option value="<?= $t ?>" <?= ($edit_building['building_type'] === $t) ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="input-group">
                    <label for="address">العنوان أو الموقع التفصيلي (اختياري)</label>
                    <input type="text" id="address" name="address" value="<?= htmlspecialchars($edit_building['address'] ?? '') ?>" placeholder="مثال: المنطقة الثالثة - بجوار البوابة الرئيسية">
                </div>

                <div class="input-group" style="flex-direction: row; align-items: center; gap: 10px; margin-top: 10px;">
                    <input type="checkbox" id="is_active" name="is_active" style="width: 18px; height: 18px;" <?= ($edit_building['is_active'] == 1) ? 'checked' : '' ?>>
                    <label for="is_active" style="margin: 0; cursor: pointer;">المبنى نشط ومتاح لاستقبال البلاغات</label>
                </div>

                <div class="form-actions">
                    <button type="submit" name="update_building" class="btn-submit">💾 حفظ التعديلات</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php
include '../assets/includes/footer.php';
?>