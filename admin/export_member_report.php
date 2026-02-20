<?php
require_once('../tcpdf/tcpdf.php'); // Ensure correct path
include '../db.php';

session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch admin details (Processed by)
try {
    $adminQuery = $pdo->prepare("SELECT firstname, lastname FROM admin WHERE id = :admin_id");
    $adminQuery->execute([':admin_id' => $_SESSION['admin_id']]);
    $admin = $adminQuery->fetch();
    $processedBy = $admin ? htmlspecialchars($admin['firstname'] . ' ' . $admin['lastname']) : 'Unknown';
} catch (PDOException $e) {
    die("Error fetching admin details: " . $e->getMessage());
}

// Sanitize and validate inputs
$status = isset($_GET['status']) ? filter_var($_GET['status'], FILTER_SANITIZE_STRING) : '';
$membership_type = isset($_GET['membership_type']) ? filter_var($_GET['membership_type'], FILTER_SANITIZE_STRING) : '';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';

if (!empty($from_date) && !empty($to_date)) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
        die("Invalid date format.");
    }
}

// Build query
$query = "SELECT members.*, 
                 membership_plans.name AS membership_plan,
                 CONCAT_WS(' ', firstname, middlename, lastname, generation_title) AS full_name 
          FROM members 
          LEFT JOIN membership_plans ON members.plan_id = membership_plans.id 
          WHERE 1=1";
$params = [];

if (!empty($status)) {
    $query .= " AND members.status = :status";
    $params[':status'] = $status;
}
if (!empty($membership_type)) {
    $query .= " AND members.membership_type = :membership_type";
    $params[':membership_type'] = $membership_type;
}
if (!empty($from_date) && !empty($to_date)) {
    $query .= " AND members.created_at BETWEEN :from_date AND :to_date";
    $params[':from_date'] = $from_date;
    $params[':to_date'] = $to_date;
}

// Fetch data
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $members = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching member data: " . $e->getMessage());
}

// Custom TCPDF class for header and footer
class MYPDF extends TCPDF {
    public function Header() {
        // Logo
        $this->Image('../assets/gymlogoin.png', 15, 8, 25);
        $this->SetFont('helvetica', 'B', 16);
        $this->Cell(0, 10, 'GYM MANAGEMENT SYSTEM', 0, 1, 'C');
        $this->SetFont('helvetica', 'I', 12);
        $this->Cell(0, 10, 'Official Membership Report', 0, 1, 'C');
        $this->SetFont('helvetica', '', 10);
        $this->Cell(0, 5, 'Generated on: ' . date('F d, Y'), 0, 1, 'C');
        $this->Ln(5);
    }

    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->getAliasNumPage() . ' of ' . $this->getAliasNbPages(), 0, 0, 'C');
    }
}

// Create PDF document
$pdf = new MYPDF('L', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Gym Management System');
$pdf->SetTitle('Official Membership Report');
$pdf->SetMargins(15, 30, 15);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Processed by
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 8, 'Processed by: ' . $processedBy, 0, 1, 'L');
$pdf->Ln(3);

// Table heading
$html = '<table border="1" cellpadding="5">
    <thead>
        <tr style="background-color: #ddd; text-align: center; font-weight: bold;">
            <th width="7%">ID</th>
            <th width="20%">Full Name</th>
            <th width="18%">Email</th>
            <th width="12%">Phone</th>
            <th width="12%">Membership Type</th>
            <th width="14%">Membership Plan</th>
            <th width="9%">Status</th>
            <th width="10%">Joined</th>
        </tr>
    </thead>
    <tbody>';

// Table content
foreach ($members as $m) {
    $html .= '<tr>
        <td width="7%" align="right">' . $m['id'] . '</td>
        <td width="20%">' . htmlspecialchars($m['full_name']) . '</td>
        <td width="18%">' . htmlspecialchars($m['email']) . '</td>
        <td width="12%" align="right">' . htmlspecialchars($m['phone']) . '</td>
        <td width="12%" align="center">' . htmlspecialchars($m['membership_type']) . '</td>
        <td width="14%">' . htmlspecialchars($m['membership_plan'] ?? 'N/A') . '</td>
        <td width="9%" align="center">' . htmlspecialchars($m['status']) . '</td>
        <td width="10%" align="center">' . $m['created_at'] . '</td>
    </tr>';
}

$html .= '</tbody></table>';

// Output table
$pdf->writeHTML($html, true, false, true, false, '');

// Signature Section
$pdf->Ln(20);
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 8, 'Verified by:', 0, 1, 'L');
$pdf->Ln(10);

// Signature Line
$pdf->Cell(50, 8, '________________________', 0, 1, 'L');
$pdf->Cell(50, 8, $processedBy, 0, 1, 'L'); // Display Admin's Full Name
$pdf->Cell(50, 8, 'Admin / Manager', 0, 1, 'L');

// Output PDF
$pdf->Output('Membership_Report.pdf', 'D');
exit;
?>
