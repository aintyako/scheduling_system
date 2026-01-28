<?php
include 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<style>
.main-content { margin-top: 90px !important; }

/* layout */
.center-box { width: 100%; display: block; }
.report-wrapper { width: 100%; }

/* header box */
.page-header-box {
    background: white; padding: 18px 25px; border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08); display:flex; gap:15px; margin-bottom:25px;
}
.page-header-icon {
    width:45px; height:45px; background: linear-gradient(135deg,#6a0dad,#b75dff);
    border-radius:10px; display:flex; align-items:center; justify-content:center;
    font-size:20px; color:#c78aff;
}

/* tabs */
.nav-tabs { border-bottom:1px solid #ddd; display:flex; justify-content:center; }
.nav-tabs .nav-link { border:none; color:#6a0dad; font-size:16px; padding:10px 25px; }
.nav-tabs .nav-link.active { border-bottom:3px solid #6a0dad; color:#6a0dad; font-weight:bold; }

/* card */
.report-card { background:white; padding:22px; border-radius:12px;
    box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-top:15px; }

/* info */
.alert-custom {
    background:#e8f3ff; border-left:4px solid #4d6dcf; padding:12px 18px;
    border-radius:5px; display:flex; align-items:center;
}
.alert-custom i { margin-right:8px; }

/* form */
.select-row {
    margin-top:25px; display:flex; flex-wrap:wrap; gap:20px; align-items:center;
}
.btn-generate {
    background:#6a0dad;
    color:white;
    border:none;
    padding:8px 20px;
    border-radius:8px;
    font-size:14px; font-weight:600; display:flex; align-items:center; gap:6px; cursor:pointer;
}
.btn-generate i { font-size:16px; }
</style>

<div class="main-content p-4">
    <div class="content-area">
        <!-- header -->
        <div class="page-header-box d-flex align-items-center gap-3">
            <div class="page-header-icon"><i class="fas fa-file-alt"></i></div>
            <div>
                <h4 class="fw-bold mb-0">Schedule Report Generator</h4>
                <small>Generate comprehensive reports for teacher and class schedules</small>
            </div>
        </div>
    </div>

    <div class="center-box">
        <div class="report-wrapper">

            <!-- tabs -->
            <ul class="nav nav-tabs">
                <li class="nav-item">
                    <a class="nav-link active fw-bold" data-bs-toggle="tab" href="#teacherTab">
                        <i class="fas fa-user"></i> Teacher Schedules
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold" data-bs-toggle="tab" href="#classTab">
                        <i class="fas fa-chalkboard"></i> Class Schedules
                    </a>
                </li>
            </ul>

            <div class="tab-content">

                <!-- TEACHER TAB -->
                <div class="tab-pane fade show active" id="teacherTab">
                    <div class="report-card">
                        <div class="alert-custom">
                            <i class="fa-solid fa-info-circle"></i>
                            View and generate reports for individual teacher schedules
                        </div>

                        <div class="select-row">
                            <label><i class="fa-solid fa-search"></i> Select Teacher:</label>

                            <select id="teacherSelect" class="form-select" style="width:230px;">
                                <option value="">-- Choose a Teacher --</option>
                                <?php
                                $teachers = $conn->query("SELECT * FROM teachers ORDER BY lastname ASC");
                                while ($t = $teachers->fetch_assoc()) {
                                    $full = htmlspecialchars($t['lastname'] . ', ' . $t['firstname']);
                                    echo "<option value='{$t['id']}'>{$full}</option>";
                                }
                                ?>
                            </select>

                            <button class="btn btn-generate" id="generateTeacherBtn">
                                <i class="fas fa-file-pdf"></i> Generate Report
                            </button>
                        </div>
                    </div>
                </div>

                <!-- CLASS TAB -->
<div class="tab-pane fade" id="classTab">
    <div class="report-card">
        <div class="alert-custom">
            <i class="fa-solid fa-info-circle"></i>
            View and generate reports for individual class schedules
        </div>

        <div class="select-row">
            <!-- Grade Level Dropdown -->
            <label><i class="fa-solid fa-layer-group"></i> Select Grade Level:</label>
            <select id="gradeLevelSelect" class="form-select" style="width:230px;">
                <option value="">-- Choose Grade Level --</option>
                <option value="Kinder 1 AM">Kinder 1 AM</option>
                <option value="Kinder 1 PM">Kinder 1 PM</option>
                <option value="Kinder 2 AM">Kinder 2 AM</option>
                <option value="Kinder 2 PM">Kinder 2 PM</option>
                <option value="Grade 1">Grade 1</option>
                <option value="Grade 2">Grade 2</option>
                <option value="Grade 3">Grade 3</option>
                <option value="Grade 4">Grade 4</option>
                <option value="Grade 5">Grade 5</option>
                <option value="Grade 6">Grade 6</option>
                <option value="Grade 7">Grade 7</option>
                <option value="Grade 8">Grade 8</option>
                <option value="Grade 9">Grade 9</option>
                <option value="Grade 10">Grade 10</option>
            </select>

            <!-- Class Dropdown -->
            <label><i class="fa-solid fa-search"></i> Select Class:</label>
            <select id="classSelect" class="form-select" style="width:230px;">
                <option value="">-- Choose a Class --</option>
                <?php
                // Fetch sections from DB
                $sections = $conn->query("SELECT section_name, grade_level FROM sections ORDER BY section_name ASC");
                while ($s = $sections->fetch_assoc()) {
                    $sectionName = htmlspecialchars($s['section_name']);
                    $gradeLevel = htmlspecialchars($s['grade_level']); // assumes you have grade_level column
                    echo "<option value='{$sectionName}' data-grade='{$gradeLevel}'>{$sectionName}</option>";
                }
                ?>
            </select>

            <button class="btn btn-generate" id="generateClassBtn">
                <i class="fas fa-file-pdf"></i> Generate Report
            </button>
        </div>
    </div>
</div>


            </div> <!-- end tab-content -->
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Teacher generate
    const genTeacherBtn = document.getElementById('generateTeacherBtn');
    if (genTeacherBtn) {
        genTeacherBtn.addEventListener('click', function () {
            const teacherId = document.getElementById('teacherSelect').value;
            if (!teacherId) { alert('Please select a teacher first.'); return; }
            window.location.href = 'report_teacher.php?id=' + encodeURIComponent(teacherId);
        });
    }

    // Class generate
    const genClassBtn = document.getElementById('generateClassBtn');
    if (genClassBtn) {
        genClassBtn.addEventListener('click', function () {
            const gradeLevel = document.getElementById('classSelect').value;
            if (!gradeLevel) { alert('Please select a class first.'); return; }
            window.location.href = 'report_class.php?grade_level=' + encodeURIComponent(gradeLevel);
        });
    }
});

document.getElementById('gradeLevelSelect').addEventListener('change', function() {
    var selectedGrade = this.value;
    var classSelect = document.getElementById('classSelect');

    // Reset to default
    for (var i = 0; i < classSelect.options.length; i++) {
        var option = classSelect.options[i];
        if (!option.value) continue; // skip placeholder
        option.style.display = (selectedGrade === "" || option.getAttribute('data-grade') === selectedGrade) 
            ? "block" 
            : "none";
    }

    // Reset selection
    classSelect.value = "";
});
</script>

<?php include 'includes/footer.php'; ?>