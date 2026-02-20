<?php
session_start();
require 'db.php'; // Your database connection file
require_once 'tcpdf/tcpdf.php'; // Adjust path if TCPDF is in a different folder

// Authentication check
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

// CSRF token validation
if (!isset($_GET['csrf_token']) || $_GET['csrf_token'] !== $_SESSION['csrf_token']) {
    header('HTTP/1.1 403 Forbidden');
    die('Invalid CSRF token');
}

// Input sanitization
$searchQuery = trim(filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING) ?? '');
$startDate = filter_input(INPUT_GET, 'start_date', FILTER_SANITIZE_STRING) ?? '';
$endDate = filter_input(INPUT_GET, 'end_date', FILTER_SANITIZE_STRING) ?? '';

// Date validation
$startDate = $startDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) ? $startDate : '';
$endDate = $endDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) ? $endDate : '';

// Query condition building
$searchCondition = "WHERE 1=1";
$params = [];

if ($searchQuery !== '') {
    $searchCondition .= " AND (a.action LIKE :search OR ad.firstname LIKE :search OR ad.lastname LIKE :search OR s.firstname LIKE :search OR s.lastname LIKE :search)";
    $params[':search'] = "%$searchQuery%";
}
if ($startDate) {
    $searchCondition .= " AND a.timestamp >= :start_date";
    $params[':start_date'] = "$startDate 00:00:00";
}
if ($endDate) {
    $searchCondition .= " AND a.timestamp <= :end_date";
    $params[':end_date'] = "$endDate 23:59:59";
}

// Fetch logs (no pagination for export)
$sql = "SELECT a.id, a.action, a.details, a.timestamp,
               CONCAT(ad.firstname, ' ', ad.lastname) AS admin_fullname,
               CONCAT(s.firstname, ' ', s.lastname) AS staff_fullname
        FROM activity_logs a
        LEFT JOIN admin ad ON a.admin_id = ad.id
        LEFT JOIN staff s ON a.staff_id = s.id
        $searchCondition
        ORDER BY a.timestamp DESC";

try {
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Query error: " . $e->getMessage());
    die("Database error: Unable to fetch logs for export");
}

// Initialize TCPDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Admin Panel');
$pdf->SetAuthor('Admin');
$pdf->SetTitle('Activity Logs Export');
$pdf->SetSubject('Activity Logs');
$pdf->SetKeywords('logs, activity, export, pdf');

// Set margins
$pdf->SetMargins(15, 20, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(10);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 15);

// Set font
$pdf->SetFont('helvetica', '', 10);

// Add a page
$pdf->AddPage();

// Header content
$header = '<h2 style="text-align: center;">Activity Logs Report</h2>
           <p style="text-align: center;">Generated on: ' . date('Y-m-d H:i:s') . '</p>';
$pdf->writeHTML($header, true, false, true, false, '');

// Build table HTML
$html = '<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr style="background-color: #e9ecef; font-weight: bold;">
            <th width="5%">#</th>
            <th width="20%">Action</th>
            <th width="20%">Performed By</th>
            <th width="35%">Details</th>
            <th width="20%">Timestamp</th>
        </tr>
    </thead>
    <tbody>';

if (empty($logs)) {
    $html .= '<tr><td colspan="1" style="text-align: center;">No logs found</td></tr>';
} else {
    foreach ($logs as $index => $log) {
        $performedBy = $log['admin_fullname'] ?: ($log['staff_fullname'] ?: 'Unknown');
        $performedByLabel = $log['admin_fullname'] ? "$performedBy (Admin)" : ($log['staff_fullname'] ? "$performedBy (Staff)" : 'Unknown');
        $timestamp = date('Y-m-d h:i A', strtotime($log['timestamp']));

        $html .= "<tr>
            <td width='3%'>" . ($index + 1) . "</td>
            <td>" . htmlspecialchars($log['action']) . "</td>
            <td>" . htmlspecialchars($performedByLabel) . "</td>
            <td>" . nl2br(htmlspecialchars($log['details'])) . "</td>
            <td>" . $timestamp . "</td>
        </tr>";
    }
}

$html .= '</tbody></table>';

// Write table to PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Output PDF as a download
$filename = 'Activity_Logs_' . date('Ymd_His') . '.pdf';
$pdf->Output($filename, 'D'); // 'D' forces download

exit;
?>