<?php

require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "technician") {
    header("Location: ../index.php");
    exit;
}


$technician_id = $_SESSION['user_id'];
$technician_role = $_SESSION['role'];
$technician_name = $_SESSION['user_name'];

$technician_specialty = $_SESSION['specialty'];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_task = $_POST['start-task'];
    $update_sql =  $db->prepare("UPDATE tickets 
SET status = 'working', 
    started_at = NOW() 
WHERE ticket_id = ? 
  AND technician_id = ?
");
    $update_sql->execute([$start_task, $technician_id]);
}



$sql = $db->prepare("SELECT 
    tickets.*,
    client.user_name AS client_name,
    buildings.building_name
FROM tickets
LEFT JOIN users AS client ON tickets.client_id = client.user_id
LEFT JOIN buildings ON tickets.building_id = buildings.building_id
WHERE tickets.technician_id = ? 
  AND tickets.status IN ('in_progress', 'working', 'completed')
ORDER BY tickets.ticket_id DESC
");
$sql->execute([$technician_id]);
$tickets = $sql->fetchAll(PDO::FETCH_ASSOC);
$in_progress_count = 0;
$working_count = 0;
$completed_count = 0;
foreach ($tickets as $ticket) {
    if ($ticket['status'] === 'in_progress') {
        $in_progress_count++;
    } elseif ($ticket['status'] === 'working') {
        $working_count++;
    } elseif ($ticket['status'] === 'completed') {
        $completed_count++;
    }
}

$link_css = "technician.css";
$hide_nav = true;
include '../assets/includes/header.php';
?>

<div class="tech-dashboard">
    <!-- 1. شريط الترحيب وزر الإعدادات -->
    <div class="tech-header">
        <div class="tech-info">
            <h1>أهلاً، <?= $technician_name ?></h1>
            <span class="tech-badge">تخصص: <?= $technician_specialty ?></span>
        </div>
        <a href="../edit_profile.php" class="btn-settings">⚙️ إعدادات الحساب</a>
    </div>

    <!-- 2. شريط الإحصائيات السريعة -->
    <div class="tech-stats">
        <div class="stat-box stat-new">
            <span class="stat-num"><?= $in_progress_count ?></span>
            <span class="stat-title">مهام جديدة</span>
        </div>
        <div class="stat-box stat-working">
            <span class="stat-num"><?= $working_count ?></span>
            <span class="stat-title">جاري العمل عليها</span>
        </div>
        <div class="stat-box stat-done">
            <span class="stat-num"><?= $completed_count ?></span>
            <span class="stat-title">مهام مكتملة</span>
        </div>
    </div>

    <h2 class="section-title">المهام الحالية</h2>

    <div class="tasks-list">
        <!-- مثال لمهمة جديدة (بانتظار البدء) -->

        <?php
        foreach ($tickets as $ticket):
            if ($ticket['status'] === 'in_progress') {
        ?>

                <div class="task-card">
                    <div class="task-top">
                        <span class="task-id">بلاغ #<?= $ticket['ticket_id'] ?></span>
                        <span class="task-status status-new">مهمة جديدة</span>
                    </div>

                    <div class="task-details">
                        <p><strong>المكان:</strong> <?= $ticket['building_name'] . " - " . $ticket['unit_number']  ?> </p>
                        <p><strong>العميل:</strong> <?= $ticket['client_name']  . " (" . $ticket['contact_phone'] . ")" ?> </p>
                        <p><strong>العطل:</strong> <?= $ticket['description'] ?></p>
                    </div>

                    <div class="task-actions">
                        <a href="tel:<?= $ticket['contact_phone'] ?>" class="btn-call">📞 اتصال بالعميل</a>
                        <form action="" method="POST" style="flex: 1;">
                            <input type="hidden" name="start-task" value="<?= $ticket['ticket_id'] ?>">
                            <button type="submit" class="btn-start">▶️ بدء العمل</button>
                        </form>
                    </div>
                </div>
            <?php } elseif ($ticket['status'] === 'working') { ?>
                <!-- مثال لمهمة جاري العمل عليها (تحتاج إنهاء وتكلفة) -->
                <div class="task-card">
                    <div class="task-top">
                        <span class="task-id">بلاغ #<?= $ticket['ticket_id'] ?></span>
                        <span class="task-status status-working">جاري العمل الآن</span>
                    </div>

                    <div class="task-details">
                        <p><strong>المكان:</strong> <?= $ticket['building_name'] . " - " . $ticket['unit_number']  ?> </p>
                        <p><strong>العميل:</strong> <?= $ticket['client_name']  . " (" . $ticket['contact_phone'] . ")" ?> </p>
                        <p><strong>العطل:</strong> </strong> <?= $ticket['description'] ?></p>
                    </div>

                    <a href="../detelse_tickets.php?id=<?= $ticket['ticket_id'] ?>" class="btn-finish" style="display: block; text-align: center; text-decoration: none; margin-top: 15px;">
                        فتح البلاغ
                    </a>

                </div>
        <?php }
        endforeach; ?>
    </div>
</div>

<?php
include '../assets/includes/footer.php';
