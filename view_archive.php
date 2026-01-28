<?php
session_start();
ob_start();

include 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

if (!isset($_GET['year'])) {
    echo "<script>alert('No archive year selected.'); window.location.href='manage_school_year.php';</script>";
    exit;
}

$year = $_GET['year'];
$yearEscaped = mysqli_real_escape_string($conn, $year);

/* ------------------------------
   FILTER HANDLING
------------------------------ */
$filter_grade   = $_GET['grade']   ?? '';
$filter_day     = $_GET['day']     ?? '';
$filter_teacher = $_GET['teacher'] ?? '';
$filter_subject = $_GET['subject'] ?? '';

$where = "WHERE sa.school_year='$yearEscaped'";

if ($filter_grade !== '')   $where .= " AND sa.grade_level='$filter_grade'";
if ($filter_day !== '')     $where .= " AND sa.day='$filter_day'";
if ($filter_teacher !== '') $where .= " AND sa.teacher_id='$filter_teacher'";
if ($filter_subject !== '') $where .= " AND sa.subject_id='$filter_subject'";

/* ------------------------------
   EXPORT TO CSV
------------------------------ */
// if (isset($_GET['export']) && $_GET['export'] === 'csv') {

//     $exportQuery = mysqli_query($conn, "
//         SELECT 
//             CONCAT(t.firstname, ' ', t.lastname) AS teacher_name,
//             s.subject_name,
//             sa.grade_level,
//             sa.day,
//             sa.time_start,
//             sa.time_end
//         FROM schedules_archive sa
//         LEFT JOIN teachers t ON sa.teacher_id = t.id
//         LEFT JOIN subjects s ON sa.subject_id = s.id
//         $where
//         ORDER BY sa.grade_level, sa.day, sa.time_start
//     ");

//     header('Content-Type: text/csv; charset=utf-8');
//     header('Content-Disposition: attachment; filename=archive_'.$year.'_schedules.csv');

//     $output = fopen('php://output', 'w');
//     fputcsv($output, ['Teacher', 'Subject', 'Grade Level', 'Day', 'Start Time', 'End Time']);

//     while ($row = mysqli_fetch_assoc($exportQuery)) {
//         fputcsv($output, [
//             $row['teacher_name'],
//             $row['subject_name'],
//             $row['grade_level'],
//             $row['day'],
//             $row['time_start'],
//             $row['time_end'],
//         ]);
//     }

//     // Activity log
//     $log_desc = "Exported archived schedules for school year $year to CSV";
//     $conn->query("
//         INSERT INTO activity_logs (activity_type, description)
//         VALUES ('Archive Exported', '$log_desc')
//     ");

//     fclose($output);
//     exit;
// }

/* ------------------------------
   DELETE ARCHIVE
------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_archive'])) {
    mysqli_query($conn, "DELETE FROM schedules_archive WHERE school_year='$yearEscaped'");

    // Activity log
    $log_desc = "Deleted $year archived schedules";
    $conn->query("
        INSERT INTO activity_logs (activity_type, description)
        VALUES ('Archive Deleted', '$log_desc')
    ");

    echo "<script>alert('Archive deleted.'); window.location.href='manage_school_year.php';</script>";
    exit;
}

/* ------------------------------
   RESTORE ARCHIVE
------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_archive'])) {

    $force = isset($_POST['force_restore']);

    $existingRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM schedules"));
    $existing = (int)$existingRow['cnt'];

    if ($existing > 0 && !$force) {
        echo "<script>alert('Schedules already exist. Check \"Force restore\" to overwrite them.');</script>";
        // don't exit; let page reload so modal & filters remain
    } else {

        mysqli_query($conn, "DELETE FROM schedules");

        mysqli_query($conn, "
            INSERT INTO schedules (teacher_id, subject_id, grade_level, day, time_start, time_end)
            SELECT teacher_id, subject_id, grade_level, day, time_start, time_end
            FROM schedules_archive
            WHERE school_year='$yearEscaped'
        ");

        // Activity log
        $log_desc = "Restored $year archived schedules";
        $conn->query("
            INSERT INTO activity_logs (activity_type, description)
            VALUES ('Archive Restored', '$log_desc')
        ");

        // mysqli_query($conn, "
        //     UPDATE settings SET value='$yearEscaped'
        //     WHERE name='current_school_year'
        // ");

        echo "<script>alert('Archive restored successfully.'); window.location.href='manage_school_year.php';</script>";
        exit;
    }
}

/* ------------------------------
   FETCH DATA FOR TABLE + FILTERS
------------------------------ */
$query = mysqli_query($conn, "
    SELECT 
        sa.*,
        CONCAT(t.firstname, ' ', t.lastname) AS teacher_name,
        s.subject_name
    FROM schedules_archive sa
    LEFT JOIN teachers t ON sa.teacher_id = t.id
    LEFT JOIN subjects s ON sa.subject_id = s.id
    $where
    ORDER BY sa.grade_level, sa.day, sa.time_start
");

/* Preview (first 10 rows) */
$previewQuery = mysqli_query($conn, "
    SELECT 
        sa.*,
        CONCAT(t.firstname, ' ', t.lastname) AS teacher_name,
        s.subject_name
    FROM schedules_archive sa
    LEFT JOIN teachers t ON sa.teacher_id = t.id
    LEFT JOIN subjects s ON sa.subject_id = s.id
    WHERE sa.school_year='$yearEscaped'
    ORDER BY sa.grade_level, sa.day, sa.time_start
    LIMIT 10
");

/* Fetch filter options */
$grades = mysqli_query($conn, "
    SELECT DISTINCT grade_level 
    FROM schedules_archive 
    WHERE school_year='$yearEscaped'
");
$days = mysqli_query($conn, "
    SELECT DISTINCT day 
    FROM schedules_archive 
    WHERE school_year='$yearEscaped'
");
$teachers = mysqli_query($conn, "
    SELECT DISTINCT sa.teacher_id, CONCAT(t.firstname,' ',t.lastname) AS name
    FROM schedules_archive sa
    LEFT JOIN teachers t ON sa.teacher_id=t.id
    WHERE sa.school_year='$yearEscaped'
");
$subjects = mysqli_query($conn, "
    SELECT DISTINCT sa.subject_id, s.subject_name
    FROM schedules_archive sa
    LEFT JOIN subjects s ON sa.subject_id=s.id
    WHERE sa.school_year='$yearEscaped'
");
?>

<style>
.preview-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.45);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}
.preview-modal {
    background: #fff;
    border-radius: 10px;
    padding: 20px;
    max-width: 800px;
    width: 95%;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 4px 16px rgba(0,0,0,0.25);
}
.preview-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}
.preview-modal-header h5 {
    margin: 0;
}
.preview-close {
    cursor: pointer;
    font-size: 20px;
    border: none;
    background: none;
}
.filter-row .form-select,
.filter-row .form-control {
    font-size: 14px;
}
</style>

<div class="main-content p-4">
    <br><br><br>
    <div class="dashboard-card d-flex align-items-center gap-3 mb-3">
        <div class="icon-box">
          <i class="fas fa-archive"></i>
        </div>
        <div>
            <h4 class="fw-bold mb-0">Archived Schedules for <?= htmlspecialchars($year) ?></h4>
        </div>
    </div>

    <a href="manage_school_year.php" 
       style="text-decoration:none; margin-bottom:20px; display:inline-block;">
       ← Back to Archive Management
    </a>

    <!-- FILTERS -->
    <div class="card card-custom p-3 mb-3">
        <form method="GET" class="filter-row">
            <input type="hidden" name="year" value="<?= htmlspecialchars($year) ?>">

            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label mb-1">Grade Level</label>
                    <select name="grade" class="form-select">
                        <option value="">All</option>
                        <?php while ($g = mysqli_fetch_assoc($grades)): ?>
                            <option value="<?= htmlspecialchars($g['grade_level']) ?>"
                                <?= $filter_grade === $g['grade_level'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['grade_level']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label mb-1">Day</label>
                    <select name="day" class="form-select">
                        <option value="">All</option>
                        <?php while ($d = mysqli_fetch_assoc($days)): ?>
                            <option value="<?= htmlspecialchars($d['day']) ?>"
                                <?= $filter_day === $d['day'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['day']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label mb-1">Teacher</label>
                    <select name="teacher" class="form-select">
                        <option value="">All</option>
                        <?php while ($t = mysqli_fetch_assoc($teachers)): ?>
                            <option value="<?= htmlspecialchars($t['teacher_id']) ?>"
                                <?= $filter_teacher === $t['teacher_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['name'] ?? $t['teacher_id']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label mb-1">Subject</label>
                    <select name="subject" class="form-select">
                        <option value="">All</option>
                        <?php while ($s = mysqli_fetch_assoc($subjects)): ?>
                            <option value="<?= htmlspecialchars($s['subject_id']) ?>"
                                <?= $filter_subject === $s['subject_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['subject_name'] ?? $s['subject_id']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                <a href="view_archive.php?year=<?= urlencode($year) ?>" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <!-- ACTION BUTTONS -->
    <div class="mb-3 d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-warning btn-sm" onclick="openPreviewModal()">
            Preview & Restore
        </button>

        <!-- <a href="view_archive.php?year=<?= urlencode($year) ?>&grade=<?= urlencode($filter_grade) ?>&day=<?= urlencode($filter_day) ?>&teacher=<?= urlencode($filter_teacher) ?>&subject=<?= urlencode($filter_subject) ?>&export=csv" 
           class="btn btn-success btn-sm">
            Export to CSV
        </a> -->

        <form method="POST" 
              onsubmit="return confirm('Delete this entire archive permanently? This cannot be undone.');" 
              style="display:inline;">
            <button class="btn btn-danger btn-sm" name="delete_archive">
                Delete Archive
            </button>
        </form>
    </div>

    <!-- MAIN TABLE -->
    <!-- GROUPED TABLES BY GRADE LEVEL -->
    <?php
    $grouped = [];

    if ($query && mysqli_num_rows($query) > 0) {
        while ($row = mysqli_fetch_assoc($query)) {
            $grade = $row['grade_level'];
            if (!isset($grouped[$grade])) {
                $grouped[$grade] = [];
            }
            $grouped[$grade][] = $row;
        }
    }
    ?>

    <?php if (!empty($grouped)): ?>
        <?php foreach ($grouped as $grade => $rows): ?>
            <div class="card card-custom mb-4 shadow-sm">
                <div class="card-header bg-primary text-white py-2">
                    <h6 class="mb-0 fw-bold"> <?= htmlspecialchars($grade) ?></h6>
                </div>

                <div class="card-body p-2">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Teacher</th>
                                    <th>Subject</th>
                                    <th>Day</th>
                                    <th>Start</th>
                                    <th>End</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['teacher_name'] ?? $row['teacher_id']) ?></td>
                                        <td><?= htmlspecialchars($row['subject_name'] ?? $row['subject_id']) ?></td>
                                        <td><?= htmlspecialchars($row['day']) ?></td>
                                        <td><?= htmlspecialchars($row['time_start']) ?></td>
                                        <td><?= htmlspecialchars($row['time_end']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

    <?php else: ?>
        <div class="card card-custom p-4 text-center">
            <p class="text-muted mb-0">No archived schedules found for these filters.</p>
        </div>
    <?php endif; ?>

<!-- RESTORE PREVIEW MODAL -->
<div class="preview-modal-overlay" id="previewModal">
    <div class="preview-modal">
        <div class="preview-modal-header">
            <h5>Preview Restore for <?= htmlspecialchars($year) ?></h5>
            <button class="preview-close" onclick="closePreviewModal()">&times;</button>
        </div>

        <p style="font-size: 14px; color:#555;">
            Preview of up to 10 schedules from this archive. Restoring will overwrite current schedules if you choose to force restore.
        </p>

        <div class="table-responsive mb-3">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>Teacher</th>
                        <th>Subject</th>
                        <th>Grade</th>
                        <th>Day</th>
                        <th>Start</th>
                        <th>End</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($previewQuery && mysqli_num_rows($previewQuery) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($previewQuery)): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['teacher_name'] ?? $p['teacher_id']) ?></td>
                                <td><?= htmlspecialchars($p['subject_name'] ?? $p['subject_id']) ?></td>
                                <td><?= htmlspecialchars($p['grade_level']) ?></td>
                                <td><?= htmlspecialchars($p['day']) ?></td>
                                <td><?= htmlspecialchars($p['time_start']) ?></td>
                                <td><?= htmlspecialchars($p['time_end']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">No data in this archive.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <form method="POST" 
              onsubmit="return confirm('Restore this archive and overwrite current schedules?');">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="force_restore" name="force_restore">
                <label class="form-check-label" for="force_restore" style="font-size:14px;">
                    Force restore (overwrite any existing schedules)
                </label>
            </div>

            <button type="submit" name="restore_archive" class="btn btn-warning btn-sm">
                Confirm Restore
            </button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="closePreviewModal()">
                Cancel
            </button>
        </form>
    </div>
</div>

<script>
function openPreviewModal() {
    document.getElementById('previewModal').style.display = 'flex';
}
function closePreviewModal() {
    document.getElementById('previewModal').style.display = 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
<?php ob_end_flush(); ?>