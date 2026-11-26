<?php
require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "admin") {
    header("Location: ../index.php");
    exit;
}

$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';



?>


<div class="container">
    <!-- ترويسة الصفحة -->
    <div class="page-header">
        <div>
            <h1>التقارير والإحصائيات</h1>
            <p>اختر نوع التقرير وحدد الفترة الزمنية لتنزيل ملف الإكسل مباشرة</p>
        </div>
        <a href="dashboard.php" class="back-btn">العودة للرئيسية</a>
    </div>

    <!-- بطاقات التقارير الثلاثة -->
    <div class="reports-grid">

        <!-- 1. التقرير اليومي -->
        <div class="report-card">
            <div>
                <div class="card-icon">📅</div>
                <h2>التقرير اليومي</h2>
                <p>استخراج تفاصيل البلاغات، المهام المنجزة، والمصروفات ليوم محدد.</p>
            </div>
            <form action="export_daily.php" method="GET">
                <div class="form-group">
                    <label for="daily_date">اختر اليوم:</label>
                    <input type="date" id="daily_date" name="date" required>
                </div>
                <button type="submit" class="download-btn">تنزيل التقرير اليومي (Excel)</button>
            </form>
        </div>

        <!-- 2. التقرير الشهري -->
        <div class="report-card featured">
            <div>
                <div class="card-icon">📊</div>
                <h2>التقرير الشهري</h2>
                <p>ملخص شامل لأداء المباني، إجمالي التكاليف، وإحصائيات الصيانة خلال شهر كامل.</p>
            </div>
            <form action="export_monthly.php" method="GET">
                <div class="form-group">
                    <label for="monthly_date">اختر الشهر والسنة:</label>
                    <input type="month" id="monthly_date" name="month" required>
                </div>
                <button type="submit" class="download-btn">تنزيل التقرير الشهري (Excel)</button>
            </form>
        </div>

        <!-- 3. التقرير السنوي -->
        <div class="report-card">
            <div>
                <div class="card-icon">📈</div>
                <h2>التقرير السنوي</h2>
                <p>تقرير ختامي سنوي يوضح المقارنات الشهرية والميزانية الإجمالية لجميع المباني.</p>
            </div>
            <form action="export_yearly.php" method="GET">
                <div class="form-group">
                    <label for="yearly_date">اختر السنة:</label>
                    <select id="yearly_date" name="year" required>
                        <option value="2026" selected>2026</option>
                        <option value="2025">2025</option>
                        <option value="2024">2024</option>
                    </select>
                </div>
                <button type="submit" class="download-btn">تنزيل التقرير السنوي (Excel)</button>
            </form>
        </div>

    </div>
</div>



<?php

include '../assets/includes/footer.php';
