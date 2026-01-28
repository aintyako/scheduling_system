<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

include "includes/header.php";
include "includes/sidebar.php";
include "config/db.php";
?>

<style>
/* -------------------------- */
/* GLOBAL NO HORIZONTAL SCROLL */
/* -------------------------- */
html, body {
    overflow-x: hidden;
    width: 100%;
    max-width: 100%;
    margin: 0;
    padding: 0;
    background: #f7f7f7;
}

/* MAIN CONTENT */
.main-content {
    position: relative;
    margin-left: 250px;
    padding: 20px;
    padding-top: 90px;
    min-height: 100vh;
    background: #f7f7f7;
    width: calc(100% - 250px);
    overflow-x: hidden;
    box-sizing: border-box;
}

/* Dashboard Info Card */
.dashboard-card {
    display: flex;
    align-items: center;
    background: #ffffff;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    margin-bottom: 25px;
}

.icon-box {
    width: 55px;
    height: 55px;
    border-radius: 12px;
    background: linear-gradient(135deg, #6a0dad, #b75dff);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 20px;
    font-size: 24px;
    color: #c78aff;
}

.card-text h3 {
    margin: 0;
    font-size: 20px;
    font-weight: 600;
}

.card-text p {
    margin: 3px 0 0 0;
    font-size: 14px;
    color: #777;
}

/* -------------------------- */
/* STATS ROW - FIX OVERFLOW   */
/* -------------------------- */
.stats-row {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
}

.stat-card {
    flex: 1;
    min-width: 0; /* IMPORTANT FIX */
    background: linear-gradient(135deg, #6a0dad, #b75dff);
    color: white;
    border-radius: 10px;
    padding: 25px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.15);
}

.stat-title {
    font-size: 18px;
    opacity: 0.9;
}

.stat-value {
    font-size: 40px;
    margin-top: 10px;
    font-weight: bold;
}

/* ACTIVITIES */
.activities-box {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.activities-title {
    font-size: 20px;
    margin-bottom: 15px;
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th {
    background: #eee;
    padding: 10px;
    text-align: left;
}

.table td {
    padding: 8px;
    border-bottom: 1px solid #ddd;
}

/* .status-active {
    background: #30c330;
    color: white;
    padding: 5px 10px;
    border-radius: 6px;
    font-size: 12px;
} */
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div class="main-content">

    <!-- Dashboard Header Card -->
    <div class="dashboard-card">
        <div class="icon-box">
            <i class="fas fa-folder-open"></i>
        </div>

        <div class="card-text">
            <h3>Analytics Dashboard</h3>
            <p>A comprehensive dashboard displaying real-time totals of teachers and sections.</p>
        </div>
    </div>

    <!-- STATS -->
    <div class="stats-row">

        <!-- TOTAL TEACHERS -->
        <div class="stat-card">
            <div class="stat-title">Total Teachers</div>
            <div class="stat-value">
                <?php
                    $count = $conn->query("SELECT COUNT(*) AS total FROM teachers")->fetch_assoc();
                    echo $count['total'];
                ?>
            </div>
        </div>

        <!-- TOTAL SECTIONS -->
        <div class="stat-card">
            <div class="stat-title">Total Sections</div>
            <div class="stat-value">
                <?php
                    $count = $conn->query("SELECT COUNT(*) AS total FROM sections")->fetch_assoc();
                    echo $count['total'];
                ?>
            </div>
        </div>

    </div>

    <!-- RECENT ACTIVITIES -->
    <div class="activities-box">
        <div class="activities-title">📌 Recent Activities</div>

        <table class="table">
            <thead>
                <tr>
                    <th>Activity Type</th>
                    <th>Description</th>
                    <th>Timestamp</th>
                </tr>
            </thead>

            <tbody id="recentActivitiesBody"></tbody>
        </table>
    </div>

</div>

<!-- REAL-TIME AJAX LOADER -->
<script>
function loadRecentActivities() {
    fetch("get_recent_activities.php")
        .then(response => response.json())
        .then(data => {
            let tbody = document.getElementById("recentActivitiesBody");
            tbody.innerHTML = "";

            data.forEach(row => {
                tbody.innerHTML += `
                    <tr>
                        <td>${row.activity_type}</td>
                        <td>${row.description}</td>
                        <td>${row.timestamp}</td>
                    </tr>
                `;
            });
        });
}

loadRecentActivities();
setInterval(loadRecentActivities, 2000);
</script>

<?php include "includes/footer.php"; ?>
