<?php
session_start();
ob_start();

include 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['switch_school_year'])) {

        // Fetch current school year (e.g., "2024-2025")
        $currentYearQuery = mysqli_query($conn, "SELECT value FROM settings WHERE name='current_school_year'");
        $currentYearRow = mysqli_fetch_assoc($currentYearQuery);
        $currentSchoolYear = $currentYearRow['value'];

        // Split into two years
        list($startYear, $endYear) = explode('-', $currentSchoolYear);

        // Compute next school year
        $newStartYear = intval($startYear) + 1;
        $newEndYear   = intval($endYear) + 1;

        $newSchoolYear = $newStartYear . "-" . $newEndYear;

        // Update school year in DB
        $updateYear = mysqli_query($conn, "
            UPDATE settings 
            SET value='$newSchoolYear' 
            WHERE name='current_school_year'
        ");

        // Archive schedules (MATCHED TO YOUR schedules TABLE)
        $archiveSchedules = mysqli_query($conn, "
            INSERT INTO schedules_archive 
                (teacher_id, subject_id, grade_level, day, time_start, time_end, school_year)
            SELECT 
                teacher_id, subject_id, grade_level, day, time_start, time_end, '$currentSchoolYear'
            FROM schedules
        ");

        // Clear schedules for new year
        $clearSchedules = mysqli_query($conn, "DELETE FROM schedules");

        if ($updateYear && $archiveSchedules && $clearSchedules) {
            echo "<script>
                    alert('School year switched to $newSchoolYear successfully.');
                    window.location.href='manage_school_year.php';
                </script>";
        } else {
            echo "<script>alert('Error switching school year. Please try again.');</script>";
        }

        // Activity log
        $log_desc = "Switched school year from $currentSchoolYear to $newSchoolYear";
        $conn->query("
            INSERT INTO activity_logs (activity_type, description)
            VALUES ('School Year Switched', '$log_desc')
        ");
    }

    // You can later add other POST actions here (e.g., restore archive)
}

// Fetch distinct archived school years for Archive Management section
$archiveYears = mysqli_query($conn, "
    SELECT DISTINCT school_year 
    FROM schedules_archive 
    ORDER BY school_year DESC
");
?>

<style>
.main-content{margin-top:90px !important;}
.card-custom{border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.07);}
.switch-year-container {
  max-width: 500px;
  margin: 40px auto;
  padding: 24px;
  background-color: #ffffff;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  font-family: 'Segoe UI', sans-serif;
  text-align: center;
}
.switch-header {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin-bottom: 16px;
}
.switch-header .icon {
  font-size: 28px;
}
.switch-header h2 {
  font-size: 20px;
  margin: 0;
  color: #333;
}
.switch-description {
  font-size: 14px;
  color: #555;
  margin-bottom: 24px;
  line-height: 1.5;
}
.switch-button {
  background: linear-gradient(135deg, #6a0dad, #b75dff);
  color: white;
  border: none;
  padding: 12px 20px;
  font-size: 14px;
  border-radius: 6px;
  cursor: pointer;
  transition: background-color 0.3s ease;
}
.switch-button:hover {
  background-color: #218838;
}
.archive-management-container {
  max-width: 500px;
  margin: 40px auto;
  padding: 24px;
  background-color: #ffffff;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  font-family: 'Segoe UI', sans-serif;
  text-align: center;
}
.archive-management-container h2 {
  font-size: 20px;
  margin-bottom: 12px;
  color: #333;
}
.archive-description {
  font-size: 14px;
  color: #555;
  margin-bottom: 20px;
}
.archive-button {
  background: linear-gradient(135deg, #6a0dad, #b75dff);
  color: white;
  border: none;
  padding: 12px 20px;
  font-size: 14px;
  border-radius: 6px;
  cursor: pointer;
  transition: background-color 0.3s ease;
}
.archive-button:hover {
  background-color: #0069d9;
}
.archive-note {
  font-size: 13px;
  color: #777;
  margin-top: 16px;
}
/*icon box CARD STYLES */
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
          <i class="fas fa-door-open"></i>
        </div>
        <div>
            <h4 class="fw-bold mb-0">Manage School Year</h4>
        </div>
    </div>

    <div class="card card-custom p-3">

        <!-- SWITCH SCHOOL YEAR FORM -->
        <form method="POST">
            <div class="switch-year-container">
                <div class="switch-header">
                    <span class="icon">🎓</span>
                    <h2>Switch to New School Year</h2>
                </div>
                <p class="switch-description">
                    Switch the system to the new academic year. All your teachers, subjects, and grades will remain intact — only the schedules will be reset to start fresh.
                </p>

                <button class="switch-button" name="switch_school_year">Switch School Year</button>
            </div>
        </form>

        <!-- ARCHIVE MANAGEMENT -->
        <div class="archive-management-container">
            <h2>Archive Management</h2>
            <p class="archive-description">
                View and manage previous school year archives:
            </p>

            <!-- Refresh is mostly visual here – reloads the page -->
            <form method="POST">
                <button class="archive-button" name="refresh_archives">Refresh Archives</button>
            </form>

            <p class="archive-note">Available Archives:</p>

            <div style="margin-top: 15px; text-align:left;">
                <?php if ($archiveYears && mysqli_num_rows($archiveYears) > 0): ?>
                    <ul style="list-style:none; padding-left:0;">
                        <?php while ($row = mysqli_fetch_assoc($archiveYears)): ?>
                            <li style="margin-bottom:10px;">
                                <strong><?= htmlspecialchars($row['school_year']) ?></strong>
                                <a href="view_archive.php?year=<?= urlencode($row['school_year']) ?>" 
                                   style="margin-left:10px; color:#007bff; text-decoration:none;">
                                   View
                                </a>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p style="color:#777;">No archives found.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>
<?php ob_end_flush(); ?>