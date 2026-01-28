<?php
include 'config/db.php';

// Validate section name
if (!isset($_GET['grade_level']) || empty($_GET['grade_level'])) {
    die("No section selected.");
}

$section_name = $conn->real_escape_string($_GET['grade_level']);

// Get section ID, grade_level, and adviser
$secQ = $conn->query("
    SELECT s.id, s.grade_level, 
           CONCAT(t.lastname, ', ', t.firstname) AS adviser_name
    FROM sections s
    LEFT JOIN teachers t ON s.adviser_id = t.id
    WHERE s.section_name = '$section_name'
");
if ($secQ->num_rows === 0) {
    die("Section not found.");
}
$secRow = $secQ->fetch_assoc();
$section_id   = $secRow['id'];
$grade_level  = $secRow['grade_level'];
$adviser_name = $secRow['adviser_name'];

// Fetch schedules for this section
$schedQ = $conn->query("
    SELECT ss.*, 
           sub.subject_name,
           CONCAT(t.lastname, ', ', t.firstname) AS teacher_name
    FROM section_schedules ss
    LEFT JOIN subjects sub ON ss.subject_id = sub.id
    LEFT JOIN teachers t ON ss.teacher_id = t.id
    WHERE ss.section_id = '$section_id'
    ORDER BY FIELD(ss.day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), ss.time_start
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
    .class-info {
        margin-top: 10px;
        font-size: 18px;
        font-weight: bold;
        line-height: 1.6;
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
    .day-even tr { background-color: #f9f9ff; }
    .day-odd tr { background-color: #ffffff; }
    @media print {
        .print-btn { display: none; }
        body { background: white; }
        .report-container { box-shadow: none; }
    }
</style>

<div class="report-container">

    <button class="print-btn" onclick="window.print()">🖨️ Print Report</button>

    <div class="header-box">
        <h2>Class Schedule Report</h2>
        <small>Generated Schedule Overview</small>

        <div class="class-info">
            Grade Level: <?= htmlspecialchars(strtoupper($grade_level)) ?><br>
            Section: <?= htmlspecialchars(strtoupper($section_name)) ?><br><br>
            Adviser: <?= htmlspecialchars($adviser_name ?: 'N/A') ?>
        </div>
    </div>

    <?php if (empty($schedules)) : ?>
        <p>No schedules found for this section.</p>
    <?php else: ?>
        <?php
        $weekdayOrder = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

        // Normalize schedules into day-based buckets
        $orderedSchedules = [];
        foreach ($weekdayOrder as $day) {
            $orderedSchedules[$day] = isset($schedules[$day]) ? $schedules[$day] : [];
        }

        // Find the maximum number of rows across all days
        $maxRows = max(array_map('count', $orderedSchedules));
        ?>

        <?php if ($maxRows === 0) : ?>
            <p>No schedules found for this section.</p>
        <?php else: ?>
            <table border="1" style="width:100%; text-align:center;">
                <thead>
                    <tr>
                        <?php foreach ($weekdayOrder as $day): ?>
                            <th><?= $day ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < $maxRows; $i++): ?>
                        <tr>
                            <?php foreach ($weekdayOrder as $day): ?>
                                <td>
                                    <?php if (isset($orderedSchedules[$day][$i])): 
                                        $sc = $orderedSchedules[$day][$i]; ?>
                                        <?= date("g:i A", strtotime($sc['time_start'])) ?>
                                        - <?= date("g:i A", strtotime($sc['time_end'])) ?><br>
                                        <?= htmlspecialchars($sc['subject_name']) ?><br>
                                        <?= htmlspecialchars($sc['teacher_name']) ?>
                                    <?php else: ?>
                                        <!-- Empty slot -->
                                        &nbsp;
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</div>