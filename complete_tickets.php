<?php

require_once 'assets/includes/condb.php';

if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "supervisor" && $_SESSION["role"] !=  "admin") {
    header("Location: index.php");
    exit;
}






if ($_SESSION['role'] === 'admin') {
    // الأدمن يرى جميع البلاغات الجديدة
    $sql = $db->query("
        SELECT 
            tickets.*,
            client.user_name AS client_name,
            tech.user_name AS technician_name,
            tech.user_number,
            tech.hourly_rate,
            buildings.building_name
        FROM tickets
        LEFT JOIN users AS client ON tickets.client_id = client.user_id
        LEFT JOIN users AS tech ON tickets.technician_id = tech.user_id
        LEFT JOIN buildings ON tickets.building_id = buildings.building_id
        WHERE tickets.status = 'completed'

        ORDER BY tickets.ticket_id DESC
    ");
    $tickets = $sql->fetchAll(PDO::FETCH_ASSOC);
} else {
    // المشرف يرى بلاغات تخصصه ومبانيه فقط

    $sql = $db->prepare("
        SELECT 
            tickets.*,
            client.user_name AS client_name,
            tech.user_name AS technician_name,
             tech.user_number,
            tech.hourly_rate,
            buildings.building_name
        FROM tickets
        LEFT JOIN users AS client ON tickets.client_id = client.user_id
        LEFT JOIN users AS tech ON tickets.technician_id = tech.user_id
        LEFT JOIN buildings ON tickets.building_id = buildings.building_id
        JOIN supervisor_buildings sb ON tickets.building_id = sb.building_id
        WHERE tickets.status = 'completed'
          AND sb.supervisor_id = ? 
          
        ORDER BY tickets.ticket_id DESC
    ");
    $sql->execute([$_SESSION['user_id']]);
    $tickets = $sql->fetchAll(PDO::FETCH_ASSOC);
}


$tech_sql = $db->query("SELECT * FROM users WHERE role = 'technician'");

$techs = $tech_sql->fetchAll(PDO::FETCH_ASSOC);
$link_css = "root_path.css";
$hide_nav = true;
include 'assets/includes/header.php';
?>



<main class="main-content">
    <div class="tickets-container">


        <div class="page-header">
            <h2>متابعة البلاغات المكتمله</h2>



            <a href="<?= $_SESSION["role"] ?>/dashboard.php" class="btn-back">رجوع &#8592;</a>
        </div>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="tickets-nav-tabs">
                <a href="assign_ticket.php" class="tab-btn">📥 البلاغات الجديدة</a>
                <a href="active_tickets.php" class="tab-btn">🛠️ البلاغات الجارية</a>
                <a href="complete_tickets.php" class="tab-btn">✅ البلاغات المكتملة</a>
                <a href="rejected_ticket.php" class="tab-btn">❌ البلاغات المرفوضة</a>
            </div>
        <?php endif; ?>
        <?php if (isset($msg)):
            if ($msg != null) {
        ?>
                <p class="success-msg"><?= $msg ?> ✅✅</p>
        <?php
                $msg = null;
            }
        endif; ?>

        <div class="tickets-grid">
            <?php
            foreach ($tickets as $ticket):
            ?>
                <!-- بداية كارت البلاغ الواحد -->
                <div class="ticket-card">

                    <div class="ticket-header">
                        <span class="ticket-id"><?= $ticket['ticket_id'] ?></span>
                        <?php
                        if ($ticket['status'] == 'pending') {
                            $status_text  = 'قيد الانتظار';
                            $status_class = 'status-pending';
                        } elseif ($ticket['status'] == 'in_progress') {
                            $status_text  = 'مسند لفني';
                            $status_class = 'status-progress';
                        } elseif ($ticket['status'] == 'working') {
                            $status_text  = 'جاري العمل الآن';
                            $status_class = 'status-progress';
                        } elseif ($ticket['status'] == 'completed') {
                            $status_text  = 'مكتمل';
                            $status_class = 'status-completed';
                        } elseif ($ticket['status'] == 'rejected') {
                            $status_text  = 'مرفوض';
                            $status_class = 'status-rejected';
                        }
                        ?>

                        <span class="ticket-status <?= $status_class ?>"><?= $status_text ?></span>


                    </div>

                    <div class="ticket-image-box">
                        <img src="<?php if ($ticket['image_1'] != null) {
                                        echo "uploads/ticket_img/" . $ticket['image_1'];
                                    } else {
                                        echo "uploads/ticket_img/default.png";
                                    }  ?>" alt="صورة البلاغ">
                        <span class="ticket-category-badge"> <?= $ticket['category'] ?></span>
                    </div>

                    <div class="ticket-body">
                        <div class="ticket-info-row">

                            <span><strong>المبنى / الوحدة:</strong> <?= $ticket['building_name'] ?> <?= $ticket['unit_number'] ?></span>
                        </div>

                        <div class="ticket-info-row">
                            <span><strong>رقم العميل:</strong> <?= $ticket['contact_phone'] ?></span>
                            <span><strong>العميل:</strong> <?= $ticket['client_name'] ?></span>
                        </div>

                        <div class="ticket-info-row">
                            <!--  -->
                            <span><strong>الفني المسند:</strong> <?php
                                                                    if ($ticket['technician_id'] != null) {
                                                                        echo $ticket['technician_name'];
                                                                    } else {
                                                                        echo "لم يتم اختيار فني بعد";
                                                                    }

                                                                    ?>
                            </span>
                            <span><strong>التقييم:</strong><?php
                                                            if ($ticket['rating'] != null) {
                                                                echo "⭐ 5/" . $ticket['rating'];
                                                            } else {
                                                                echo "لم يتم التقييم بعد";
                                                            }

                                                            ?> </span>
                        </div>

                        <div class="ticket-desc">
                            <?= $ticket['description'] ?>
                        </div>


                        <?php
                        if ($ticket['reject_reason'] != null) {

                        ?>
                            <div class="ticket-reject-box">
                                <strong>سبب الرفض:</strong>
                                <?= $ticket['reject_reason'] ?>
                            </div>
                        <?php
                        }
                        ?>
                    </div>

                    <div class="ticket-footer">
                        <?php
                        if ($ticket['status'] == "completed") {

                        ?>
                            <span class="ticket-cost">التكلفة:
                                <?= (float)$ticket['labor_cost'] + $ticket['parts_cost'] ?> ج.م

                            </span>

                        <?php
                        }
                        ?>

                        <span>
                            <?= "وقت الابلاغ: " . $ticket['created_at'] ?>

                        </span>
                    </div>

                    <div class="ticket-contact-box">
                        <a href="tel:<?= $ticket['user_number'] ?>" class="btn-contact btn-tech">
                            📞 تواصل مع الفني
                        </a>
                        <a href="tel:<?= $ticket['contact_phone'] ?>" class="btn-contact btn-client">
                            📱 تواصل مع العميل
                        </a>
                    </div>

                    <div class="ticket-cost-bar">

                        <a href="detelse_tickets.php?id=<?= $ticket['ticket_id'] ?>" class="btn-details">
                            📄 التفاصيل
                        </a>
                    </div>

                </div>
                <!-- نهاية كارت البلاغ الواحد -->
            <?php
            endforeach;
            ?>
        </div>
    </div>
</main>






<?php
include 'assets/includes/footer.php';
