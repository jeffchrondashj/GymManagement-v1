<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Generate CSRF Token if not set
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$success = false;

function validateInput($data) {
    return [
        'plan_name' => trim($data['plan_name'] ?? ''),
        'price' => isset($data['price']) ? floatval($data['price']) : '',
        'description' => trim($data['description'] ?? ''),
        'status' => trim($data['status'] ?? ''),
        'csrf_token' => $data['csrf_token'] ?? ''
    ];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = validateInput($_POST);

    if ($data['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token.");
    }

    if (empty($data['plan_name'])) {
        $errors[] = "Plan name is required";
    } elseif (strlen($data['plan_name']) > 50) {
        $errors[] = "Plan name must be less than 50 characters";
    }

    if ($data['price'] === '' || !is_numeric($data['price']) || $data['price'] < 0) {
        $errors[] = "Valid non-negative price is required";
    }

    if (empty($data['description'])) {
        $errors[] = "Description is required";
    }

    if (!in_array($data['status'], ['active', 'inactive'])) {
        $errors[] = "Invalid status selected";
    }

    if (empty($errors)) {
        if (isset($_POST['add_plan'])) {
            $stmt = $pdo->prepare("INSERT INTO landing_membership_plans (plan_name, price, description, status) VALUES (?, ?, ?, ?)");
            $stmt->execute([$data['plan_name'], $data['price'], $data['description'], $data['status']]);
            $_SESSION['toast'] = ['message' => "Plan added successfully!", 'type' => "success"];
        } elseif (isset($_POST['edit_plan'])) {
            $stmt = $pdo->prepare("UPDATE landing_membership_plans SET plan_name=?, price=?, description=?, status=? WHERE id=?");
            $stmt->execute([$data['plan_name'], $data['price'], $data['description'], $data['status'], $_POST['id']]);
            $_SESSION['toast'] = ['message' => "Plan updated successfully!", 'type' => "success"];
        } elseif (isset($_POST['delete_plan'])) {
            $stmt = $pdo->prepare("DELETE FROM landing_membership_plans WHERE id=?");
            $stmt->execute([$_POST['delete_plan']]);
            $_SESSION['toast'] = ['message' => "Plan deleted successfully!", 'type' => "danger"];
        }
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    } else {
        $_SESSION['toast'] = ['message' => implode(', ', $errors), 'type' => "danger"];
    }
}

$plans = $pdo->query("SELECT * FROM landing_membership_plans")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Membership Plans Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .error-message {
            color: #dc3545;
            font-size: 0.875em;
            margin-top: 0.25rem;
        }
        .is-invalid {
            border-color: #dc3545;
        }
        .table-responsive { margin: 20px 0; }
        .action-btns { display: flex; gap: 5px; }
        .truncate-text {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: pointer;
        }
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1100;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<!-- Toast Notification -->
<div class="toast-container">
    <div id="toastMessage" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body">
                <span id="toastText"></span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<div class="container mt-5">
    <h2 class="mb-4">Membership Plans</h2>

    <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-circle"></i> Add New Plan
    </button>

    <div class="table-responsive">
        <table class="table table-striped" id="plansTable">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($plans as $plan): ?>
                <tr id="planRow<?= $plan['id']; ?>">
                    <td><?= $plan['id']; ?></td>
                    <td><?= htmlspecialchars($plan['plan_name']); ?></td>
                    <td>P<?= number_format($plan['price'], 2); ?></td>
                    <td class="truncate-text" data-fulltext="<?= htmlspecialchars($plan['description']); ?>">
                        <?= htmlspecialchars($plan['description']); ?>
                    </td>
                    <td>
                        <span class="badge bg-<?= $plan['status'] == 'active' ? 'success' : 'secondary'; ?>">
                            <?= ucfirst($plan['status']); ?>
                        </span>
                    </td>
                    <td class="action-btns">
                        <button class="btn btn-sm btn-warning edit-btn"
                                data-id="<?= $plan['id']; ?>"
                                data-name="<?= htmlspecialchars($plan['plan_name']); ?>"
                                data-price="<?= $plan['price']; ?>"
                                data-desc="<?= htmlspecialchars($plan['description']); ?>"
                                data-status="<?= $plan['status']; ?>"
                                data-bs-toggle="modal"
                                data-bs-target="#editModal">Edit</button>

                        <button class="btn btn-sm btn-danger delete-btn"
                                data-id="<?= $plan['id']; ?>"
                                data-name="<?= htmlspecialchars($plan['plan_name']); ?>"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteModal">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Plan Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="addForm">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Plan Name</label>
                        <input type="text" class="form-control" name="plan_name" id="addPlanName" required>
                        <div class="error-message" id="addPlanNameError"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" name="price" id="addPrice" required>
                        <div class="error-message" id="addPriceError"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="addDescription" required></textarea>
                        <div class="error-message" id="addDescriptionError"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="addStatus">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <div class="error-message" id="addStatusError"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_plan" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Plan Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="editForm">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="editId">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Plan Name</label>
                        <input type="text" class="form-control" name="plan_name" id="editPlanName" required>
                        <div class="error-message" id="editPlanNameError"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" name="price" id="editPrice" required>
                        <div class="error-message" id="editPriceError"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="editDescription" required></textarea>
                        <div class="error-message" id="editDescriptionError"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="editStatus">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <div class="error-message" id="editStatusError"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="edit_plan" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Full Description Modal -->
<div class="modal fade" id="viewDescriptionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Plan Description</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="fullDescriptionText"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the plan "<span id="deletePlanName"></span>"?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="post" id="deleteForm">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="delete_plan" id="deletePlanId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<?php include 'script.php';?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#plansTable').DataTable({
        responsive: true
    });

    // Show toast notification if exists
    <?php if (isset($_SESSION['toast'])): ?>
        const toast = new bootstrap.Toast(document.getElementById('toastMessage'));
        $('#toastMessage').addClass('bg-<?= $_SESSION['toast']['type'] ?>');
        $('#toastText').text('<?= $_SESSION['toast']['message'] ?>');
        toast.show();
        <?php unset($_SESSION['toast']); ?>
    <?php endif; ?>

    // View full description when clicking on truncated text
    $(document).on('click', '.truncate-text', function() {
        const fullText = $(this).data('fulltext');
        $('#fullDescriptionText').text(fullText);
        $('#viewDescriptionModal').modal('show');
    });

    // Set up edit modal with data
    $(document).on('click', '.edit-btn', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const price = $(this).data('price');
        const desc = $(this).data('desc');
        const status = $(this).data('status');
        
        $('#editId').val(id);
        $('#editPlanName').val(name);
        $('#editPrice').val(price);
        $('#editDescription').val(desc);
        $('#editStatus').val(status);
        
        // Clear previous errors
        $('.error-message').text('');
        $('.is-invalid').removeClass('is-invalid');
    });

    // Set up delete modal with data
    $(document).on('click', '.delete-btn', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        
        $('#deletePlanId').val(id);
        $('#deletePlanName').text(name);
    });

    // Form validation for add form
    $('#addForm').submit(function(e) {
        e.preventDefault();
        
        // Clear previous errors
        $('.error-message').text('');
        $('.is-invalid').removeClass('is-invalid');
        
        let isValid = true;
        
        // Validate plan name
        const planName = $('#addPlanName').val().trim();
        if (!planName) {
            $('#addPlanNameError').text('Plan name is required');
            $('#addPlanName').addClass('is-invalid');
            isValid = false;
        } else if (planName.length > 50) {
            $('#addPlanNameError').text('Plan name must be less than 50 characters');
            $('#addPlanName').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate price
        const price = $('#addPrice').val().trim();
        if (!price || isNaN(price) || parseFloat(price) < 0) {
            $('#addPriceError').text('Valid non-negative price is required');
            $('#addPrice').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate description
        const description = $('#addDescription').val().trim();
        if (!description) {
            $('#addDescriptionError').text('Description is required');
            $('#addDescription').addClass('is-invalid');
            isValid = false;
        }
        
        if (isValid) {
            this.submit();
        }
    });

    // Form validation for edit form
    $('#editForm').submit(function(e) {
        e.preventDefault();
        
        // Clear previous errors
        $('.error-message').text('');
        $('.is-invalid').removeClass('is-invalid');
        
        let isValid = true;
        
        // Validate plan name
        const planName = $('#editPlanName').val().trim();
        if (!planName) {
            $('#editPlanNameError').text('Plan name is required');
            $('#editPlanName').addClass('is-invalid');
            isValid = false;
        } else if (planName.length > 50) {
            $('#editPlanNameError').text('Plan name must be less than 50 characters');
            $('#editPlanName').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate price
        const price = $('#editPrice').val().trim();
        if (!price || isNaN(price) || parseFloat(price) < 0) {
            $('#editPriceError').text('Valid non-negative price is required');
            $('#editPrice').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate description
        const description = $('#editDescription').val().trim();
        if (!description) {
            $('#editDescriptionError').text('Description is required');
            $('#editDescription').addClass('is-invalid');
            isValid = false;
        }
        
        if (isValid) {
            this.submit();
        }
    });

    // Reset add form when modal is closed
    $('#addModal').on('hidden.bs.modal', function() {
        $('#addForm')[0].reset();
        $('.error-message').text('');
        $('.is-invalid').removeClass('is-invalid');
    });
});
</script>
</body>
</html>