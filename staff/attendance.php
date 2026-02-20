<?php
session_start();
require 'db.php'; // Database connection

// Ensure staff is logged in
if (!isset($_SESSION['staff_id'])) {
    header("Location: index.php");
    exit;
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Search filter
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchCondition = $searchQuery ? "WHERE CONCAT(m.firstname, ' ', m.lastname, ' ', COALESCE(m.generation_title, '')) LIKE :search" : "";

// Get total records count
$sqlTotal = "SELECT COUNT(*) FROM attendance a JOIN members m ON a.member_id = m.id $searchCondition";
$stmtTotal = $pdo->prepare($sqlTotal);
if ($searchQuery) {
    $stmtTotal->bindValue(':search', "%$searchQuery%", PDO::PARAM_STR);
}
$stmtTotal->execute();
$totalRecords = $stmtTotal->fetchColumn();
$totalPages = max(1, ceil($totalRecords / $limit));

// Fetch attendance records with pagination
$sql = "SELECT a.id, m.firstname, m.lastname, m.generation_title, a.checkin_time, a.checkout_time, a.status 
        FROM attendance a 
        JOIN members m ON a.member_id = m.id
        $searchCondition
        ORDER BY a.checkin_time DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
if ($searchQuery) {
    $stmt->bindValue(':search', "%$searchQuery%", PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch members for check-in
$members = $pdo->query("SELECT id, firstname, lastname, generation_title FROM members ORDER BY lastname, firstname")
               ->fetchAll(PDO::FETCH_ASSOC);

// Handle check-in POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['member_id']) && isset($_POST['csrf_token'])) {
    // CSRF Validation
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid request token!";
        header("Location: attendance.php");
        exit;
    }

    // Validate member_id
    $member_id = filter_var(trim($_POST['member_id']), FILTER_VALIDATE_INT);
    if ($member_id === false || $member_id <= 0) {
        $_SESSION['error'] = "Invalid member ID!";
        header("Location: attendance.php");
        exit;
    }

    // Verify member exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE id = :id");
    $stmt->execute([':id' => $member_id]);
    if ($stmt->fetchColumn() == 0) {
        $_SESSION['error'] = "Member does not exist!";
        header("Location: attendance.php");
        exit;
    }

    // Check for existing check-in
    try {
        $pdo->beginTransaction();
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM attendance 
                                  WHERE member_id = :member_id 
                                  AND checkout_time IS NULL 
                                  AND status = 'Checked In'");
        $checkStmt->execute([':member_id' => $member_id]);
        if ($checkStmt->fetchColumn() > 0) {
            $pdo->rollBack();
            $_SESSION['error'] = "Member is already checked in!";
            header("Location: attendance.php");
            exit;
        }

        // Insert new attendance record
        $stmt = $pdo->prepare("INSERT INTO attendance (member_id, checkin_time, status) 
                              VALUES (:member_id, NOW(), 'Checked In')");
        $stmt->execute([':member_id' => $member_id]);
        $pdo->commit();
        $_SESSION['success'] = "Member checked in successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error checking in member: " . $e->getMessage();
    }
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (staff_id, action, details) VALUES (:staff_id, 'Check-In', :details)");
$logStmt->execute([
    ':staff_id' => $_SESSION['staff_id'],
    ':details' => "Checked in member ID: $member_id"
]);


    header("Location: attendance.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Monitoring</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-top: 20px;
        }
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
        }
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
        .table thead {
            background-color: #007bff;
            color: white;
        }
        .pagination .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
        }
        .is-invalid {
            border-color: #dc3545 !important;
        }
        .invalid-feedback {
            display: none;
            color: #dc3545;
            font-size: 0.875em;
            margin-top: 0.25rem;
        }
        .is-invalid ~ .invalid-feedback {
            display: block;
        }
        /* Select2 Bootstrap Integration */
        .select2-container--default .select2-selection--single {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            height: 38px;
            padding: 0.375rem 0.75rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 24px;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container">
    <div class="card">
        <h2 class="text-center mb-4">
            <i class="fas fa-user-clock me-2"></i>Attendance Monitoring
        </h2>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php elseif (!empty($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="d-flex justify-content-between mb-3 flex-wrap gap-3">
            <form class="d-flex" method="GET" style="max-width: 400px; flex-grow: 1;">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search members..." 
                           value="<?= htmlspecialchars($searchQuery) ?>" maxlength="100">
                    <button class="btn btn-outline-secondary" type="submit">Search</button>
                </div>
            </form>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#checkinModal">
                <i class="fas fa-plus me-2"></i>Check-In Member
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr class="text-center">
                        <th>#</th>
                        <th>Member</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendance)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="fas fa-info-circle me-2"></i>No records found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attendance as $index => $record): ?>
                            <tr class="text-center">
                                <td><?= $index + 1 + $offset ?></td>
                                <td><?= htmlspecialchars(trim("{$record['firstname']} {$record['lastname']} {$record['generation_title']}")) ?></td>
                                <td><?= htmlspecialchars((new DateTime($record['checkin_time']))->format('Y-m-d h:i A')) ?></td>
                                <td><?= $record['checkout_time'] ? htmlspecialchars((new DateTime($record['checkout_time']))->format('Y-m-d h:i A')) : '---' ?></td>
                                <td>
                                    <span class="badge <?= $record['status'] === 'Checked In' ? 'bg-warning' : 'bg-success' ?>">
                                        <?= htmlspecialchars($record['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($record['status'] === 'Checked In'): ?>
                                        <form action="checkout.php" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($record['id']) ?>">
                                            <button type="submit" class="btn btn-warning btn-sm">
                                                <i class="fas fa-sign-out-alt me-1"></i>Check-Out
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-success btn-sm" disabled>
                                            <i class="fas fa-check me-1"></i>Completed
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($attendance)): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mt-4">
                    <li class="page-item <?= $page == 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($searchQuery) ?>" aria-label="Previous">
                            <span aria-hidden="true">« Previous</span>
                        </a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($searchQuery) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page == $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($searchQuery) ?>" aria-label="Next">
                            <span aria-hidden="true">Next »</span>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Check-In Modal -->
<div class="modal fade" id="checkinModal" tabindex="-1" aria-labelledby="checkinModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="checkinModalLabel">
                    <i class="fas fa-user-plus me-2"></i>Check-In Member
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="attendance.php" id="checkinForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="member_id" class="form-label">Select Member</label>
                        <select name="member_id" id="member_id" class="form-select select2" required>
                            <option value="">-- Select Member --</option>
                            <?php foreach ($members as $member): ?>
                                <option value="<?= htmlspecialchars($member['id']) ?>">
                                    <?= htmlspecialchars(trim("{$member['firstname']} {$member['lastname']} {$member['generation_title']}")) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback" id="memberError">Please select a member</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-2"></i>Check-In
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Close
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Scripts -->

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2
    $('#member_id').select2({
        placeholder: '-- Select Member --',
        allowClear: true,
        width: '100%',
        dropdownParent: $('#checkinModal') // Ensures dropdown renders correctly in modal
    });

    // Form submission handling
    $('#checkinForm').on('submit', function(e) {
        e.preventDefault();
        let isValid = true;
        let errorMessage = '';

        // Validate member selection
        const memberId = $('#member_id').val();
        if (!memberId || memberId === '') {
            isValid = false;
            errorMessage = 'Please select a member to check in.';
            $('#member_id').next('.select2').addClass('is-invalid');
            $('#memberError').show();
        } else {
            $('#member_id').next('.select2').removeClass('is-invalid');
            $('#memberError').hide();
        }

        // If validation fails, show error
        if (!isValid) {
            if ($('#validationError').length === 0) {
                $('.modal-body').prepend(`
                    <div id="validationError" class="alert alert-danger alert-dismissible fade show" role="alert">
                        ${errorMessage}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `);
            }
            return false;
        }

        // If valid, submit the form
        this.submit();
    });

    // Real-time validation on change
    $('#member_id').on('change', function() {
        if ($(this).val() !== '') {
            $(this).next('.select2').removeClass('is-invalid');
            $('#memberError').hide();
        }
    });
});
</script>
</body>
</html>