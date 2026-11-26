<?php
include 'export_daily.php';

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title>تقرير الصيانة اليومي</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            direction: rtl;
            color: #1a233a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        /* 1. ترويسة التقرير والشعار (مطابقة للصورة الأولى) */
        .top-banner {
            background-color: #ffffff;
            border-bottom: 3px solid #c59d5f;
        }

        .top-banner td {
            border: none;
            padding: 15px 10px;
            vertical-align: middle;
        }

        .banner-title {
            font-size: 24px;
            font-weight: bold;
            color: #13253a;
            text-align: right;
            margin: 0;
        }

        .banner-date {
            font-size: 14px;
            color: #334155;
            text-align: right;
            padding-top: 6px;
        }

        .banner-logo {
            text-align: left;
        }

        /* 2. بطاقات الإحصائيات العلوية مع الفواصل البيضاء */
        .kpi-table th,
        .kpi-table td {
            border-left: 4px solid #ffffff;
            border-right: 4px solid #ffffff;
            text-align: center;
        }

        .kpi-header-navy {
            background-color: #162238;
            color: #ffffff;
            font-weight: bold;
            font-size: 13px;
            padding: 10px;
            border-bottom: 1px solid #2c3e5e;
        }

        .kpi-val-gold {
            background-color: #c29b57;
            color: #ffffff;
            font-weight: bold;
            font-size: 18px;
            padding: 14px;
        }

        .kpi-val-navy {
            background-color: #1d2b44;
            color: #ffffff;
            font-weight: bold;
            font-size: 18px;
            padding: 14px;
        }

        /* 3. الجدول الرئيسي */
        .main-table th {
            background-color: #162238;
            color: #ffffff;
            font-weight: bold;
            font-size: 13px;
            padding: 12px 8px;
            text-align: center;
            border: 1px solid #cbd5e1;
        }

        .main-table td {
            padding: 10px 8px;
            text-align: center;
            font-size: 13px;
            border: 1px solid #cbd5e1;
            color: #1e293b;
        }

        .row-even {
            background-color: #f8fafc;
        }

        .total-row td {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #162238;
            border-top: 2px solid #c59d5f;
            padding: 12px 8px;
        }

        /* 4. تذييل التوقيعات */
        .footer-table td {
            border: none;
            text-align: center;
            padding-top: 30px;
            font-weight: bold;
            font-size: 14px;
            color: #162238;
        }
    </style>
</head>

<body>

    <!-- 1. ترويسة التقرير والشعار -->
    <table class="top-banner">
        <tr>
            <td colspan="6" style="text-align: right;">
                <div class="banner-title">تقرير الصيانة اليومي</div>
                <div class="banner-date">التاريخ: <?= $date ?></div>
            </td>
            <td colspan="3" class="banner-logo">
                <!-- تأكد من وضع المسار الصحيح أو الرابط الكامل للصورة لكي تظهر في الإكسل -->
                <img src="<?= $path_img_logo ?>" alt="Al-Manshawy Logo" width="130">
            </td>
        </tr>
    </table>

    <!-- 2. بطاقات الملخص والإحصائيات بالفواصل -->
    <table class="kpi-table">
        <tr>
            <td colspan="2" class="kpi-header-navy">إجمالي البلاغات المستلمة</td>
            <td class="kpi-header-navy">البلاغات المكتملة</td>
            <td colspan="3" class="kpi-header-navy">البلاغات قيد التنفيذ</td>
            <td colspan="3" class="kpi-header-navy">إجمالي التكلفة اليومية</td>
        </tr>
        <tr>
            <td colspan="2" class="kpi-val-gold"><?= $total_tickets ?></td>
            <td class="kpi-val-navy"><?= $completed_tickets ?></td>
            <td colspan="3" class="kpi-val-navy"><?= $in_progress_tickets ?></td>
            <td colspan="3" class="kpi-val-gold"><?= number_format($total_cost) ?> جنيه</td>
        </tr>
    </table>

    <!-- 3. جدول تفاصيل البلاغات -->
    <table class="main-table">
        <thead>
            <tr>
                <th>رقم البلاغ</th>
                <th>المبنى / الوحدة</th>
                <th>نوع العطل</th>
                <th>اسم الفني</th>
                <th>قطع الغيار المستخدمة</th>
                <th>تكلفة القطع</th>
                <th>المصنعية</th>
                <th>الإجمالي</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tickets as $index => $ticket): ?>
                <tr class="<?= ($index % 2 == 1) ? 'row-even' : '' ?>">
                    <td>#<?= $ticket['ticket_id'] ?></td>
                    <td><?= $ticket['unit_number'] . " - " . $ticket['building_name'] ?></td>
                    <td><?= $ticket['category'] ?></td>
                    <td><?= $ticket['user_name'] ?? 'غير محدد' ?></td>
                    <td><?= $ticket['parts_names'] ?? "--" ?></td>
                    <td><?= $ticket['parts_cost'] ?? "0" ?></td>
                    <td><?= $ticket['labor_cost'] ?? "0" ?></td>
                    <td><?= ($ticket['labor_cost'] + $ticket['parts_cost']) ?></td>
                    <td><?= $ticket['status'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="7">الإجمالي الكلي لتكاليف اليوم</td>
                <td><?= number_format($total_cost) ?> جنيه</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <!-- 4. أماكن التوقيع والاعتماد -->
    <table class="footer-table">
        <tr>
            <td colspan="3">توقيع مشرف الصيانة<br><br>........................</td>
            <td colspan="3">توقيع المحاسب<br><br>........................</td>
            <td colspan="3">اعتماد مدير الإدارة<br><br>........................</td>
        </tr>
    </table>

</body>

</html>