<!-- BOOTSTRAP 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<style>
/* SIDEBAR WRAPPER */
.sidebar {
    width: 250px;
    height: calc(100vh - 70px);
    background: #6a0dad;
    position: fixed;
    left: 0;
    top: 70px;
    color: white;
    padding-top: 10px;
    box-shadow: 2px 0 8px rgba(0,0,0,0.2);
    z-index: 900;
    transition: 0.3s;
}

.sidebar.collapsed { width: 70px; }

.main-content { margin-left: 250px; transition: 0.3s; }
.main-content.expanded { margin-left: 70px; }

/* HEADER */
.sidebar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 15px;
    margin-bottom: 20px;
}

.burger-btn {
    background: none;
    border: none;
    font-size: 25px;
    color: white;
    cursor: pointer;
}

.sidebar ul { list-style: none; padding: 0; margin: 0; }
.sidebar ul li { margin: 5px 10px; }

.sidebar a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    transition: 0.2s;
    white-space: nowrap;
    border-left: 4px solid transparent;
}

.sidebar a:hover {
    background: rgba(255,255,255,0.15);
    transform: translateX(5px);
}

.sidebar a.active {
    background: rgba(255,255,255,0.25);
    border-left: 4px solid #ffd54f;
}

/* SUBMENU */
.submenu {
    list-style: none;
    padding-left: 12px;
    margin-top: 6px;
}

.submenu a {
    font-size: 14px;
    padding: 10px 18px;
}

.submenu a i {
    width: 18px;
    text-align: center;
}

/* COLLAPSED HIDING */
.sidebar.collapsed .text-label,
.sidebar.collapsed .submenu,
.sidebar.collapsed .sidebar-header span {
    display: none !important;
}
</style>

<div class="sidebar">
    <div class="sidebar-header">
        <span style="font-size:18px;font-weight:bold;">Menu</span>
        <button id="toggleSidebarBtn" class="burger-btn">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <ul>

        <li>
            <a href="dashboard.php" class="<?= $currentPage=='dashboard.php'?'active':'' ?>">
                <i class="fas fa-home"></i>
                <span class="text-label">Dashboard</span>
            </a>
        </li>

        <li>
            <a href="schedule_add.php" class="<?= $currentPage=='schedule_add.php'?'active':'' ?>">
                <i class="fas fa-calendar-alt"></i>
                <span class="text-label">Manage Teacher Schedule</span>
            </a>
        </li>

        <li>
            <a href="manage_grade_section.php" class="<?= $currentPage=='manage_grade_section.php'?'active':'' ?>">
                <i class="fas fa-layer-group"></i>
                <span class="text-label">Manage Grade & Sections</span>
            </a>
        </li>

        <li>
            <a href="generate_report.php" class="<?= $currentPage=='generate_report.php'?'active':'' ?>">
                <i class="fas fa-file-alt"></i>
                <span class="text-label">Generate Reports</span>
            </a>
        </li>

        <!-- MANAGEMENT DROPDOWN -->
        <?php
        $managePages = [
            'manage_teacher.php',
            'manage_subjects.php',
            'manage_rooms.php',
            'manage_school_year.php'
        ];
        ?>

        <li class="<?= in_array($currentPage,$managePages)?'open':'' ?>">

            <a href="javascript:void(0);" onclick="toggleMenu('manageMenu')">
                <i class="fas fa-cog"></i>
                <span class="text-label">Management</span>
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>

            <ul id="manageMenu" class="submenu"
                style="display: <?= in_array($currentPage,$managePages)?'block':'none' ?>">

                <li>
                    <a href="manage_teacher.php" class="<?= $currentPage=='manage_teacher.php'?'active':'' ?>">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span class="text-label">Manage Teachers</span>
                    </a>
                </li>

                <li>
                    <a href="manage_subjects.php" class="<?= $currentPage=='manage_subjects.php'?'active':'' ?>">
                        <i class="fas fa-book"></i>
                        <span class="text-label">Manage Subjects</span>
                    </a>
                </li>

                <li>
                    <a href="view_subjects.php" class="<?= $currentPage=='view_subjects.php'?'active':'' ?>">
                        <i class="fas fa-door-open"></i>
                        <span class="text-label">View Subjects</span>
                    </a>
                </li>

                <li>
                    <a href="manage_school_year.php" class="<?= $currentPage=='manage_school_year.php'?'active':'' ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span class="text-label">Manage School Year</span>
                    </a>
                </li>

            </ul>
        </li>

    </ul>
</div>

<script>
document.getElementById("toggleSidebarBtn").addEventListener("click", function () {
    document.querySelector(".sidebar").classList.toggle("collapsed");
    let content = document.querySelector(".main-content");
    if (content) content.classList.toggle("expanded");
});

function toggleMenu(menuId) {
    const menu = document.getElementById(menuId);
    menu.style.display = (menu.style.display === "block") ? "none" : "block";
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
