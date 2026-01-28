<?php
session_start();
ob_start();

include 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// Get teacher ID
if (!isset($_GET['teacher_id'])) {
    die("Teacher ID missing.");
}

$teacher_id = intval($_GET['teacher_id']);

// Fetch teacher info
$stmt = $conn->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle Add Load
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_load') {

    $subject_id = intval($_POST['subject_id']);
    $grade_level = trim($_POST['grade_level']); // now stored in schedules
    $day = trim($_POST['day']);
    $time_start = $_POST['time_start'];
    $time_end = $_POST['time_end'];

    // Basic sanity checks
    if (!$subject_id || !$grade_level || !$day || !$time_start || !$time_end) {
        $_SESSION['error'] = "Missing required fields.";
        header("Location: assign_loads.php?teacher_id=" . $teacher_id);
        exit;
    }

    // Normalize and compute duration in minutes
    $ts_start = strtotime($time_start);
    $ts_end   = strtotime($time_end);
    if ($ts_start === false || $ts_end === false || $ts_end <= $ts_start) {
        $_SESSION['error'] = "Invalid time range. End time must be after start time.";
        header("Location: assign_loads.php?teacher_id=" . $teacher_id);
        exit;
    }
    $assigned_minutes = intval(($ts_end - $ts_start) / 60);

    // ============================
    // Subject duration enforcement
    // ============================
    // Expecting subjects.duration to be in minutes (e.g., 45)
    $subMeta = $conn->prepare("SELECT subject_name, duration FROM subjects WHERE id = ?");
    $subMeta->bind_param("i", $subject_id);
    $subMeta->execute();
    $subRow = $subMeta->get_result()->fetch_assoc();
    $subMeta->close();

    if (!$subRow) {
        $_SESSION['error'] = "Subject not found.";
        header("Location: assign_loads.php?teacher_id=" . $teacher_id);
        exit;
    }

    $subject_name     = $subRow['subject_name'];
    $subject_duration = intval($subRow['duration']); // minutes

    if ($subject_duration <= 0) {
        $_SESSION['error'] = "Subject duration is not configured.";
        header("Location: assign_loads.php?teacher_id=" . $teacher_id);
        exit;
    }

    if ($assigned_minutes !== $subject_duration) {
        $_SESSION['error'] = "This subject requires exactly {$subject_duration} minutes. You provided {$assigned_minutes} minutes.";
        header("Location: assign_loads.php?teacher_id=" . $teacher_id);
        exit;
    }

    // ============================
    //  SERVER-SIDE TIME VALIDATION
    // ============================
    $lower_grade = strtolower($grade_level);

    // KINDER AM VALIDATION
    if ($lower_grade === "kinder 1 am" || $lower_grade === "kinder 2 am") {

        $min_start = strtotime("08:00");
        $max_start = strtotime("11:59");

        $min_end = strtotime("08:00");
        $max_end = strtotime("12:00");

        if ($ts_start < $min_start || $ts_start > $max_start) {
            $_SESSION['error'] = "For $grade_level, start time must be between 8:00 AM and 11:59 AM.";
            header("Location: assign_loads.php?teacher_id=" . $teacher_id);
            exit;
        }

        if ($ts_end < $min_end || $ts_end > $max_end) {
            $_SESSION['error'] = "For $grade_level, end time must be between 8:00 AM and 12:00 PM.";
            header("Location: assign_loads.php?teacher_id=" . $teacher_id);
            exit;
        }
    }

    // KINDER PM VALIDATION
    if ($lower_grade === "kinder 1 pm" || $lower_grade === "kinder 2 pm") {

        $min_start = strtotime("13:00"); // 1:00 PM
        $max_start = strtotime("15:59"); // 3:59 PM

        $min_end = strtotime("13:00");   // 1:00 PM
        $max_end = strtotime("16:00");   // 4:00 PM

        if ($ts_start < $min_start || $ts_start > $max_start) {
            $_SESSION['error'] = "For $grade_level, start time must be between 1:00 PM and 3:59 PM.";
            header("Location: assign_loads.php?teacher_id=" . $teacher_id);
            exit;
        }

        if ($ts_end < $min_end || $ts_end > $max_end) {
            $_SESSION['error'] = "For $grade_level, end time must be between 1:00 PM and 4:00 PM.";
            header("Location: assign_loads.php?teacher_id=" . $teacher_id);
            exit;
        }
    }

    // Build schedule text for teachers_loads table
    $schedule_text = $day . " " .
                     date("g:i A", $ts_start) .
                     " - " .
                     date("g:i A", $ts_end);

    // CHECK FOR DUPLICATE SCHEDULE FOR SPECIFIC GRADE LEVEL
    $check = $conn->prepare("
        SELECT id FROM schedules
        WHERE day = ?
        AND time_start = ?
        AND time_end = ?
        AND grade_level = ?
    ");
    $check->bind_param("ssss", $day, $time_start, $time_end, $grade_level);
    $check->execute();
    $existsExact = $check->get_result()->num_rows > 0;
    $check->close();

    if ($existsExact) {
        $_SESSION['error'] = "This schedule slot is already taken for grade level " . $grade_level . ".";
        header("Location: assign_loads.php?teacher_id=" . $teacher_id);
        exit;
    }

    // CHECK FOR OVERLAPPING SCHEDULE FOR SPECIFIC GRADE LEVEL
    $check = $conn->prepare("
        SELECT id FROM schedules
        WHERE day = ?
        AND time_start < ?
        AND time_end > ?
        AND grade_level = ?
    ");
    $check->bind_param("ssss", $day, $time_end, $time_start, $grade_level);
    $check->execute();
    $existsOverlap = $check->get_result()->num_rows > 0;
    $check->close();

    if ($existsOverlap) {
        $_SESSION['error'] = "This time slot overlaps with another schedule in grade level " . $grade_level . ".";
        header("Location: assign_loads.php?teacher_id=" . $teacher_id);
        exit;
    }

    // 2. INSERT INTO teachers_loads
    $stmt1 = $conn->prepare("
        INSERT INTO teachers_loads (teacher_id, subject, schedule)
        VALUES (?, ?, ?)
    ");
    $stmt1->bind_param("iss", $teacher_id, $subject_name, $schedule_text);
    $stmt1->execute();
    $stmt1->close();

    // 3. INSERT INTO schedules
    $stmt2 = $conn->prepare("
        INSERT INTO schedules (subject_id, teacher_id, grade_level, day, time_start, time_end)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt2->bind_param("iissss", $subject_id, $teacher_id, $grade_level, $day, $time_start, $time_end);
    $stmt2->execute();
    $stmt2->close();

    // Activity log
    $teacherName = htmlspecialchars($teacher['lastname'] . ', ' . $teacher['firstname']);
    $log_desc = "Added load: $subject_name for $grade_level on $day from " .
                date("g:i A", $ts_start) . " to " .
                date("g:i A", $ts_end) . " for $teacherName";

    $conn->query("
        INSERT INTO activity_logs (activity_type, description)
        VALUES ('Load Added', '$log_desc')
    ");

    header("Location: assign_loads.php?teacher_id=" . $teacher_id);
    exit;
}

// Handle Delete Load
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_load') {
    $schedule_id = intval($_POST['schedule_id']);

    // 1. Get schedule details first
    $stmt = $conn->prepare("SELECT teacher_id, subject_id, day, time_start, time_end FROM schedules WHERE id = ?");
    $stmt->bind_param("i", $schedule_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $schedule = $result->fetch_assoc();
    $stmt->close();

    if ($schedule) {
        $teacher_id = $schedule['teacher_id'];
        $subject_id = $schedule['subject_id'];
        $day = $schedule['day'];
        $time_start = date("g:i A", strtotime($schedule['time_start'])); // 12-hour format
        $time_end = date("g:i A", strtotime($schedule['time_end']));     // 12-hour format

        // Build the schedule string to match teachers_loads format
        $schedule_string = $day . " " . $time_start . " - " . $time_end;

        // 2. Get subject name from subject_id
        $stmt = $conn->prepare("SELECT subject_name FROM subjects WHERE id = ?");
        $stmt->bind_param("i", $subject_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $subject_row = $result->fetch_assoc();
        $stmt->close();

        $subject_name = $subject_row ? $subject_row['subject_name'] : '';

        // 3. Delete from teachers_loads
        $stmt = $conn->prepare("DELETE FROM teachers_loads 
                                WHERE teacher_id = ? 
                                AND subject = ? 
                                AND schedule = ?");
        $stmt->bind_param("iss", $teacher_id, $subject_name, $schedule_string);
        $stmt->execute();
        $stmt->close();
    }

    // 4. Delete from schedules
    $stmt = $conn->prepare("DELETE FROM schedules WHERE id = ?");
    $stmt->bind_param("i", $schedule_id);
    $stmt->execute();
    $stmt->close();

    // Activity log
    $teacherName = htmlspecialchars($teacher['lastname'] . ', ' . $teacher['firstname']);
    $log_desc = "Deleted load: $subject_name on $day from $time_start to $time_end for $teacherName";
    $conn->query("
        INSERT INTO activity_logs (activity_type, description)
        VALUES ('Load Deleted', '$log_desc')
    ");

    header("Location: assign_loads.php?teacher_id=" . $teacher_id);
    exit;
}
?>

<style>
.main-content { margin-top:90px !important; }
.card-custom { border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.07); }
.add-load-button {
    width: 150px;
}
</style>

<div class="main-content p-4">

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger">
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="page-header-box d-flex align-items-center gap-3 mb-3">
        <div class="page-header-icon"><i class="fas fa-tasks"></i></div>
        <div>
            <h4 class="fw-bold mb-0">Assign Loads</h4>
            <small>Manage teaching loads for this teacher</small>
        </div>
    </div>

    <div class="card card-custom p-3 mb-3">
        <h5 class="fw-bold mb-1">
            <?= htmlspecialchars($teacher['lastname'] . ', ' . $teacher['firstname']); ?>
        </h5>
        <small>Status: <strong><?= htmlspecialchars($teacher['status']); ?></strong></small>
    </div>

    <div class="card card-custom p-3 mb-3 d-flex justify-content-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLoadModal">
            <i class="fas fa-plus add-load-button"></i> Add Load
        </button>
    </div>

    <div class="card card-custom p-3">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0">Teaching Loads</h5>
                <p>KINDER 1 AM</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Subject</th>
                        <th>Schedule</th>
                        <th style="width:120px">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch schedules for this teacher filtered by grade_level
                    $grade_level = "kinder 1 am"; // or dynamic variable

                    $q = $conn->prepare("
                        SELECT s.id,
                            sub.subject_name,
                            s.day,
                            s.time_start,
                            s.time_end
                        FROM schedules s
                        JOIN subjects sub ON s.subject_id = sub.id
                        WHERE s.teacher_id = ?
                        AND s.grade_level = ?
                        ORDER BY s.day, s.time_start
                    ");

                    $q->bind_param("is", $teacher_id, $grade_level);
                    $q->execute();
                    $result = $q->get_result();
                    $i = 1;

                    while ($r = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
                        <td>
                            <?= htmlspecialchars($r['day']); ?><br>
                            <?= date("g:i A", strtotime($r['time_start'])); ?>
                            -
                            <?= date("g:i A", strtotime($r['time_end'])); ?>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Remove this load?')" style="display:inline-block">
                                <input type="hidden" name="action" value="delete_load">
                                <input type="hidden" name="schedule_id" value="<?= $r['id']; ?>">
                                <button class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <a href="manage_teacher.php" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left"></i> Back to Teachers
        </a>

    </div>

    <div class="card card-custom p-3">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0">Teaching Loads</h5>
                <p>KINDER 1 PM</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Subject</th>
                        <th>Schedule</th>
                        <th style="width:120px">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch schedules for this teacher filtered by grade_level
                    $grade_level = "kinder 1 pm"; // or dynamic variable

                    $q = $conn->prepare("
                        SELECT s.id,
                            sub.subject_name,
                            s.day,
                            s.time_start,
                            s.time_end
                        FROM schedules s
                        JOIN subjects sub ON s.subject_id = sub.id
                        WHERE s.teacher_id = ?
                        AND s.grade_level = ?
                        ORDER BY s.day, s.time_start
                    ");

                    $q->bind_param("is", $teacher_id, $grade_level);
                    $q->execute();
                    $result = $q->get_result();
                    $i = 1;

                    while ($r = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
                        <td>
                            <?= htmlspecialchars($r['day']); ?><br>
                            <?= date("g:i A", strtotime($r['time_start'])); ?>
                            -
                            <?= date("g:i A", strtotime($r['time_end'])); ?>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Remove this load?')" style="display:inline-block">
                                <input type="hidden" name="action" value="delete_load">
                                <input type="hidden" name="schedule_id" value="<?= $r['id']; ?>">
                                <button class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <a href="manage_teacher.php" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left"></i> Back to Teachers
        </a>

    </div>

    <div class="card card-custom p-3">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0">Teaching Loads</h5>
                <p>KINDER 2 AM</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Subject</th>
                        <th>Schedule</th>
                        <th style="width:120px">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch schedules for this teacher filtered by grade_level
                    $grade_level = "kinder 2 am"; // or dynamic variable

                    $q = $conn->prepare("
                        SELECT s.id,
                            sub.subject_name,
                            s.day,
                            s.time_start,
                            s.time_end
                        FROM schedules s
                        JOIN subjects sub ON s.subject_id = sub.id
                        WHERE s.teacher_id = ?
                        AND s.grade_level = ?
                        ORDER BY s.day, s.time_start
                    ");

                    $q->bind_param("is", $teacher_id, $grade_level);
                    $q->execute();
                    $result = $q->get_result();
                    $i = 1;

                    while ($r = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
                        <td>
                            <?= htmlspecialchars($r['day']); ?><br>
                            <?= date("g:i A", strtotime($r['time_start'])); ?>
                            -
                            <?= date("g:i A", strtotime($r['time_end'])); ?>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Remove this load?')" style="display:inline-block">
                                <input type="hidden" name="action" value="delete_load">
                                <input type="hidden" name="schedule_id" value="<?= $r['id']; ?>">
                                <button class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <a href="manage_teacher.php" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left"></i> Back to Teachers
        </a>

    </div>

    <div class="card card-custom p-3">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0">Teaching Loads</h5>
                <p>KINDER 2 PM</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Subject</th>
                        <th>Schedule</th>
                        <th style="width:120px">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch schedules for this teacher filtered by grade_level
                    $grade_level = "kinder 2 pm"; // or dynamic variable

                    $q = $conn->prepare("
                        SELECT s.id,
                            sub.subject_name,
                            s.day,
                            s.time_start,
                            s.time_end
                        FROM schedules s
                        JOIN subjects sub ON s.subject_id = sub.id
                        WHERE s.teacher_id = ?
                        AND s.grade_level = ?
                        ORDER BY s.day, s.time_start
                    ");

                    $q->bind_param("is", $teacher_id, $grade_level);
                    $q->execute();
                    $result = $q->get_result();
                    $i = 1;

                    while ($r = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
                        <td>
                            <?= htmlspecialchars($r['day']); ?><br>
                            <?= date("g:i A", strtotime($r['time_start'])); ?>
                            -
                            <?= date("g:i A", strtotime($r['time_end'])); ?>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Remove this load?')" style="display:inline-block">
                                <input type="hidden" name="action" value="delete_load">
                                <input type="hidden" name="schedule_id" value="<?= $r['id']; ?>">
                                <button class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <a href="manage_teacher.php" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left"></i> Back to Teachers
        </a>

    </div>

    <?php
    $grades = [
        "GRADE 1", "GRADE 2", "GRADE 3", "GRADE 4", "GRADE 5",
        "GRADE 6", "GRADE 7", "GRADE 8", "GRADE 9", "GRADE 10"
    ];

    foreach ($grades as $grade_level):
    ?>

    <div class="card card-custom p-3 mb-4">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0">Teaching Loads</h5>
                <p><?= $grade_level ?></p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Subject</th>
                        <th>Schedule</th>
                        <th style="width:120px">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->prepare("
                        SELECT s.id,
                            sub.subject_name,
                            s.day,
                            s.time_start,
                            s.time_end
                        FROM schedules s
                        JOIN subjects sub ON s.subject_id = sub.id
                        WHERE s.teacher_id = ?
                        AND s.grade_level = ?
                        ORDER BY s.day, s.time_start
                    ");

                    $q->bind_param("is", $teacher_id, $grade_level);
                    $q->execute();
                    $result = $q->get_result();
                    $i = 1;

                    if ($result->num_rows > 0):
                        while ($r = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
                        <td>
                            <?= htmlspecialchars($r['day']); ?><br>
                            <?= date("g:i A", strtotime($r['time_start'])); ?>
                            -
                            <?= date("g:i A", strtotime($r['time_end'])); ?>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Remove this load?')" style="display:inline-block">
                                <input type="hidden" name="action" value="delete_load">
                                <input type="hidden" name="schedule_id" value="<?= $r['id']; ?>">
                                <button class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php
                        endwhile;
                    else:
                    ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">No teaching loads for this grade.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <a href="manage_teacher.php" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left"></i> Back to Teachers
        </a>

    </div>

<?php endforeach; ?>

    <!-- <a href="manage_teacher.php" class="btn btn-secondary mt-3">
        <i class="fas fa-arrow-left"></i> Back to Teachers
    </a> -->

</div>

<!-- Add Load Modal -->
<div class="modal fade" id="addLoadModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header">
        <h5 class="modal-title">Add Teaching Load</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
          <input type="hidden" name="action" value="add_load">

          <label class="form-label">Subject</label>
          <select name="subject_id" class="form-control" required>
              <?php
              $sub = $conn->query("
                  SELECT id, subject_name 
                  FROM subjects 
                  WHERE teacher_id = '$teacher_id'
                  ORDER BY subject_name
              ");

              while ($s = $sub->fetch_assoc()):
              ?>
                  <option value="<?= $s['id']; ?>">
                      <?= htmlspecialchars($s['subject_name']); ?>
                  </option>
              <?php endwhile; ?>
          </select>

          <label class="form-label mt-2">Grade Level</label>
          <select name="grade_level" class="form-control" required>
              <option value="kinder 1 am">KINDER 1 AM</option>
              <option value="kinder 1 pm">KINDER 1 PM</option>
              <option value="kinder 2 am">KINDER 2 AM</option>
              <option value="kinder 2 pm">KINDER 2 PM</option>
              <option value="grade 1">GRADE 1</option>
              <option value="grade 2">GRADE 2</option>
              <option value="grade 3">GRADE 3</option>
              <option value="grade 4">GRADE 4</option>
              <option value="grade 5">GRADE 5</option>
              <option value="grade 6">GRADE 6</option>
              <option value="grade 7">GRADE 7</option>
              <option value="grade 8">GRADE 8</option>
              <option value="grade 9">GRADE 9</option>
              <option value="grade 10">GRADE 10</option>
          </select>

          <label class="form-label mt-2">Day</label>
          <select name="day" class="form-control" required>
              <option value="Monday">Monday</option>
              <option value="Tuesday">Tuesday</option>
              <option value="Wednesday">Wednesday</option>
              <option value="Thursday">Thursday</option>
              <option value="Friday">Friday</option>
          </select>

          <label class="form-label mt-2">Start Time</label>
          <input name="time_start" type="time" class="form-control" required>

          <label class="form-label mt-2">End Time</label>
          <input name="time_end" type="time" class="form-control" required>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" type="submit">Add Load</button>
      </div>
    </form>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<?php ob_end_flush(); ?>