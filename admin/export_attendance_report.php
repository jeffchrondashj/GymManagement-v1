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

// Validate and sanitize date inputs
$start_date = isset($_POST['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['start_date']) 
    ? $_POST['start_date'] 
    : date('Y-m-01');

$end_date = isset($_POST['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['end_date']) 
    ? $_POST['end_date'] 
    : date('Y-m-t');

// Fetch attendance data
$sql = "SELECT a.id, 
               CONCAT(m.firstname, ' ', 
                      COALESCE(CONCAT(m.middlename, ' '), ''), 
                      m.lastname, 
                      COALESCE(CONCAT(' ', m.generation_title), '')) AS member_name, 
               a.checkin_time, 
               a.checkout_time 
        FROM attendance a 
        JOIN members m ON a.member_id = m.id
        WHERE DATE(a.checkin_time) BETWEEN ? AND ?
        ORDER BY a.checkin_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$start_date, $end_date]);
$attendance_records = $stmt->fetchAll();

// Custom TCPDF class with Header & Footer
class MYPDF extends TCPDF {
    public function Header() {
        $this->Image('../assets/logo.png', 15, 10, 20); // Ensure correct path

        $this->SetFont('helvetica', 'B', 16);
        $this->Cell(0, 10, 'SUPER RED FITNESS GYM', 0, 1, 'C');

        $this->SetFont('helvetica', 'I', 12);
        $this->Cell(0, 10, 'Attendance Report', 0, 1, 'C');

        $this->SetFont('helvetica', '', 10);
        $this->Cell(0, 8, 'From: ' . date('F d, Y', strtotime($GLOBALS['start_date'])) . 
                          ' To: ' . date('F d, Y', strtotime($GLOBALS['end_date'])), 0, 1, 'C');
        $this->Ln(5);
    }

    public function Footer() {
        $this->SetY(-20);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->getAliasNumPage() . ' of ' . $this->getAliasNbPages(), 0, 0, 'C');
    }
}

// Create PDF
$pdf = new MYPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Super Red Fitness Gym System');
$pdf->SetTitle('Attendance Report');
$pdf->SetMargins(10, 30, 10);
$pdf->SetAutoPageBreak(TRUE, 15);
$pdf->AddPage();

// Table Header
$html = '<style>
            table { border-collapse: collapse; width: 100%; }
            th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
            td { text-align: center; }
            .no-checkout { color: red; font-weight: bold; }
         </style>';

$html .= '<table border="1" cellpadding="5">
            <thead>
                <tr>
                    <th width="10%">No.</th>
                    <th width="40%">Member Name</th>
                    <th width="25%">Check-in Time</th>
                    <th width="25%">Check-out Time</th>
                </tr>
            </thead>
            <tbody>';

if (count($attendance_records) > 0) {
    $counter = 1;
    foreach ($attendance_records as $record) {
        $checkout_time = $record['checkout_time'] ? $record['checkout_time'] : '<span class="no-checkout">Not Checked Out</span>';

        $html .= '<tr>
                    <td width="10%">' . $counter++ . '</td>
                    <td width="40%">' . htmlspecialchars($record['member_name']) . '</td>
                    <td width="25%">' . htmlspecialchars($record['checkin_time']) . '</td>
                    <td width="25%">' . $checkout_time . '</td>
                  </tr>';
    }
} else {
    $html .= '<tr><td colspan="4" align="center">No records found.</td></tr>';
}

$html .= '</tbody></table>';

// Output Table to PDF
$pdf->writeHTML($html, true, false, false, false, '');

// Add admin details at the bottom of the report
$pdf->Ln(10);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, 'Authorized By:', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 8, "Admin: " . $admin_fullname, 0, 1, 'L');
$pdf->Cell(0, 8, "Date Generated: " . date('F d, Y'), 0, 1, 'L');

// Add stamp image (Ensure 'stamp.jpg' exists in your project)
$stampImage = '../images/stamp.jpg';
if (file_exists($stampImage)) {
    $pdf->Image($stampImage, 140, 250, 40, 40);
}

// Output PDF file
$pdf->Output('attendance_report.pdf', 'D'); // 'D' forces download
exit;
?>
