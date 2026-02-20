<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">

    <style>
    :root {
    --primary-color: #FFBD59;
    --secondary-color: #FF9E2C;
    --matte-white: #F5F5F5;
    --matte-black: #2D2D2D;
    --success-color: #28a745;
    --warning-color: #ffc107;
    --danger-color: #dc3545;
    --light-gray: #e9ecef;
    --dark-gray: #495057;
}

body {
    background-color: var(--matte-white);
    color: var(--matte-black);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    line-height: 1.6;
}

.container {
    max-width: 1200px;
    padding: 0 20px;
}

h2 {
    color: var(--matte-black);
    font-weight: 600;
    margin-bottom: 2rem;
    position: relative;
    padding-bottom: 0.75rem;
}

h2.text-center:after {
    content: '';
    position: absolute;
    left: 50%;
    bottom: 0;
    height: 3px;
    width: 80px;
    background-color: var(--primary-color);
    transform: translateX(-50%);
}

h2 i {
    margin-right: 10px;
    color: var(--primary-color);
}

.card {
    background-color: #ffffff;
    border: none;
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
    margin-bottom: 1.5rem;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    overflow: hidden;
    height: 100%;
    border-top: 4px solid var(--primary-color);
}

.card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12);
}

.card-body {
    padding: 2rem 1.5rem;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.card-title {
    font-weight: 600;
    margin-bottom: 1rem;
    color: var(--matte-black);
    display: flex;
    align-items: center;
    justify-content: center;
}

.card-title i {
    font-size: 1.5rem;
    margin-right: 10px;
    color: var(--primary-color);
}

.card-text {
    color: var(--dark-gray);
    margin-bottom: 1.5rem;
    flex-grow: 1;
    min-height: 48px; /* Ensures uniform height for text areas */
}

.btn {
    border-radius: 6px;
    font-weight: 500;
    padding: 0.5rem 1.25rem;
    transition: all 0.25s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 0.9rem;
}

.btn-primary {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
    color: var(--matte-black);
}

.btn-primary:hover, .btn-primary:focus {
    background-color: var(--secondary-color);
    border-color: var(--secondary-color);
    color: var(--matte-black);
    box-shadow: 0 4px 8px rgba(255, 189, 89, 0.3);
}

.btn i {
    margin-right: 5px;
}

.row {
    margin-bottom: 2rem;
}

/* Responsive improvements */
@media (max-width: 992px) {
    .col-md-4 {
        padding: 0 1rem;
    }
}

@media (max-width: 768px) {
    .col-md-4 {
        padding: 0 0.5rem;
    }
    
    .card-body {
        padding: 1.5rem 1rem;
    }
    
    .btn {
        padding: 0.4rem 1rem;
        font-size: 0.85rem;
    }
}

@media (max-width: 576px) {
    h2 {
        font-size: 1.5rem;
    }
    
    .card-title {
        font-size: 1.2rem;
    }
    
    .card-text {
        font-size: 0.9rem;
    }
}

/* Animations */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.row {
    animation: fadeIn 0.8s ease-out forwards;
}

.row:nth-child(2) {
    animation-delay: 0.2s;
}
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2 class="mb-4 text-center"><i class="bi bi-graph-up"></i> Reports Dashboard</h2>

    <div class="row g-3">
        <!-- Members Report -->
        <div class="col-md-4">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-people-fill"></i> Members Report</h5>
                    <p class="card-text">View active, inactive, and new members.</p>
                    <a href="member_report.php" class="btn btn-primary"><i class="bi bi-eye"></i> View Report</a>
                </div>
            </div>
        </div>

        <!-- Payments Report -->
        <div class="col-md-4">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-cash-stack"></i> Payments Report</h5>
                    <p class="card-text">Check payment records, due balances, and invoices.</p>
                    <a href="payment_report.php" class="btn btn-primary"><i class="bi bi-eye"></i> View Report</a>
                </div>
            </div>
        </div>

        <!-- Attendance Report -->
        <div class="col-md-4">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-calendar-check"></i> Attendance Report</h5>
                    <p class="card-text">Track member check-ins & check-outs.</p>
                    <a href="attendance_report.php" class="btn btn-primary"><i class="bi bi-eye"></i> View Report</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-2">
        <!-- Staff Attendance Report -->
        <div class="col-md-4">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-person-check-fill"></i> Staff Attendance</h5>
                    <p class="card-text">Monitor staff working hours and attendance.</p>
                    <a href="staff_attendance_report.php" class="btn btn-primary"><i class="bi bi-eye"></i> View Report</a>
                </div>
            </div>
        </div>

        <!-- Equipment Report -->
        <div class="col-md-4">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-tools"></i> Equipment Report</h5>
                    <p class="card-text">View gym equipment usage & maintenance.</p>
                    <a href="equipment_report.php" class="btn btn-primary"><i class="bi bi-eye"></i> View Report</a>
                </div>
            </div>
        </div>

        <!-- Revenue Report -->
        <div class="col-md-4">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-bar-chart-line-fill"></i> Revenue Report</h5>
                    <p class="card-text">Analyze gym earnings & financial trends.</p>
                    <a href="revenue_report.php" class="btn btn-primary"><i class="bi bi-eye"></i> View Report</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS --><script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
