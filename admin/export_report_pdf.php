<?php
require '../src/autoload.php';
include '../db.php';

use Fpdf\Fpdf;

$type = $_GET['type'] ?? 'members';

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, ucfirst($type) . " Report", 1, 1, 'C');

$stmt = ($type == 'members') ? $pdo->prepare("SELECT name, email FROM members") :
        $pdo->prepare("SELECT m.name, a.check_in, a.check_out FROM attendance a JOIN members m ON a.member_id = m.id");

$stmt->execute();
$data = $stmt->fetchAll();

$pdf->SetFont('Arial', '', 10);
foreach ($data as $row) {
    foreach ($row as $column) {
        $pdf->Cell(60, 10, $column, 1);
    }
    $pdf->Ln();
}

$pdf->Output();
?>
