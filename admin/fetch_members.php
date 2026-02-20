<?php
include '../db.php';

header('Content-Type: application/json');

$search = trim($_GET['search'] ?? '');

if ($search === '') {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, firstname, lastname, generation_title 
    FROM members 
    WHERE CONCAT(firstname, ' ', lastname, ' ', generation_title) LIKE :search 
    LIMIT 10
");
$searchParam = "%$search%";
$stmt->bindValue(':search', $searchParam, PDO::PARAM_STR);
$stmt->execute();
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = array_map(function ($member) {
    $fullName = trim($member['firstname'] . ' ' . $member['lastname']);
    if (!empty($member['generation_title'])) {
        $fullName .= ' (' . $member['generation_title'] . ')';
    }
    return ['id' => $member['id'], 'text' => $fullName];
}, $members);

echo json_encode($data);
?>
