<?php
session_start();
include('../db.php');


if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch all members
$query = "SELECT id, name, email FROM members ORDER BY name ASC";
$stmt = $pdo->prepare($query);
$stmt->execute();
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member Workout Plans</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>

<?php include 'navbar.php'; ?>
<div class="container mt-4">
    <h2 class="text-center mb-4">Member Workout Plans</h2>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Member Name</th>
                <th>Email</th>
                <th>Workout Plan</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($members as $member): ?>
            <tr>
                <td><?= htmlspecialchars($member['name']); ?></td>
                <td><?= htmlspecialchars($member['email']); ?></td>
                <td>
                    <button class="btn btn-primary btn-sm view-workout-btn" data-member-id="<?= $member['id']; ?>" data-bs-toggle="modal" data-bs-target="#workoutModal">
                        View Plan
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Workout Plan Modal -->
<div class="modal fade" id="workoutModal" tabindex="-1" aria-labelledby="workoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="workoutModalLabel">Workout Plan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="workoutContent">
                    <p class="text-center">Loading...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $(".view-workout-btn").click(function() {
        var member_id = $(this).data("member-id");

        $("#workoutContent").html("<p class='text-center'>Loading...</p>");

        $.ajax({
            url: "fetch_member_workout.php",
            type: "GET",
            data: { member_id: member_id },
            success: function(response) {
                $("#workoutContent").html(response);
            }
        });
    });
});
</script>
</body>
</html>
