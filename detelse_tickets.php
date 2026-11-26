<?php

require_once 'assets/includes/condb.php';

if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "supervisor" && $_SESSION["role"] !=  "admin" && $_SESSION["role"] !=  "technician") {
    header("Location: index.php");
    exit;
}

// التحقق من وجود المتغير قبل استخدامه لتجنب الأخطاء
if (isset($_GET['id'])) {
    $id_ticket = $_GET['id'];
}




$sql = $db->prepare("SELECT 
    t.ticket_id,
    t.status,
    t.category,
    t.unit_number,
    t.contact_phone,
    t.description,
    t.image_1,
    t.image_2,
    t.labor_cost,
    t.parts_cost,
    t.rating,
    t.created_at,
    t.started_at,
    t.completed_at,
    TIMESTAMPDIFF(MINUTE, t.started_at, t.completed_at) AS work_duration_minutes,
    b.building_name,
    c.user_name AS client_name,
    tech.user_name AS technician_name
FROM tickets t
LEFT JOIN buildings b ON t.building_id = b.building_id
LEFT JOIN users c ON t.client_id = c.user_id
LEFT JOIN users tech ON t.technician_id = tech.user_id
WHERE t.ticket_id = ?;
");
$sql->execute([$id_ticket]);

$ticket = $sql->fetch(PDO::FETCH_ASSOC);

$sql2 = $db->prepare("
    SELECT 
        tp.id AS ticket_part_id,
        'stock' AS part_type,
        tp.quantity,
        tp.unit_price,
        tp.total_price,
        sp.part_name,
        sp.measurement_unit
    FROM ticket_parts tp
    INNER JOIN spare_parts sp ON tp.part_id = sp.part_id
    WHERE tp.ticket_id = ?

    UNION ALL

    SELECT 
        ctp.custom_part_id AS ticket_part_id,
        'custom' AS part_type,
        ctp.quantity,
        ctp.unit_price,
        ctp.total_price,
        ctp.part_name,
        ctp.measurement_unit
    FROM custom_ticket_parts ctp
    WHERE ctp.ticket_id = ?
");

$sql2->execute([$id_ticket, $id_ticket]);
$tickets_parts = $sql2->fetchAll(PDO::FETCH_ASSOC);



$sql3 = $db->query("SELECT 
    part_id, 
    part_name, 
    measurement_unit, 
    unit_price,
    stock_quantity
FROM spare_parts 
WHERE is_active = 1 
ORDER BY part_name ASC;
");
$spare_parts = $sql3->fetchAll(PDO::FETCH_UNIQUE);



$stat = match ($ticket['status']) {
    'in_progress' => 'مسند الي فني',
    'completed'   => 'مكتمل',
    'pending'     => 'قيد الانتظار',
    'rejected'    => 'مرفوض',
    'working'     => 'جاري العمل الان',
    default       => '',
};


if ($_SERVER['REQUEST_METHOD'] === 'POST') :
    if (isset($_POST['add_part']) && isset($_POST['part_id']) && isset($_POST['quantity'])) {
        $part_id  = $_POST['part_id'];
        $quantity = (float) $_POST['quantity'];

        // 1. التأكد أن القطعة موجودة في المصفوفة وأن كميتها أكبر من 0
        if (!isset($spare_parts[$part_id]) || $spare_parts[$part_id]['stock_quantity'] <= 0) {
            $_SESSION['msg'] = "❌ عذراً، هذه القطعة غير متوفرة في المخزن حالياً.";
            $_SESSION['msg_type'] = 'error';
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        }

        $available_qty = (float) $spare_parts[$part_id]['stock_quantity'];

        // 2. التحقق إذا كانت الكمية المطلوبة أكبر من المتوفر بالمخزن
        if ($quantity > $available_qty) {
            $_SESSION['msg'] = "⚠️ الكمية المطلوبة غير متوفرة! الكمية المتاحة في المخزن هي: " . $available_qty . " " . $spare_parts[$part_id]['measurement_unit'] . " فقط.";
            $_SESSION['msg_type'] = 'error';
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        }

        // 3. إذا كانت الكمية المتاحة أكبر أو تساوي المطلوبة: ننفذ السحب والإضافة
        $unit_price  = $spare_parts[$part_id]['unit_price'];
        $total_price = round($unit_price * $quantity, 2);

        // أ) تسجيل القطعة في البلاغ
        $insert = $db->prepare("INSERT INTO ticket_parts (ticket_id, part_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
        $insert->execute([$id_ticket, $part_id, $quantity, $unit_price, $total_price]);

        // ب) إنقاص الكمية المسحوبة من جدول المخزن
        $update_stock = $db->prepare("UPDATE spare_parts SET stock_quantity = stock_quantity - ? WHERE part_id = ?");
        $update_stock->execute([$quantity, $part_id]);

        $_SESSION['msg'] = "تم تسجيل قطعة الغيار وخصمها من المخزن بنجاح ✅";
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    }


    if (isset($_POST['ticket_part_id']) && isset($_POST['delete_part'])) {
        $ticket_part_id = $_POST['ticket_part_id'];
        $part_type      = $_POST['part_type'] ?? 'stock';

        if ($part_type === 'custom') {
            $s = $db->prepare("DELETE FROM custom_ticket_parts WHERE custom_part_id = ? AND ticket_id = ?");
            $s->execute([$ticket_part_id, $id_ticket]);
        } else {
            // 1. جلب رقم القطعة والكمية قبل حذفها لإعادتها للمخزن
            $get_part = $db->prepare("SELECT part_id, quantity FROM ticket_parts WHERE id = ? AND ticket_id = ?");
            $get_part->execute([$ticket_part_id, $id_ticket]);
            $part_row = $get_part->fetch(PDO::FETCH_ASSOC);

            if ($part_row) {
                // 2. زيادة الكمية في جدول المخزن
                $restore_stock = $db->prepare("UPDATE spare_parts SET stock_quantity = stock_quantity + ? WHERE part_id = ?");
                $restore_stock->execute([$part_row['quantity'], $part_row['part_id']]);

                // 3. حذف السجل من البلاغ
                $s = $db->prepare("DELETE FROM ticket_parts WHERE id = ? AND ticket_id = ?");
                $s->execute([$ticket_part_id, $id_ticket]);
            }
        }

        $_SESSION['msg'] = "تم حذف قطعة الغيار وإعادة الكمية للمخزن بنجاح 🗑️";
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    }



    if (isset($_POST['complete_ticket'])) {
        include 'function.php';
        $image_2 = uploadImage('image_2', 'uploads/ticket_img/');
        if ($image_2 === null) {
            $image_2 = 'default.png';
        }

        $q = $db->prepare("UPDATE tickets 
            SET status = 'completed', 
                image_2 = ?, 
                completed_at = NOW(), 
                parts_cost = (
                    (SELECT COALESCE(SUM(total_price), 0) FROM ticket_parts WHERE ticket_id = ?) + 
                    (SELECT COALESCE(SUM(total_price), 0) FROM custom_ticket_parts WHERE ticket_id = ?)
                ),
                labor_cost = ROUND(
                    (GREATEST(60, COALESCE(TIMESTAMPDIFF(MINUTE, started_at, NOW()), 60)) / 60.0) * 
                    COALESCE((SELECT hourly_rate FROM users WHERE user_id = tickets.technician_id), 0), 
                2)
            WHERE ticket_id = ?
        ");

        $q->execute([$image_2, $id_ticket, $id_ticket, $id_ticket]);

        $_SESSION['msg'] = "تم إنهاء وتسليم البلاغ بنجاح! ✅";

        header("Refresh: 3; url=technician/dashboard.php");
    }



    if (isset($_POST['add_custom_part']) && !empty($_POST['custom_part_name']) && isset($_POST['custom_quantity']) && isset($_POST['price_value'])) {

        $custom_part_name = trim($_POST['custom_part_name']);
        $custom_unit      = trim($_POST['custom_unit']);
        $quantity         = (float) $_POST['custom_quantity'];
        $price_type       = $_POST['price_type'] ?? 'unit'; // 'unit' أو 'total'
        $price_value      = (float) $_POST['price_value'];

        if ($price_type === 'unit') {
            $unit_price  = $price_value;
            $total_price = round($unit_price * $quantity, 2);
        } else {
            $total_price = $price_value;
            $unit_price  = ($quantity > 0) ? round($total_price / $quantity, 2) : 0;
        }

        $insert_custom = $db->prepare("INSERT INTO custom_ticket_parts 
            (ticket_id, part_name, measurement_unit, quantity, unit_price, total_price) 
            VALUES (?, ?, ?, ?, ?, ?)");

        $insert_custom->execute([
            $id_ticket,
            $custom_part_name,
            $custom_unit,
            $quantity,
            $unit_price,
            $total_price
        ]);

        $_SESSION['msg'] = "تم إضافة القطعة اليدوية بنجاح ✅";
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    }


endif;



$link_css = "root_path.css";
$hide_nav = true;
include 'assets/includes/header.php';
?>


<div class="details-container">
    <?php if (isset($_SESSION['msg'])): ?>
        <?php
        $msg_class = (isset($_SESSION['msg_type']) && $_SESSION['msg_type'] === 'error') ? 'error-msg' : 'success-msg';
        ?>
        <p class="<?= $msg_class ?>"><?= $_SESSION['msg'] ?></p>
        <?php
        unset($_SESSION['msg'], $_SESSION['msg_type']);
        ?>
    <?php endif; ?>
    <!-- 1. الهيدر العلوي -->
    <div class="details-header">
        <div class="header-title">
            <h2>تفاصيل البلاغ #<?= $ticket['ticket_id'] ?></h2>
            <span class="badge-status status-working">
                <?= $stat ?? '' ?>
            </span>
        </div>
        <?php
        if ($_SESSION['role'] === 'technician') {
            $back_path = "technician/dashboard.php";
        } elseif ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'supervisor') {
            $back_path = "complete_tickets.php";
        }
        ?>
        <a href="<?php if (isset($back_path)) {
                        echo $back_path;
                    } ?>" class="btn-back">رجوع ←</a> <!-- ////////////////////////// -->
    </div>

    <!-- 2. بطاقة المعلومات الأساسية (تظهر للجميع) -->
    <div class="details-card">
        <h3>📋 بيانات البلاغ والموقع</h3>
        <div class="info-grid">
            <div class="info-item">
                <span class="label">نوع العطل:</span>
                <span class="value"><?= $ticket['category'] ?></span>
            </div>
            <div class="info-item">
                <span class="label">المبنى والوحدة:</span>
                <span class="value"> <?= $ticket['building_name'] ?> - <?= $ticket['unit_number'] ?></span>
            </div>
            <div class="info-item">
                <span class="label">اسم العميل:</span>
                <span class="value"> <?= $ticket['client_name'] ?></span>
            </div>
            <div class="info-item">
                <span class="label">هاتف العميل:</span>
                <span class="value"><a href="tel:<?= $ticket['contact_phone'] ?>" class="phone-link"><?= $ticket['contact_phone'] ?></a></span>
            </div>
            <div class="info-item">
                <span class="label">الفني المسؤول:</span>
                <span class="value"><?= $ticket['technician_name'] ?></span>
            </div>
            <div class="info-item">
                <span class="label">تاريخ البلاغ:</span>
                <span class="value"><?= $ticket['created_at'] ?></span>
            </div>
        </div>

        <div class="desc-box">
            <strong>وصف المشكلة:</strong>
            <p><?= $ticket['description'] ?></p>
        </div>
    </div>

    <!-- 3. قسم الصور (قبل وبعد الإصلاح) -->
    <div class="details-card">
        <h3>📸 صور البلاغ</h3>
        <div class="images-grid">
            <div class="image-box">
                <span class="img-label">صورة العطل (قبل الإصلاح)</span>
                <img src="uploads/ticket_img/<?= $ticket['image_1'] ?? "default.png"  ?>" alt="صورة قبل الإصلاح">
            </div>
            <div class="image-box">
                <span class="img-label">صورة العمل (بعد الإصلاح)</span>
                <img src="uploads/ticket_img/<?= $ticket['image_2'] ?? "default.png" ?>" alt="صورة بعد الإصلاح">
            </div>
        </div>
    </div>

    <!-- قسم قطع الغيار المستهلكة -->
    <div class="details-card parts-card">
        <h3>🔩 قطع الغيار المستهلكة</h3>

        <!-- 1. فورم إضافة قطعة (يظهر للفني فقط أثناء العمل) -->
        <?php if ($_SESSION['role'] === 'technician' && $ticket['status'] !== 'completed'): ?>
            <form action="" method="POST" class="add-part-form">
                <div class="part-input-group">
                    <label for="part_id">اختر القطعة</label>
                    <select id="part_id" name="part_id" required>
                        <option value="">-- اختر قطعة الغيار --</option>
                        <?php
                        foreach ($spare_parts as $id => $part):
                        ?>
                            <option value="<?= $id ?>" <?= ($part['stock_quantity'] <= 0) ? 'disabled' : '' ?>> <?= $part['part_name'] ?> (المتاح: <?= $part['stock_quantity'] ?> <?= $part['measurement_unit'] ?>)</option>
                        <?php

                        endforeach; ?>
                    </select>
                </div>

                <div class="qty-input-group">
                    <label for="quantity">الكمية</label>
                    <input type="number" id="quantity" name="quantity" step="0.01" min="0.01" placeholder="مثال: 2" required>
                </div>

                <button type="submit" name="add_part" class="btn-add-part">➕ إضافة</button>
            </form>

            <!-- قسم إضافة قطعة غير موجودة بالمخزن (يدوياً) -->


            <div class="custom-part-section">
                <h4 class="custom-part-title">✍️ إضافة قطعة خارجية / يدوية (غير مسجلة بالمخزن)</h4>

                <form action="" method="POST" class="custom-part-form">
                    <div class="custom-input-group name-col">
                        <label for="custom_part_name">اسم القطعة</label>
                        <input type="text" id="custom_part_name" name="custom_part_name" placeholder="مثال: كوع نحاس 3/4" required>
                    </div>

                    <div class="custom-input-group">
                        <label for="custom_unit">وحدة القياس</label>
                        <input type="text" id="custom_unit" name="custom_unit" placeholder="قطعة، متر، لفة..." required>
                    </div>

                    <div class="custom-input-group">
                        <label for="custom_quantity">الكمية</label>
                        <input type="number" id="custom_quantity" name="custom_quantity" step="0.01" min="0.01" placeholder="1" required>
                    </div>

                    <div class="custom-input-group">
                        <label for="price_type">طريقة التسعير</label>
                        <select id="price_type" name="price_type">
                            <option value="unit">سعر الوحدة الواحدة</option>
                            <option value="total">السعر الإجمالي للكمية</option>
                        </select>
                    </div>

                    <div class="custom-input-group">
                        <label for="price_value">المبلغ (ج.م)</label>
                        <input type="number" id="price_value" name="price_value" step="0.01" min="0" placeholder="0.00" required>
                    </div>

                    <div class="custom-btn-group">
                        <button type="submit" name="add_custom_part" class="btn-add-custom">➕ إضافة يدوية</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
        <!-- ///////////////////////////////////////////////////////////// -->
        <!-- 2. جدول القطع التي تم إضافتها للبلاغ -->
        <div class="parts-table-wrapper">
            <table class="parts-table">
                <thead>
                    <tr>
                        <th>اسم القطعة</th>
                        <th>الكمية</th>
                        <th>سعر الوحدة</th>
                        <th>الإجمالي</th>
                        <th>إجراء</th> <!-- هذا العمود يظهر للفني أثناء العمل فقط للحذف -->
                    </tr>
                </thead>
                <tbody>

                    <?php
                    $total = 0;
                    foreach ($tickets_parts as $ticket_part):
                        $total += $ticket_part['total_price'];
                    ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($ticket_part['part_name']) ?>
                                <?php if ($ticket_part['part_type'] === 'custom'): ?>
                                    <small style="color: #0284c7; font-weight: bold;">(يدوي)</small>
                                <?php endif; ?>
                            </td>
                            <td><?= $ticket_part['quantity'] ?> <?= $ticket_part['measurement_unit'] ?></td>
                            <td><?= $ticket_part['unit_price'] ?> ج.م</td>
                            <td><strong><?= $ticket_part['total_price'] ?> ج.م</strong></td>
                            <td>
                                <form action="" method="POST" style="margin: 0;">
                                    <input type="hidden" name="ticket_part_id" value="<?= $ticket_part['ticket_part_id'] ?>">
                                    <input type="hidden" name="part_type" value="<?= $ticket_part['part_type'] ?>">
                                    <button type="submit" name="delete_part" class="btn-delete-part" title="حذف القطعة">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    <?php
                    endforeach;
                    ?>

                </tbody>
                <tfoot>
                    <?php
                    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'supervisor'):
                    ?>
                        <tr>
                            <td colspan="3"><strong>إجمالي تكلفة قطع الغيار:</strong></td>
                            <td colspan="2"><strong class="parts-total-price"><?php if (isset($total)) {
                                                                                    echo $total;
                                                                                } ?> ج.م</strong></td>
                        </tr>
                    <?php endif; ?>
                </tfoot>
            </table>
        </div>
    </div>

    <?php

    if ($_SESSION['role'] === 'technician'):
    ?>
        <!-- 4. قسم خاص بالفني (يظهر للفني فقط أثناء العمل لإنهاء البلاغ) -->
        <div class="details-card action-card">
            <h3>🛠️ إنهاء وتسليم البلاغ</h3>
            <form action="" method="POST" enctype="multipart/form-data" class="finish-ticket-form">


                <div class="form-group">
                    <label for="image_2">صورة بعد الإصلاح (اختياري)</label>
                    <input type="file" id="image_2" name="image_2" accept="image/*">
                </div>

                <button type="submit" name="complete_ticket" class="btn-submit-finish">✅ تأكيد إنهاء وتسليم البلاغ</button>
            </form>
        </div>
    <?php endif;  ?>

    <?php

    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'supervisor'):
    ?>
        <!-- 5. قسم التكاليف والتقييم (يظهر للمشرف والأدمن للبلاغات المكتملة) -->
        <div class="details-card admin-summary-card">
            <h3>💰 ملخص التكلفة والتقييم</h3>
            <div class="cost-grid">
                <div class="cost-item">
                    <span>مدة العمل:</span>
                    <strong><?= round($ticket['work_duration_minutes'] / 60, 1) ?> ساعة</strong>
                </div>
                <div class="cost-item">
                    <span>تكلفة المصنعية:</span>
                    <strong><?= $ticket['labor_cost'] ?? 0 ?> ج.م</strong>
                </div>
                <div class="cost-item">
                    <span>تكلفة قطع الغيار:</span>
                    <strong><?= $ticket['parts_cost'] ?? 0 ?> ج.م</strong>
                </div>
                <div class="cost-item total-cost">
                    <span>الإجمالي النهائي:</span>
                    <strong><?= ($ticket['parts_cost'] ?? 0) + ($ticket['labor_cost'] ?? 0) ?> ج.م</strong>
                </div>
            </div>

            <div class="rating-summary">
                <strong>تقييم العميل للخدمة:</strong>
                <?php if ($ticket['rating']): ?>
                    <span class="stars"><?= str_repeat('⭐', $ticket['rating']) ?> (<?= $ticket['rating'] ?>/5)</span>
                <?php else: ?>
                    <span>لم يتم التقييم بعد</span>
                <?php endif; ?>

            </div>
        </div>
    <?php endif;  ?>
</div>

<?php
include 'assets/includes/footer.php';
