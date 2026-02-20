<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];

// Fetch admin details
$stmtAdmin = $pdo->prepare("SELECT username FROM admin WHERE id = ?");
$stmtAdmin->execute([$admin_id]);
$admin = $stmtAdmin->fetch();
$admin_name = $admin ? htmlspecialchars($admin['username']) : "Unknown";

// Get payment details
if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$payment_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);

$stmt = $pdo->prepare("SELECT p.*, 
                              m.firstname, m.lastname, m.email, m.phone, 
                              mp.name AS plan_name, mp.duration,
                              p.transaction_id, p.transaction_time
                       FROM payments p
                       JOIN members m ON p.member_id = m.id
                       JOIN membership_plans mp ON p.plan_id = mp.id
                       WHERE p.id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    die("Payment not found.");
}

// Format Member's Full Name
$member_name = htmlspecialchars($payment['firstname'] . " " . $payment['lastname']);

// Generate Invoice Number
$invoice_number = "GYM-" . date("Ymd", strtotime($payment['payment_date'])) . "-" . str_pad($payment['id'], 4, "0", STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= $invoice_number ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            width: 58mm; /* Adjust to 80mm for wider receipts */
            margin: 0 auto;
            padding: 10px;
        }
        .receipt {
            text-align: center;
        }
        .header {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .line {
            border-top: 1px dashed black;
            margin: 5px 0;
        }
        .details, .items, .total {
            text-align: left;
            width: 100%;
            font-size: 11px;
        }
        .items td, .items th {
            padding: 2px 0;
        }
        .total th, .total td {
            padding-top: 5px;
            font-weight: bold;
        }
        .footer {
            text-align: center;
            font-size: 10px;
            margin-top: 10px;
        }
        .status-paid {
            color: green;
            font-weight: bold;
        }
        .status-pending {
            color: orange;
            font-weight: bold;
        }
        .status-overdue {
            color: red;
            font-weight: bold;
        }
        @media print {
            body {
                margin: 0;
                padding: 0;
                width: 58mm;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="receipt">
    <!-- Gym Header -->
    <div class="header">
        🏋️ SUPER RED METALLIC FITNESS GYM<br>
        ---------------------------------<br>
        Purok 5 Matain, Subic, Zambales<br>
        📞 09123456789 | ✉️ superredmetallic3@gmail.com<br>
        ---------------------------------
    </div>

    <!-- Invoice Details -->
    <div class="details">
        <strong>INVOICE #:</strong> <?= $invoice_number ?><br>
        <strong>TRANSACTION ID:</strong> <?= htmlspecialchars($payment['transaction_id'] ?? 'N/A') ?><br>
        <strong>DATE:</strong> <?= date("F d, Y", strtotime($payment['payment_date'])) ?><br>
        <?php if ($payment['transaction_time']): ?>
            <strong>PAID ON:</strong> <?= date("F d, Y H:i:s", strtotime($payment['transaction_time'])) ?><br>
        <?php endif; ?>
        <strong>MEMBER:</strong> <?= $member_name ?><br>
        <strong>EMAIL:</strong> <?= htmlspecialchars($payment['email']) ?><br>
        <strong>PHONE:</strong> <?= htmlspecialchars($payment['phone']) ?><br>
        <strong>PROCESSED BY:</strong> <?= $admin_name ?><br>
    </div>
    <div class="line"></div>

    <!-- Payment Details -->
    <table class="items">
        <tr>
            <th>Description</th>
            <th>Amount</th>
        </tr>
        <tr>
            <td><?= htmlspecialchars($payment['plan_name']) ?> (<?= htmlspecialchars($payment['duration']) ?> days)</td>
            <td>₱<?= number_format($payment['amount'], 2) ?></td>
        </tr>
    </table>

    <div class="line"></div>
    <table class="total">
        <tr>
            <th>TOTAL:</th>
            <td>₱<?= number_format($payment['amount'], 2) ?></td>
        </tr>
        <tr>
            <th>STATUS:</th>
            <td class="status-<?= strtolower($payment['status']) ?>">
                <?= strtoupper($payment['status']) ?>
            </td>
        </tr>
    </table>

    <div class="line"></div>

    <!-- Footer -->
    <div class="footer">
        ** No Refunds | Non-Transferable **<br>
        Memberships are subject to gym rules & policies.<br>
        ---------------------------------<br>
        ✅ Thank you for your payment!<br>
        Stay strong, stay fit! 💪
    </div>
</div>

<!-- Buttons -->
<div class="text-center no-print mt-3">
    <button onclick="window.print()" class="btn btn-primary btn-sm">🖨 Print</button>
    <a href="payments.php" class="btn btn-secondary btn-sm">🔙 Back</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>