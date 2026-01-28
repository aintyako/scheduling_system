<?php
session_start();
include "config/db.php";
include "includes/header.php";
include "includes/sidebar.php";

$result = $conn->query("
    SELECT schedules.*, subjects.subject_name, rooms.room_name
    FROM schedules
    LEFT JOIN subjects ON schedules.subject_id = subjects.id
    LEFT JOIN rooms ON schedules.room_id = rooms.id
");
?>

<div class="content">
    <h2>Schedule List</h2>
    <a href="schedule_add.php" class="btn">+ Add Schedule</a>

    <table class="table">
        <tr>
            <th>ID</th>
            <th>Subject</th>
            <th>Room</th>
            <th>Teacher</th>
            <th>Day</th>
            <th>Start</th>
            <th>End</th>
            <th>Action</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= $row['subject_name'] ?></td>
                <td><?= $row['room_name'] ?></td>
                <td><?= $row['teacher'] ?></td>
                <td><?= $row['day'] ?></td>
                <td><?= $row['time_start'] ?></td>
                <td><?= $row['time_end'] ?></td>

                <td>
                    <a href="schedule_edit.php?id=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                    <a href="schedule_delete.php?id=<?= $row['id'] ?>" 
                       class="btn-del"
                       onclick="return confirm('Delete this schedule?')">
                       Delete
                    </a>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "includes/footer.php"; ?>
