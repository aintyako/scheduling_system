<?php
include "config/db.php";

$query = $conn->query("
    SELECT activity_type, description, timestamp
    FROM activity_logs
    ORDER BY timestamp DESC
    LIMIT 50
");

$data = [];

while ($row = $query->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
?>