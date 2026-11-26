<?php
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;


require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "admin") {
    header("Location: ../index.php");
    exit;
}

if (isset($_GET['date']) && !empty($_GET['date'])) {
    $date = $_GET['date'];
    $sql = $db->prepare("SELECT tickets.*, building_name,users.user_name, GROUP_CONCAT(spare_parts.part_name SEPARATOR  ' + ') AS parts_names FROM `tickets`
LEFT JOIN buildings ON tickets.building_id = buildings.building_id
LEFT JOIN users ON users.user_id = tickets.technician_id
LEFT JOIN ticket_parts ON tickets.ticket_id = ticket_parts.ticket_id
LEFT JOIN spare_parts ON spare_parts.part_id = ticket_parts.part_id
WHERE DATE(tickets.created_at) = ?
GROUP BY tickets.ticket_id");
    $sql->execute([$date]);
    $tickets = $sql->fetchAll(PDO::FETCH_ASSOC);



    $total_tickets = 0;
    $completed_tickets = 0;
    $in_progress_tickets = 0;
    $total_cost = 0;

    foreach ($tickets as $ticket):
        $total_tickets++;
        $total_cost += ($ticket['labor_cost'] + $ticket['parts_cost']);
        if ($ticket['status'] == 'completed') {
            $completed_tickets++;
        } elseif ($ticket['status'] == 'pending' || $ticket['status'] == 'in_progress' || $ticket['status'] == 'working') {
            $in_progress_tickets++;
        }


    endforeach;
} else {
    echo "يجب عليك اختيار تاريخ";
    die();
}
$export_daily = new Spreadsheet();
$sheet = $export_daily->getActiveSheet();
$sheet->setRightToLeft(true);
$sheet->setShowGridlines(true); // إظهار خطوط الشبكة الخفيفة في الخلفية

// ضبط الخط الافتراضي لكامل الملف
$export_daily->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);

// =========================================================================
// 1. ترويسة التقرير والشعار (الصفوف 1 و 2)
// =========================================================================
$sheet->mergeCells('A1:F1');
$sheet->mergeCells('A2:F2');
$sheet->mergeCells('G1:I2');

$sheet->setCellValue('A1', 'تقرير الصيانة اليومي');
$sheet->setCellValue('A2', 'التاريخ: ' . $date);

// ارتفاع الصفوف العلوية لإعطاء مساحة للشعار
$sheet->getRowDimension(1)->setRowHeight(28);
$sheet->getRowDimension(2)->setRowHeight(22);

// تنسيق العنوان والتاريخ
$sheet->getStyle('A1')->applyFromArray([
    'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => '13253A']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER]
]);
$sheet->getStyle('A2')->applyFromArray([
    'font' => ['size' => 11, 'color' => ['rgb' => '334155']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER]
]);

// الخط الذهبي أسفل الترويسة بالكامل
$sheet->getStyle('A2:I2')->applyFromArray([
    'borders' => [
        'bottom' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => 'C59D5F']]
    ]
]);

// إضافة صورة الشعار (تأكد أن $path_img_logo هو مسار ملف فعلي على السيرفر وليس رابط http)
if (!empty($path_img_logo) && file_exists($path_img_logo)) {
    $drawing = new Drawing();
    $drawing->setName('Logo');
    $drawing->setPath($path_img_logo);
    $drawing->setHeight(45);
    $drawing->setCoordinates('I1'); // وضعه في أقصى اليسار
    $drawing->setOffsetX(10);
    $drawing->setOffsetY(5);
    $drawing->setWorksheet($sheet);
}

// صف فاصل فارغ (الصف 3)
$sheet->getRowDimension(3)->setRowHeight(12);

// =========================================================================
// 2. بطاقات الملخص والإحصائيات (الصفوف 4 و 5)
// =========================================================================
// دمج الخلايا مطابقاً للـ colspan في تصميمك
$sheet->mergeCells('A4:B4'); // إجمالي البلاغات
$sheet->mergeCells('A5:B5');
// العمود C (خلية واحدة) للبلاغات المكتملة
$sheet->mergeCells('D4:F4'); // قيد التنفيذ
$sheet->mergeCells('D5:F5');
$sheet->mergeCells('G4:I4'); // إجمالي التكلفة
$sheet->mergeCells('G5:I5');

// عناوين البطاقات (الصف 4)
$sheet->setCellValue('A4', 'إجمالي البلاغات المستلمة');
$sheet->setCellValue('C4', 'البلاغات المكتملة');
$sheet->setCellValue('D4', 'البلاغات قيد التنفيذ');
$sheet->setCellValue('G4', 'إجمالي التكلفة اليومية');

// قيم البطاقات (الصف 5)
$sheet->setCellValue('A5', $total_tickets);
$sheet->setCellValue('C5', $completed_tickets);
$sheet->setCellValue('D5', $in_progress_tickets);
$sheet->setCellValue('G5', number_format($total_cost) . ' جنيه');

$sheet->getRowDimension(4)->setRowHeight(25);
$sheet->getRowDimension(5)->setRowHeight(30);

// تنسيق رؤوس البطاقات (كحلي #162238 مع فواصل بيضاء)
$sheet->getStyle('A4:I4')->applyFromArray([
    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '162238']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => [
        'left' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FFFFFF']],
        'right' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FFFFFF']],
        'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '2C3E5E']]
    ]
]);

// تنسيق قيم البطاقات (الذهبي #C29B57 والكحلي #1D2B44)
$kpiGoldStyle = [
    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C29B57']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => [
        'left' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FFFFFF']],
        'right' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FFFFFF']]
    ]
];

$kpiNavyStyle = $kpiGoldStyle;
$kpiNavyStyle['fill']['startColor']['rgb'] = '1D2B44';

$sheet->getStyle('A5:B5')->applyFromArray($kpiGoldStyle);
$sheet->getStyle('C5:F5')->applyFromArray($kpiNavyStyle);
$sheet->getStyle('G5:I5')->applyFromArray($kpiGoldStyle);

// صف فاصل فارغ (الصف 6)
$sheet->getRowDimension(6)->setRowHeight(15);

// =========================================================================
// 3. جدول تفاصيل البلاغات (يبدأ من الصف 7)
// =========================================================================
$headers = [
    'A7' => 'رقم البلاغ',
    'B7' => 'المبنى / الوحدة',
    'C7' => 'نوع العطل',
    'D7' => 'اسم الفني',
    'E7' => 'قطع الغيار المستخدمة',
    'F7' => 'تكلفة القطع',
    'G7' => 'المصنعية',
    'H7' => 'الإجمالي',
    'I7' => 'الحالة'
];

foreach ($headers as $cell => $text) {
    $sheet->setCellValue($cell, $text);
}

$sheet->getRowDimension(7)->setRowHeight(28);
$sheet->getStyle('A7:I7')->applyFromArray([
    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '162238']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
]);

// تعبئة بيانات التذاكر
$row = 8;
foreach ($tickets as $index => $ticket) {
    $partsCost = $ticket['parts_cost'] ?? 0;
    $laborCost = $ticket['labor_cost'] ?? 0;
    $rowTotal = $partsCost + $laborCost;

    $sheet->setCellValue('A' . $row, '#' . $ticket['ticket_id']);
    $sheet->setCellValue('B' . $row, $ticket['unit_number'] . ' - ' . $ticket['building_name']);
    $sheet->setCellValue('C' . $row, $ticket['category']);
    $sheet->setCellValue('D' . $row, $ticket['user_name'] ?? 'غير محدد');
    $sheet->setCellValue('E' . $row, $ticket['parts_names'] ?? '--');
    $sheet->setCellValue('F' . $row, $partsCost);
    $sheet->setCellValue('G' . $row, $laborCost);
    $sheet->setCellValue('H' . $row, $rowTotal);
    $sheet->setCellValue('I' . $row, $ticket['status']);

    $sheet->getRowDimension($row)->setRowHeight(22);

    // تلوين الصفوف الزوجية (#F8FAFC)
    $rowStyle = [
        'font' => ['size' => 11, 'color' => ['rgb' => '1E293B']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
    ];

    if ($index % 2 == 1) {
        $rowStyle['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']];
    }

    $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($rowStyle);
    $row++;
}

// صف الإجمالي الكلي (tfoot)
$sheet->mergeCells("A{$row}:G{$row}");
$sheet->setCellValue("A{$row}", 'الإجمالي الكلي لتكاليف اليوم');
$sheet->setCellValue("H{$row}", number_format($total_cost) . ' جنيه');
$sheet->setCellValue("I{$row}", '');

$sheet->getRowDimension($row)->setRowHeight(26);
$sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '162238']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
        'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'C59D5F']]
    ]
]);

// =========================================================================
// 4. أماكن التوقيع والاعتماد
// =========================================================================
$row += 2; // ترك صف فاصل
$sheet->mergeCells("A{$row}:C{$row}");
$sheet->mergeCells("D{$row}:F{$row}");
$sheet->mergeCells("G{$row}:I{$row}");

$sheet->setCellValue("A{$row}", "توقيع مشرف الصيانة\n\n........................");
$sheet->setCellValue("D{$row}", "توقيع المحاسب\n\n........................");
$sheet->setCellValue("G{$row}", "اعتماد مدير الإدارة\n\n........................");

$sheet->getRowDimension($row)->setRowHeight(55);
$sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '162238']],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
        'wrapText' => true // السماح بتعدد الأسطر (\n) داخل الخلية
    ]
]);

// =========================================================================
// 5. ضبط عرض الأعمدة تلقائياً لتجنب قص النصوص
// =========================================================================
foreach (range('A', 'I') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="daily_report_' . $date . '.xlsx"');

$writer = new Xlsx($export_daily);
$writer->save('php://output');
exit;
