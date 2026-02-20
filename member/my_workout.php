<?php
session_start();
include('../db.php'); // Database connection

// Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: ../login.php");
    exit();
}

$member_id = $_SESSION['member_id'];

// Fetch member's assigned workouts
$query = "SELECT id, workout_name, workout_type, duration, schedule_date, status, notes 
          FROM workouts 
          WHERE member_id = ? 
          ORDER BY schedule_date ASC";
$stmt = $pdo->prepare($query);
$stmt->execute([$member_id]);
$workouts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Workouts</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          integrity="sha384-rbsA4hKNJ+7eJ1ua5TfKEqzQlYq0+MSwOU0J1L1ymk6LBQZ7bA7iU3l+zuI5t9CX" crossorigin="anonymous"
          onerror="this.onerror=null;this.href='assets/css/bootstrap.min.css';">
   
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-5">
    <h2 class="text-center mb-4">My Workout Plan</h2>

    <!-- Display success/error messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php elseif (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="text-end">
        <!-- Add Workout Button -->
        <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addWorkoutModal">
            Add Workout
        </button>
    </div>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Workout Name</th>
                <th>Type</th>
                <th>Duration (Minutes)</th>
                <th>Schedule Date</th>
                <th>Status</th>
                <th>Notes</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($workouts)): ?>
                <?php foreach ($workouts as $workout): ?>
                    <tr>
                        <td><?= htmlspecialchars($workout['workout_name']); ?></td>
                        <td><?= htmlspecialchars($workout['workout_type']); ?></td>
                        <td><?= htmlspecialchars($workout['duration']); ?></td>
                        <td><?= date("M d, Y", strtotime($workout['schedule_date'])); ?></td>
                        <td>
                            <?php if ($workout['status'] == "Completed"): ?>
                                <span class="badge bg-success">Completed</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($workout['notes']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editWorkoutModal<?= $workout['id']; ?>">Edit</button>
                            <?php if ($workout['status'] != "Completed"): ?>
                                <a href="mark_done.php?id=<?= $workout['id']; ?>" class="btn btn-sm btn-success">Done</a>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- Edit Workout Modal -->
                    <div class="modal fade" id="editWorkoutModal<?= $workout['id']; ?>" tabindex="-1" aria-labelledby="editWorkoutModalLabel" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Workout</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="edit_workout.php" method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="workout_id" value="<?= $workout['id']; ?>">

                                        <div class="mb-3">
                                            <label class="form-label">Workout Name:</label>
                                            <input type="text" name="workout_name" class="form-control" value="<?= htmlspecialchars($workout['workout_name']); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Workout Type:</label>
                                            <select name="workout_type" class="form-select" required>
                                                <option value="Cardio" <?= $workout['workout_type'] == "Cardio" ? "selected" : ""; ?>>Cardio</option>
                                                <option value="Strength" <?= $workout['workout_type'] == "Strength" ? "selected" : ""; ?>>Strength</option>
                                                <option value="Flexibility" <?= $workout['workout_type'] == "Flexibility" ? "selected" : ""; ?>>Flexibility</option>
                                                <option value="Balance" <?= $workout['workout_type'] == "Balance" ? "selected" : ""; ?>>Balance</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Duration (Minutes):</label>
                                            <input type="number" name="duration" min="1" class="form-control" value="<?= $workout['duration']; ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Schedule Date:</label>
                                            <input type="date" name="schedule_date" class="form-control" value="<?= $workout['schedule_date']; ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Notes:</label>
                                            <textarea name="notes" class="form-control"><?= htmlspecialchars($workout['notes']); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <input type="submit" name="edit_workout" class="btn btn-primary" value="Update">
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7" class="text-center">No workouts assigned yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Workout Modal -->
<div class="modal fade" id="addWorkoutModal" tabindex="-1" aria-labelledby="addWorkoutModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Workout</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="add_workout.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="member_id" value="<?= $_SESSION['member_id']; ?>">

                    <div class="mb-3">
                        <label class="form-label">Workout Name:</label>
                        <input type="text" name="workout_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Workout Type:</label>
                        <select name="workout_type" class="form-select" required>
                            <option value="Cardio">Cardio</option>
                            <option value="Strength">Strength</option>
                            <option value="Flexibility">Flexibility</option>
                            <option value="Balance">Balance</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Duration (Minutes):</label>
                        <input type="number" name="duration" class="form-control" min="1" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Schedule Date:</label>
                        <input type="date" name="schedule_date" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Notes:</label>
                        <textarea name="notes" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_workout" class="btn btn-primary">Add Workout</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- Bootstrap JS with Fallback -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-4oVY+vQGLgFO8zOizYlO4EwLSQwuc6ddlfpUta2lmDY56hOsIu4h+Ph3G7A4U3mS" 
            crossorigin="anonymous"
            onerror="this.onerror=null;this.src='assets/js/bootstrap.bundle.min.js';">
    </script>
</body>
</html>
