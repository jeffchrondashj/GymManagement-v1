<?php
require_once('../tcpdf/tcpdf.php'); // Ensure correct path to TCPDF
include '../db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch Admin Full Name (Firstname & Lastname)
$admin_id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT firstname, lastname FROM admin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();
$admin_fullname = htmlspecialchars(($admin['firstname'] ?? 'Admin') . ' ' . ($admin['lastname'] ?? ''));

// Get filters
$category = isset($_POST['category']) ? trim($_POST['category']) : '';
$status = isset($_POST['status']) ? trim($_POST['status']) : '';

// Fetch data with filtering
$sql = "SELECT e.*, m.date AS last_maintenance_date, m.performed_by, m.details 
        FROM equipment e 
        LEFT JOIN maintenance m ON e.id = m.equipment_id
        WHERE 1=1";
$params = [];

if (!empty($category)) {
    $sql .= " AND e.category = ?";
    $params[] = $category;
}

if (!empty($status)) {
    $sql .= " AND e.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY e.last_maintenance DESC, e.name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create new PDF document
$pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetTitle('Equipment & Maintenance Report');
$pdf->SetHeaderData('', 0, 'Equipment & Maintenance Report', "Generated on: " . date('Y-m-d H:i:s'));
$pdf->setHeaderFont(['helvetica', '', 12]);
$pdf->setFooterFont(['helvetica', '', 10]);
$pdf->SetMargins(10, 20, 10);
$pdf->SetAutoPageBreak(TRUE, 10);
$pdf->AddPage();

// Title
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Equipment & Maintenance Report', 0, 1, 'C');
$pdf->Ln(2);

// Filters used
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 8, "Category: " . ($category ?: "All") . " | Status: " . ($status ?: "All"), 0, 1, 'L');
$pdf->Ln(3);

// Table Header
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetFillColor(200, 200, 200);
$pdf->Cell(10, 8, 'ID', 1, 0, 'C', true);
$pdf->Cell(40, 8, 'Name', 1, 0, 'C', true);
$pdf->Cell(30, 8, 'Category', 1, 0, 'C', true);
$pdf->Cell(30, 8, 'Status', 1, 0, 'C', true);
$pdf->Cell(20, 8, 'Usage', 1, 0, 'C', true);
$pdf->Cell(30, 8, 'Last Maintenance', 1, 0, 'C', true);
$pdf->Cell(30, 8, 'Performed By', 1, 0, 'C', true);
$pdf->Cell(50, 8, 'Maintenance Details', 1, 1, 'C', true);

// Table Content
$pdf->SetFont('helvetica', '', 10);
foreach ($equipment as $eq) {
    $pdf->Cell(10, 8, $eq['id'], 1, 0, 'C');
    $pdf->Cell(40, 8, $eq['name'], 1, 0, 'L');
    $pdf->Cell(30, 8, $eq['category'], 1, 0, 'L');
    
    // Status Badge
    $statusText = $eq['status'];
    if ($statusText == 'Operational') {
        $statusColor = [0, 150, 0]; // Green
    } elseif ($statusText == 'Under Maintenance') {
        $statusColor = [255, 140, 0]; // Orange
    } else {
        $statusColor = [200, 0, 0]; // Red
    }
    $pdf->SetFillColor($statusColor[0], $statusColor[1], $statusColor[2]);
    $pdf->Cell(30, 8, $statusText, 1, 0, 'C', true);

    $pdf->Cell(20, 8, $eq['usage_count'], 1, 0, 'C');
    $pdf->Cell(30, 8, $eq['last_maintenance_date'] ?: 'Never Maintained', 1, 0, 'C');
    $pdf->Cell(30, 8, $eq['performed_by'] ?: 'N/A', 1, 0, 'L');
    $pdf->MultiCell(50, 8, $eq['details'] ?: 'No records', 1, 'L', false);
}

// Append admin details
$pdf->Ln(10);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, 'Authorized By:', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 8, "Admin: " . $admin_fullname, 0, 1, 'L');
$pdf->Cell(0, 8, "Date Generated: " . date('F d, Y'), 0, 1, 'L');

// Output PDF
$pdf->Output('Equipment_Report_' . date('Ymd') . '.pdf', 'D');
exit;
?>
