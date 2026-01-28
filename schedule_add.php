<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'config/db.php'; ?>

<!-- ================== MERGED CSS + HTML START ================== -->
 <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

<style>
.page-wrapper {
    margin-left: 250px;
    padding: 25px;
    padding-top: 90px;
}

.center-container { width: 100%; max-width: 1200px; margin: auto; }

.nav-tabs { border-bottom: none !important; display: flex; justify-content: center; }
.nav-tabs .nav-link { border: none !important; background: none !important; color: #555; padding: 12px 30px; font-weight: 500; font-size: 16px; }
.nav-tabs .nav-link.active { border-bottom: 3px solid #6a0dad !important; color: #6a0dad !important; font-weight: 700; }

.schedule-card { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }

.schedule-days { display: grid; grid-template-columns: repeat(5, 1fr); text-align: center; }
.schedule-day-header { background: #8c3cd8; color: white; font-weight: bold; padding: 12px; border-top-left-radius: 8px; border-top-right-radius: 8px; }

.schedule-grid { display: grid; grid-template-columns: repeat(5, 1fr); min-height: 150px; border: 1px solid #ddd; }
.schedule-cell { border-right: 1px solid #ddd; min-height: 140px; padding: 10px; }
.schedule-cell:last-child { border-right: none; }

.flag-class { background: #f8e9b5; padding: 8px; border-radius: 8px; font-size: 13px; margin-bottom: 5px; }
.subject-card { background: #e3f1ff; padding: 10px; border-radius: 8px; margin-top: 5px; }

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
    box-shadow: 0 2px 5px rgba(0,0,0,0.06);
    font-size: 20px;
    color: #c78aff;
}

.page-header-title {
    font-size: 20px;
    font-weight: 600;
}
</style>

<div class="page-wrapper">

    <!-- HEADER -->
    <div class="page-header-box">
        <div class="page-header-icon">
            <i class="fas fa-calendar-alt"></i>
        </div>
        <div>
            <div class="page-header-title">Teacher Schedule Planner</div>
            <small class="text-muted">Manage and view teacher schedules</small>
        </div>
    </div>

    <div class="center-container">

        <ul class="nav nav-tabs mt-4">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#individual">
                    <i class="bi bi-person-lines-fill me-1"></i> Individual Teacher
                </button>
            </li>

        </ul>

        <div class="tab-content mt-4">

            <div class="tab-pane fade show active" id="individual">
                <div class="schedule-card">

                    <h5 class="fw-bold mb-1">Individual Schedule View</h5>
                    <p class="text-muted">Select a teacher to view their weekly schedule.</p>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">

                            <select class="form-select" id="teacherSelect">
                                <option selected disabled>Select Teacher</option>

                                <?php
                                $q = mysqli_query($conn, "SELECT * FROM teachers ORDER BY firstname ASC");
                                while ($t = mysqli_fetch_assoc($q)) {
                                    $full = $t['firstname'] . " " . $t['lastname'];
                                    echo "<option value='{$t['id']}'>{$full}</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="col-md-auto">
                            <button class="btn btn-success" id="autoLoadBtn">
                                <i class="bi bi-magic me-1"></i> Smart Auto-Load
                            </button>
                        </div>

                        
                    </div>

                    <div class="schedule-days mb-0">
                        <div class="schedule-day-header">MONDAY</div>
                        <div class="schedule-day-header">TUESDAY</div>
                        <div class="schedule-day-header">WEDNESDAY</div>
                        <div class="schedule-day-header">THURSDAY</div>
                        <div class="schedule-day-header">FRIDAY</div>
                    </div>

                    <div class="schedule-grid">
                        <div class="schedule-cell"></div>
                        <div class="schedule-cell"></div>
                        <div class="schedule-cell"></div>
                        <div class="schedule-cell"></div>
                        <div class="schedule-cell"></div>
                    </div>

                </div>
            </div>

            <div class="tab-pane fade" id="allSchedules">
                <div class="schedule-card">
                    <h5 class="fw-bold">All Schedules</h5>
                    <p class="text-muted">Overview of every teacher schedule.</p>
                    <div class="alert alert-secondary">Content placeholder...</div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function clearGrid() {
    document.querySelectorAll('.schedule-cell').forEach(cell => {
        cell.querySelectorAll('.rendered-item').forEach(n => n.remove());
    });
}

function renderMultipleSchedules(schedulesByGrade) {
    const container = document.querySelector('#individual .schedule-card');

    // Remove previously generated dynamic cards
    container.querySelectorAll('.dynamic-schedule').forEach(el => el.remove());

    const grades = Object.keys(schedulesByGrade);

    if (grades.length === 0) {
        alert("No schedules found for this teacher.");
        return;
    }

    // -------------------------------
    // 1) USE HARD-CODED CARD FOR FIRST GRADE
    // -------------------------------
    const firstGrade = grades[0];
    const firstSchedule = schedulesByGrade[firstGrade];

    // Update title inside hard-coded card
    let title = container.querySelector('.hardcoded-grade-title');
    if (!title) {
        title = document.createElement('h5');
        title.className = 'fw-bold mb-3 hardcoded-grade-title';
        container.insertBefore(title, container.children[2]); 
    }
    title.textContent = "Grade Level: " + firstGrade;

    // Fill the existing hard-coded grid
    const hardcodedCells = container.querySelectorAll('.schedule-grid .schedule-cell');

    ['Monday','Tuesday','Wednesday','Thursday','Friday'].forEach((day, idx) => {
        const cell = hardcodedCells[idx];
        cell.innerHTML = ""; // clear old content

        const items = firstSchedule[day] || [];

        if (items.length === 0) {
            cell.innerHTML = `<div class="text-muted mt-2">Vacant<br><small>Click to add</small></div>`;
        } else {
            items.forEach(it => {
                const box = document.createElement('div');
                box.className = 'subject-card';
                box.innerHTML = `
                    <strong>${it.subject}</strong><br>
                    <small>${it.time_start} - ${it.time_end}</small>
                `;
                cell.appendChild(box);
            });
        }
    });

    // -------------------------------
    // 2) GENERATE NEW CARDS FOR REMAINING GRADES
    // -------------------------------
    grades.slice(1).forEach(grade => {
        const schedule = schedulesByGrade[grade];

        const card = document.createElement('div');
        card.className = 'dynamic-schedule mt-4 p-3 border rounded';

        card.innerHTML = `
            <h5 class="fw-bold mb-3">Grade Level: ${grade}</h5>

            <div class="schedule-days mb-0">
                <div class="schedule-day-header">MONDAY</div>
                <div class="schedule-day-header">TUESDAY</div>
                <div class="schedule-day-header">WEDNESDAY</div>
                <div class="schedule-day-header">THURSDAY</div>
                <div class="schedule-day-header">FRIDAY</div>
            </div>

            <div class="schedule-grid grade-grid"></div>
        `;

        container.appendChild(card);

        const grid = card.querySelector('.grade-grid');

        ['Monday','Tuesday','Wednesday','Thursday','Friday'].forEach(day => {
            const cell = document.createElement('div');
            cell.className = 'schedule-cell';

            const items = schedule[day] || [];

            if (items.length === 0) {
                cell.innerHTML = `<div class="text-muted mt-2">Vacant<br><small>Click to add</small></div>`;
            } else {
                items.forEach(it => {
                    const box = document.createElement('div');
                    box.className = 'subject-card';
                    box.innerHTML = `
                        <strong>${it.subject}</strong><br>
                        <small>${it.time_start} - ${it.time_end}</small>
                    `;
                    cell.appendChild(box);
                });
            }

            grid.appendChild(cell);
        });
    });
}

document.getElementById('autoLoadBtn').addEventListener('click', function(){
    const teacherId = document.getElementById('teacherSelect').value;
    if (!teacherId) { alert('Please select a teacher'); return; }

    this.disabled = true;
    this.innerText = 'Loading...';

    fetch('auto_load.php', {
    method: 'POST',
    headers:{'Accept':'application/json'},
    body: new URLSearchParams({ teacher_id: teacherId })
})
.then(async r => {
    const text = await r.text();
    console.log("RAW RESPONSE:", text); // DEBUG
    return JSON.parse(text);
})
    .then(data=>{
        this.disabled = false;
        this.innerText = 'Smart Auto-Load';

        if (data.ok) {
            renderMultipleSchedules(data.schedules_by_grade);
        } else {
            alert('No schedule found or error: ' + (data.error||''));
        }
    });
});

document.getElementById('detectConflictsBtn').addEventListener('click', function(){
    const teacherId = document.getElementById('teacherSelect').value;
    if (!teacherId) { alert('Please select a teacher'); return; }

    this.disabled = true;
    this.innerText = 'Checking...';

    fetch('detect_conflicts.php', {
        method: 'POST',
        headers:{'Accept':'application/json'},
        body: new URLSearchParams({ teacher_id: teacherId })
    })
    .then(r=>r.json())
    .then(data=>{
        this.disabled = false;
        this.innerText = 'Detect Conflicts';

        if (!data.ok) { alert('Error: '+data.error); return; }

        let messages = [];

        if (data.teacher_conflicts.length) {
            messages.push('Teacher time overlaps:');
            data.teacher_conflicts.forEach(c=>{
                messages.push(`- Day ${c.day}: ${c.a_id} overlaps ${c.b_id}`);
            });
        }

        if (data.room_conflicts.length) {
            messages.push('Room conflicts:');
            data.room_conflicts.forEach(c=>{
                messages.push(`- Day ${c.day} (Room ${c.room_id}) overlaps.`);
            });
        }

        if (messages.length === 0) alert('No conflicts found ✅');
        else alert(messages.join("\n"));
    });
});

document.getElementById('detectConflictsBtn').addEventListener('click', function(){
    const teacherId = document.getElementById('teacherSelect').value;
    if (!teacherId) { alert('Please select a teacher'); return; }

    this.disabled = true;
    this.innerText = 'Checking...';

    fetch('detect_conflicts.php', {
        method: 'POST',
        headers:{'Accept':'application/json'},
        body: new URLSearchParams({ teacher_id: teacherId })
    })
    .then(r=>r.json())
    .then(data=>{
        this.disabled = false;
        this.innerText = 'Detect Conflicts';

        if (!data.ok) { alert('Error: '+data.error); return; }

        let messages = [];

        if (data.teacher_conflicts.length) {
            messages.push('Teacher time overlaps:');
            data.teacher_conflicts.forEach(c=>{
                messages.push(`- Day ${c.day}: ${c.a_id} overlaps ${c.b_id}`);
            });
        }

        if (data.room_conflicts.length) {
            messages.push('Room conflicts:');
            data.room_conflicts.forEach(c=>{
                messages.push(`- Day ${c.day} (Room ${c.room_id}) overlaps.`);
            });
        }

        if (messages.length === 0) alert('No conflicts found ✅');
        else alert(messages.join("\n"));
    });
});
</script>
