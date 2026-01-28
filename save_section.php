<?php
include "config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $grade = $_POST["grade_level"];
    $section = $_POST["section_name"];

    if (empty($grade) || empty($section)) {
        echo "Missing required fields.";
        exit;
    }

    // CHECK IF SECTION ALREADY EXISTS
    $stmt = $conn->prepare("SELECT id FROM sections WHERE grade_level = ? AND section_name = ?");
    $stmt->bind_param("ss", $grade, $section);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo "Section already exists for this grade.";
        exit;
    }

    // INSERT NEW SECTION
    $stmt = $conn->prepare("INSERT INTO sections (grade_level, section_name) VALUES (?, ?)");
    $stmt->bind_param("ss", $grade, $section);

    if ($stmt->execute()) {
        echo "success";
    } else {
        echo "Database error.";
    }
}
?>
