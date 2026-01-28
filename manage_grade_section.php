<?php
include 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<style>
/* FIX HEADER OVERLAP */
.main-content {
    margin-top: 90px !important;
}

/* PAGE HEADER */
.page-header-box {
    background: white;
    padding: 18px 25px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.page-header-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #6a0dad, #b75dff);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: #c78aff;
}

.page-header-title {
    font-size: 20px;
    font-weight: 600;
}

/* FILTER CARD */
.filter-card {
    background: white;
    padding: 18px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    margin-bottom: 25px;
}

/* GRADE BLOCK */
.grade-block {
    background: white;
    padding: 18px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.grade-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.btn-add {
    background: #1aa659;
    color: white;
    border: none;
    padding: 7px 14px;
    border-radius: 8px;
}
.btn-add:hover {
    background: #148849;
}

/* SECTION CARD */
.section-card {
    margin-top: 15px;
    padding: 15px;
    border-radius: 8px;
    border-left: 5px solid #6d4db2;
    background: #f7f6ff;
    position: relative;
}

.section-card h4 {
    margin-bottom: 6px;
    font-size: 16px;
    font-weight: 600;
}

.no-adviser {
    color: #d08431;
}

/* ASSIGN BUTTON */
/* .btn-assign {
    position: absolute;
    right: 15px;
    bottom: 15px;
    background: #7f35d6;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 8px;
}
.btn-assign:hover {
    background: #692db8;
} */

.btn-assign {
  background: linear-gradient(to right, #5A189A, #9D4EDD);
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 6px;
  cursor: pointer;
  font-weight: bold;
  transition: background 0.3s ease;
}

.btn-assign:hover {
  background: linear-gradient(to right, #7B2CBF, #C77DFF);
}

.button-group {
    display: flex;
    gap: 10px;   /* spacing between buttons */
    margin-top: 10px;
}

.schedule-list table {
    font-size: 13px;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
}
.schedule-list th {
    background: #6a0dad;
    color: #fff;
    font-weight: 600;
}
.schedule-list td {
    background: #f9f7ff;
}

/* Overlay */
.overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 999;
}

/* Popup */
.popup {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 360px;
    padding: 20px;
    border-radius: 10px;
    background: whitesmoke;
    color: #000;
    z-index: 1000;
    border: 2px solid #ddd;
}

/* Title */
.popup h3 {
    margin-top: 0;
    margin-bottom: 15px;
    font-size: 22px;
    font-weight: bold;
}

/* Form layout */
#schedulePopupForm {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px 12px;
}

/* Labels */
#schedulePopupForm label {
    grid-column: span 1;
    font-size: 14px;
}

/* Time inputs */
#schedulePopupForm input[type="time"] {
    width: 100%;
    padding: 6px 8px;
    border-radius: 4px;
    border: 1px solid #ccc;
    font-size: 14px;
}

/* Buttons container */
.button-group {
    grid-column: span 2;
    display: flex;
    gap: 15px;
    margin-top: 15px;
}

/* Buttons */
.btn {
    flex: 1;
    padding: 10px;
    border: none;
    border-radius: 6px;
    background: linear-gradient(135deg, #8e44ad, #6c3483);
    color: #fff;
    font-size: 15px;
    cursor: pointer;
}

.btn:hover {
    background: #0b5ed7;
}

</style>

<div class="main-content p-4">

    <!-- PAGE HEADER -->
    <div class="page-header-box">
        <div class="page-header-icon">
            <i class="fas fa-layer-group"></i>
        </div>
        <div class="page-header-title">Manage Grade and Section</div>
    </div>

    <!-- FILTER -->
    <div class="filter-card">
        <label><strong>Grade Filter</strong></label>
        <select id="gradeFilter" class="form-select mt-2">
            <option value="">-- Select Grade --</option>
            <?php
            $grades = [
                "Kinder 1 AM","Kinder 1 PM","Kinder 2 AM","Kinder 2 PM",
                "Grade 1","Grade 2","Grade 3","Grade 4",
                "Grade 5","Grade 6","Grade 7","Grade 8",
                "Grade 9","Grade 10"
            ];
            foreach ($grades as $g) {
                echo "<option value='$g'>$g</option>";
            }
            ?>
        </select>
    </div>

    <!-- GRADE BLOCKS -->
    <?php
    foreach ($grades as $grade):
        $stmt = $conn->prepare("
            SELECT 
                s.*, 
                CONCAT(t.firstname, ' ', t.lastname) AS teacher_name
            FROM sections s
            LEFT JOIN teachers t ON s.adviser_id = t.id
            WHERE s.grade_level = ?
            ORDER BY s.section_name ASC
        ");
        $stmt->bind_param("s", $grade);
        $stmt->execute();
        $result = $stmt->get_result();
    ?>

    <div class="grade-block" data-grade="<?= $grade; ?>">
        <div class="grade-header">
            <h3><?= strtoupper($grade); ?></h3>
            <button class="btn-add" onclick="openAddSection('<?= $grade; ?>')">+ Add Section</button>
        </div>

        <?php if ($result->num_rows == 0): ?>
            <p style="margin-top:15px; color:#777;">No sections yet.</p>
        <?php else: ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="section-card">
                    <h4><?= $row['section_name']; ?></h4>

                    <?php if (!$row['adviser_id']): ?>
                        <span class="no-adviser">⚠ No adviser assigned</span>
                    <?php else: ?>
                        <span class="adviser-name">👨‍🏫 Adviser: <?= $row['teacher_name']; ?></span>
                    <?php endif; ?>

                    <div class="button-group">
                        <button class="btn-assign" onclick="openAssignTeacher(<?= $row['id']; ?>)">
                            Assign Adviser
                        </button>
                        <button class="btn-assign" onclick="assignRandomSchedule('<?= $row['grade_level']; ?>', <?= $row['id']; ?>)">
                            Assign Schedule
                        </button>
                    </div>

                    <div id="scheduleOverlay" class="overlay"></div>

                    <div id="schedulePopup" class="popup"> 
                        <h3>Enter Break & Lunch Times</h3>
                        <form id="schedulePopupForm">
                            <input type="hidden" name="section_id" id="popup_section_id">
                            <input type="hidden" name="grade_level" id="popup_grade_level">

                            <label>Break start</label>
                            <input type="time" name="break_start" required>
                            <label>Break end</label>
                            <input type="time" name="break_end" required>

                            <label>Lunch start</label>
                            <input type="time" name="lunch_start" required>
                            <label>Lunch end</label>
                            <input type="time" name="lunch_end" required>

                            <div class="button-group">
                                <button type="submit" class="btn">Submit</button>
                                <button type="button" class="btn" onclick="closeSchedulePopup()">Cancel</button>
                            </div>
                        </form>
                    </div>

                    <button class="btn btn-sm btn-outline-primary mt-2" 
                            type="button" 
                            data-bs-toggle="collapse" 
                            data-bs-target="#schedule<?= $row['id']; ?>" 
                            aria-expanded="false" 
                            aria-controls="schedule<?= $row['id']; ?>">
                        📅 View Schedule
                    </button>

                    <div class="collapse mt-2" id="schedule<?= $row['id']; ?>">
                        <?php
                        $schedStmt = $conn->prepare("
                            SELECT ss.day, ss.time_start, ss.time_end,
                                subject_name AS subject_name,
                                CONCAT(t.firstname, ' ', t.lastname) AS teacher_name
                            FROM section_schedules ss
                            LEFT JOIN subjects subj ON ss.subject_id = subj.id
                            LEFT JOIN teachers t ON ss.teacher_id = t.id
                            WHERE ss.section_id = ?
                            AND ss.day IN ('Monday','Tuesday','Wednesday','Thursday','Friday')
                            ORDER BY FIELD(ss.day, 'Monday','Tuesday','Wednesday','Thursday','Friday'),
                                    ss.time_start
                        ");
                        $schedStmt->bind_param("i", $row['id']);
                        $schedStmt->execute();
                        $schedResult = $schedStmt->get_result();

                        if ($schedResult->num_rows == 0) {
                            echo "<p style='color:#777;'>No schedules assigned yet.</p>";
                        } else {
                            echo "<table class='table table-sm table-bordered'>";
                            echo "<thead><tr>
                                    <th>Day</th>
                                    <th>Time</th>
                                    <th>Subject</th>
                                    <th>Teacher</th>
                                </tr></thead><tbody>";
                            while ($sched = $schedResult->fetch_assoc()) {
                                echo "<tr>
                                        <td>".htmlspecialchars($sched['day'])."</td>
                                        <td>".htmlspecialchars($sched['time_start'])." - ".htmlspecialchars($sched['time_end'])."</td>
                                        <td>".htmlspecialchars($sched['subject_name'])."</td>
                                        <td>".htmlspecialchars($sched['teacher_name'])."</td>
                                    </tr>";
                            }
                            echo "</tbody></table>";
                        }
                        ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <?php endforeach; ?>

</div>

<!-- ADD SECTION MODAL -->
<style>
.modal-header.custom-header {
    background: linear-gradient(135deg, #6a0dad, #b75dff);
    color: white;
}
.modal-content {
    border-radius: 12px;
}
#grade_level_display {
    background: #f0eaff !important;
    border: 1px solid #d9c7ff;
    font-weight: 600;
}
.btn-save-section {
    background: #7f35d6;
    color: white;
}
.btn-save-section:hover {
    background: #692db8;
}
.btn-close-section {
    background: #868e96;
    color: white;
}
.btn-close-section:hover {
    background: #6c757d;
}
</style>

<div class="modal fade" id="addSectionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header custom-header">
                <h5 class="modal-title">Add New Section</h5>
                <button class="btn-close" data-bs-dismiss="modal" style="filter: brightness(0) invert(1);"></button>
            </div>

            <div class="modal-body">
                <div id="sectionAlert"></div>

                <label><strong>Grade Level:</strong></label>
                <input type="text" id="grade_level_display" class="form-control mb-3" disabled>

                <input type="hidden" id="grade_level">

                <label><strong>Section Name:</strong></label>
                <input type="text" id="section_name" class="form-control">
            </div>

            <div class="modal-footer">
                <button class="btn-close-section" data-bs-dismiss="modal">Close</button>
                <button class="btn-save-section" id="saveSectionBtn">Save Section</button>
            </div>

        </div>
    </div>
</div>

<!-- ASSIGN TEACHER MODAL -->
<div class="modal fade" id="assignTeacherModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-top">
    <div class="modal-content">

      <div class="modal-header custom-header">
        <h5 class="modal-title">Assign Teacher</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter: brightness(0) invert(1);"></button>
      </div>

      <form id="assignTeacherForm">
        <div class="modal-body">

          <input type="hidden" id="assign_section_id">

          <label class="form-label">Teacher</label>
          <select class="form-select" id="teacher_id" required>
            <option value="" disabled selected>Select Teacher</option>
            <?php
            $teachers = $conn->query("SELECT * FROM teachers ORDER BY lastname ASC");
            while ($t = $teachers->fetch_assoc()) {
                echo "<option value='".$t['id']."'>".$t['lastname'].", ".$t['firstname']."</option>";
            }
            ?>
          </select>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn-close-section" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-save-section">Assign</button>
        </div>
      </form>

    </div>
  </div>
</div>

<script>
/* FILTER */
document.getElementById("gradeFilter").addEventListener("change", function () {
    let value = this.value;
    document.querySelectorAll(".grade-block").forEach(block => {
        block.style.display = (value === "" || block.dataset.grade === value) ? "block" : "none";
    });
});

/* OPEN ADD SECTION MODAL */
function openAddSection(grade) {
    document.getElementById("grade_level").value = grade;
    document.getElementById("grade_level_display").value = grade;
    document.getElementById("section_name").value = "";
    document.getElementById("sectionAlert").innerHTML = "";
    new bootstrap.Modal(document.getElementById('addSectionModal')).show();
}

/* SAVE SECTION AJAX */
document.getElementById("saveSectionBtn").addEventListener("click", function () {

    let grade = document.getElementById("grade_level").value.trim();
    let sectionName = document.getElementById("section_name").value.trim();
    let alertBox = document.getElementById("sectionAlert");

    alertBox.innerHTML = "";

    if (sectionName === "") {
        alertBox.innerHTML = `<div class="alert alert-danger">Please enter a section name.</div>`;
        return;
    }

    fetch("save_section.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `grade_level=${grade}&section_name=${sectionName}`
    })
    .then(r => r.text())
    .then(data => {
        if (data === "success") {
            alertBox.innerHTML = `<div class="alert alert-success">Section added successfully!</div>`;
            setTimeout(() => location.reload(), 800);
        } else {
            alertBox.innerHTML = `<div class="alert alert-danger">${data}</div>`;
        }
    });
});

/* OPEN ASSIGN TEACHER MODAL */
function openAssignTeacher(sectionId) {
    document.getElementById("assign_section_id").value = sectionId;
    new bootstrap.Modal(document.getElementById("assignTeacherModal")).show();
}

/* ASSIGN TEACHER AJAX */
document.getElementById("assignTeacherForm").addEventListener("submit", function (e) {
    e.preventDefault();

    let sectionId = document.getElementById("assign_section_id").value;
    let teacherId = document.getElementById("teacher_id").value;

    fetch("assign_teacher_process.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `section_id=${sectionId}&teacher_id=${teacherId}`
    })
    .then(r => r.text())
    .then(data => {
        if (data === "success") {
            alert("Teacher assigned successfully!");
            location.reload();
        } else {
            alert("Error: " + data);
        }
    });
});

function openSchedulePopup(grade, sectionId) {
  document.getElementById('popup_section_id').value = sectionId;
  document.getElementById('popup_grade_level').value = grade;
  document.getElementById('schedulePopup').style.display = 'block';
  document.getElementById('scheduleOverlay').style.display = 'block';
}

function closeSchedulePopup() {
  document.getElementById('schedulePopup').style.display = 'none';
  document.getElementById('scheduleOverlay').style.display = 'none';
}

// Replace your old assignRandomSchedule with this:
function assignRandomSchedule(grade, sectionId) {
  openSchedulePopup(grade, sectionId);
}

// Handle popup form submit
document.getElementById('schedulePopupForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const fd = new FormData(e.target);

  fetch("assign_random_schedule.php", {
    method: "POST",
    body: new URLSearchParams(fd)
  })
  .then(r => r.json())
  .then(data => {
    if (data.status === "success") {
      alert("Random schedule assigned successfully!");
      location.reload();
    } else if (data.status === "error" && data.conflicts.length > 0) {
      alert("Conflicts:\n" + data.conflicts.join("\n"));
    } else {
      alert("Error: " + (data.message || "Unknown error"));
    }
  })
  .catch(err => {
    alert("Request failed: " + err);
  })
  .finally(() => {
    closeSchedulePopup();
  });
});
</script>

<?php include 'includes/footer.php'; ?>
