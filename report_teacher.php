<?php
include 'config/db.php';

// Validate teacher ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid teacher ID.");
}

$teacher_id = intval($_GET['id']);

// Fetch teacher info
$teacherQ = $conn->query("SELECT * FROM teachers WHERE id = $teacher_id LIMIT 1");
if ($teacherQ->num_rows === 0) {
    die("Teacher not found.");
}
$teacher = $teacherQ->fetch_assoc();
$teacherName = htmlspecialchars($teacher['lastname'] . ', ' . $teacher['firstname']);

// Fetch schedules for this teacher
$schedQ = $conn->query("
    SELECT s.*, 
           sub.subject_name
    FROM schedules s
    LEFT JOIN subjects sub ON s.subject_id = sub.id
    WHERE s.teacher_id = $teacher_id
    ORDER BY FIELD(s.day, 'Monday','Tuesday','Wednesday','Thursday','Friday'), s.time_start
");

$schedules = [];
while ($row = $schedQ->fetch_assoc()) {
    $day = $row['day'];
    if (!isset($schedules[$day])) $schedules[$day] = [];
    $schedules[$day][] = $row;
}
?>

<style>
    body {
        font-family: Arial, sans-serif;
        background: #f5f6fa;
        padding: 20px;
    }

    .report-container {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        max-width: 900px;
        margin: auto;
    }

    .header-box {
        text-align: center;
        margin-bottom: 25px;
    }

    .header-box h2 {
        margin: 0;
        font-size: 26px;
        color: #6a0dad;
    }

    .header-box small {
        font-size: 14px;
        color: #555;
    }

    .teacher-info {
        margin-top: 10px;
        font-size: 18px;
        font-weight: bold;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 25px;
    }

    th, td {
        border: 1px solid #ddd;
        padding: 10px;
        font-size: 14px;
    }

    th {
        background: #6a0dad;
        color: white;
        text-align: left;
    }

    .print-btn {
        background: #6a0dad;
        color: white;
        padding: 10px 18px;
        border: none;
        border-radius: 8px; 
        cursor: pointer;
        font-size: 14px;
        margin-bottom: 20px;
    }

    @media print {
        .print-btn { display: none; }
        body { background: white; }
        .report-container { box-shadow: none; }
    }
</style>

<div class="report-container">

    <button class="print-btn" onclick="window.print()">
        🖨️ Print Report
    </button>

    <div class="header-box">
        <h2>Teacher Schedule Report</h2>
        <small>Generated Schedule Overview</small>

        <div class="teacher-info">
            Teacher: <?= $teacherName ?>
        </div>
    </div>

    <?php if (empty($schedules)) : ?>
        <p>No schedules found for this teacher.</p>
    <?php else: ?>

        

            <table>
                <thead>
                    <tr>
                        <th style="width: 20%;">Day</th>
                        <th style="width: 25%;">Time</th>
                        <th style="width: 30%;">Subject</th>
                        <th style="width: 25%;">Grade Level</th>
                    </tr>
                </thead>

                <?php foreach ($schedules as $day => $rows): ?>
                    <tbody>
                        <?php foreach ($rows as $sc): ?>
                            <tr>
                                <td><?= htmlspecialchars($day) ?></td>
                                <td>
                                    <?= date("g:i A", strtotime($sc['time_start'])) ?>
                                    -
                                    <?= date("g:i A", strtotime($sc['time_end'])) ?>
                                </td>
                                <td><?= htmlspecialchars($sc['subject_name']) ?></td>
                                <td><?= htmlspecialchars($sc['grade_level']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endforeach; ?>
            </table>

        

    <?php endif; ?>

</div>