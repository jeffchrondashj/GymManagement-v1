<?php
require 'db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

$query = $pdo->query("SELECT * FROM faqs ORDER BY created_at DESC");
$faqs = $query->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage FAQs</title>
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
    </style>
</head>
<body>

<div class="container mt-4">
    <h2 class="mb-4">FAQ Management</h2>

    <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addFaqModal">
        <i class="bi bi-plus-circle"></i> Add New FAQ
    </button>

    <div id="alertMessage" class="mt-3"></div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped" id="faqsTable">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Question</th>
                    <th>Answer</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($faqs as $faq): ?>
                    <tr id="faqRow<?= $faq['id'] ?>">
                        <td><?= $faq['id'] ?></td>
                        <td><?= htmlspecialchars($faq['question']) ?></td>
                        <td class="truncate-text" data-fulltext="<?= htmlspecialchars($faq['answer']) ?>">
                            <?= htmlspecialchars($faq['answer']) ?>
                        </td>
                        <td class="action-btns">
                            <button class="btn btn-warning btn-sm edit-btn" 
                                    data-id="<?= $faq['id'] ?>"
                                    data-question="<?= htmlspecialchars($faq['question']) ?>"
                                    data-answer="<?= htmlspecialchars($faq['answer']) ?>">
                                Edit
                            </button>
                            <button class="btn btn-danger btn-sm delete-btn" 
                                    data-id="<?= $faq['id'] ?>">
                                Delete
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add FAQ Modal -->
<div class="modal fade" id="addFaqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New FAQ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addFaqForm" novalidate>
                    <div class="mb-3">
                        <label for="addFaqQuestion" class="form-label">Question:</label>
                        <input type="text" name="question" id="addFaqQuestion" class="form-control" required>
                        <div class="error-message" id="addQuestionError"></div>
                    </div>
                    <div class="mb-3">
                        <label for="addFaqAnswer" class="form-label">Answer:</label>
                        <textarea name="answer" id="addFaqAnswer" class="form-control" rows="5" required></textarea>
                        <div class="error-message" id="addAnswerError"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add FAQ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit FAQ Modal -->
<div class="modal fade" id="editFaqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit FAQ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editFaqForm" novalidate>
                    <input type="hidden" name="id" id="editFaqId">
                    <div class="mb-3">
                        <label for="editFaqQuestion" class="form-label">Question:</label>
                        <input type="text" name="question" id="editFaqQuestion" class="form-control" required>
                        <div class="error-message" id="editQuestionError"></div>
                    </div>
                    <div class="mb-3">
                        <label for="editFaqAnswer" class="form-label">Answer:</label>
                        <textarea name="answer" id="editFaqAnswer" class="form-control" rows="5" required></textarea>
                        <div class="error-message" id="editAnswerError"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Update FAQ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- View Full Answer Modal -->
<div class="modal fade" id="viewAnswerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">FAQ Answer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="fullAnswerText"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
    $('#faqsTable').DataTable({
        responsive: true
    });

    // View full answer when clicking on truncated text
    $(document).on('click', '.truncate-text', function() {
        const fullText = $(this).data('fulltext');
        $('#fullAnswerText').text(fullText);
        $('#viewAnswerModal').modal('show');
    });

    // Open edit modal
    $(document).on('click', '.edit-btn', function() {
        const id = $(this).data('id');
        const question = $(this).data('question');
        const answer = $(this).data('answer');
        
        $('#editFaqId').val(id);
        $('#editFaqQuestion').val(question);
        $('#editFaqAnswer').val(answer);
        
        // Clear previous errors
        $('#editQuestionError, #editAnswerError').text('');
        $('#editFaqQuestion, #editFaqAnswer').removeClass('is-invalid');
        
        $('#editFaqModal').modal('show');
    });

    // Delete FAQ with confirmation
    $(document).on('click', '.delete-btn', function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Delete FAQ?',
            text: "Are you sure you want to delete this FAQ? This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('delete_faq.php', { id: id }, function(response) {
                    if (response.success) {
                        $('#faqRow' + id).remove();
                        showAlert('FAQ deleted successfully!', 'success');
                    } else {
                        showAlert(response.message || 'Error deleting FAQ.', 'danger');
                    }
                }, 'json').fail(function() {
                    showAlert('Server error occurred.', 'danger');
                });
            }
        });
    });

    // Form validation function
    function validateForm(formId) {
        let isValid = true;
        const form = $('#' + formId);
        
        // Clear previous errors
        form.find('.error-message').text('');
        form.find('.is-invalid').removeClass('is-invalid');
        
        // Validate question
        const question = form.find('[name="question"]');
        if (!question.val().trim()) {
            form.find('#' + formId.replace('Form', 'QuestionError')).text('Question is required');
            question.addClass('is-invalid');
            isValid = false;
        } else if (question.val().length > 255) {
            form.find('#' + formId.replace('Form', 'QuestionError')).text('Question must be less than 255 characters');
            question.addClass('is-invalid');
            isValid = false;
        }
        
        // Validate answer
        const answer = form.find('[name="answer"]');
        if (!answer.val().trim()) {
            form.find('#' + formId.replace('Form', 'AnswerError')).text('Answer is required');
            answer.addClass('is-invalid');
            isValid = false;
        }
        
        return isValid;
    }

    // Add FAQ form submission
    $('#addFaqForm').submit(function(e) {
        e.preventDefault();
        
        if (!validateForm('addFaqForm')) return;
        
        $.post('add_faq.php', $(this).serialize(), function(response) {
            if (response.success) {
                $('#addFaqModal').modal('hide');
                showAlert('FAQ added successfully!', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                if (response.errors) {
                    if (response.errors.question) {
                        $('#addQuestionError').text(response.errors.question);
                        $('#addFaqQuestion').addClass('is-invalid');
                    }
                    if (response.errors.answer) {
                        $('#addAnswerError').text(response.errors.answer);
                        $('#addFaqAnswer').addClass('is-invalid');
                    }
                } else {
                    showAlert(response.message || 'Error adding FAQ.', 'danger');
                }
            }
        }, 'json').fail(function() {
            showAlert('Server error occurred.', 'danger');
        });
    });

    // Edit FAQ form submission
    $('#editFaqForm').submit(function(e) {
        e.preventDefault();
        
        if (!validateForm('editFaqForm')) return;
        
        $.post('edit_faq.php', $(this).serialize(), function(response) {
            if (response.success) {
                $('#editFaqModal').modal('hide');
                showAlert('FAQ updated successfully!', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                if (response.errors) {
                    if (response.errors.question) {
                        $('#editQuestionError').text(response.errors.question);
                        $('#editFaqQuestion').addClass('is-invalid');
                    }
                    if (response.errors.answer) {
                        $('#editAnswerError').text(response.errors.answer);
                        $('#editFaqAnswer').addClass('is-invalid');
                    }
                } else {
                    showAlert(response.message || 'Error updating FAQ.', 'danger');
                }
            }
        }, 'json').fail(function() {
            showAlert('Server error occurred.', 'danger');
        });
    });

    // Reset add form when modal is closed
    $('#addFaqModal').on('hidden.bs.modal', function() {
        $('#addFaqForm')[0].reset();
        $('#addQuestionError, #addAnswerError').text('');
        $('#addFaqQuestion, #addFaqAnswer').removeClass('is-invalid');
    });

    // Show alert message
    function showAlert(message, type) {
        Swal.fire({
            icon: type,
            text: message,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
        });
    }
});
</script>
</body>
</html>