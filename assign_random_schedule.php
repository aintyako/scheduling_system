<?php
header('Content-Type: application/json');
include 'config/db.php';

$section_id   = $_POST['section_id'] ?? 0;
$grade_level  = $_POST['grade_level'] ?? '';
$break_start  = isset($_POST['break_start']) ? $_POST['break_start'] . ':00' : null;
$break_end    = isset($_POST['break_end'])   ? $_POST['break_end']   . ':00' : null;
$lunch_start  = isset($_POST['lunch_start']) ? $_POST['lunch_start'] . ':00' : null;
$lunch_end    = isset($_POST['lunch_end'])   ? $_POST['lunch_end']   . ':00' : null;

$response = ['status' => 'success', 'conflicts' => []];

if (!$section_id || !$grade_level) {
    echo json_encode(['status' => 'error', 'message' => 'Missing section ID or grade level']);
    exit;
}

// Helpers
function overlaps($start1, $end1, $start2, $end2) {
    return ($start1 < $end2 && $end1 > $start2);
}

function dbHasConflict($conn, $section_id, $day, $start, $end) {
    $q = $conn->prepare("
        SELECT id FROM section_schedules
        WHERE section_id = ? AND day = ?
          AND time_start < ? AND time_end > ?
    ");
    $q->bind_param("isss", $section_id, $day, $end, $start);
    $q->execute();
    return $q->get_result()->num_rows > 0;
}

// Fetch all candidate subjects for the grade_level
$schedQuery = $conn->prepare("
    SELECT subject_id, teacher_id, day, time_start, time_end
    FROM schedules
    WHERE grade_level = ? AND teacher_id IS NOT NULL
");
$schedQuery->bind_param("s", $grade_level);
$schedQuery->execute();
$schedRes = $schedQuery->get_result();

// Dedup subjects by exact tuple to avoid duplicates
$subjectsPool = [];
$subjectKeys = [];
while ($row = $schedRes->fetch_assoc()) {
    $key = $row['subject_id'].'|'.$row['teacher_id'].'|'.$row['day'].'|'.$row['time_start'].'|'.$row['time_end'];
    if (!isset($subjectKeys[$key])) {
        $subjectKeys[$key] = true;
        $subjectsPool[] = [
            'subject_id' => (int)$row['subject_id'],
            'teacher_id' => (int)$row['teacher_id'],
            'day'        => $row['day'],
            'start'      => $row['time_start'],
            'end'        => $row['time_end'],
        ];
    }
}

if (empty($subjectsPool)) {
    echo json_encode(['status' => 'error', 'message' => "No schedules available for $grade_level"]);
    exit;
}

// Randomize by subject-teacher group and limit to 5 groups
$grouped = [];
foreach ($subjectsPool as $s) {
    $gk = $s['subject_id'].'-'.$s['teacher_id'];
    $grouped[$gk][] = $s;
}
$groupKeys = array_keys($grouped);
shuffle($groupKeys);
$selectedKeys = array_slice($groupKeys, 0, min(5, count($groupKeys)));

$finalSubjects = [];
$daysSet = [];
foreach ($selectedKeys as $key) {
    foreach ($grouped[$key] as $s) {
        $finalSubjects[] = $s;
        $daysSet[$s['day']] = true;
    }
}
$days = array_keys($daysSet);

// Build one break and one lunch per day (if provided)
$breaks = [];
$lunches = [];
foreach ($days as $day) {
    if ($break_start && $break_end) {
        $breaks[] = ['day' => $day, 'start' => $break_start, 'end' => $break_end];
    }
    if ($lunch_start && $lunch_end) {
        $lunches[] = ['day' => $day, 'start' => $lunch_start, 'end' => $lunch_end];
    }
}

// Check conflicts: break/lunch vs subjects-to-insert, and vs existing DB entries
foreach ($breaks as $b) {
    foreach ($finalSubjects as $s) {
        if ($s['day'] === $b['day'] && overlaps($s['start'], $s['end'], $b['start'], $b['end'])) {
            $response['conflicts'][] = "❌ Break on {$b['day']} conflicts with {$s['start']}–{$s['end']}";
            break;
        }
    }
    if (dbHasConflict($conn, $section_id, $b['day'], $b['start'], $b['end'])) {
        $response['conflicts'][] = "❌ Break on {$b['day']} conflicts with existing schedule.";
    }
}

foreach ($lunches as $l) {
    foreach ($finalSubjects as $s) {
        if ($s['day'] === $l['day'] && overlaps($s['start'], $s['end'], $l['start'], $l['end'])) {
            $response['conflicts'][] = "❌ Lunch on {$l['day']} conflicts with {$s['start']}–{$s['end']}";
            break;
        }
    }
    if (dbHasConflict($conn, $section_id, $l['day'], $l['start'], $l['end'])) {
        $response['conflicts'][] = "❌ Lunch on {$l['day']} conflicts with existing schedule.";
    }
}

// Abort on any conflict (all-or-nothing)
if (!empty($response['conflicts'])) {
    $response['status'] = 'error';
    echo json_encode($response);
    exit;
}

// Transaction: insert all or none
$conn->begin_transaction();

try {
    // Insert subjects (skip exact duplicates that already exist)
    foreach ($finalSubjects as $s) {
        $check = $conn->prepare("
            SELECT id FROM section_schedules
            WHERE section_id = ? AND subject_id = ? AND teacher_id = ? AND day = ?
              AND time_start = ? AND time_end = ?
        ");
        $check->bind_param("iiisss", $section_id, $s['subject_id'], $s['teacher_id'], $s['day'], $s['start'], $s['end']);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            continue;
        }

        $ins = $conn->prepare("
            INSERT INTO section_schedules
            (section_id, subject_id, teacher_id, day, time_start, time_end)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $ins->bind_param("iiisss", $section_id, $s['subject_id'], $s['teacher_id'], $s['day'], $s['start'], $s['end']);
        $ins->execute();
    }

    // Insert flag ceremony once per day (subject_id=0) — optional conflict checks can be added if needed
    if (!in_array(strtolower($grade_level), ['kinder 1 pm', 'kinder 2 pm'])) {
        foreach ($days as $day) {
            $chkFlag = $conn->prepare("
                SELECT id FROM section_schedules
                WHERE section_id = ? AND subject_id = 0 AND day = ?
                  AND time_start = '07:45:00' AND time_end = '08:00:00'
            ");
            $chkFlag->bind_param("is", $section_id, $day);
            $chkFlag->execute();
            if ($chkFlag->get_result()->num_rows == 0) {
                $insFlag = $conn->prepare("
                    INSERT INTO section_schedules
                    (section_id, subject_id, teacher_id, day, time_start, time_end)
                    VALUES (?, 0, NULL, ?, '07:45:00', '08:00:00')
                ");
                $insFlag->bind_param("is", $section_id, $day);
                $insFlag->execute();
            }
        }
    }

    // Insert break per day
    foreach ($breaks as $b) {
        $insBreak = $conn->prepare("
            INSERT INTO section_schedules
            (section_id, subject_id, teacher_id, day, time_start, time_end)
            VALUES (?, 1, NULL, ?, ?, ?)
        ");
        $insBreak->bind_param("isss", $section_id, $b['day'], $b['start'], $b['end']);
        $insBreak->execute();
    }

    // Insert lunch per day
    foreach ($lunches as $l) {
        $insLunch = $conn->prepare("
            INSERT INTO section_schedules
            (section_id, subject_id, teacher_id, day, time_start, time_end)
            VALUES (?, 2, NULL, ?, ?, ?)
        ");
        $insLunch->bind_param("isss", $section_id, $l['day'], $l['start'], $l['end']);
        $insLunch->execute();
    }

    $conn->commit();
    echo json_encode($response);
} catch (Throwable $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => 'Transaction failed']);
}