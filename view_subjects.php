<?php
session_start(); ?>

<?php ob_start(); ?>

<?php
include 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

$subjectsByGrade = [
    "Kinder 1 am" => ["Science", "English", "Math"],
    "Kinder 1 pm" => ["Science", "English", "Math"],
    "Kinder 2 am" => ["Science", "English", "ESP", "Math"],
    "Kinder 2 pm" => ["Science", "English", "ESP", "Math"],
    "Grade 1" => ["Math", "English", "Filipino", "Araling Panlipunan"],
    "Grade 2" => ["Math", "English", "Science", "MAPEH"],
    "Grade 3" => ["Math", "English", "Science", "Computer"],
    "Grade 4" => ["Math", "English", "Science", "HELE"],
    "Grade 5" => ["Math", "English", "Science", "ESP"],
    "Grade 6" => ["Math", "English", "Science", "MAPEH", "AP"],
    "Grade 7" => ["Math", "English", "Science", "TLE"],
    "Grade 8" => ["Math", "English", "Science", "TLE"],
    "Grade 9" => ["Math", "English", "Science", "TLE"],
    "Grade 10" => ["Math", "English", "Science", "TLE"],
];

// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ADD SUBJECTS (multiple)
    if ($_POST['action'] === 'add_subject') {

        $grade = trim($_POST['grade_level']);
        $subjects = $_POST['subjects'] ?? []; // array of subjects

        if (!empty($subjects)) {

            $stmt = $conn->prepare("INSERT INTO subjects (subject_name, grade_level) VALUES (?, ?)");

            foreach ($subjects as $sub) {
                $name = trim($sub);
                $stmt->bind_param("ss", $name, $grade);
                $stmt->execute();
            }

            $stmt->close();

            // Activity log
            $log_desc = "Added subjects for $grade: " . implode(", ", $subjects);
            $conn->query("
                INSERT INTO activity_logs (activity_type, description)
                VALUES ('Subjects Added', '$log_desc')
            ");
        }

        header("Location: view_subjects.php");
        exit;
    }

    // IMPORT SUBJECTS
    if (!empty($_POST['action']) && $_POST['action'] === 'import_subjects') {

        $grade = trim($_POST['grade_level']);

        if (!empty($_FILES['csv_file']['tmp_name'])) {

            $file = fopen($_FILES['csv_file']['tmp_name'], 'r');

            $isFirstRow = true;

            while (($row = fgetcsv($file)) !== false) {

                // Skip header row
                if ($isFirstRow) {
                    $isFirstRow = false;
                    continue;
                }

                if (empty($row[0])) continue;

                $name = trim($row[0]);
                if ($name === "") continue;

                // 🔍 CHECK IF SUBJECT ALREADY EXISTS
                $check = $conn->prepare("
                    SELECT id FROM subjects 
                    WHERE subject_name = ? AND grade_level = ?
                    LIMIT 1
                ");
                $check->bind_param("ss", $name, $grade);
                $check->execute();
                $check->store_result();

                if ($check->num_rows === 0) {
                    // ✅ INSERT ONLY IF NOT DUPLICATE
                    $stmt = $conn->prepare("
                        INSERT INTO subjects (subject_name, grade_level) 
                        VALUES (?, ?)
                    ");
                    $stmt->bind_param("ss", $name, $grade);
                    $stmt->execute();
                    $stmt->close();
                }

                $check->close();
            }

            // Activity log
            $log_desc = "Imported subjects for $grade from CSV file.";
            $conn->query("
                INSERT INTO activity_logs (activity_type, description)
                VALUES ('Subjects Imported', '$log_desc')
            ");

            fclose($file);
        }

        header("Location: view_subjects.php");
        exit;
    }

    // EDIT SUBJECT
    if (!empty($_POST['action']) && $_POST['action'] === 'edit_subject') {
        $id = intval($_POST['id']);
        $name = trim($_POST['subject_name']);

        $stmt = $conn->prepare("UPDATE subjects SET subject_name=? WHERE id=?");
        $stmt->bind_param("si", $name, $id);
        $stmt->execute();
        $stmt->close();

        header("Location: view_subjects.php");
        exit;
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
            <h4 class="fw-bold mb-0">View Subjects</h4>
            <small>Subject details and teacher assignments</small>
        </div>
    </div>

    <!-- Add Subject Button (moved outside the card) -->
    <div class="card card-custom p-3 mb-3 d-flex justify-content-end">
        <div class="d-flex gap-2">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                <i class="fas fa-plus"></i> Add Subject
            </button>

            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#importSubjectModal">
                <i class="fas fa-file-import"></i> Import Subjects
            </button>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="card card-custom p-3 mb-3">
        <label for="subjectSearch" class="form-label fw-semibold">Search Subjects</label>
        <input id="subjectSearch" class="form-control" placeholder="Search subject...">
    </div>

    <div class="card card-custom p-3">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <h1>KINDER 1 AM</h1>
                    <tr>
                        <th>#</th>
                        <th>Subject Name</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->query("
                        SELECT s.*, CONCAT(t.firstname,' ',t.lastname) AS teacher_name
                        FROM subjects s
                        LEFT JOIN teachers t ON s.teacher_id = t.id
                        WHERE s.grade_level = 'KINDER 1 am'
                        ORDER BY s.subject_name
                    ");
                    $i = 1;
                    while($r = $q->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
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
        </div>
    </div>

    <div class="card card-custom p-3">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <h1>KINDER 1 PM</h1>
                    <tr>
                        <th>#</th>
                        <th>Subject Name</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->query("
                        SELECT s.*, CONCAT(t.firstname,' ',t.lastname) AS teacher_name
                        FROM subjects s
                        LEFT JOIN teachers t ON s.teacher_id = t.id
                        WHERE s.grade_level = 'KINDER 1 pm'
                        ORDER BY s.subject_name
                    ");
                    $i = 1;
                    while($r = $q->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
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
        </div>
    </div>

    <div class="card card-custom p-3">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <h1>KINDER 2 AM</h1>
                    <tr>
                        <th>#</th>
                        <th>Subject Name</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->query("
                        SELECT s.*, CONCAT(t.firstname,' ',t.lastname) AS teacher_name
                        FROM subjects s
                        LEFT JOIN teachers t ON s.teacher_id = t.id
                        WHERE s.grade_level = 'KINDER 2 am'
                        ORDER BY s.subject_name
                    ");
                    $i = 1;
                    while($r = $q->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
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
        </div>
    </div>

     <div class="card card-custom p-3">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <h1>KINDER 2 PM</h1>
                    <tr>
                        <th>#</th>
                        <th>Subject Name</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->query("
                        SELECT s.*, CONCAT(t.firstname,' ',t.lastname) AS teacher_name
                        FROM subjects s
                        LEFT JOIN teachers t ON s.teacher_id = t.id
                        WHERE s.grade_level = 'KINDER 2 pm'
                        ORDER BY s.subject_name
                    ");
                    $i = 1;
                    while($r = $q->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['subject_name']); ?></td>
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
        </div>
    </div>

    <?php
        for ($g = 1; $g <= 10; $g++):
        ?>
        <div class="card card-custom p-3 mb-4">
            <div class="table-responsive">

                <h1 class="mb-3">GRADE <?= $g ?></h1>

                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Subject Name</th>
                            <th>Edit</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $q = $conn->query("
                            SELECT s.*, CONCAT(t.firstname,' ',t.lastname) AS teacher_name
                            FROM subjects s
                            LEFT JOIN teachers t ON s.teacher_id = t.id
                            WHERE s.grade_level = 'grade $g'
                            ORDER BY s.subject_name
                        ");

                        $i = 1;
                        while($r = $q->fetch_assoc()):
                        ?>
                        <tr>
                            <td><?= $i++; ?></td>
                            <td><?= htmlspecialchars($r['subject_name']); ?></td>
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

            </div>
        </div>
        <?php endfor; ?>

<!-- ADD SUBJECT MODAL -->
<div class="modal fade" id="addSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">

            <div class="modal-header">
                <h5 class="modal-title">Add Subject</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body" id="addSubjectModal">
                <input type="hidden" name="action" value="add_subject">

                <label class="form-label">Grade Level</label>
                <select name="grade_level" id="gradeSelect" class="form-control" required>
                    <option value="">Select Grade</option>
                    <option value="Kinder 1 am">Kinder 1 AM</option>
                    <option value="Kinder 1 pm">Kinder 1 PM</option>
                    <option value="Kinder 2 am">Kinder 2 AM</option>
                    <option value="Kinder 2 pm">Kinder 2 PM</option>
                    <?php for ($g=1; $g<=10; $g++): ?>
                        <option value="Grade <?= $g ?>">Grade <?= $g ?></option>
                    <?php endfor; ?>
                </select>

                <div id="subjectList" class="mt-3" style="display:none;">
                    <label class="form-label">Subjects for this Grade</label>
                    <div id="subjectCheckboxes"></div>
                </div>
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-success" type="submit">Save</button>
            </div>

        </form>
    </div>
</div>

<!-- Import Subjects Modal -->
<div class="modal fade" id="importSubjectModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST" enctype="multipart/form-data">
      
      <div class="modal-header">
        <h5 class="modal-title">Import Subjects (CSV)</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="action" value="import_subjects">

        <label class="form-label">Select Grade Level</label>
        <select name="grade_level" class="form-control" required>
            <option value="">-- Select Grade Level --</option>
            <option value="kinder 1 am">KINDER 1 AM</option>
            <option value="kinder 1 pm">KINDER 1 PM</option>
            <option value="kinder 2 am">KINDER 2 AM</option>
            <option value="kinder 2 pm">KINDER 2 PM</option>
            <?php for ($g=1; $g<=10; $g++): ?>
                <option value="Grade <?= $g ?>">Grade <?= $g ?></option>
            <?php endfor; ?>
        </select>

        <label class="form-label mt-3">Upload CSV File</label>
        <input type="file" name="csv_file" accept=".csv" class="form-control" required>

        <p class="mt-3 text-muted">
            <strong>CSV Format:</strong><br>
            subjects<br>
            Example:<br>
            Math<br>
            English<br>
            Science
        </p>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" type="submit">Import</button>
      </div>

    </form>
  </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">

      <div class="modal-header">
        <h5 class="modal-title">Edit Subject</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="action" value="edit_subject">
        <input type="hidden" name="id" id="edit_subject_id">

        <label class="form-label">Subject Name</label>
        <input name="subject_name" id="edit_subject_name" class="form-control" required>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary" type="submit">Save</button>
      </div>

    </form>
  </div>
</div>

<script>
document.getElementById('subjectSearch').addEventListener('input', function(){
    const q = this.value.toLowerCase();
    document.querySelectorAll('table tbody tr').forEach(tr=>{
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

function openEditSubject(data){
    document.getElementById('edit_subject_id').value = data.id;
    document.getElementById('edit_subject_name').value = data.subject_name;

    new bootstrap.Modal(document.getElementById('editSubjectModal')).show();
}

const subjectsByGrade = <?= json_encode($subjectsByGrade) ?>;

document.getElementById('gradeSelect').addEventListener('change', function() {
    const grade = this.value;
    const subjectListDiv = document.getElementById('subjectList');
    const subjectCheckboxes = document.getElementById('subjectCheckboxes');

    subjectCheckboxes.innerHTML = ""; // clear previous subjects

    if (subjectsByGrade[grade]) {
        subjectsByGrade[grade].forEach(sub => {
            subjectCheckboxes.innerHTML += `
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="subjects[]" value="${sub}" checked>
                    <label class="form-check-label">${sub}</label>
                </div>
            `;
        });

        subjectListDiv.style.display = "block";
    } else {
        subjectListDiv.style.display = "none";
    }
});

</script>

<?php include 'includes/footer.php'; ?>

<?php ob_end_flush(); ?>