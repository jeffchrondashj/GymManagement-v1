<?php
// Include database connection
include('../db.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Collect data from the form
    $id = $_POST['id'];
    $about_title = $_POST['about_title'];
    $about_text = $_POST['about_text'];
    $why_title = $_POST['why_title'];
    $why_text = $_POST['why_text'];
    $service_title = $_POST['service_title'];
    $service_text = $_POST['service_text'];
    $port_title = $_POST['port_title'];
    $port_text = $_POST['port_text'];
    $test_title = $_POST['test_title'];
    $test_text = $_POST['test_text'];
    $contact_title = $_POST['contact_title'];
    $contact_text = $_POST['contact_text'];
    $enquiry_title = $_POST['enquiry_title'];
    $enquiry_text = $_POST['enquiry_text'];

    // Update query
    $query = $pdo->prepare("UPDATE section_title SET 
                            about_title = ?, 
                            about_text = ?, 
                            why_title = ?, 
                            why_text = ?, 
                            service_title = ?, 
                            service_text = ?, 
                            port_title = ?, 
                            port_text = ?, 
                            test_title = ?, 
                            test_text = ?, 
                            contact_title = ?, 
                            contact_text = ?, 
                            enquiry_title = ?, 
                            enquiry_text = ? 
                            WHERE id = ?");
    $query->execute([$about_title, $about_text, $why_title, $why_text, $service_title, $service_text, $port_title, $port_text, $test_title, $test_text, $contact_title, $contact_text, $enquiry_title, $enquiry_text, $id]);

    // Redirect back to the section titles page
    header("Location: section_titles.php");
    exit();
}
?>
