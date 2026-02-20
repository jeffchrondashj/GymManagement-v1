<?php
session_start();
require 'db.php';

// Security: Redirect if not admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

// Database Connection Setup
function getDatabaseConnection() {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=gym_management", "root", "", [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        return $pdo;
    } catch (PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// Backup Directory Setup
function ensureBackupDirectoryExists($backupDir) {
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0777, true);
    }
}

// AJAX Request Handler
function handleAjaxRequest() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {

        $connect = getDatabaseConnection();

        try {
            if (isset($_POST['action']) && $_POST['action'] === 'export' && !empty($_POST['table'])) {
                handleExportRequest($connect);
            } elseif (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['delete_id'])) {
                handleDeleteRequest($connect);
            } else {
                throw new Exception("Invalid action");
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            exit;
        }
    }
}

function handleExportRequest($connect) {
    $output = "-- Database Backup - " . date('Y-m-d H:i:s') . "\n\n";
    $tables = array_map('htmlspecialchars', (array)$_POST["table"]);
    $selectedTables = implode(", ", $tables);
    $limit = 100;
    $backupDir = 'backups/';
    ensureBackupDirectoryExists($backupDir);

    foreach ($tables as $table) {
        $statement = $connect->query("SHOW CREATE TABLE `$table`");
        $showTableResult = $statement->fetchAll();

        foreach ($showTableResult as $row) {
            $output .= "\n\n" . $row["Create Table"] . ";\n\n";
        }

        $total = $connect->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();

        for ($offset = 0; $offset < $total; $offset += $limit) {
            $statement = $connect->prepare("SELECT * FROM `$table` LIMIT :limit OFFSET :offset");
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();
            $rows = $statement->fetchAll();

            foreach ($rows as $row) {
                $columns = array_map(function($col) { return "`$col`"; }, array_keys($row));
                $values = array_map(function($val) use ($connect) {
                    return $val === null ? 'NULL' : $connect->quote($val);
                }, array_values($row));
                $output .= "INSERT INTO `$table` (" . implode(", ", $columns) . ") VALUES (" .
                           implode(",", $values) . ");\n";
            }
        }
    }

    $fileName = 'gym_management_' . date('Y-m-d_H-i-s') . '.sql';
    file_put_contents($backupDir . $fileName, $output);

    $stmt = $connect->prepare("INSERT INTO backup_logs (file_name) VALUES (?)");
    $stmt->execute([$fileName]);

    $adminId = $_SESSION['admin_id'];
    $stmt = $connect->prepare(
        "INSERT INTO activity_logs (admin_id, action, details) VALUES (?, 'Database Backup', ?)"
    );
    $stmt->execute([$adminId, "Admin backed up tables: $selectedTables. File: $fileName"]);

    echo json_encode(['status' => 'success', 'file' => $backupDir . $fileName, 'file_name' => $fileName]);
    exit;
}

function handleDeleteRequest($connect) {
    $id = filter_var($_POST['delete_id'], FILTER_VALIDATE_INT);
    $file = htmlspecialchars($_POST['delete_file']);
    $backupDir = 'backups/';
    $filePath = $backupDir . $file;

    if ($id === false) {
        throw new Exception("Invalid backup ID");
    }

    if (file_exists($filePath)) {
        unlink($filePath);
    }

    $stmt = $connect->prepare("DELETE FROM backup_logs WHERE id = ?");
    $stmt->execute([$id]);

    $adminId = $_SESSION['admin_id'];
    $stmt = $connect->prepare(
        "INSERT INTO activity_logs (admin_id, action, details) VALUES (?, 'Backup Deletion', ?)"
    );
    $stmt->execute([$adminId, "Admin deleted backup file: $file"]);

    echo json_encode(['status' => 'success', 'message' => 'Backup deleted successfully']);
    exit;
}

function fetchInitialData() {
    $connect = getDatabaseConnection();
    $tables = $connect->query("SHOW TABLES")->fetchAll();
    $backups = $connect->query("SELECT * FROM backup_logs ORDER BY created_at DESC")->fetchAll();
    return ['tables' => $tables, 'backups' => $backups];
}

$data = fetchInitialData();
$tables = $data['tables'];
$backups = $data['backups'];

handleAjaxRequest();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .table-checkbox-grid {
            max-height: 400px;
            overflow-y: auto;
        }
        .form-check {
            padding: 8px 15px;
        }
        .form-check-label:hover {
            background-color: #f8f9fa;
            cursor: pointer;
        }
        #check_all:disabled,
        #uncheck_all:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        #selection-status {
            font-size: 0.9em;
        }
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        .spinner-border {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
    </style>
</head>

<?php include 'navbar.php'; ?>

<body class="bg-light">
    <div class="loading-overlay">
        <div class="spinner-border text-light" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>

    <div class="container mt-5 mb-5">
        <h2 class="text-center mb-4">Database Backup & History</h2>

        <div class="card shadow p-4 mb-4">
            <form id="export_form">
                <h4 class="mb-3">Select Tables for Export</h4>
                <div class="mb-3">
                    <button type="button" id="check_all" class="btn btn-primary btn-sm me-2">
                        <span class="button-text">Check All</span>
                    </button>
                    <button type="button" id="uncheck_all" class="btn btn-danger btn-sm">
                        <span class="button-text">Uncheck All</span>
                    </button>
                    <span id="selection-status" class="ms-2 text-muted"></span>
                </div>
                <div class="table-checkbox-grid">
                    <div class="row row-cols-1 row-cols-md-3 g-3" id="table_list">
                        <?php foreach ($tables as $table):
                            $tableName = htmlspecialchars($table["Tables_in_gym_management"]); ?>
                            <div class="col">
                                <div class="form-check">
                                    <input class="form-check-input checkbox_table"
                                           type="checkbox"
                                           name="table[]"
                                           value="<?= $tableName ?>"
                                           id="table_<?= $tableName ?>">
                                    <label class="form-check-label w-100"
                                           for="table_<?= $tableName ?>">
                                        <?= $tableName ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" id="submit" class="btn btn-success">Export</button>
                </div>
            </form>
        </div>

        <div class="card shadow p-4">
            <h4 class="mb-3">Backup History</h4>
            <div class="table-responsive">
                <table class="table table-bordered" id="backup_table">
                    <thead>
                        <tr>
                            <th>Backup File</th>
                            <th>Created At</th>
                            <th>Download</th>
                            <th>Delete</th>
                        </tr>
                    </thead>
                    <tbody id="backup_list">
                        <?php foreach ($backups as $backup): ?>
                            <tr data-id="<?= htmlspecialchars($backup['id']) ?>">
                                <td><?= htmlspecialchars($backup['file_name']) ?></td>
                                <td><?= htmlspecialchars($backup['created_at']) ?></td>
                                <td>
                                    <a href="backups/<?= htmlspecialchars($backup['file_name']) ?>"
                                       class="btn btn-primary btn-sm"
                                       download>Download</a>
                                </td>
                                <td>
                                    <button type="button"
                                            class="btn btn-danger btn-sm delete-btn"
                                            data-id="<?= htmlspecialchars($backup['id']) ?>"
                                            data-file="<?= htmlspecialchars($backup['file_name']) ?>"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteModal">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="messageModal" tabindex="-1" aria-labelledby="messageModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="messageModalLabel"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="messageModalBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this backup?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="confirmDelete" class="btn btn-danger">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <?php include 'script.php';?>
    <script>
    $(document).ready(function() {
        // Table Selection Controls
        function updateSelectionStatus() {
            const total = $('.checkbox_table').length;
            const checked = $('.checkbox_table:checked').length;
            $('#selection-status').text(`${checked} of ${total} tables selected`);
            $('#check_all').prop('disabled', checked === total);
            $('#uncheck_all').prop('disabled', checked === 0);
        }

        $('#check_all').click(function() {
            const $checkboxes = $('.checkbox_table');
            const uncheckedCount = $checkboxes.not(':checked').length;
            if (uncheckedCount > 0) {
                $checkboxes.prop('checked', true);
                $(this).find('.button-text').text('All Checked');
                updateSelectionStatus();
            }
        });

        $('#uncheck_all').click(function() {
            const $checkboxes = $('.checkbox_table');
            const checkedCount = $checkboxes.filter(':checked').length;
            if (checkedCount > 0) {
                $checkboxes.prop('checked', false);
                $('#check_all').find('.button-text').text('Check All');
                updateSelectionStatus();
            }
        });

        $('.checkbox_table').change(function() {
            updateSelectionStatus();
            const total = $('.checkbox_table').length;
            const checked = $('.checkbox_table:checked').length;
            if (checked < total) {
                $('#check_all').find('.button-text').text('Check All');
            }
        });

        // Export Form Submission
        $('#export_form').submit(function(e) {
            e.preventDefault();
            if (!$('.checkbox_table:checked').length) {
                showModal('Please select at least one table for export.', 'Error');
                return;
            }

            $('.loading-overlay').show();
            $.ajax({
                url: '',
                type: 'POST',
                data: $(this).serialize() + '&action=export',
                dataType: 'json',
                success: function(response) {
                    $('.loading-overlay').hide();
                    if (response.status === 'success') {
                        showModal('Backup created successfully!', 'Success');
                        $('<a>', {
                            href: response.file,
                            download: response.file_name,
                            style: 'display:none'
                        }).appendTo('body')[0].click().remove();
                        refreshBackupList();
                    } else {
                        showModal(response.message || 'Export failed', 'Error');
                    }
                },
                error: function(xhr) {
                    $('.loading-overlay').hide();
                    showModal('An error occurred: ' + (xhr.responseJSON?.message || 'Unknown error'), 'Error');
                }
            });
        });

        // Delete Button Handling
        let deleteData = {};
        $(document).on('click', '.delete-btn', function() {
            deleteData = {
                id: $(this).data('id'),
                file: $(this).data('file')
            };
        });

        $('#confirmDelete').click(function() {
            $('#deleteModal').modal('hide');
            $('.loading-overlay').show();
            $.ajax({
                url: '',
                type: 'POST',
                data: {
                    action: 'delete',
                    delete_id: deleteData.id,
                    delete_file: deleteData.file
                },
                dataType: 'json',
                success: function(response) {
                    $('.loading-overlay').hide();
                    if (response.status === 'success') {
                        showModal(response.message, 'Success');
                        $(`#backup_list tr[data-id="${deleteData.id}"]`).remove();
                    } else {
                        showModal(response.message || 'Deletion failed', 'Error');
                    }
                },
                error: function(xhr) {
                    $('.loading-overlay').hide();
                    showModal('An error occurred: ' + (xhr.responseJSON?.message || 'Unknown error'), 'Error');
                }
            });
        });

        function showModal(message, title) {
            $('#messageModalLabel').text(title);
            $('#messageModalBody').text(message);
            $('#messageModal').modal('show');
        }

        function refreshBackupList() {
            $.get('fetch_backups.php', function(data) {
                $('#backup_list').html(data);
            }).fail(function() {
                console.log('Failed to refresh backup list');
            });
        }

        // Initial setup
        updateSelectionStatus();
        setInterval(refreshBackupList, 30000);
    });
    </script>
</body>
</html>