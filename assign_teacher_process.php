<?php
// assign_teacher.php

include "config/db.php";

// Validate POST data
if (!isset($_POST['section_id'], $_POST['teacher_id'])) {
    echo "Missing parameters";
    exit;
}

$sectionId = intval($_POST['section_id']);
$teacherId = intval($_POST['teacher_id']);

// Check if section exists
$checkSql = "SELECT id FROM sections WHERE id = ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("i", $sectionId);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows === 0) {
    echo "Section not found";
    exit;
}

// Update adviser_id
$updateSql = "UPDATE sections SET adviser_id = ? WHERE id = ?";
$updateStmt = $conn->prepare($updateSql);
$updateStmt->bind_param("ii", $teacherId, $sectionId);

if ($updateStmt->execute()) {
    echo "success";
} else {
    echo "Database error: " . $conn->error;
}

$updateStmt->close();
$checkStmt->close();
$conn->close();
?>