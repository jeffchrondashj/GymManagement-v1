<?php
session_start();
require_once '../db.php';
require_once 'tcpdf/tcpdf.php'; // Ensure TCPDF is installed in the correct directory

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch Admin Full Name (Lastname, Firstname)
$admin_id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT lastname, firstname FROM admin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();
$admin_fullname = htmlspecialchars(($admin['lastname'] ?? 'Admin') . ', ' . ($admin['firstname'] ?? ''));

// Get date filters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Fetch staff attendance data
$sql = "SELECT sa.id, s.firstname, s.middlename, s.lastname, s.generation_title, s.role, 
               sa.check_in_time, sa.check_out_time 
        FROM staff_attendance sa 
        JOIN staff s ON sa.staff_id = s.id
        WHERE DATE(sa.check_in_time) BETWEEN ? AND ? 
        ORDER BY sa.check_in_time DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$start_date, $end_date]);
$attendance = $stmt->fetchAll();

// Create new PDF document
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('SRM GYM');
$pdf->SetAuthor('Admin');
$pdf->SetTitle('Staff Attendance Report');
$pdf->SetHeaderData('', 0, 'SRM GYM', "Staff Attendance Report\nFrom: $start_date To: $end_date");
$pdf->setHeaderFont([PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN]);
$pdf->setFooterFont([PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA]);
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 10);
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 12);

// Table Header
$tbl = '<h2 style="text-align:center;">Staff Attendance Report</h2>';
$tbl .= '<h4 style="text-align:center;">From: ' . htmlspecialchars($start_date) . ' To: ' . htmlspecialchars($end_date) . '</h4>';
$tbl .= '<table border="1" cellpadding="5" cellspacing="0" width="100%">
            <thead>
                <tr style="background-color:#f2f2f2; text-align:center;">
                    <th width="7%">ID</th>
                    <th width="30%">Staff Name</th>
                    <th width="18%">Role</th>
                    <th width="22%">Check-in Time</th>
                    <th width="22%">Check-out Time</th>
                </tr>
            </thead>
            <tbody>';

// Table Rows
foreach ($attendance as $a) {
    $full_name = htmlspecialchars($a['firstname']) . ' ' . 
                 ($a['middlename'] ? htmlspecialchars($a['middlename']) . ' ' : '') . 
                 htmlspecialchars($a['lastname']) . 
                 ($a['generation_title'] ? ' ' . htmlspecialchars($a['generation_title']) : '');

    $tbl .= '<tr>
                <td style="text-align:center;" width="7%">' . $a['id'] . '</td>
                <td width="30%">' . $full_name . '</td>
                <td style="text-align:center;" width="18%">' . htmlspecialchars($a['role']) . '</td>
                <td style="text-align:center;" width="22%">' . $a['check_in_time'] . '</td>
                <td style="text-align:center;" width="22%">' . ($a['check_out_time'] ?: '<span style="color:red;">Not Checked Out</span>') . '</td>
            </tr>';
}

$tbl .= '</tbody></table>';

// Output Table to PDF
$pdf->writeHTML($tbl, true, false, false, false, '');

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
$pdf->Output('Staff_Attendance_Report.pdf', 'D'); // 'D' forces download
?>
