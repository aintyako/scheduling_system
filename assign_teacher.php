<?php
include 'db.php';

$section_id = $_POST['section_id'];
$teacher_id = $_POST['teacher_id'];

$query = $conn->prepare("UPDATE sections SET teacher_id = ? WHERE id = ?");
$query->bind_param("ii", $teacher_id, $section_id);

if ($query->execute()) {
    echo "success";
} else {
    echo "error";
}
?>
