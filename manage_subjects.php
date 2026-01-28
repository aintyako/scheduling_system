<?php
session_start(); ?>

<?php ob_start(); ?>

<?php
include 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ADD SUBJECT
    if (!empty($_POST['action']) && $_POST['action'] === 'add_subject') {
        $name = trim($_POST['subject_name']);
        $desc = trim($_POST['description']);
        $duration = trim($_POST['duration']);
        $teacher = intval($_POST['teacher_id']);
        $grade = trim($_POST['grade_level']); // NEW

        $stmt = $conn->prepare("INSERT INTO subjects (subject_name, description, duration, teacher_id, grade_level) VALUES (?,?,?,?,?)");
        $stmt->bind_param("sssis", $name, $desc, $duration, $teacher, $grade);
        $stmt->execute();
        $stmt->close();

        header("Location: manage_subjects.php");
        exit;
    }

    // EDIT SUBJECT
    if (!empty($_POST['action']) && $_POST['action'] === 'edit_subject') {
        $id = intval($_POST['id']);
        $name = trim($_POST['subject_name']);
        $desc = trim($_POST['description']);
        $duration = trim($_POST['duration']);
        $teacher = intval($_POST['teacher_id']);

        // Fetch old subject data BEFORE updating
        $old = $conn->query("SELECT subject_name, description, duration, teacher_id FROM subjects WHERE id = $id")->fetch_assoc();
        $oldDesc = $old['description'];
        $oldTeacher = intval($old['teacher_id']);

        // Update subject
        $stmt = $conn->prepare("UPDATE subjects SET subject_name=?, description=?, duration=?, teacher_id=? WHERE id=?");
        $stmt->bind_param("sssii", $name, $desc, $duration, $teacher, $id);
        $stmt->execute();
        $stmt->close();

        /* ---------------------------------------------------
        LOG: DESCRIPTION UPDATED
        --------------------------------------------------- */
        if ($desc !== $oldDesc) {
            $log_desc = "Updated description of $name";
            $conn->query("
                INSERT INTO activity_logs (activity_type, description)
                VALUES ('Description Updated', '$log_desc')
            ");
        }

        /* ---------------------------------------------------
        LOG: TEACHER ASSIGNMENT / UNASSIGNMENT
        --------------------------------------------------- */

        // If teacher changed
        if ($teacher !== $oldTeacher) {

            // Teacher assigned
            if ($teacher > 0) {
                $teacherQuery = $conn->query("SELECT firstname, lastname FROM teachers WHERE id = $teacher");
                $teacherData = $teacherQuery->fetch_assoc();
                $teacherName = $teacherData ? $teacherData['firstname'] . " " . $teacherData['lastname'] : "Unknown Teacher";

                $log_desc = "$teacherName assigned to $name";

                $conn->query("
                    INSERT INTO activity_logs (activity_type, description)
                    VALUES ('Teacher Assigned', '$log_desc')
                ");

            } else {
                // Teacher unassigned
                $log_desc = "Unassigned teacher from $name";

                $conn->query("
                    INSERT INTO activity_logs (activity_type, description)
                    VALUES ('Teacher Unassigned', '$log_desc')
                ");
            }
        }

        header("Location: manage_subjects.php");
        exit;
    }

    // EDIT DURATION ONLY
    if (!empty($_POST['action']) && $_POST['action'] === 'edit_duration') {
        $id = intval($_POST['id']);
        $duration = trim($_POST['duration']);

        $stmt = $conn->prepare("UPDATE subjects SET duration=? WHERE id=?");
        $stmt->bind_param("si", $duration, $id);
        $stmt->execute();
        $stmt->close();

        // Log activity: Duration updated
        $subjectQuery = $conn->query("SELECT subject_name FROM subjects WHERE id = $id");
        $subjectData = $subjectQuery->fetch_assoc();
        $subjectName = $subjectData ? $subjectData['subject_name'] : "Unknown Subject";
        $log_desc = "Duration for $subjectName updated to $duration";
        $conn->query("
            INSERT INTO activity_logs (activity_type, description)
            VALUES ('Duration Updated', '$log_desc')
        ");
        

        header("Location: manage_subjects.php"); exit;
    }
}
?>

<style>
.main-content{margin-top:90px !important;}
.card-custom{border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.07);}
.add-subject-button {
    width: 150px;
}

.icon-box {
    width: 55px;
    height: 55px;
    border-radius: 12px;
    background: linear-gradient(135deg, #6a0dad, #b75dff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: #c78aff;
}

.dashboard-card {
    padding: 12px 16px;
    border-radius: 10px;
    background-color: #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    transition: box-shadow 0.2s ease;
}
.dashboard-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
</style>

<div class="main-content p-4">

    <div class="dashboard-card d-flex align-items-center gap-3 mb-3">
        <div class="icon-box">
            <i class="fas fa-book"></i></div>
        <div>
            <h4 class="fw-bold mb-0">Manage Subjects</h4>
            <small>Subject details and teacher assignments</small>
        </div>
    </div>

    <!-- Add Subject Button (moved outside the card) -->
    <!-- <div class="card card-custom p-3 mb-3 d-flex justify-content-end">
        <button class="btn btn-primary add-subject-button" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
            <i class="fas fa-plus"></i> Add Subject
        </button>
    </div> -->

    <!-- Search Bar -->
        <label for="subjectSearch" class="form-label fw-semibold">Search Grade Level</label>
        <input id="subjectSearch" class="form-control" placeholder="Search subject...">

    <p></p>

    <?php
    $grade_levels = ['KINDER 1 am', 'KINDER 1 pm', 'KINDER 2 am', 'KINDER 2 pm'];

    foreach ($grade_levels as $grade) {
    ?>
    <div class="card card-custom p-3 mb-4">
        <div class="table-responsive">
            <!-- SUBJECT TABLE -->
            <table class="table table-bordered align-middle mb-4">
                <thead class="table-light">
                    <h1><?= htmlspecialchars(strtoupper($grade)) ?> - Subjects</h1>
                    <tr>
                        <th>#</th>
                        <th>Subject Name</th>
                        <th>Description</th>
                        <th>Duration of Subject</th>
                        <th>Duration per Week</th>
                        <th>Teacher Assigned</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->query("
                        SELECT s.*, 
                            CONCAT(t.firstname,' ',t.lastname) AS teacher_name,
                            IFNULL(sd.total_minutes, 0) AS total_minutes
                        FROM subjects s
                        LEFT JOIN teachers t ON s.teacher_id = t.id
                        LEFT JOIN (
                            SELECT subject_id, SUM(TIMESTAMPDIFF(MINUTE, time_start, time_end)) AS total_minutes
                            FROM schedules
                            GROUP BY subject_id
                        ) sd ON sd.subject_id = s.id
                        WHERE s.grade_level = '{$grade}'
                        ORDER BY s.subject_name
                    ");
                    $i = 1;
                    while($r = $q->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
                        <td><?= htmlspecialchars($r['description']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary"
                                onclick='openEditDuration(<?= json_encode($r) ?>)'>
                                <?= $r['duration'] ? htmlspecialchars($r['duration']) : "Set Duration" ?>
                            </button>
                        </td>
                        <td>
                            <?= $r['total_minutes'] ? $r['total_minutes'] . " minutes" : '<span class="text-muted">No schedule</span>' ?>
                        </td>
                        <td><?= $r['teacher_name'] ?: '<span class="text-danger">No teacher assigned</span>' ?></td>
                        <td>
                            <button class="btn btn-sm btn-info"
                                onclick='openEditSubject(<?= json_encode($r) ?>)'>
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- DAILY TOTALS TABLE -->
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <h2>Duration per Day</h2>
                    <tr>
                        <th>Day</th>
                        <th>Total Duration</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->query("
                        SELECT day,
                            SUM(TIMESTAMPDIFF(MINUTE, time_start, time_end)) AS total_minutes
                        FROM schedules
                        WHERE grade_level = '{$grade}'
                        GROUP BY day
                        ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')
                    ");
                    while($r = $q->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($r['day']); ?></td>
                        <td>
                            <?= $r['total_minutes'] 
                                ? $r['total_minutes'] . ' minutes (' . round($r['total_minutes']/60,2) . ' hours)' 
                                : '<span class="text-muted">No schedule</span>' ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
    }
    ?>

    <?php
    for ($g = 1; $g <= 10; $g++):
    ?>
    <div class="card card-custom p-3 mb-4">
        <div class="table-responsive">

            <h1 class="mb-3">GRADE <?= $g ?></h1>

            <!-- SUBJECTS TABLE -->
            <table class="table table-bordered align-middle mb-4">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Subject Name</th>
                        <th>Description</th>
                        <th>Duration of Subject</th>
                        <th>Duration per Week</th>
                        <th>Teacher Assigned</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->query("
                        SELECT s.*, 
                            CONCAT(t.firstname,' ',t.lastname) AS teacher_name,
                            IFNULL(sd.total_minutes, 0) AS total_minutes
                        FROM subjects s
                        LEFT JOIN teachers t ON s.teacher_id = t.id
                        LEFT JOIN (
                            SELECT subject_id, SUM(TIMESTAMPDIFF(MINUTE, time_start, time_end)) AS total_minutes
                            FROM schedules
                            GROUP BY subject_id
                        ) sd ON sd.subject_id = s.id
                        WHERE s.grade_level = 'grade $g'
                        ORDER BY s.subject_name
                    ");
                    $i = 1;
                    while($r = $q->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
                        <td><?= htmlspecialchars($r['description']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary"
                                onclick='openEditDuration(<?= json_encode($r) ?>)'>
                                <?= $r['duration'] ? htmlspecialchars($r['duration']) : "Set Duration" ?>
                            </button>
                        </td>
                        <td>
                            <?= $r['total_minutes'] ? $r['total_minutes'] . " minutes" : '<span class="text-muted">No schedule</span>' ?>
                        </td>
                        <td><?= $r['teacher_name'] ?: '<span class="text-danger">No teacher assigned</span>' ?></td>
                        <td>
                            <button class="btn btn-sm btn-info"
                                onclick='openEditSubject(<?= json_encode($r) ?>)'>
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- DAILY TOTALS TABLE -->
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <h2>Duration per Day</h2>
                        <th>Day</th>
                        <th>Total Duration</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->query("
                        SELECT day,
                            SUM(TIMESTAMPDIFF(MINUTE, time_start, time_end)) AS total_minutes
                        FROM schedules
                        WHERE grade_level = 'grade $g'
                        GROUP BY day
                        ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')
                    ");
                    while($r = $q->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($r['day']); ?></td>
                        <td>
                            <?= $r['total_minutes'] 
                                ? $r['total_minutes'] . ' minutes (' . round($r['total_minutes']/60,2) . ' hours)' 
                                : '<span class="text-muted">No schedule</span>' ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

        </div>
    </div>
    <?php endfor; ?>

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header">
        <h5 class="modal-title">Add Subject</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="action" value="add_subject">

        <label class="form-label">Subject Name</label>
        <select name="subject_id"> class="form-control" required>
            <option value=""disabled selected>Select Subject</option>
            <?php foreach ($subjects as $sub): ?>
                <option value="<?= $sub['id'] ?>">
                    <?= htmlspecialchars($sub['subject_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label class="form-label mt-3">Description</label>
        <textarea name="description" class="form-control"></textarea>

        <label class="form-label mt-3">Duration</label>
        <input name="duration" class="form-control" placeholder="e.g. 1 hour">

        <!-- NEW: Grade Level -->
        <label class="form-label mt-3">Grade Level</label>
        <select name="grade_level" class="form-control" required>
            <option value="">-- Select Grade Level --</option>
            <option value="kinder 1 am">kinder 1 AM</option>
            <option value="kinder 1 pm">kinder 1 PM</option>
            <option value="kinder 2 am">kinder 2 AM</option>
            <option value="kinder 2 pm">kinder 2 PM</option>
            <?php for ($g = 1; $g <= 10; $g++): ?>
                <option value="grade <?= $g ?>">Grade <?= $g ?></option>
            <?php endfor; ?>
        </select>

        <label class="form-label mt-3">Assign Teacher</label>
        <select name="teacher_id" class="form-control">
            <option value="">-- Select Teacher --</option>
            <?php
            $t = $conn->query("SELECT id, firstname, lastname FROM teachers ORDER BY firstname");
            while($row = $t->fetch_assoc()):
            ?>
            <option value="<?=$row['id']?>"><?=$row['firstname'].' '.$row['lastname']?></option>
            <?php endwhile; ?>
        </select>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header"><h5 class="modal-title">Edit Subject</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>

      <div class="modal-body">
        <input type="hidden" name="action" value="edit_subject">
        <input type="hidden" name="id" id="edit_subject_id">

        <label class="form-label">Subject Name</label>
        <input name="subject_name" id="edit_subject_name" class="form-control" required>

        <label class="form-label mt-3">Description</label>
        <textarea name="description" id="edit_description" class="form-control"></textarea>

        <label class="form-label mt-3">Duration</label>
        <input name="duration" id="edit_duration" class="form-control">

        <label class="form-label mt-3">Assign Teacher</label>
        <select name="teacher_id" id="edit_teacher_id" class="form-control">
            <option value="">-- Select Teacher --</option>
            <?php
            $t = $conn->query("SELECT id, firstname, lastname FROM teachers ORDER BY firstname");
            while($row = $t->fetch_assoc()):
            ?>
            <option value="<?=$row['id']?>"><?=$row['firstname'].' '.$row['lastname']?></option>
            <?php endwhile; ?>
        </select>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Duration Modal -->
<div class="modal fade" id="editDurationModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header">
        <h5 class="modal-title">Edit Duration</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="action" value="edit_duration">
        <input type="hidden" name="id" id="duration_subject_id">

        <label class="form-label">Duration</label>
        <input name="duration" id="duration_value" class="form-control" placeholder="e.g. 1 hour" required>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('subjectSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase();

    // Loop through every grade-level card
    document.querySelectorAll('.card.card-custom').forEach(card => {

        let text = card.innerText.toLowerCase();
        let match = text.includes(q);

        // Show or hide the entire card
        card.style.display = match ? '' : 'none';
    });
});

function openEditSubject(data){
    document.getElementById('edit_subject_id').value = data.id;
    document.getElementById('edit_subject_name').value = data.subject_name;
    document.getElementById('edit_description').value = data.description;
    document.getElementById('edit_duration').value = data.duration;
    document.getElementById('edit_teacher_id').value = data.teacher_id;

    new bootstrap.Modal(document.getElementById('editSubjectModal')).show();
}

function openEditDuration(data){
    document.getElementById('duration_subject_id').value = data.id;
    document.getElementById('duration_value').value = data.duration;
    new bootstrap.Modal(document.getElementById('editDurationModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>

<?php ob_end_flush(); ?>