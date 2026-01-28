<?php
session_start();
include "config/db.php";

$id = $_GET['id'];

$data = $conn->query("SELECT * FROM schedules WHERE id='$id'")->fetch_assoc();

$subjects = $conn->query("SELECT * FROM subjects");
$rooms = $conn->query("SELECT * FROM rooms");

if (isset($_POST['update'])) {

    $subject = $_POST['subject_id'];
    $room = $_POST['room_id'];
    $teacher = $_POST['teacher'];
    $day = $_POST['day'];
    $start = $_POST['time_start'];
    $end = $_POST['time_end'];

    $conn->query("UPDATE schedules 
                  SET subject_id='$subject', room_id='$room', teacher='$teacher',
                      day='$day', time_start='$start', time_end='$end'
                  WHERE id='$id'");

    header("Location: schedule_list.php");
    exit();
}
?>

<?php include "includes/header.php"; ?>
<?php include "includes/sidebar.php"; ?>

<div class="content">
    <h2>Edit Schedule</h2>

    <form method="POST">

        <label>Subject</label>
        <select name="subject_id" required>
            <?php while ($s = $subjects->fetch_assoc()) { ?>
                <option value="<?= $s['id'] ?>" 
                    <?= $s['id'] == $data['subject_id'] ? 'selected' : '' ?>>
                    <?= $s['subject_name']; ?>
                </option>
            <?php } ?>
        </select>

        <label>Room</label>
        <select name="room_id" required>
            <?php while ($r = $rooms->fetch_assoc()) { ?>
                <option value="<?= $r['id'] ?>" 
                    <?= $r['id'] == $data['room_id'] ? 'selected' : '' ?>>
                    <?= $r['room_name']; ?>
                </option>
            <?php } ?>
        </select>

        <label>Teacher</label>
        <input type="text" name="teacher" value="<?= $data['teacher'] ?>" required>

        <label>Day</label>
        <select name="day" required>
            <?php
            $days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
            foreach ($days as $d) {
                echo "<option ".($data['day']==$d?'selected':'').">$d</option>";
            }
            ?>
        </select>

        <label>Time Start</label>
        <input type="time" name="time_start" value="<?= $data['time_start'] ?>" required>

        <label>Time End</label>
        <input type="time" name="time_end" value="<?= $data['time_end'] ?>" required>

        <button type="submit" name="update" class="btn">Update</button>
    </form>
</div>

<?php include "includes/footer.php"; ?>
