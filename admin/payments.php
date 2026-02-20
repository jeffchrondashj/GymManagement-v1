<?php
date_default_timezone_set('Asia/Manila'); // Set timezone to Philippine Standard Time
session_start();
require_once 'db.php';
require_once 'phpmailer/src/PHPMailer.php';
require_once 'phpmailer/src/SMTP.php';
require_once 'phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$config = require 'config.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch admin details
$admin_id = $_SESSION['admin_id'];
$adminStmt = $pdo->prepare("SELECT CONCAT(firstname, ' ', lastname) AS admin_name FROM admin WHERE id = ?");
$adminStmt->execute([$admin_id]);
$admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
$admin_name = $admin ? $admin['admin_name'] : 'Admin';

// Alert variables
$alertMessage = '';
$alertType = '';

// Handle payment verification
if (isset($_POST['toggle_status'], $_POST['payment_id'])) {
    $payment_id = filter_input(INPUT_POST, 'payment_id', FILTER_SANITIZE_NUMBER_INT);
    $new_status = 'Paid';

    try {
        // Fetch payment details for logging and email
        $paymentStmt = $pdo->prepare("SELECT p.member_id, p.amount, p.payment_date, p.receipt, 
                                             m.email, CONCAT(m.firstname, ' ', m.lastname) AS member_name, 
                                             mp.name AS plan_name 
                                      FROM payments p
                                      JOIN members m ON p.member_id = m.id
                                      JOIN membership_plans mp ON p.plan_id = mp.id
                                      WHERE p.id = ?");
        $paymentStmt->execute([$payment_id]);
        $payment = $paymentStmt->fetch(PDO::FETCH_ASSOC);

        if (!$payment) {
            throw new Exception("Payment record not found.");
        }

        // Generate a transaction ID
        $transaction_id = 'TXN' . time() . str_pad($payment_id, 4, '0', STR_PAD_LEFT);
        $transaction_time = date('Y-m-d H:i:s'); // Uses Asia/Manila timezone

        // Update payment status with transaction details
        $updateStmt = $pdo->prepare("UPDATE payments SET status = ?, transaction_id = ?, transaction_time = ? WHERE id = ?");
        $updateStmt->execute([$new_status, $transaction_id, $transaction_time, $payment_id]);

        // Log admin action in activity_logs using transaction ID
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, member_id, action, details) 
                                  VALUES (?, ?, ?, ?)");
        $logStmt->execute([
            $admin_id, 
            $payment['member_id'], 
            'Payment Verified', 
            "Marked payment as Paid for {$payment['member_name']} (Plan: {$payment['plan_name']}, Amount: Php " . number_format($payment['amount'], 2) . ", Transaction ID: $transaction_id)"
        ]);

        // Send confirmation email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['smtp_user'];
            $mail->Password = $config['smtp_pass'];
            $mail->SMTPSecure = $config['smtp_secure'];
            $mail->Port = $config['smtp_port'];

            $mail->setFrom($config['smtp_user'], 'Super Red Metallic Fitness Gym');
            $mail->addAddress($payment['email'], $payment['member_name']);

            if (!empty($payment['receipt'])) {
                $receiptPath = "../receipts/" . $payment['receipt'];
                if (file_exists($receiptPath)) {
                    $mail->addAttachment($receiptPath);
                }
            }

            $mail->isHTML(true);
            $mail->Subject = 'Payment Confirmation - ' . htmlspecialchars($payment['plan_name']);
            $mail->Body = "
                <h2 style='color: #2C3E50;'>Payment Confirmation</h2>
                <p>Dear " . htmlspecialchars($payment['member_name']) . ",</p>
                <p>Your payment has been successfully processed by our Administrator, <strong>" . htmlspecialchars($admin_name) . "</strong>. Below are the details of your transaction:</p>
                <table style='border-collapse: collapse; width: 100%; max-width: 500px; font-family: Arial, sans-serif;'>
                    <tr><td style='padding: 8px; border: 1px solid #ddd;'><strong>Transaction ID:</strong></td><td style='padding: 8px; border: 1px solid #ddd;'>" . htmlspecialchars($transaction_id) . "</td></tr>
                    <tr><td style='padding: 8px; border: 1px solid #ddd;'><strong>Plan:</strong></td><td style='padding: 8px; border: 1px solid #ddd;'>" . htmlspecialchars($payment['plan_name']) . "</td></tr>
                    <tr><td style='padding: 8px; border: 1px solid #ddd;'><strong>Amount:</strong></td><td style='padding: 8px; border: 1px solid #ddd;'>Php " . number_format($payment['amount'], 2) . "</td></tr>
                    <tr><td style='padding: 8px; border: 1px solid #ddd;'><strong>Date & Time:</strong></td><td style='padding: 8px; border: 1px solid #ddd;'>" . date("F d, Y H:i:s", strtotime($transaction_time)) . "</td></tr>
                    <tr><td style='padding: 8px; border: 1px solid #ddd;'><strong>Status:</strong></td><td style='padding: 8px; border: 1px solid #ddd; color: green;'><strong>Paid</strong></td></tr>
                    <tr><td style='padding: 8px; border: 1px solid #ddd;'><strong>Processed by:</strong></td><td style='padding: 8px; border: 1px solid #ddd;'>" . htmlspecialchars($admin_name) . "</td></tr>
                </table>
                <p>Please keep this transaction ID for your records. Thank you for your payment and for choosing <strong>Super Red Metallic Fitness Gym</strong>.</p>
                <p>For any inquiries, feel free to contact us.</p>
                <p>Best regards,<br><strong>Super Red Metallic Fitness Gym</strong></p>";

            $mail->send();
            $alertMessage = "Payment marked as paid, email sent with transaction ID $transaction_id, and action logged!";
            $alertType = 'success';
        } catch (Exception $e) {
            $alertMessage = "Payment marked as paid, but email failed to send.";
            $alertType = 'warning';
            error_log("Email error: " . $mail->ErrorInfo);
        }
    } catch (Exception $e) {
        $alertMessage = "Error: " . $e->getMessage();
        $alertType = 'danger';
        error_log("Error: " . $e->getMessage());
    }
}

// Fetch payments with filters
$search = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING) ?? '';
$status_filter = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_STRING) ?? '';
$order_by = filter_input(INPUT_GET, 'sort', FILTER_SANITIZE_STRING) ?? 'p.payment_date';
$order_dir = (filter_input(INPUT_GET, 'dir', FILTER_SANITIZE_STRING) === 'asc') ? 'ASC' : 'DESC';

$valid_columns = ['member_name', 'mp.name', 'p.amount', 'p.status', 'p.payment_date', 'p.transaction_id', 'p.transaction_time'];
$order_by = in_array($order_by, $valid_columns) ? $order_by : 'p.payment_date';

$query = "SELECT p.*, CONCAT(m.firstname, ' ', m.lastname) AS member_name, mp.name AS plan_name, p.receipt, p.transaction_id, p.transaction_time 
          FROM payments p
          JOIN members m ON p.member_id = m.id
          JOIN membership_plans mp ON p.plan_id = mp.id
          WHERE 1=1";

$params = [];
if ($search !== '') {
    $query .= " AND CONCAT(m.firstname, ' ', m.lastname) LIKE ?";
    $params[] = "%$search%";
}
if ($status_filter !== '') {
    $query .= " AND p.status = ?";
    $params[] = $status_filter;
}
$query .= " ORDER BY $order_by $order_dir";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments & Billing</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .toggle-paid-btn {
            padding: 2px 8px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>💰 Payments & Billing</h2>
        <a href="add_payment.php" class="btn btn-primary" data-bs-toggle="tooltip" title="Add a new payment">
            ➕ Add Payment
        </a>
    </div>

    <!-- Search & Filter Section -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" 
                           id="search"
                           name="search" 
                           class="form-control" 
                           placeholder="🔎 Search by Member..." 
                           value="<?= htmlspecialchars($search) ?>" 
                           data-bs-toggle="tooltip" 
                           title="Search by member name">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select" data-bs-toggle="tooltip" title="Filter payments by status">
                        <option value="">📌 All Statuses</option>
                        <option value="Paid" <?= $status_filter === 'Paid' ? 'selected' : '' ?>>✅ Paid</option>
                        <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>🕒 Pending</option>
                        <option value="Overdue" <?= $status_filter === 'Overdue' ? 'selected' : '' ?>>⚠️ Overdue</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100" data-bs-toggle="tooltip" title="Apply search & filter">
                        🔍 Apply
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Payments Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-hover text-center">
            <thead class="table-dark">
                <tr>
                    <?php
                    $columns = [
                        'member_name' => 'Member',
                        'mp.name' => 'Plan',
                        'p.amount' => 'Amount',
                        'p.status' => 'Status',
                        'p.payment_date' => 'Date',
                        'p.transaction_id' => 'Transaction ID',
                        'p.transaction_time' => 'Transaction Time'
                    ];
                    foreach ($columns as $col => $label): ?>
                        <th>
                            <a href="?sort=<?= $col ?>&dir=<?= $order_by === $col && $order_dir === 'ASC' ? 'desc' : 'asc' ?><?= $search ? "&search=" . urlencode($search) : '' ?><?= $status_filter ? "&status=" . urlencode($status_filter) : '' ?>" 
                               class="text-white" 
                               data-bs-toggle="tooltip" 
                               title="Sort by <?= strtolower($label) ?>">
                                <?= $label ?>
                            </a>
                        </th>
                    <?php endforeach; ?>
                    <th data-bs-toggle="tooltip" title="View payment receipts">Receipt</th>
                    <th data-bs-toggle="tooltip" title="Payment actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="9">No payments found matching your criteria.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?= htmlspecialchars($payment['member_name']) ?></td>
                            <td><?= htmlspecialchars($payment['plan_name']) ?></td>
                            <td>Php <?= number_format($payment['amount'], 2) ?></td>
                            <td>
                                <span class="badge bg-<?= $payment['status'] === 'Paid' ? 'success' : ($payment['status'] === 'Overdue' ? 'danger' : 'warning') ?>" 
                                      data-bs-toggle="tooltip" 
                                      title="Payment Status: <?= htmlspecialchars($payment['status']) ?>">
                                    <?= htmlspecialchars($payment['status']) ?>
                                </span>
                                <?php if ($payment['status'] !== 'Paid'): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">
                                        <button type="submit" name="toggle_status" 
                                                class="btn btn-success btn-sm toggle-paid-btn mt-1"
                                                data-bs-toggle="tooltip" 
                                                title="Mark as Paid and Send Receipt">
                                            ✅ Mark Paid
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td><?= date("F d, Y", strtotime($payment['payment_date'])) ?></td>
                            <td><?= htmlspecialchars($payment['transaction_id'] ?? 'N/A') ?></td>
                            <td><?= $payment['transaction_time'] ? date("F d, Y H:i:s", strtotime($payment['transaction_time'])) : 'N/A' ?></td>
                            <td>
                                <?php if (!empty($payment['receipt'])): ?>
                                    <a href="../receipts/<?= htmlspecialchars($payment['receipt']) ?>" 
                                       target="_blank" 
                                       class="btn btn-sm btn-success" 
                                       data-bs-toggle="tooltip" 
                                       title="View uploaded receipt">
                                        📂 View
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">No Receipt</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="receipt.php?id=<?= $payment['id'] ?>" 
                                       class="btn btn-info btn-sm" 
                                       data-bs-toggle="tooltip" 
                                       title="View receipt details">🧾</a>
                                    <a href="edit_payment.php?id=<?= $payment['id'] ?>" 
                                       class="btn btn-warning btn-sm" 
                                       data-bs-toggle="tooltip" 
                                       title="Edit payment details">✏️</a>
                                    <a href="delete_payment.php?id=<?= $payment['id'] ?>" 
                                       class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Are you sure you want to delete this payment?')" 
                                       data-bs-toggle="tooltip" 
                                       title="Delete this payment">🗑</a>
                                    <button class="btn btn-secondary btn-sm" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#historyModal<?= $payment['member_id'] ?>" 
                                            data-bs-toggle="tooltip" 
                                            title="View payment history">📜</button>
                                    <a href="upload_receipt.php?id=<?= $payment['id'] ?>" 
                                       class="btn btn-primary btn-sm" 
                                       data-bs-toggle="tooltip" 
                                       title="Upload receipt for this payment">📤</a>
                                </div>
                            </td>
                        </tr>

                        <!-- Payment History Modal -->
                        <div class="modal fade" 
                             id="historyModal<?= $payment['member_id'] ?>" 
                             tabindex="-1" 
                             aria-labelledby="historyLabel<?= $payment['member_id'] ?>" 
                             aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="historyLabel<?= $payment['member_id'] ?>">
                                            📜 Payment History - <?= htmlspecialchars($payment['member_name']) ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body overflow-auto" style="max-height: 500px;">
                                        <?php
                                        $stmtHist = $pdo->prepare(
                                            "SELECT * FROM payments 
                                             WHERE member_id = ? 
                                             ORDER BY payment_date DESC"
                                        );
                                        $stmtHist->execute([$payment['member_id']]);
                                        $history = $stmtHist->fetchAll(PDO::FETCH_ASSOC);
                                        ?>
                                        <?php if (empty($history)): ?>
                                            <p>No payment history available.</p>
                                        <?php else: ?>
                                            <ul class="list-group">
                                                <?php foreach ($history as $record): ?>
                                                    <li class="list-group-item">
                                                        <?= date("F d, Y H:i:s", strtotime($record['transaction_time'] ?? $record['payment_date'])) ?> - 
                                                        <strong>₱<?= number_format($record['amount'], 2) ?></strong> 
                                                        (Transaction ID: <?= htmlspecialchars($record['transaction_id'] ?? 'N/A') ?>)
                                                        <span class="badge bg-<?= $record['status'] === 'Paid' ? 'success' : ($record['status'] === 'Overdue' ? 'danger' : 'warning') ?>">
                                                            <?= htmlspecialchars($record['status']) ?>
                                                        </span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Alert Modal -->
    <?php if (!empty($alertMessage)): ?>
    <div class="modal fade" id="alertModal" tabindex="-1" aria-labelledby="alertModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-<?= $alertType ?>">
                    <h5 class="modal-title text-white" id="alertModalLabel">
                        <?= $alertType === 'success' ? 'Success' : ($alertType === 'warning' ? 'Warning' : 'Error') ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?= htmlspecialchars($alertMessage) ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-<?= $alertType ?>" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<?php include 'script.php';?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    // Initialize tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));

    // Show alert modal if there's a message
    <?php if (!empty($alertMessage)): ?>
        var alertModal = new bootstrap.Modal(document.getElementById('alertModal'), {});
        alertModal.show();
    <?php endif; ?>
});
</script>
</body>
</html>