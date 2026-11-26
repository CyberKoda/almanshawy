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

if (!isset($_GET['year']) || empty($_GET['year'])) {
    echo "يجب عليك اختيار السنة";
    die();
}

$year = (int)$_GET['year']; // مثال: 2026
$path_img_logo = "../assets/img/logo.jpg";

// 1. استعلام الإجماليات السنوية للبلاغات المكتملة فقط (completed)
$sql_totals = $db->prepare("
    SELECT 
        COALESCE(SUM(parts_cost), 0) AS total_parts,
        COALESCE(SUM(labor_cost), 0) AS total_labor,
        COALESCE(SUM(COALESCE(parts_cost, 0) + COALESCE(labor_cost, 0)), 0) AS grand_total
    FROM tickets 
    WHERE YEAR(created_at) = ? AND status = 'completed'
");
$sql_totals->execute([$year]);
$totals = $sql_totals->fetch(PDO::FETCH_ASSOC);

$total_parts = $totals['total_parts'];
$total_labor = $totals['total_labor'];
$grand_total = $totals['grand_total'];

// 2. استعلام المقارنة الشهرية على مدار السنة (1 إلى 12)
$sql_monthly = $db->prepare("
    SELECT 
        MONTH(created_at) AS month_num,
        COUNT(ticket_id) AS tickets_count,
        COALESCE(SUM(parts_cost), 0) AS m_parts,
        COALESCE(SUM(labor_cost), 0) AS m_labor,
        COALESCE(SUM(COALESCE(parts_cost, 0) + COALESCE(labor_cost, 0)), 0) AS m_total
    FROM tickets
    WHERE YEAR(created_at) = ? AND status = 'completed'
    GROUP BY MONTH(created_at)
    ORDER BY month_num ASC
");
$sql_monthly->execute([$year]);
$monthly_raw = $sql_monthly->fetchAll(PDO::FETCH_ASSOC);

// تنظيم بيانات الشهور الـ 12 (حتى الشهور التي ليس بها بلاغات تظهر بقيمة 0)
$arabic_months = [
    1 => 'يناير',
    2 => 'فبراير',
    3 => 'مارس',
    4 => 'أبريل',
    5 => 'مايو',
    6 => 'يونيو',
    7 => 'يوليو',
    8 => 'أغسطس',
    9 => 'سبتمبر',
    10 => 'أكتوبر',
    11 => 'نوفمبر',
    12 => 'ديسمبر'
];
$monthly_indexed = [];
foreach ($monthly_raw as $row_m) {
    $monthly_indexed[(int)$row_m['month_num']] = $row_m;
}

// 3. استعلام توزيع المصروفات السنوية حسب المبنى
$sql_buildings = $db->prepare("
    SELECT 
        buildings.building_name,
        COALESCE(SUM(COALESCE(tickets.parts_cost, 0) + COALESCE(tickets.labor_cost, 0)), 0) AS building_total
    FROM tickets
    INNER JOIN buildings ON tickets.building_id = buildings.building_id
    WHERE YEAR(tickets.created_at) = ? AND tickets.status = 'completed'
    GROUP BY tickets.building_id, buildings.building_name
    ORDER BY building_total DESC
");
$sql_buildings->execute([$year]);
$buildings_data = $sql_buildings->fetchAll(PDO::FETCH_ASSOC);

// 4. استعلام توزيع المصروفات السنوية حسب نوع العطل
$sql_categories = $db->prepare("
    SELECT 
        category,
        COALESCE(SUM(COALESCE(parts_cost, 0) + COALESCE(labor_cost, 0)), 0) AS category_total
    FROM tickets
    WHERE YEAR(created_at) = ? AND status = 'completed'
    GROUP BY category
    ORDER BY category_total DESC
");
$sql_categories->execute([$year]);
$categories_data = $sql_categories->fetchAll(PDO::FETCH_ASSOC);

// 5. استعلام تقرير أداء الفنيين السنوي
$sql_techs = $db->prepare("
    SELECT 
        users.user_name,
        COUNT(tickets.ticket_id) AS completed_count,
        AVG(TIMESTAMPDIFF(MINUTE, tickets.in_progress_at, tickets.completed_at)) AS avg_minutes,
        AVG(tickets.rating) AS avg_rating,
        COALESCE(SUM(COALESCE(tickets.parts_cost, 0) + COALESCE(tickets.labor_cost, 0)), 0) AS tech_total_cost
    FROM tickets
    INNER JOIN users ON tickets.technician_id = users.user_id
    WHERE YEAR(tickets.created_at) = ? AND tickets.status = 'completed'
    GROUP BY tickets.technician_id, users.user_name
    ORDER BY completed_count DESC
");
$sql_techs->execute([$year]);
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

// عمود A كهامش أيمن لتوسيط التقرير
$sheet->getColumnDimension('A')->setWidth(12);

// 1. الترويسة والشعار
$sheet->mergeCells('B1:G1');
$sheet->mergeCells('B2:G2');
$sheet->mergeCells('H1:J2');

$sheet->setCellValue('B1', 'التقرير السنوي الختامي للصيانة والميزانية');
$sheet->setCellValue('B2', 'العام المالي: ' . $year);

$sheet->getRowDimension(1)->setRowHeight(32);
$sheet->getRowDimension(2)->setRowHeight(24);

$sheet->getStyle('B1')->applyFromArray([
    'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => '13253A']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER]
]);
$sheet->getStyle('B2')->applyFromArray([
    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '334155']],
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

// 2. بطاقات الميزانية السنوية الثلاث
$sheet->mergeCells('B4:D4');
$sheet->mergeCells('B5:D5');
$sheet->mergeCells('E4:G4');
$sheet->mergeCells('E5:G5');
$sheet->mergeCells('H4:J4');
$sheet->mergeCells('H5:J5');

$sheet->setCellValue('B4', 'إجمالي قطع الغيار السنوية');
$sheet->setCellValue('E4', 'إجمالي المصنعيات والأجور السنوية');
$sheet->setCellValue('H4', 'إجمالي الميزانية السنوية المعتمدة');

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

// 3. جدول المقارنة الشهرية على مدار العام (يمتد B:J)
$sectionTitleStyle = [
    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '13253A']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'C59D5F']]]
];
$tableHeaderStyle = [
    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '162238']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
];

$sheet->mergeCells('B7:J7');
$sheet->setCellValue('B7', 'المقارنة الشهرية للمصروفات والإنجازات خلال عام ' . $year);
$sheet->getRowDimension(7)->setRowHeight(26);
$sheet->getStyle('B7:J7')->applyFromArray($sectionTitleStyle);

$sheet->mergeCells('B8:C8');
$sheet->setCellValue('B8', 'الشهر');
$sheet->setCellValue('D8', 'البلاغات المنجزة');
$sheet->mergeCells('E8:F8');
$sheet->setCellValue('E8', 'تكلفة قطع الغيار');
$sheet->mergeCells('G8:H8');
$sheet->setCellValue('G8', 'المصنعيات والأجور');
$sheet->mergeCells('I8:J8');
$sheet->setCellValue('I8', 'الإجمالي الشهري');

$sheet->getRowDimension(8)->setRowHeight(26);
$sheet->getStyle('B8:J8')->applyFromArray($tableHeaderStyle);

$row = 9;
for ($m = 1; $m <= 12; $m++) {
    $m_data = $monthly_indexed[$m] ?? ['tickets_count' => 0, 'm_parts' => 0, 'm_labor' => 0, 'm_total' => 0];
    $rowBg = ($m % 2 == 0) ? 'F8FAFC' : 'FFFFFF';

    $sheet->mergeCells("B{$row}:C{$row}");
    $sheet->setCellValue("B{$row}", $arabic_months[$m]);
    $sheet->setCellValue("D{$row}", ' بلاغ ' . $m_data['tickets_count']);
    $sheet->mergeCells("E{$row}:F{$row}");
    $sheet->setCellValue("E{$row}", ' جنيه ' . number_format($m_data['m_parts']));
    $sheet->mergeCells("G{$row}:H{$row}");
    $sheet->setCellValue("G{$row}", ' جنيه ' . number_format($m_data['m_labor']));
    $sheet->mergeCells("I{$row}:J{$row}");
    $sheet->setCellValue("I{$row}", ' جنيه ' . number_format($m_data['m_total']));

    $sheet->getRowDimension($row)->setRowHeight(22);
    $sheet->getStyle("B{$row}:J{$row}")->applyFromArray([
        'font' => ['size' => 11, 'color' => ['rgb' => '1E293B']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowBg]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
    ]);
    $row++;
}


$row++; // صف فاصل

// 4. الجدولان المتجاوران: المباني (B:E) | عمود فاصل (F) | الأعطال (G:J)
$sheet->mergeCells("B{$row}:E{$row}");
$sheet->setCellValue("B{$row}", 'توزيع الميزانية حسب المبنى');

$sheet->mergeCells("G{$row}:J{$row}");
$sheet->setCellValue("G{$row}", 'توزيع الميزانية حسب نوع العطل');

$sheet->getRowDimension($row)->setRowHeight(26);
$sheet->getStyle("B{$row}:E{$row}")->applyFromArray($sectionTitleStyle);
$sheet->getStyle("G{$row}:J{$row}")->applyFromArray($sectionTitleStyle);

$row++;
$sheet->mergeCells("B{$row}:C{$row}");
$sheet->setCellValue("B{$row}", 'المبنى');
$sheet->mergeCells("D{$row}:E{$row}");
$sheet->setCellValue("D{$row}", 'التكلفة السنوية');
$sheet->mergeCells("G{$row}:H{$row}");
$sheet->setCellValue("G{$row}", 'نوع العطل');
$sheet->mergeCells("I{$row}:J{$row}");
$sheet->setCellValue("I{$row}", 'التكلفة السنوية');

$sheet->getRowDimension($row)->setRowHeight(26);
$sheet->getStyle("B{$row}:E{$row}")->applyFromArray($tableHeaderStyle);
$sheet->getStyle("G{$row}:J{$row}")->applyFromArray($tableHeaderStyle);

$row++;
$max_sub_rows = max(count($buildings_data), count($categories_data));
for ($i = 0; $i < $max_sub_rows; $i++) {
    $sheet->getRowDimension($row)->setRowHeight(23);
    $rowBg = ($i % 2 == 1) ? 'F8FAFC' : 'FFFFFF';

    if (isset($buildings_data[$i])) {
        $sheet->mergeCells("B{$row}:C{$row}");
        $sheet->mergeCells("D{$row}:E{$row}");
        $sheet->setCellValue("B{$row}", $buildings_data[$i]['building_name']);
        $sheet->setCellValue("D{$row}", ' جنيه ' . number_format($buildings_data[$i]['building_total']) . ' ');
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
        $sheet->setCellValue("I{$row}", ' جنيه ' . number_format($categories_data[$i]['category_total']) . ' ');
        $sheet->getStyle("G{$row}:J{$row}")->applyFromArray([
            'font' => ['size' => 11, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowBg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
        ]);
    }
    $row++;
}

$row++; // صف فاصل

// 5. تقرير أداء الفنيين السنوي
$sheet->mergeCells("B{$row}:J{$row}");
$sheet->setCellValue("B{$row}", 'تقرير أداء الفنيين السنوي لعام ' . $year);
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
    $sheet->setCellValue("D{$row}",  ' بلاغ ' . $tech['completed_count'] . '');
    $sheet->mergeCells("F{$row}:G{$row}");
    $sheet->setCellValue("F{$row}", $duration_text);
    $sheet->setCellValue("H{$row}", $rating_text);
    $sheet->mergeCells("I{$row}:J{$row}");
    $sheet->setCellValue("I{$row}", ' جنيه ' . number_format($tech['tech_total_cost']) . ' ');

    $sheet->getRowDimension($row)->setRowHeight(24);
    $sheet->getStyle("B{$row}:J{$row}")->applyFromArray([
        'font' => ['size' => 11, 'color' => ['rgb' => '1E293B']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowBg]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
    ]);
    $row++;
}

// 6. أماكن التوقيع والاعتماد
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

foreach (range('B', 'J') as $col) {
    $sheet->getColumnDimension($col)->setWidth(16);
}
$sheet->getColumnDimension('F')->setWidth(6);

$sheet->getPageSetup()->setHorizontalCentered(true);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="yearly_report_' . $year . '.xlsx"');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
