<?php
session_start();
session_regenerate_id(true); // Prevent session fixation attacks

require '../db.php';

// Ensure only admin can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Get member ID from URL safely
$member_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

if ($member_id <= 0) {
    http_response_code(400);
    echo "<div class='alert alert-danger text-center mt-5'>Invalid Member ID.</div>";
    exit;
}

try {
    // Prepare the SQL statement
    $stmt = $pdo->prepare("
        SELECT m.*, p.name AS plan_name
        FROM members m
        LEFT JOIN membership_plans p ON m.plan_id = p.id
        WHERE m.id = :id
    ");
    $stmt->execute([':id' => $member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$member) {
        http_response_code(404);
        echo "<div class='alert alert-danger text-center mt-5'>Member not found.</div>";
        exit;
    }
} catch (PDOException $e) {
    echo "<div class='alert alert-danger text-center mt-5'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    exit;
}

// Helper function to safely output data
function safe_output($value) {
    return empty(trim($value)) ? '-' : htmlspecialchars($value);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Profile - <?= safe_output($member['firstname']) . ' ' . safe_output($member['lastname']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        :root {
            --primary-color: #FFBD59;
            --matte-white: #F5F5F5;
            --matte-black: #2D2D2D;
        }
        body {
            background-color: var(--matte-white);
            color: var(--matte-black);
        }
        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(45, 45, 45, 0.1);
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-5">
        <div class="card">
            <div class="card-header">
                <h2>Member Profile</h2>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <img src="<?= safe_output($member['photo']) ?: '../assets/default.png' ?>"
                             class="profile-photo mb-3"
                             alt="Profile photo">
                        <h4><?= safe_output($member['firstname']) . ' ' . safe_output($member['lastname']) ?></h4>
                        <p><?= safe_output($member['generation_title']) ?></p>
                    </div>
                    <div class="col-md-8">
                        <dl class="row">
                            <dt class="col-sm-3">Email:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['email']) ?></dd>

                            <dt class="col-sm-3">Phone:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['phone']) ?></dd>

                            <dt class="col-sm-3">Status:</dt>
                            <dd class="col-sm-9">
                                <span class="badge <?= ($member['status'] ?? '') === 'Active' ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= safe_output($member['status']) ?>
                                </span>
                            </dd>

                            <dt class="col-sm-3">Plan:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['plan_name']) ?></dd>

                            <dt class="col-sm-3">Membership Type:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['membership_type']) ?></dd>

                            <dt class="col-sm-3">Sex:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['sex']) ?></dd>

                            <dt class="col-sm-3">Date of Birth:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['date_of_birth']) ?></dd>

                            <dt class="col-sm-3">Age:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['age']) ?></dd>

                            <dt class="col-sm-3">Address:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['address']) ?></dd>

                            <dt class="col-sm-3">Start Date:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['start_date']) ?></dd>

                            <dt class="col-sm-3">End Date:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['end_date']) ?></dd>

                            <dt class="col-sm-3">Created:</dt>
                            <dd class="col-sm-9"><?= safe_output($member['created_at']) ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a href="manage_members.php" class="btn btn-secondary">← Back to Members</a>
                <a href="edit_member.php?id=<?= htmlspecialchars($member['id']) ?>" class="btn btn-info">✏️ Edit Profile</a>
            </div>
        </div>
    </div>
</body>
</html>
