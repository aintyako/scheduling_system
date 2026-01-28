<?php
session_start(); ?>

<?php ob_start(); ?>
<?php
// manage_teachers.php
include 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ADD TEACHER
    if (isset($_POST['action']) && $_POST['action'] === 'add_teacher') {
        $fn = trim($_POST['firstname']);
        $ln = trim($_POST['lastname']);
        $status = 1; // default active

        $stmt = $conn->prepare("INSERT INTO teachers (firstname, lastname, status) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $fn, $ln, $status);
        $stmt->execute();
        $stmt->close();

        // Log activity
        $teacherName = $fn . " " . $ln;
        $log_desc = "Added new teacher: $teacherName";

        $conn->query("
            INSERT INTO activity_logs (activity_type, description)
            VALUES ('Teacher Added', '$log_desc')
        ");

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // TOGGLE STATUS
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
        $id = intval($_POST['id']);
        $new_status = intval($_POST['new_status']);

        // Update teacher status
        $stmt = $conn->prepare("UPDATE teachers SET status=? WHERE id=?");
        $stmt->bind_param("ii", $new_status, $id);
        $stmt->execute();
        $stmt->close();

        // If teacher exists in subjects table, reset teacher_id to 0
        $stmt2 = $conn->prepare("UPDATE subjects SET teacher_id = 0 WHERE teacher_id = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $stmt2->close();

        // Log activity
        $teacherQuery = $conn->prepare("SELECT firstname, lastname FROM teachers WHERE id=? LIMIT 1");
        $teacherQuery->bind_param("i", $id);
        $teacherQuery->execute();
        $teacherResult = $teacherQuery->get_result();
        $teacherData = $teacherResult->fetch_assoc();
        $teacherQuery->close();
        $teacherName = $teacherData ? $teacherData['firstname'] . " " . $teacherData['lastname'] : "Unknown Teacher";
        $statusText = $new_status == 1 ? "Activated" : "Deactivated";
        $log_desc = "$teacherName status changed to $statusText";
        $conn->query("
            INSERT INTO activity_logs (activity_type, description)
            VALUES ('Teacher Status Changed', '$log_desc')
        ");

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // IMPORT TEACHERS (CSV - teacher name only, skip duplicates + popup)
    if (isset($_POST['action']) && $_POST['action'] === 'import_teachers') {

        if (!empty($_FILES['excel_file']['tmp_name'])) {

            $file = $_FILES['excel_file']['tmp_name'];

            $existing = []; // store duplicate names

            if (($handle = fopen($file, "r")) !== false) {

                $rowIndex = 0;

                while (($row = fgetcsv($handle, 1000, ",")) !== false) {

                    if ($rowIndex === 0) {
                        $rowIndex++;
                        continue;
                    }

                    $teacher_name = trim($row[0]);
                    $status = 1;

                    if ($teacher_name !== "") {

                        $parts = explode(" ", $teacher_name);
                        $ln = array_pop($parts);
                        $fn = implode(" ", $parts);

                        // CHECK IF EXISTS
                        $check = $conn->prepare("SELECT id FROM teachers WHERE firstname=? AND lastname=? LIMIT 1");
                        $check->bind_param("ss", $fn, $ln);
                        $check->execute();
                        $check->store_result();

                        if ($check->num_rows > 0) {
                            $existing[] = $teacher_name; // store duplicate
                        } else {
                            // INSERT NEW
                            $stmt = $conn->prepare("INSERT INTO teachers (firstname, lastname, status) VALUES (?, ?, ?)");
                            $stmt->bind_param("ssi", $fn, $ln, $status);
                            $stmt->execute();
                            $stmt->close();
                        }

                        $check->close();
                    }

                    $rowIndex++;
                }

                fclose($handle);
            }

            // Save duplicates to session for popup
            if (!empty($existing)) {
                $_SESSION['import_duplicates'] = $existing;
            }
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}
?>

<style>
.main-content { margin-top:90px !important; }
.card-custom { border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.07); }

.duplicate-teachers {
    background: linear-gradient(135deg, #6a0dad, #b75dff);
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
            <i class="fas fa-chalkboard-teacher"></i></div>
        <div>
            <h4 class="fw-bold mb-0">Manage Teachers</h4>
            <small>Add and manage teacher master data</small>
        </div>
    </div>
`
    <div class="card card-custom p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
                    <i class="fas fa-plus"></i> Add Teacher
                </button>

                <button class="btn btn-success ms-2" data-bs-toggle="modal" data-bs-target="#importTeacherModal">
                    <i class="fas fa-file-import"></i> Import form Excel
                </button>
            </div>

            <div style="max-width:420px;">
                <input id="teacherSearch" class="form-control" placeholder="Search by teacher name...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle" id="teachersTable">
                <thead class="table-light">
                    <tr>
                        <th style="width:60px">#</th>
                        <th>Fullname</th>
                        <th>Status</th>
                        <th>Assign Loads</th>
                        <th style="width:150px">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = $conn->query("SELECT * FROM teachers ORDER BY lastname, firstname");
                    $i = 1;
                    while ($r = $q->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($r['lastname'] . ', ' . $r['firstname']); ?></td>

                        <td>
                            <?php if ($r['status'] == 1): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <a href="assign_loads.php?teacher_id=<?= $r['id']; ?>" class="btn btn-sm btn-warning">
                                Assign Loads
                            </a>
                        </td>

                        <td>
                            <form method="POST" style="display:inline-block">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id" value="<?= $r['id']; ?>">

                                <?php if ($r['status'] == 1): ?>
                                    <input type="hidden" name="new_status" value="0">
                                    <button class="btn btn-sm btn-danger">Deactivate</button>
                                <?php else: ?>
                                    <input type="hidden" name="new_status" value="1">
                                    <button class="btn btn-sm btn-success">Activate</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- Add Teacher Modal -->
<div class="modal fade" id="addTeacherModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header">
        <h5 class="modal-title">Add Teacher</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
          <input type="hidden" name="action" value="add_teacher">
          <label class="form-label">First name</label>
          <input name="firstname" class="form-control" required>
          <label class="form-label mt-2">Last name</label>
          <input name="lastname" class="form-control" required>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" type="submit">Add Teacher</button>
      </div>
    </form>
  </div>
</div>

<!-- Import Teachers Modal -->
<div class="modal fade" id="importTeacherModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST" enctype="multipart/form-data">
      <div class="modal-header">
        <h5 class="modal-title">Import Teachers (CSV)</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
          <input type="hidden" name="action" value="import_teachers">

          <label class="form-label">Upload CSV File (.csv)</label>
          <input type="file" name="excel_file" class="form-control" accept=".csv" required>

          <small class="text-muted d-block mt-2">
              Required column: <strong>Teacher Name</strong>
          </small>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" type="submit">Import</button>
      </div>
    </form>
  </div>
</div>

<?php if (isset($_SESSION['import_duplicates'])): ?>
<!-- Duplicate Teachers Modal -->
<div class="modal fade" id="duplicateTeachersModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">

      <div class="modal-header duplicate-teachers">
        <h5 class="modal-title">Existing Teachers Found</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <p>The following teachers were <strong>not imported</strong> because they already exist:</p>
        <ul>
          <?php foreach ($_SESSION['import_duplicates'] as $name): ?>
            <li><?= htmlspecialchars($name); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>

    </div>
  </div>
</div>

<script>
// Auto-open modal on page load
var duplicateModal = new bootstrap.Modal(document.getElementById('duplicateTeachersModal'));
duplicateModal.show();
</script>

<?php unset($_SESSION['import_duplicates']); ?>
<?php endif; ?>

<script>
// quick search
document.getElementById('teacherSearch').addEventListener('input', function(){
    const q = this.value.toLowerCase();
    document.querySelectorAll('#teachersTable tbody tr').forEach(tr=>{
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

<?php include 'includes/footer.php'; ?>

<?php ob_end_flush(); ?>