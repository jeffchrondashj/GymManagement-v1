<?php
session_start();
require '../db.php';

// Ensure only the admin can access this page
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch membership plans securely
try {
    $stmt = $pdo->prepare("SELECT id, name, duration, price, benefits FROM membership_plans ORDER BY created_at DESC");
    $stmt->execute();
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ Error fetching plans: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Plans</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        :root {
            --primary-color: #FFBD59; /* Golden yellow */
            --matte-white: #F5F5F5;   /* Light gray as matte white */
            --matte-black: #2D2D2D;   /* Dark gray as matte black */
        }

        body {
            background-color: var(--matte-white);
            color: var(--matte-black);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 1000px;
            margin-top: 30px;
            padding: 20px;
        }

        h2 {
            color: var(--matte-black);
            font-weight: 600;
            border-bottom: 3px solid var(--primary-color);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .search-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .table {
            background-color: #FFFFFF;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(45, 45, 45, 0.1);
            overflow: hidden;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(255, 189, 89, 0.1); /* Light tint of primary color */
            transition: background-color 0.3s ease;
        }

        .table th {
            background-color: var(--matte-black);
            color: var(--matte-white);
            border: none;
            padding: 15px;
        }

        .table td {
            vertical-align: middle;
            padding: 15px;
            border-color: var(--matte-white);
        }

        .form-control {
            border: 1px solid var(--primary-color);
            border-radius: 5px;
            box-shadow: none;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            border-color: #e6a94e;
            box-shadow: 0 0 5px rgba(255, 189, 89, 0.5);
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: var(--matte-black);
            display: flex;
            align-items: center;
            gap: 5px;
            border-radius: 5px;
            padding: 8px 15px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #e6a94e;
            border-color: #e6a94e;
            color: var(--matte-black);
        }

        .btn-warning {
            background-color: #e6a94e;
            border-color: #e6a94e;
            color: var(--matte-black);
            border-radius: 5px;
        }

        .btn-warning:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-danger {
            background-color: var(--matte-black);
            border-color: var(--matte-black);
            color: var(--matte-white);
            border-radius: 5px;
        }

        .btn-danger:hover {
            background-color: #404040;
            border-color: #404040;
        }

        .text-muted {
            color: #6c757d !important;
        }

        @media (max-width: 768px) {
            .search-container {
                flex-direction: column;
                align-items: stretch;
                gap: 15px;
            }

            .btn-primary {
                width: 100%;
                justify-content: center;
            }

            .table th, .table td {
                padding: 10px;
            }

            .table {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container">
    <div class="search-container">
        <h2>🏋️ Membership Plans</h2>
        <a href="add_plan.php" class="btn btn-primary">
            ➕ Add New Plan
        </a>
    </div>

    <input type="text" id="searchInput" class="form-control mb-4" 
           placeholder="🔍 Search for a plan..." onkeyup="filterPlans()">

    <table class="table table-hover table-bordered">
        <thead class="table-dark">
            <tr>
                <th>Name</th>
                <th>Duration</th>
                <th>Price (₱)</th>
                <th>Benefits</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="planTable">
            <?php if (!empty($plans)): ?>
                <?php foreach ($plans as $plan): ?>
                    <tr>
                        <td><?= htmlspecialchars($plan['name']) ?></td>
                        <td><?= htmlspecialchars($plan['duration']) ?> Days</td>
                        <td>₱<?= number_format($plan['price'], 2) ?></td>
                        <td><?= nl2br(htmlspecialchars($plan['benefits'])) ?></td>
                        <td>
                            <a href="edit_plan.php?id=<?= $plan['id'] ?>" 
                               class="btn btn-sm btn-warning" title="Edit">
                                ✏️
                            </a>
                            <a href="delete_plan.php?id=<?= $plan['id'] ?>" 
                               class="btn btn-sm btn-danger" title="Delete" 
                               onclick="return confirm('Are you sure you want to delete this plan?')">
                                🗑️
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5" class="text-center text-muted">No membership plans found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    function filterPlans() {
        let input = document.getElementById('searchInput').value.toLowerCase();
        let rows = document.querySelectorAll('#planTable tr');

        rows.forEach(row => {
            let text = row.textContent.toLowerCase();
            row.style.display = text.includes(input) ? '' : 'none';
        });
    }
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>