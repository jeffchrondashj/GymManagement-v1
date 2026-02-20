<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$current_month = date('Y-m');
$current_date = date('Y-m-d');

// Fetch total members
$total_members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();

// Fetch active members
$stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE status = 'Active'");
$stmt->execute();
$active_members = $stmt->fetchColumn();

// Fetch monthly revenue
$stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE status = 'Paid' AND DATE_FORMAT(payment_date, '%Y-%m') = :current_month");
$stmt->execute(['current_month' => $current_month]);
$monthly_revenue = $stmt->fetchColumn() ?? 0;

// Fetch today's check-ins
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE DATE(checkin_time) = :current_date");
$stmt->execute(['current_date' => $current_date]);
$daily_checkins = $stmt->fetchColumn();

// Fetch latest announcements
$stmt = $pdo->prepare("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch latest payments
$stmt = $pdo->prepare("
    SELECT p.*, m.name AS member_name, mp.name AS plan_name 
    FROM payments p 
    JOIN members m ON p.member_id = m.id 
    JOIN membership_plans mp ON p.plan_id = mp.id 
    ORDER BY p.payment_date DESC LIMIT 5
");
$stmt->execute();
$recent_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch weekly check-ins
$weekly_checkins = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE DATE(checkin_time) = :date");
    $stmt->execute(['date' => $date]);
    $weekly_checkins[] = [
        'date' => date('M d', strtotime($date)),
        'checkins' => (int) $stmt->fetchColumn()
    ];
}

echo json_encode([
    'total_members' => $total_members,
    'active_members' => $active_members,
    'monthly_revenue' => number_format($monthly_revenue, 2),
    'daily_checkins' => $daily_checkins,
    'announcements' => $announcements,
    'recent_payments' => $recent_payments,
    'weekly_checkins' => $weekly_checkins
]);
?>
