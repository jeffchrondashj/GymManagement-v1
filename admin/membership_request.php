<?php
session_start();
require '../db.php';

// Include PHPMailer manually
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Ensure only admin/staff can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];
$message = "";

// Fetch pending renewal requests
try {
    $stmt = $pdo->prepare("SELECT r.id, r.member_id, m.firstname, m.lastname, m.generation_title, m.email,
               p.name AS plan_name, p.price, p.duration, r.requested_at 
        FROM membership_requests r
        JOIN members m ON r.member_id = m.id
        JOIN membership_plans p ON r.plan_id = p.id
        WHERE r.status = 'Pending'");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ Error fetching requests: " . htmlspecialchars($e->getMessage()));
}

// Function to send email
function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com'; // Set your SMTP host
        $mail->SMTPAuth = true;
        $mail->Username = 'superredmetallic3@gmail.com'; // Your SMTP username
        $mail->Password = 'uwmf oyto ausd nlcf'; // Your SMTP password or App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Recipients
        $mail->setFrom('superredmetallic3@gmail.com', 'Super Red Metallic Fitness Gym');
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return "Email could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}

// Handle approval or rejection
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['request_id'], $_POST['action'])) {
    $request_id = intval($_POST['request_id']);
    $action = $_POST['action'];

    if ($action === "approve") {
        try {
            // Fetch request details including email
            $stmt = $pdo->prepare("SELECT r.*, m.email, m.firstname, m.lastname, p.name AS plan_name, p.price, p.duration 
                FROM membership_requests r
                JOIN members m ON r.member_id = m.id
                JOIN membership_plans p ON r.plan_id = p.id
                WHERE r.id = ?");
            $stmt->execute([$request_id]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($request) {
                $member_id = intval($request['member_id']);
                $plan_id = intval($request['plan_id']);
                $email = $request['email'];
                $firstname = $request['firstname'];
                $lastname = $request['lastname'];
                $plan_name = $request['plan_name'];
                $price = floatval($request['price']);
                $duration = intval($request['duration']);
                $member_name = "$firstname $lastname";

                // Fetch plan details
                $stmt = $pdo->prepare("SELECT duration, price FROM membership_plans WHERE id = ?");
                $stmt->execute([$plan_id]);
                $plan = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($plan) {
                    $duration = intval($plan['duration']);
                    $price = floatval($plan['price']);

                    // Update membership dates
                    $pdo->prepare("UPDATE members 
                        SET start_date = IF(end_date >= CURDATE(), start_date, CURDATE()),
                            end_date = IF(end_date >= CURDATE(), DATE_ADD(end_date, INTERVAL ? DAY), DATE_ADD(CURDATE(), INTERVAL ? DAY)),
                            plan_id = ?, 
                            status = 'Active' 
                        WHERE id = ?")->execute([$duration, $duration, $plan_id, $member_id]);

                    // Prevent duplicate pending payments
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE member_id = ? AND plan_id = ? AND status = 'Pending'");
                    $stmt->execute([$member_id, $plan_id]);

                    if ($stmt->fetchColumn() == 0) {
                        $pdo->prepare("INSERT INTO payments (member_id, plan_id, amount, status, payment_date) 
                            VALUES (?, ?, ?, 'Pending', NOW())")->execute([$member_id, $plan_id, $price]);
                    }

                    // Mark request as approved
                    $pdo->prepare("UPDATE membership_requests SET status = 'Approved' WHERE id = ?")->execute([$request_id]);

                    // Log the action
                    $pdo->prepare("INSERT INTO activity_logs (admin_id, member_id, action, details) VALUES (?, ?, 'Approve', ?)")
                        ->execute([$admin_id, $member_id, "Approved membership renewal for $member_name (Plan: $plan_name, Price: Php $price, Duration: $duration days)"]);

                    // Send approval email
                    $emailSubject = "Membership Renewal Approved";
                    $emailBody = "
                        <h2>Membership Renewal Approved</h2>
                        <p>Dear $member_name,</p>
                        <p>Your membership buy/renewal request has been approved!</p>
                        <p><strong>Plan Details:</strong></p>
                        <ul>
                            <li>Plan: $plan_name</li>
                            <li>Price: Php " . number_format($price, 2) . "</li>
                            <li>Duration: $duration days</li>
                        </ul>
                        <p>Please complete your payment to activate your membership.</p>
                        <p>Thank you!</p>
                        <p>Membership System Team</p>
                    ";
                    $emailResult = sendEmail($email, $emailSubject, $emailBody);
                    if ($emailResult !== true) {
                        $message .= "<p class='alert alert-warning'>⚠️ $emailResult</p>";
                    }

                    $message = "<p class='alert alert-success'>✅ Membership buy/renewed successfully! Payment is pending. Email notification sent.</p>";
                }
            }
        } catch (PDOException $e) {
            $message = "<p class='alert alert-danger'>❌ Error updating membership: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    } elseif ($action === "reject") {
        try {
            // Fetch request details for email
            $stmt = $pdo->prepare("SELECT r.*, m.email, m.firstname, m.lastname, p.name AS plan_name, p.price, p.duration 
                FROM membership_requests r
                JOIN members m ON r.member_id = m.id
                JOIN membership_plans p ON r.plan_id = p.id
                WHERE r.id = ?");
            $stmt->execute([$request_id]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($request) {
                $member_id = intval($request['member_id']);
                $email = $request['email'];
                $firstname = $request['firstname'];
                $lastname = $request['lastname'];
                $plan_name = $request['plan_name'];
                $price = floatval($request['price']);
                $duration = intval($request['duration']);
                $member_name = "$firstname $lastname";

                $pdo->prepare("UPDATE membership_requests SET status = 'Rejected' WHERE id = ?")->execute([$request_id]);

                // Log the action
                $pdo->prepare("INSERT INTO activity_logs (admin_id, member_id, action, details) VALUES (?, ?, 'Reject', ?)")
                    ->execute([$admin_id, $member_id, "Rejected membership renewal for $member_name"]);

                // Send rejection email
                $emailSubject = "Membership Renewal Rejected";
                $emailBody = "
                    <h2>Membership Renewal Rejected</h2>
                    <p>Dear $member_name,</p>
                    <p>We regret to inform you that your membership renewal request has been rejected.</p>
                    <p><strong>Plan Details:</strong></p>
                    <ul>
                        <li>Plan: $plan_name</li>
                        <li>Price: Php " . number_format($price, 2) . "</li>
                        <li>Duration: $duration days</li>
                    </ul>
                    <p>Please contact our support team for more information.</p>
                    <p>Thank you,</p>
                    <p>Membership System Team</p>
                ";
                $emailResult = sendEmail($email, $emailSubject, $emailBody);
                if ($emailResult !== true) {
                    $message .= "<p class='alert alert-warning'>⚠️ $emailResult</p>";
                }

                $message = "<p class='alert alert-warning'>❌ Membership request rejected. Email notification sent.</p>";
            }
        } catch (PDOException $e) {
            $message = "<p class='alert alert-danger'>❌ Error rejecting request: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Requests</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        :root {
            --primary-color: #FFBD59; /* Golden yellow */
            --matte-white: #F5F5F5;   /* Light gray as matte white */
            --matte-black: #2D2D2D;   /* Dark gray as matte black */
        }

        body {
            background-color: var(--matte-white);
            color: var(--matte-black);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 1200px;
            margin-top: 30px;
            padding: 20px;
        }

        h2 {
            color: var(--matte-black);
            font-weight: 600;
            border-bottom: 3px solid var(--primary-color);
            padding-bottom: 10px;
            margin-bottom: 25px;
        }

        .table {
            background-color: #FFFFFF;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(45, 45, 45, 0.1);
            overflow: hidden;
        }

        .table th {
            background-color: var(--matte-black);
            color: var(--matte-white);
            border: none;
            padding: 15px;
        }

        .table td {
            vertical-align: middle;
            padding: 15px;
            border-color: var(--matte-white);
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(255, 189, 89, 0.05); /* Very light golden tint */
        }

        .table-hover tbody tr:hover {
            background-color: rgba(255, 189, 89, 0.1);
            transition: background-color 0.3s ease;
        }

        .btn {
            border-radius: 5px;
            padding: 6px 12px;
            transition: all 0.3s ease;
        }

        .btn-success {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: var(--matte-black);
            margin-right: 5px;
        }

        .btn-success:hover {
            background-color: #e6a94e;
            border-color: #e6a94e;
            color: var(--matte-black);
        }

        .btn-danger {
            background-color: var(--matte-black);
            border-color: var(--matte-black);
            color: var(--matte-white);
        }

        .btn-danger:hover {
            background-color: #404040;
            border-color: #404040;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: var(--matte-black);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-primary:hover {
            background-color: #e6a94e;
            border-color: #e6a94e;
            color: var(--matte-black);
        }

        .alert {
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .modal-content {
            border-radius: 10px;
        }

        .modal-header {
            background-color: var(--matte-black);
            color: var(--matte-white);
            border-bottom: none;
        }

        .modal-footer {
            border-top: none;
        }

        @media (max-width: 768px) {
            .table th, .table td {
                padding: 10px;
            }

            .btn-sm {
                width: 100%;
                margin: 5px 0;
            }

            .container {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container">
    <h2>📋 Membership Requests</h2>

    <?php if (isset($message)): ?>
        <div class="alert alert-info"><?=($message) ?></div>
    <?php endif; ?>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Member</th>
                <th>Plan</th>
                <th>Price</th>
                <th>Duration</th>
                <th>Requested At</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><?= htmlspecialchars($request['firstname'] . ' ' . $request['lastname'] . ' ' . $request['generation_title']) ?></td>
                    <td><?= htmlspecialchars($request['plan_name']) ?></td>
                    <td>Php<?= number_format($request['price'], 2) ?></td>
                    <td><?= $request['duration'] ?> Days</td>
                    <td><?= htmlspecialchars($request['requested_at']) ?></td>
                    <td>
                        <!-- Approve Button with Modal Trigger -->
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#approveModal<?= $request['id'] ?>">
                            ✅ Approve
                        </button>
                        <!-- Reject Button with Modal Trigger -->
                        <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $request['id'] ?>">
                            ❌ Reject
                        </button>

                        <!-- Approve Modal -->
                        <div class="modal fade" id="approveModal<?= $request['id'] ?>" tabindex="-1" aria-labelledby="approveModalLabel<?= $request['id'] ?>" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="approveModalLabel<?= $request['id'] ?>">Confirm Approval</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        Are you sure you want to approve the membership renewal for 
                                        <strong><?= htmlspecialchars($request['firstname'] . ' ' . $request['lastname']) ?></strong>?
                                        <br>
                                        <strong>Plan:</strong> <?= htmlspecialchars($request['plan_name']) ?><br>
                                        <strong>Price:</strong> Php<?= number_format($request['price'], 2) ?><br>
                                        <strong>Duration:</strong> <?= $request['duration'] ?> Days
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <form action="" method="post" class="d-inline">
                                            <input type="hidden" name="request_id" value="<?= intval($request['id']) ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-success">✅ Approve</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Reject Modal -->
                        <div class="modal fade" id="rejectModal<?= $request['id'] ?>" tabindex="-1" aria-labelledby="rejectModalLabel<?= $request['id'] ?>" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="rejectModalLabel<?= $request['id'] ?>">Confirm Rejection</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        Are you sure you want to reject the membership renewal for 
                                        <strong><?= htmlspecialchars($request['firstname'] . ' ' . $request['lastname']) ?></strong>?
                                        <br>
                                        <strong>Plan:</strong> <?= htmlspecialchars($request['plan_name']) ?><br>
                                        <strong>Price:</strong> Php<?= number_format($request['price'], 2) ?><br>
                                        <strong>Duration:</strong> <?= $request['duration'] ?> Days
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <form action="" method="post" class="d-inline">
                                            <input type="hidden" name="request_id" value="<?= intval($request['id']) ?>">
                                            <button type="submit" name="action" value="reject" class="btn btn-danger">❌ Reject</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <a href="payments.php" class="btn btn-primary mt-3">💳 View Pending Payments</a>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>