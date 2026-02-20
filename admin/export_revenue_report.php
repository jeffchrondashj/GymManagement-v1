<?php
session_start();
require_once '../db.php';
require_once '../tcpdf/tcpdf.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch Admin Details (Firstname & Lastname)
$admin_id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT firstname, lastname FROM admin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();
$admin_fullname = htmlspecialchars(($admin['firstname'] ?? 'Admin') . ' ' . ($admin['lastname'] ?? ''));

// Get Date Range
$start_date = $_POST['start_date'] ?? date('Y-m-01');
$end_date = $_POST['end_date'] ?? date('Y-m-t');

// Fetch revenue data
$sql = "SELECT SUM(amount) AS total_revenue, 
               SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END) AS paid_amount, 
               SUM(CASE WHEN status = 'Pending' THEN amount ELSE 0 END) AS pending_amount
        FROM payments
        WHERE payment_date BETWEEN ? AND ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$start_date, $end_date]);
$revenue = $stmt->fetch();

$total_revenue = $revenue['total_revenue'] ?? 0;
$paid_amount = $revenue['paid_amount'] ?? 0;
$pending_amount = $revenue['pending_amount'] ?? 0;

// Fetch payment records
$sql = "SELECT p.id, p.amount, p.payment_date, p.status, 
               CONCAT(m.firstname, ' ', 
                      COALESCE(CONCAT(m.middlename, ' '), ''), 
                      m.lastname, 
                      COALESCE(CONCAT(' ', m.generation_title), '')) AS full_name
        FROM payments p 
        JOIN members m ON p.member_id = m.id
        WHERE p.payment_date BETWEEN ? AND ? 
        ORDER BY p.payment_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$start_date, $end_date]);
$payments = $stmt->fetchAll();

// Create PDF instance
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Gym Management System');
$pdf->SetTitle('Revenue Report');
$pdf->SetHeaderData('', 0, 'Gym Revenue Report', "From: $start_date To: $end_date");

// Set default font
$pdf->SetFont('helvetica', '', 10);
$pdf->AddPage();

// Logo & Title
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Gym Management System', 0, 1, 'C');
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, 'Revenue Report', 0, 1, 'C');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 5, "Report Date: " . date('F d, Y'), 0, 1, 'C');
$pdf->Ln(5);

// Revenue Summary Table
$html = "<h3>Revenue Summary</h3>
<table border='1' cellpadding='5'>
    <tr>
        <td><strong>Total Revenue</strong></td>
        <td>P" . number_format($total_revenue, 2) . "</td>
    </tr>
    <tr>
        <td><strong>Paid</strong></td>
        <td>P" . number_format($paid_amount, 2) . "</td>
    </tr>
    <tr>
        <td><strong>Pending</strong></td>
        <td>P" . number_format($pending_amount, 2) . "</td>
    </tr>
</table><br>";

// Payment Records Table
$html .= "<h3>Payment Details</h3>
<table border='1' cellpadding='5'>
    <thead>
        <tr style='background-color:#cccccc;'>
            <th>ID</th>
            <th>Member Name</th>
            <th>Amount (P)</th>
            <th>Payment Date</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>";

foreach ($payments as $p) {
    $statusColor = $p['status'] === 'Paid' ? '#28a745' : '#ffc107';
    $html .= "<tr>
                <td>{$p['id']}</td>
                <td>" . htmlspecialchars($p['full_name']) . "</td>
                <td>P" . number_format($p['amount'], 2) . "</td>
                <td>{$p['payment_date']}</td>
                <td style='color:{$statusColor};'><strong>{$p['status']}</strong></td>
              </tr>";
}

$html .= "</tbody></table>";

// Append summary & authorized section (Show Admin Full Name)
$html .= "<br><br><h3>Authorized By:</h3>
<p><strong>Admin:</strong> $admin_fullname</p>
<p><strong>Date Generated:</strong> " . date('F d, Y') . "</p>";

// Add stamp image (Ensure 'stamp.jpg' exists in your project)
$stampImage = '../images/stamp.jpg';
if (file_exists($stampImage)) {
    $pdf->Image($stampImage, 140, 250, 40, 40);
}

// Output PDF
$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('Revenue_Report.pdf', 'D');
?>
