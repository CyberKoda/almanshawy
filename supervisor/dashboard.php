<?php

require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "supervisor") {
    header("Location: ../index.php");
    exit;
}

$supervisor_id = $_SESSION['user_id'];
$supervisor_role = $_SESSION['role'];
$supervisor_name = $_SESSION['user_name'];


// 2. جلب حالات البلاغات التابعة لمباني وتخصص هذا المشرف فقط
$stmt_tickets = $db->prepare("
    SELECT t.status 
    FROM tickets t
    JOIN supervisor_buildings sb ON t.building_id = sb.building_id
    WHERE sb.supervisor_id = ?
");
$stmt_tickets->execute([$supervisor_id]);
$all_tickets = $stmt_tickets->fetchAll(PDO::FETCH_ASSOC);

// 3. تهيئة المتغيرات الثلاثة وحساب عدد كل حالة
$pending_count = 0;
$in_progress_count = 0;
$completed_count = 0;
$working_count = 0;
$rejected_count = 0;


foreach ($all_tickets as $t) {
    if ($t['status'] === 'pending') {
        $pending_count++;
    } elseif ($t['status'] === 'in_progress') {
        $in_progress_count++;
    } elseif ($t['status'] === 'completed') {
        $completed_count++;
    } elseif ($t['status'] === 'working') {
        $working_count++;
    } elseif ($t['status'] === 'rejected') {
        $rejected_count++;
    }
}

$link_css = "supervisor.css";
$hide_nav = true;
include '../assets/includes/header.php';

?>


<div class="dashboard-container">
    <div class="welcome-banner">
        <h1><?= "أ/" . htmlspecialchars($supervisor_name) ?></h1>
        <h2>مرحباً بك في لوحة تحكم المشرف</h2>
        <p>متابعة البلاغات الواردة وتوزيع المهام على الفنيين</p>
    </div>

    <!-- إحصائيات سريعة لمباني المشرف -->
    <div class="stats-grid">
        <div class="stat-card stat-pending">
            <span class="stat-number"><?= $pending_count ?></span>
            <span class="stat-label">بلاغات جديدة بانتظار التوجيه</span>
        </div>

        <div class="stat-card stat-progress">
            <span class="stat-number"><?= ($in_progress_count + $working_count) ?></span>
            <span class="stat-label">بلاغات جاري تنفيذها</span>
        </div>

        <div class="stat-card stat-completed">
            <span class="stat-number"><?= $completed_count ?></span>
            <span class="stat-label">بلاغات مكتملة</span>
        </div>

        <div class="stat-card stat-completed">
            <span class="stat-number"><?= $rejected_count ?></span>
            <span class="stat-label">بلاغات مرفوضة</span>
        </div>
    </div>

    <!-- بطاقات المهام والصفحات -->
    <div class="cards-grid">
        <a href="../assign_ticket.php" class="dash-card">
            <div class="card-icon">📥</div>
            <h3>البلاغات الجديدة</h3>
            <p>مراجعة البلاغات الواردة وتعيين الفني المناسب أو رفض البلاغ</p>
        </a>

        <a href="../active_tickets.php" class="dash-card">
            <div class="card-icon">🛠️</div>
            <h3>متابعة البلاغات الجارية</h3>
            <p>مراقبة حالة البلاغات المسندة للفنيين وتفاصيل التنفيذ</p>
        </a>

        <a href="../complete_tickets.php" class="dash-card">
            <div class="card-icon">✅</div>
            <h3>سجل البلاغات المكتملة</h3>
            <p>عرض البلاغات المنتهية وتقييمات العملاء وتكاليف الصيانة</p>
        </a>
        <a href="../rejected_ticket.php" class="dash-card">
            <div class="card-icon">❌</div>
            <h3>سجل البلاغات المرفوضة</h3>
            <p>عرض البلاغات المرفوضة وسبب رفضها </p>
        </a>
        <a href="../edit_profile.php" class="dash-card">
            <div class="card-icon">⚙️</div>
            <h3>إعدادات الحساب</h3>
            <p>تعديل البيانات الشخصية وكلمة المرور</p>
        </a>
    </div>
</div>


<?php
include '../assets/includes/footer.php';
