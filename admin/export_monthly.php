<?php
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

require_once '../assets/includes/condb.php';

if (!isset($_SESSION['user_id']) || $_SESSION["role"] != "admin") {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['month']) || empty($_GET['month'])) {
    echo "يجب عليك اختيار الشهر والسنة";
    die();
}

$month = $_GET['month']; // مثال: 2026-11
$path_img_logo = "../assets/img/logo.jpg";

// تحويل رقم الشهر إلى اسم عربي للعرض في الترويسة
$arabic_months = [
    '01' => 'يناير',
    '02' => 'فبراير',
    '03' => 'مارس',
    '04' => 'أبريل',
    '05' => 'مايو',
    '06' => 'يونيو',
    '07' => 'يوليو',
    '08' => 'أغسطس',
    '09' => 'سبتمبر',
    '10' => 'أكتوبر',
    '11' => 'نوفمبر',
    '12' => 'ديسمبر'
];
$date_parts = explode('-', $month);
$year_str = $date_parts[0] ?? '';
$month_num = $date_parts[1] ?? '';
$month_arabic_name = ($arabic_months[$month_num] ?? '') . ' ' . $year_str;

// 1. استعلام الإجماليات المالية للبلاغات المكتملة فقط (completed)
$sql_totals = $db->prepare("
    SELECT 
        COALESCE(SUM(parts_cost), 0) AS total_parts,
        COALESCE(SUM(labor_cost), 0) AS total_labor,
        COALESCE(SUM(COALESCE(parts_cost, 0) + COALESCE(labor_cost, 0)), 0) AS grand_total
    FROM tickets 
    WHERE DATE_FORMAT(created_at, '%Y-%m') = ? AND status = 'completed'
");
$sql_totals->execute([$month]);
$totals = $sql_totals->fetch(PDO::FETCH_ASSOC);

$total_parts = $totals['total_parts'];
$total_labor = $totals['total_labor'];
$grand_total = $totals['grand_total'];

// 2. استعلام توزيع المصروفات حسب المبنى (المكتملة فقط)
$sql_buildings = $db->prepare("
    SELECT 
        buildings.building_name,
        COALESCE(SUM(COALESCE(tickets.parts_cost, 0) + COALESCE(tickets.labor_cost, 0)), 0) AS building_total
    FROM tickets
    INNER JOIN buildings ON tickets.building_id = buildings.building_id
    WHERE DATE_FORMAT(tickets.created_at, '%Y-%m') = ? AND tickets.status = 'completed'
    GROUP BY tickets.building_id, buildings.building_name
    ORDER BY building_total DESC
");
$sql_buildings->execute([$month]);
$buildings_data = $sql_buildings->fetchAll(PDO::FETCH_ASSOC);

// 3. استعلام توزيع المصروفات حسب نوع العطل (المكتملة فقط)
$sql_categories = $db->prepare("
    SELECT 
        category,
        COALESCE(SUM(COALESCE(parts_cost, 0) + COALESCE(labor_cost, 0)), 0) AS category_total
    FROM tickets
    WHERE DATE_FORMAT(created_at, '%Y-%m') = ? AND status = 'completed'
    GROUP BY category
    ORDER BY category_total DESC
");
$sql_categories->execute([$month]);
$categories_data = $sql_categories->fetchAll(PDO::FETCH_ASSOC);

// 4. استعلام تقرير أداء الفنيين الشهري (الفرق بين in_progress_at و completed_at)
$sql_techs = $db->prepare("
    SELECT 
        users.user_name,
        COUNT(tickets.ticket_id) AS completed_count,
        AVG(TIMESTAMPDIFF(MINUTE, tickets.in_progress_at, tickets.completed_at)) AS avg_minutes,
        AVG(tickets.rating) AS avg_rating,
        COALESCE(SUM(COALESCE(tickets.parts_cost, 0) + COALESCE(tickets.labor_cost, 0)), 0) AS tech_total_cost
    FROM tickets
    INNER JOIN users ON tickets.technician_id = users.user_id
    WHERE DATE_FORMAT(tickets.created_at, '%Y-%m') = ? AND tickets.status = 'completed'
    GROUP BY tickets.technician_id, users.user_name
    ORDER BY completed_count DESC
");
$sql_techs->execute([$month]);
$techs_data = $sql_techs->fetchAll(PDO::FETCH_ASSOC);

function formatDurationArabic($minutes)
{
    if ($minutes === null || $minutes <= 0) return 'غير محدد';
    $minutes = round($minutes);
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;

    $parts = [];
    if ($hours == 1) $parts[] = 'ساعة';
    elseif ($hours == 2) $parts[] = 'ساعتين';
    elseif ($hours >= 3 && $hours <= 10) $parts[] = $hours . ' ساعات';
    elseif ($hours > 10) $parts[] = $hours . ' ساعة';

    if ($mins > 0) $parts[] = $mins . ' دقيقة';
    return !empty($parts) ? implode(' و ', $parts) : 'أقل من دقيقة';
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setRightToLeft(true);
$sheet->setShowGridlines(true);
$spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);

// عمود A كهامش أيمن لتوسيط التقرير في الشاشة
$sheet->getColumnDimension('A')->setWidth(12);

// 1. ترويسة التقرير والشعار (من B إلى J)
$sheet->mergeCells('B1:G1');
$sheet->mergeCells('B2:G2');
$sheet->mergeCells('H1:J2');

$sheet->setCellValue('B1', 'التقرير الشهري للصيانة والمصروفات');
$sheet->setCellValue('B2', 'الشهر: ' . $month_arabic_name . ' (' . $month . ')');

$sheet->getRowDimension(1)->setRowHeight(32);
$sheet->getRowDimension(2)->setRowHeight(24);

$sheet->getStyle('B1')->applyFromArray([
    'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => '13253A']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER]
]);
$sheet->getStyle('B2')->applyFromArray([
    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '334155']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER]
]);
$sheet->getStyle('B2:J2')->applyFromArray([
    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => 'C59D5F']]]
]);

if (!empty($path_img_logo) && file_exists($path_img_logo)) {
    $drawing = new Drawing();
    $drawing->setName('Logo');
    $drawing->setPath($path_img_logo);
    $drawing->setHeight(50);
    $drawing->setCoordinates('J1');
    $drawing->setOffsetX(15);
    $drawing->setOffsetY(4);
    $drawing->setWorksheet($sheet);
}

$sheet->getRowDimension(3)->setRowHeight(15);

// 2. بطاقات الإجماليات الثلاث (ألوان كحلية وذهبية قوية مع نص أبيض)
$sheet->mergeCells('B4:D4');
$sheet->mergeCells('B5:D5');
$sheet->mergeCells('E4:G4');
$sheet->mergeCells('E5:G5');
$sheet->mergeCells('H4:J4');
$sheet->mergeCells('H5:J5');

$sheet->setCellValue('B4', 'إجمالي تكلفة قطع الغيار');
$sheet->setCellValue('E4', 'إجمالي المصنعيات والأجور');
$sheet->setCellValue('H4', 'الإجمالي الكلي للمصروفات');

$sheet->setCellValue('B5', number_format($total_parts) . ' جنيه');
$sheet->setCellValue('E5', number_format($total_labor) . ' جنيه');
$sheet->setCellValue('H5', number_format($grand_total) . ' جنيه');

$sheet->getRowDimension(4)->setRowHeight(28);
$sheet->getRowDimension(5)->setRowHeight(36);

$sheet->getStyle('B4:J4')->applyFromArray([
    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '162238']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => [
        'left' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FFFFFF']],
        'right' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FFFFFF']],
        'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '2C3E5E']]
    ]
]);

$kpiGoldStyle = [
    'font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C29B57']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => [
        'left' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FFFFFF']],
        'right' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FFFFFF']]
    ]
];

$kpiNavyStyle = $kpiGoldStyle;
$kpiNavyStyle['fill']['startColor']['rgb'] = '1D2B44';

$sheet->getStyle('B5:D5')->applyFromArray($kpiNavyStyle);
$sheet->getStyle('E5:G5')->applyFromArray($kpiNavyStyle);
$sheet->getStyle('H5:J5')->applyFromArray($kpiGoldStyle);

$sheet->getRowDimension(6)->setRowHeight(18);

// 3. الجدولان المتجاوران: المباني (B:E) | عمود فاصل (F) | الأعطال (G:J)
$sheet->mergeCells('B7:E7');
$sheet->setCellValue('B7', 'توزيع المصروفات حسب المبنى');

$sheet->mergeCells('G7:J7');
$sheet->setCellValue('G7', 'توزيع المصروفات حسب نوع العطل');

$sheet->getRowDimension(7)->setRowHeight(26);
$sectionTitleStyle = [
    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '13253A']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'C59D5F']]]
];
$sheet->getStyle('B7:E7')->applyFromArray($sectionTitleStyle);
$sheet->getStyle('G7:J7')->applyFromArray($sectionTitleStyle);

$sheet->mergeCells('B8:C8');
$sheet->setCellValue('B8', 'المبنى');
$sheet->mergeCells('D8:E8');
$sheet->setCellValue('D8', 'التكلفة الإجمالية');
$sheet->mergeCells('G8:H8');
$sheet->setCellValue('G8', 'نوع العطل');
$sheet->mergeCells('I8:J8');
$sheet->setCellValue('I8', 'التكلفة الإجمالية');

$sheet->getRowDimension(8)->setRowHeight(26);
$tableHeaderStyle = [
    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '162238']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
];
$sheet->getStyle('B8:E8')->applyFromArray($tableHeaderStyle);
$sheet->getStyle('G8:J8')->applyFromArray($tableHeaderStyle);
$max_sub_rows = max(count($buildings_data), count($categories_data));
$row = 9;
for ($i = 0; $i < $max_sub_rows; $i++) {
    $sheet->getRowDimension($row)->setRowHeight(24);
    $rowBg = ($i % 2 == 1) ? 'F8FAFC' : 'FFFFFF';

    if (isset($buildings_data[$i])) {
        $sheet->mergeCells("B{$row}:C{$row}");
        $sheet->mergeCells("D{$row}:E{$row}");
        $sheet->setCellValue("B{$row}", $buildings_data[$i]['building_name']);
        $sheet->setCellValue("D{$row}", number_format($buildings_data[$i]['building_total']) . ' جنيه');
        $sheet->getStyle("B{$row}:E{$row}")->applyFromArray([
            'font' => ['size' => 11, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowBg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
        ]);
    }

    if (isset($categories_data[$i])) {
        $sheet->mergeCells("G{$row}:H{$row}");
        $sheet->mergeCells("I{$row}:J{$row}");
        $sheet->setCellValue("G{$row}", $categories_data[$i]['category']);
        $sheet->setCellValue("I{$row}", number_format($categories_data[$i]['category_total']) . ' جنيه');
        $sheet->getStyle("G{$row}:J{$row}")->applyFromArray([
            'font' => ['size' => 11, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowBg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
        ]);
    }
    $row++;
}

$row++;

// 4. تقرير أداء الفنيين الشهري (يمتد بعرض التقرير كاملاً B:J)
$sheet->mergeCells("B{$row}:J{$row}");
$sheet->setCellValue("B{$row}", 'تقرير أداء الفنيين الشهري');
$sheet->getRowDimension($row)->setRowHeight(28);
$sheet->getStyle("B{$row}:J{$row}")->applyFromArray($sectionTitleStyle);

$row++;
$sheet->mergeCells("B{$row}:C{$row}");
$sheet->setCellValue("B{$row}", 'اسم الفني');
$sheet->mergeCells("D{$row}:E{$row}");
$sheet->setCellValue("D{$row}", 'عدد البلاغات المنجزة');
$sheet->mergeCells("F{$row}:G{$row}");
$sheet->setCellValue("F{$row}", 'متوسط وقت الإنجاز');
$sheet->setCellValue("H{$row}", 'متوسط التقييم');
$sheet->mergeCells("I{$row}:J{$row}");
$sheet->setCellValue("I{$row}", 'إجمالي تكلفة شغله');

$sheet->getRowDimension($row)->setRowHeight(28);
$sheet->getStyle("B{$row}:J{$row}")->applyFromArray($tableHeaderStyle);

$row++;
foreach ($techs_data as $index => $tech) {
    $rating_text = ($tech['avg_rating'] !== null) ? round($tech['avg_rating'], 1) . ' من 5' : 'لا يوجد تقييم';
    $duration_text = formatDurationArabic($tech['avg_minutes']);
    $rowBg = ($index % 2 == 1) ? 'F8FAFC' : 'FFFFFF';

    $sheet->mergeCells("B{$row}:C{$row}");
    $sheet->setCellValue("B{$row}", $tech['user_name']);
    $sheet->mergeCells("D{$row}:E{$row}");
    $sheet->setCellValue("D{$row}", $tech['completed_count'] . ' بلاغ');
    $sheet->mergeCells("F{$row}:G{$row}");
    $sheet->setCellValue("F{$row}", $duration_text);
    $sheet->setCellValue("H{$row}", $rating_text);
    $sheet->mergeCells("I{$row}:J{$row}");
    $sheet->setCellValue("I{$row}", number_format($tech['tech_total_cost']) . ' جنيه');

    $sheet->getRowDimension($row)->setRowHeight(24);
    $sheet->getStyle("B{$row}:J{$row}")->applyFromArray([
        'font' => ['size' => 11, 'color' => ['rgb' => '1E293B']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowBg]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
    ]);
    $row++;
}

// 5. أماكن التوقيع والاعتماد
$row += 2;
$sheet->mergeCells("B{$row}:D{$row}");
$sheet->mergeCells("E{$row}:G{$row}");
$sheet->mergeCells("H{$row}:J{$row}");

$sheet->setCellValue("B{$row}", "توقيع مدير الصيانة:\n\n........................");
$sheet->setCellValue("E{$row}", "توقيع المحاسب:\n\n........................");
$sheet->setCellValue("H{$row}", "اعتماد الإدارة العليا:\n\n........................");

$sheet->getRowDimension($row)->setRowHeight(55);
$sheet->getStyle("B{$row}:J{$row}")->applyFromArray([
    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '162238']],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
        'wrapText' => true
    ]
]);

// ضبط عرض الأعمدة من B إلى J
foreach (range('B', 'J') as $col) {
    $sheet->getColumnDimension($col)->setWidth(16);
}
$sheet->getColumnDimension('F')->setWidth(6); // عمود فاصل ضيق بين الجدولين

// توسيط التقرير أفقياً عند الطباعة أو التصدير لـ PDF
$sheet->getPageSetup()->setHorizontalCentered(true);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="monthly_report_' . $month . '.xlsx"');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
