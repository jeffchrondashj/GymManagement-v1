<?php
session_start();
require_once('../tcpdf/tcpdf.php');
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch Admin Full Name (Firstname, Lastname)
$admin_id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT firstname, lastname FROM admin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();
$admin_fullname = htmlspecialchars(($admin['firstname'] ?? 'Admin') . ' ' . ($admin['lastname'] ?? ''));

// Get filter values from POST
$selected_member_id = isset($_POST['member_id']) ? intval($_POST['member_id']) : 0;
$payment_status = isset($_POST['status']) ? $_POST['status'] : '';

// Build SQL Query
$sql = "SELECT p.*, m.name FROM payments p 
        JOIN members m ON p.member_id = m.id";
$conditions = [];
$params = [];

if ($selected_member_id > 0) {
    $conditions[] = "p.member_id = ?";
    $params[] = $selected_member_id;
}
if ($payment_status !== '') {
    $conditions[] = "p.status = ?";
    $params[] = $payment_status;
}
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY p.payment_date DESC";

// Fetch filtered data
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Create new PDF instance
$pdf = new TCPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Gym Management System');
$pdf->SetTitle('Payment Report');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(TRUE, 10);
$pdf->AddPage();

// Set title
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Payment Report', 0, 1, 'C');
$pdf->SetFont('helvetica', '', 12);
$pdf->Ln(5);

// Table Header
$html = '<table border="1" cellpadding="5">
            <thead>
                <tr style="background-color:#f2f2f2;">
                    <th><b>ID</b></th>
                    <th><b>Member Name</b></th>
                    <th><b>Amount (P)</b></th>
                    <th><b>Payment Date</b></th>
                    <th><b>Status</b></th>
                </tr>
            </thead>
            <tbody>';

if (count($payments) > 0) {
    foreach ($payments as $p) {
        $statusColor = ($p['status'] == 'Paid') ? 'green' : (($p['status'] == 'Overdue') ? 'red' : 'orange');
        $html .= '<tr>
                    <td>' . $p['id'] . '</td>
                    <td>' . htmlspecialchars($p['name']) . '</td>
                    <td>P' . number_format($p['amount'], 2) . '</td>
                    <td>' . $p['payment_date'] . '</td>
                    <td style="color:' . $statusColor . ';">' . $p['status'] . '</td>
                  </tr>';
    }
} else {
    $html .= '<tr><td colspan="5" align="center">No records found.</td></tr>';
}

$html .= '</tbody></table>';

// Output table
$pdf->writeHTML($html, true, false, false, false, '');

// Add admin details at the bottom of the report
$pdf->Ln(10);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, 'Authorized By:', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 8, "Admin: " . $admin_fullname, 0, 1, 'L');
$pdf->Cell(0, 8, "Date Generated: " . date('F d, Y'), 0, 1, 'L');

// Output PDF
$pdf->Output('payment_report.pdf', 'D');
?>
