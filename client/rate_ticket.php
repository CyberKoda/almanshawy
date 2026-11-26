<?php
require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] != "client") {
    header("Location: ../index.php");
    exit;
}



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticket_id = $_POST['ticket_id'];

    if (isset($_POST['rate_btn'])) {
        $rating = $_POST['rating'];
        $UPDATE = $db->prepare('UPDATE tickets SET rating = ? WHERE ticket_id = ? AND client_id = ?');

        if ($UPDATE->execute([$rating, $ticket_id, $_SESSION['user_id']])) {
            $msg = "✅✅ تم إرسال تقييمك بنجاح!";
            $color = "green";
        } else {
            $msg = "❌ حدث خطأ أثناء حفظ التقييم.";
            $color = "red";
        }
    } elseif (isset($_POST['cancel_btn'])) {
        $CANCEL = $db->prepare("UPDATE tickets SET status = 'rejected', reject_reason = 'تم الإلغاء من قبل العميل', rejected_at = NOW() WHERE ticket_id = ? AND client_id = ? AND status IN ('pending', 'in_progress')");

        if ($CANCEL->execute([$ticket_id, $_SESSION['user_id']])) {
            $msg = "✅ تم إلغاء البلاغ بنجاح.";
            $color = "green";
        } else {
            $msg = "❌ تعذر إلغاء البلاغ.";
            $color = "red";
        }
    }
}



$sql = $db->prepare("
    SELECT 
        tickets.*, 
        users.user_name AS technician_name 
    FROM tickets 
    LEFT JOIN users ON tickets.technician_id = users.user_id 
    WHERE tickets.client_id = ? 
    ORDER BY tickets.created_at DESC
");


$sql->execute([$_SESSION['user_id']]);
$user_tickets = $sql->fetchAll(PDO::FETCH_ASSOC);




$link_css = "client.css";
$hide_nav = true;
include '../assets/includes/header.php';
?>



<div class="records-container">
    <div class="records-header">
        <h2>سجل وتقييم البلاغات</h2>
        <a href="dashboard.php" class="btn-back">رجوع للرئيسية</a>
    </div>

    <!-- مكان عرض رسائل النجاح أو الخطأ عند التقييم -->
    <?php if (isset($msg)): ?>
        <p style=" font-weight: bold; margin-bottom: 10px; color:<?php if (isset($color)) {
                                                                        echo $color;
                                                                    }   ?>;" class="form-msg"><?= $msg ?></p>
    <?php endif; ?>

    <div class="tickets-list">

        <?php

        foreach ($user_tickets as $user_ticket) {
        ?>
            <!-- مثال لكرت بلاغ واحد (سيتم تكراره بـ foreach لاحقاً) -->
            <div class="ticket-item">
                <div class="ticket-top">
                    <span class="ticket-id">بلاغ #<?= $user_ticket['ticket_id'] ?></span>
                    <span class="ticket-status status-<?= $user_ticket['status'] ?>"><?= $user_ticket['status'] ?></span>

                </div>

                <div class="ticket-body">
                    <p><strong>نوع العطل:</strong> <?= $user_ticket['category'] ?></p>


                    <?php
                    if ($user_ticket['status'] == 'in_progress' || $user_ticket['status'] == 'working' || $user_ticket['status'] == 'completed') {


                    ?>
                        <p><strong>الفني المختص:</strong> <?= $user_ticket['technician_name'] ?? 'لم يتم تعيين فني '  ?></p>

                    <?php } ?>







                    <p><strong>التفاصيل:</strong> <?= htmlspecialchars($user_ticket['description'], ENT_QUOTES, 'UTF-8') ?></p>

                    <p><strong>تاريخ البلاغ:</strong> <?= $user_ticket['created_at'] ?></p>




                    <?php if ($user_ticket['status'] == 'rejected'): ?>
                        <p class="reject-reason"><strong>سبب الرفض:</strong> <?= htmlspecialchars($user_ticket['reject_reason'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>





                </div>
                <?php
                if ($user_ticket['status'] == 'completed') {
                    if ($user_ticket['rating'] === null) {


                ?>
                        <div class="ticket-rating-box">
                            <form action="" method="POST" class="rating-form">
                                <input type="hidden" name="ticket_id" value="<?= $user_ticket['ticket_id'] ?>">
                                <label>تقييم الخدمة:</label>
                                <select name="rating" required>
                                    <option value="">-- اختر التقييم --</option>
                                    <option value="5">⭐⭐⭐⭐⭐ ممتاز (5)</option>
                                    <option value="4">⭐⭐⭐⭐ جيد جداً (4)</option>
                                    <option value="3">⭐⭐⭐ جيد (3)</option>
                                    <option value="2">⭐⭐ مقبول (2)</option>
                                    <option value="1">⭐ سيء (1)</option>
                                </select>
                                <button type="submit" name="rate_btn" class="btn-rate">إرسال التقييم</button>
                            </form>
                        </div>

                    <?php
                    } else {
                    ?>
                        <p class="rated-text">
                            <strong>تقييمك للخدمة:</strong>
                            <?= str_repeat('⭐', $user_ticket['rating']) ?> (<?= $user_ticket['rating'] ?>/5)
                        </p>



                    <?php

                    }





                    ?>
                <?php
                }
                ?>


                <?php if ($user_ticket['status'] == 'pending' || $user_ticket['status'] == 'in_progress'): ?>
                    <div class="ticket-rating-box">
                        <form action="" method="POST">
                            <input type="hidden" name="ticket_id" value="<?= $user_ticket['ticket_id'] ?>">
                            <button type="submit" name="cancel_btn" class="btn-cancel">❌ إلغاء البلاغ</button>
                        </form>
                    </div>
                <?php endif; ?>



            </div>

        <?php
        }
        ?>
    </div>
</div>





<?php
include '../assets/includes/footer.php';

?>