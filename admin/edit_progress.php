<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$progress_id = $_GET['id'];

// Fetch the progress entry
$stmt = $pdo->prepare("SELECT * FROM progress WHERE id = ?");
$stmt->execute([$progress_id]);
$progress = $stmt->fetch();

if (!$progress) {
    die("Progress record not found.");
}

// Fetch member name
$member_stmt = $pdo->prepare("SELECT name FROM members WHERE id = ?");
$member_stmt->execute([$progress['member_id']]);
$member = $member_stmt->fetch();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $weight = $_POST['weight'];
    $body_fat = $_POST['body_fat'];
    $muscle_mass = $_POST['muscle_mass'];
    $workout_routine = $_POST['workout_routine'];
    $fitness_goal = $_POST['fitness_goal'];

    $update_stmt = $pdo->prepare("UPDATE progress SET weight = ?, body_fat = ?, muscle_mass = ?, workout_routine = ?, fitness_goal = ? WHERE id = ?");
    $update_stmt->execute([$weight, $body_fat, $muscle_mass, $workout_routine, $fitness_goal, $progress_id]);

    header("Location: progress.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Progress</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<div class="container mt-4">
    <h2>✏️ Edit Member Progress</h2>
    <p><strong>Member:</strong> <?= htmlspecialchars($member['name']) ?></p>

    <form method="POST">
        <div class="mb-3">
            <label for="weight" class="form-label">Weight (kg)</label>
            <input type="number" step="0.1" name="weight" class="form-control" value="<?= $progress['weight'] ?>" required>
        </div>
        <div class="mb-3">
            <label for="body_fat" class="form-label">Body Fat (%)</label>
            <input type="number" step="0.1" name="body_fat" class="form-control" value="<?= $progress['body_fat'] ?>">
        </div>
        <div class="mb-3">
            <label for="muscle_mass" class="form-label">Muscle Mass (%)</label>
            <input type="number" step="0.1" name="muscle_mass" class="form-control" value="<?= $progress['muscle_mass'] ?>">
        </div>
        <div class="mb-3">
            <label for="workout_routine" class="form-label">Workout Routine</label>
            <textarea name="workout_routine" class="form-control"><?= htmlspecialchars($progress['workout_routine']) ?></textarea>
        </div>
        <div class="mb-3">
            <label for="fitness_goal" class="form-label">Fitness Goal</label>
            <textarea name="fitness_goal" class="form-control"><?= htmlspecialchars($progress['fitness_goal']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-success">💾 Update Progress</button>
        <a href="progress.php" class="btn btn-secondary">🔙 Cancel</a>
    </form>
</div>

</body>
</html>
