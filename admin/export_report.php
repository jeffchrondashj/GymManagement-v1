<?php
require 'db.php';

$type = isset($_GET['type']) ? $_GET['type'] : '';
$format = isset($_GET['format']) ? $_GET['format'] : 'csv'; // Default CSV

// Fetch data based on report type
switch ($type) {
    case 'members':
        $stmt = $pdo->query("SELECT name, membership_type, start_date, end_date FROM members");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = "members_report";
        break;
    
    case 'attendance':
        $stmt = $pdo->query("SELECT member_name, check_in, check_out FROM attendance");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = "attendance_report";
        break;
    
    case 'financial':
        $stmt = $pdo->query("SELECT member_name, amount, payment_date FROM payments");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = "financial_report";
        break;
    
    case 'logs':
        $stmt = $pdo->query("SELECT timestamp, user_name, role, activity FROM logs ORDER BY timestamp DESC");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = "system_logs";
        break;

    default:
        die("Invalid report type");
}

// Export as CSV
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header("Content-Disposition: attachment; filename={$filename}.csv");
    $output = fopen('php://output', 'w');
    
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0])); // Column Headers
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
    }
    fclose($output);
    exit;
}

// Export as Excel
if ($format === 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename={$filename}.xls");
    
    echo "<table border='1'>";
    echo "<tr>";
    foreach (array_keys($data[0]) as $column) {
        echo "<th>{$column}</th>";
    }
    echo "</tr>";
    
    foreach ($data as $row) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>{$value}</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    exit;
}

// Export as PDF (Requires TCPDF Library)
if ($format === 'pdf') {
    require '../tcpdf/tcpdf.php';  // Ensure you have TCPDF installed
    
    $pdf = new TCPDF();
    $pdf->AddPage();
    $pdf->SetFont('helvetica', '', 12);
    
    $html = "<h2>{$filename}</h2><table border='1' cellpadding='5'>";
    $html .= "<tr>";
    foreach (array_keys($data[0]) as $column) {
        $html .= "<th>{$column}</th>";
    }
    $html .= "</tr>";

    foreach ($data as $row) {
        $html .= "<tr>";
        foreach ($row as $value) {
            $html .= "<td>{$value}</td>";
        }
        $html .= "</tr>";
    }
    $html .= "</table>";

    $pdf->writeHTML($html);
    $pdf->Output("{$filename}.pdf", 'D');
    exit;
}
?>
