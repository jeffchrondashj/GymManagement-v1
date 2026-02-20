<?php
require 'db.php'; // Include your database connection
session_start();
// Include your database connection
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
try {
    $stmt = $pdo->prepare("
    SELECT id, firstname, lastname, email, phone, end_date, status
    FROM members
    WHERE end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    AND status = 'Active'
    ORDER BY end_date ASC
");

    $stmt->execute();
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Query failed: " . $e->getMessage());
}
include 'navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Expiring Memberships</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2 class="mb-4">Expiring Memberships (Next 7 Days)</h2>
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($members) > 0): ?>
                    <?php foreach ($members as $index => $member): ?>
                        <tr>
                            <td><?= $index + 1; ?></td>
                            <td><?= htmlspecialchars($member['firstname'] . ' ' . $member['lastname']); ?></td>
                            <td><?= htmlspecialchars($member['email']); ?></td>
                            <td><?= htmlspecialchars($member['phone']); ?></td>
                            <td><?= htmlspecialchars($member['end_date']); ?></td>
                            <td><span class="badge bg-warning"><?= htmlspecialchars($member['status']); ?></span></td>
                            <td>
                                <form id="reminderForm_<?= $index; ?>">
                                    <input type="hidden" name="email" value="<?= htmlspecialchars($member['email']); ?>">
                                    <input type="hidden" name="name" value="<?= htmlspecialchars($member['firstname'] . ' ' . $member['lastname']); ?>">
                                    <input type="hidden" name="end_date" value="<?= htmlspecialchars($member['end_date']); ?>">
                                    <button type="button" class="btn btn-primary btn-sm" onclick="sendReminder(<?= $index; ?>)">Send Reminder</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">No expiring memberships found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="resultModal" tabindex="-1" aria-labelledby="resultModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="resultModalLabel">Result</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalBody">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

   <?php include 'script.php';?>
    <script>
        function sendReminder(index) {
            const form = document.getElementById('reminderForm_' + index);
            const formData = new FormData(form);

            fetch('send_reminder.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const modalBody = document.getElementById('modalBody');
                modalBody.textContent = data.message;
                const resultModal = new bootstrap.Modal(document.getElementById('resultModal'));
                resultModal.show();
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
    </script>
</body>
</html>
