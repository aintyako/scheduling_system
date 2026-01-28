<?php
include 'config/db.php';

$teacher_id = $_POST['teacher_id'] ?? null;

if (!$teacher_id) {
    echo json_encode(["ok" => false, "error" => "Missing teacher ID"]);
    exit;
}

$q = mysqli_query($conn, "
    SELECT s.*, sub.subject_name AS subject
    FROM schedules s
    JOIN subjects sub ON s.subject_id = sub.id
    WHERE s.teacher_id = '$teacher_id'
    ORDER BY s.grade_level ASC, FIELD(s.day, 'Monday','Tuesday','Wednesday','Thursday','Friday')
");

if (!$q) {
    echo json_encode(["ok" => false, "error" => mysqli_error($conn)]);
    exit;
}

$schedules_by_grade = [];

while ($row = mysqli_fetch_assoc($q)) {
    $grade = $row['grade_level'];
    $day = $row['day'];

    if (!isset($schedules_by_grade[$grade])) {
        $schedules_by_grade[$grade] = [
            "Monday" => [],
            "Tuesday" => [],
            "Wednesday" => [],
            "Thursday" => [],
            "Friday" => []
        ];
    }

    $schedules_by_grade[$grade][$day][] = [
        "subject" => $row['subject'],
        "time_start" => $row['time_start'],
        "time_end" => $row['time_end']
    ];
}

header('Content-Type: application/json');
echo json_encode([
    "ok" => true,
    "schedules_by_grade" => $schedules_by_grade
]);