<?php
session_start();
include 'db.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

$staff_id = $_SESSION['staff_id'];

// Fetch staff details
$stmtStaff = $pdo->prepare("SELECT name FROM staff WHERE id = ?");
$stmtStaff->execute([$staff_id]);
$staff = $stmtStaff->fetch();

$staff_name = $staff ? htmlspecialchars($staff['name']) : "Unknown";

// Get payment details
if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$payment_id = $_GET['id'];

$stmt = $pdo->prepare("SELECT p.*, m.name AS member_name, m.email, m.phone, mp.name AS plan_name, mp.duration 
                       FROM payments p
                       JOIN members m ON p.member_id = m.id
                       JOIN membership_plans mp ON p.plan_id = mp.id
                       WHERE p.id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    die("Payment not found.");
}

// Generate Invoice Number
$invoice_number = "GYM-" . date("Ymd", strtotime($payment['payment_date'])) . "-" . str_pad($payment['id'], 4, "0", STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Invoice #<?= $invoice_number ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background: #f8f9fa;
        }
        .invoice-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .invoice-header {
            text-align: center;
            border-bottom: 2px solid #007bff;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .invoice-header h2 {
            margin-bottom: 5px;
        }
        .invoice-header p {
            margin-bottom: 0;
        }
        .invoice-details {
            margin-bottom: 20px;
        }
        .table th, .table td {
            vertical-align: middle;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="invoice-container">
    <div class="invoice-header">
        <h2>🏋️ Super Red Metallic Fitness Gym</h2>
        <p><strong>Gym Invoice</strong></p>
        <p>Subic National Highway, Subic, Zambales</p>
        <p>📞 09123456789 | ✉️ nglhub@gmail.com</p>
    </div>

    <div class="invoice-details">
        <p><strong>Invoice #:</strong> <?= $invoice_number ?></p>
        <p><strong>Payment Date:</strong> <?= date("F d, Y", strtotime($payment['payment_date'])) ?></p>
        <p><strong>Member:</strong> <?= htmlspecialchars($payment['member_name']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($payment['email']) ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($payment['phone']) ?></p>
        <p><strong>Processed by (Staff):</strong> <?= $staff_name ?></p>
    </div>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Description</th>
                <th>Duration</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?= htmlspecialchars($payment['plan_name']) ?></td>
                <td><?= htmlspecialchars($payment['duration']) ?></td>
                <td>₱<?= number_format($payment['amount'], 2) ?></td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2" class="text-end">Total:</th>
                <th>₱<?= number_format($payment['amount'], 2) ?></th>
            </tr>
        </tfoot>
    </table>

    <p><strong>Status:</strong> 
        <span class="badge bg-<?= ($payment['status'] == 'Paid') ? 'success' : 'danger' ?>">
            <?= htmlspecialchars($payment['status']) ?>
        </span>
    </p>

    <hr>
    <p class="text-center">✅ Thank you for your payment!</p>

    <div class="text-center no-print">
        <button onclick="window.print()" class="btn btn-primary">🖨 Print Invoice</button>
        <a href="payments.php" class="btn btn-secondary">🔙 Back</a>
    </div>
</div>

</body>
</html>
