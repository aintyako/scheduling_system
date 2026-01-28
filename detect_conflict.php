<?php
// detect_conflicts.php
header('Content-Type: application/json; charset=utf-8');
include 'config/db.php';

if (!isset($_POST['teacher_id'])) {
    echo json_encode(['error'=>'teacher_id required']);
    exit;
}
$teacher_id = intval($_POST['teacher_id']);

// teacher name
$stmt = $conn->prepare("SELECT CONCAT(firstname, ' ', lastname) AS name FROM teachers WHERE id = ?");
$stmt->bind_param('i', $teacher_id);
$stmt->execute();
$tr = $stmt->get_result()->fetch_assoc();
if (!$tr) { echo json_encode(['error'=>'teacher not found']); exit; }
$teacher_name = $tr['name'];

// 1) Teacher overlaps: find two schedules for same teacher on same day with overlapping times
$sql = "
    SELECT a.id AS a_id, b.id AS b_id, a.day, a.time_start AS a_start, a.time_end AS a_end, b.time_start AS b_start, b.time_end AS b_end
    FROM schedules a
    JOIN schedules b
      ON a.day = b.day
     AND a.id < b.id
    WHERE a.teacher = ? AND b.teacher = ?
      AND NOT (a.time_end <= b.time_start OR b.time_end <= a.time_start)
    ORDER BY a.day, a.time_start
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $teacher_name, $teacher_name);
$stmt->execute();
$res = $stmt->get_result();

$teacher_conflicts = [];
while ($r = $res->fetch_assoc()) {
    $teacher_conflicts[] = $r;
}

// 2) Room conflicts: same room, same day, overlapping times (different schedules)
$sql2 = "
    SELECT a.id AS a_id, b.id AS b_id, a.day, a.room_id, r.room_name,
           a.time_start AS a_start, a.time_end AS a_end, b.time_start AS b_start, b.time_end AS b_end
    FROM schedules a
    JOIN schedules b
      ON a.day = b.day
     AND a.room_id = b.room_id
     AND a.id < b.id
    LEFT JOIN rooms r ON a.room_id = r.id
    WHERE NOT (a.time_end <= b.time_start OR b.time_end <= a.time_start)
    ORDER BY a.day, a.room_id
";
$stmt = $conn->prepare($sql2);
$stmt->execute();
$res2 = $stmt->get_result();

$room_conflicts = [];
while ($r = $res2->fetch_assoc()) {
    $room_conflicts[] = $r;
}

// return results
echo json_encode([
    'ok' => true,
    'teacher' => $teacher_name,
    'teacher_conflicts' => $teacher_conflicts,
    'room_conflicts' => $room_conflicts
]);
