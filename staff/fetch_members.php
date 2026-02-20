<?php
include '../db.php';

// Get search term from GET request, default to empty string
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Prepare SQL query to search across firstname, lastname, and generation_title
try {
    $stmt = $pdo->prepare("
        SELECT id, firstname, lastname, generation_title 
        FROM members 
        WHERE firstname LIKE :search 
           OR lastname LIKE :search 
           OR generation_title LIKE :search 
        LIMIT 10
    ");
    $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
    $stmt->execute();
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format results for Select2 (id and text fields)
    $results = [];
    foreach ($members as $member) {
        // Construct full name with generation title (if present)
        $fullName = trim($member['firstname'] . ' ' . $member['lastname'] . ' ' . ($member['generation_title'] ?? ''));
        $results[] = [
            'id' => $member['id'],
            'text' => $fullName
        ];
    }

    // Output JSON response
    header('Content-Type: application/json');
    echo json_encode($results);
} catch (PDOException $e) {
    // Return error in JSON format
    header('Content-Type: application/json', true, 500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    exit;
}
?>