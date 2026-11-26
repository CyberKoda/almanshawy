<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['user_id']) || $_SESSION["role"] !== "admin") {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_part'])) {
    $part_id          = (int) $_POST['part_id'];
    $part_name        = trim($_POST['part_name']);
    $specialty        = trim($_POST['specialty']);
    $unit_price       = (float) $_POST['unit_price'];
    $stock_quantity   = (float) $_POST['stock_quantity'];
    $measurement_unit = trim($_POST['measurement_unit']);
    $is_active        = isset($_POST['is_active']) ? 1 : 0;

    $upd = $db->prepare("UPDATE spare_parts SET 
        part_name = ?, 
        specialty = ?, 
        unit_price = ?, 
        stock_quantity = ?, 
        measurement_unit = ?, 
        is_active = ? 
        WHERE part_id = ?");

    $upd->execute([
        $part_name,
        $specialty,
        $unit_price,
        $stock_quantity,
        $measurement_unit,
        $is_active,
        $part_id
    ]);

    $msg = "✅ تم تحديث بيانات القطعة بنجاح! (الرصيد الجديد: $stock_quantity $measurement_unit)";
    header("Refresh: 2; url=manage_parts.php");
}

$low_stmt = $db->query("SELECT part_id, part_name, stock_quantity, measurement_unit 
    FROM spare_parts 
    WHERE is_active = 1 AND stock_quantity <= 5 
    ORDER BY stock_quantity ASC");
$low_stock_parts = $low_stmt->fetchAll(PDO::FETCH_ASSOC);

$search_results = [];
$search_term = '';
if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $search_term = trim($_GET['q']);
    $search_stmt = $db->prepare("SELECT * FROM spare_parts WHERE part_name LIKE ? ORDER BY part_name ASC");
    $search_stmt->execute(["%$search_term%"]);
    $search_results = $search_stmt->fetchAll(PDO::FETCH_ASSOC);
}

$edit_part = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int) $_GET['edit_id'];
    $edit_stmt = $db->prepare("SELECT * FROM spare_parts WHERE part_id = ?");
    $edit_stmt->execute([$edit_id]);
    $edit_part = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}

$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';
?>
<div class="manage-parts-container">
    <div class="page-top-header">
        <h2>✏️ تعديل وتوريد قطع الغيار</h2>
        <a href="spare_parts.php" class="btn-back-gold">رجوع ←</a>
    </div>

    <?php if (isset($msg)): ?>
        <p class="alert-success-box"><?= $msg ?></p>
    <?php endif; ?>

    <?php if (!empty($low_stock_parts)): ?>
        <div class="low-stock-banner">
            <h4>⚠️ قطع أوشكت على النفاد (اضغط على القطعة لتوريدها فوراً):</h4>
            <div class="quick-buttons-grid">
                <?php foreach ($low_stock_parts as $lp): ?>
                    <a href="manage_parts.php?edit_id=<?= $lp['part_id'] ?>" class="btn-low-stock <?= (isset($edit_part['part_id']) && $edit_part['part_id'] == $lp['part_id']) ? 'active-chip' : '' ?>">
                        <span><?= htmlspecialchars($lp['part_name']) ?></span>
                        <small>(المتبقي: <?= $lp['stock_quantity'] ?> <?= htmlspecialchars($lp['measurement_unit']) ?>)</small>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="part-search-box">
        <form action="" method="GET" class="part-search-form">
            <input type="text" name="q" value="<?= htmlspecialchars($search_term) ?>" placeholder="اكتب اسم القطعة للبحث عنها (مثال: مفتاح، كوع، لمبة)..." autocomplete="off" required pattern=".*\S+.*">
            <button type="submit">🔍 بحث</button>
        </form>
    </div>

    <?php if ($search_term !== ''): ?>
        <div class="search-results-section">
            <h4>نتائج البحث عن "<?= htmlspecialchars($search_term) ?>":</h4>
            <?php if (!empty($search_results)): ?>
                <div class="results-list">
                    <?php foreach ($search_results as $res): ?>
                        <div class="result-item-row">
                            <div class="res-info">
                                <strong><?= htmlspecialchars($res['part_name']) ?></strong>
                                <span>التخصص: <?= htmlspecialchars($res['specialty']) ?> | السعر: <?= $res['unit_price'] ?> ج.م | المتاح: <?= $res['stock_quantity'] ?> <?= htmlspecialchars($res['measurement_unit']) ?></span>
                            </div>
                            <a href="manage_parts.php?q=<?= urlencode($search_term) ?>&edit_id=<?= $res['part_id'] ?>" class="btn-select-edit">اختيار للتعديل</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="no-results-msg">لا توجد قطع غيار مطابقة لهذا الاسم.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>



    <!-- 3. فورم التعديل والتوريد (يفتح عند اختيار أي قطعة) -->
    <?php if ($edit_part): ?>
        <div class="edit-part-card" id="edit_form_box">
            <div class="edit-card-header">
                <h3>🛠️ تعديل بيانات: <?= htmlspecialchars($edit_part['part_name']) ?></h3>
                <a href="manage_parts.php" class="btn-close-edit">إغلاق ✖</a>
            </div>

            <form action="" method="POST" class="ticket-form" style="box-shadow: none; border-top: none; padding: 0;">
                <input type="hidden" name="part_id" value="<?= $edit_part['part_id'] ?>">

                <div class="form-row">
                    <div class="input-group">
                        <label for="part_name">اسم القطعة</label>
                        <input type="text" id="part_name" name="part_name" value="<?= htmlspecialchars($edit_part['part_name']) ?>" required>
                    </div>

                    <div class="input-group">
                        <label for="specialty">التخصص</label>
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
                        <select id="specialty" name="specialty" required>
                            <?php foreach ($specialties as $spec): ?>
                                <option value="<?= $spec ?>" <?= ($edit_part['specialty'] === $spec) ? 'selected' : '' ?>><?= $spec ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="input-group">
                        <label for="unit_price">سعر الوحدة (ج.م)</label>
                        <input type="number" id="unit_price" name="unit_price" step="0.01" min="0" value="<?= $edit_part['unit_price'] ?>" required>
                    </div>

                    <div class="input-group">
                        <label for="measurement_unit">وحدة القياس</label>
                        <input type="text" id="measurement_unit" name="measurement_unit" value="<?= htmlspecialchars($edit_part['measurement_unit']) ?>" required>
                    </div>
                </div>



                <div class="input-group">
                    <label for="stock_quantity">الكمية بالمخزن (الحالية: <?= $edit_part['stock_quantity'] ?> <?= htmlspecialchars($edit_part['measurement_unit']) ?>)</label>
                    <input type="number" id="stock_quantity" name="stock_quantity" step="0.01" min="0" value="<?= $edit_part['stock_quantity'] ?>" required>
                </div>


                <div class="input-group" style="flex-direction: row; align-items: center; gap: 10px; margin-top: 10px;">
                    <input type="checkbox" id="is_active" name="is_active" style="width: 18px; height: 18px;" <?= ($edit_part['is_active'] == 1) ? 'checked' : '' ?>>
                    <label for="is_active" style="margin: 0; cursor: pointer;">القطعة نشطة ومتاحة للاستخدام في البلاغات</label>
                </div>

                <div class="form-actions">
                    <button type="submit" name="update_part" class="btn-submit">💾 حفظ التعديلات وتحديث المخزن</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php
include '../assets/includes/footer.php';
?>