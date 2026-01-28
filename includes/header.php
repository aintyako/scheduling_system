<style>
.header {
    width: 100%;
    height: 70px;
    background: #ffffff;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 25px;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1000;
    box-sizing: border-box;
}

/* LEFT SECTION */
.header-left {
    display: flex;
    align-items: center;
    gap: 15px;
    z-index: 1001; /* so menu stays clickable */
}

.menu-toggle {
    font-size: 26px;
    cursor: pointer;
    color: #6a0dad;
}

/* CENTER LOGO (absolute centered) */
.header-logo {
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
}

.header-logo img {
    height: 45px;
    width: auto;
}

/* RIGHT SECTION */
.header-right {
    display: flex;
    align-items: center;
    gap: 30px;
    z-index: 1001;
}

/* BELL ICON */
.notification {
    font-size: 24px;
    cursor: pointer;
    position: relative;
}

.notification .badge {
    position: absolute;
    top: -5px;
    right: -8px;
    background: red;
    color: white;
    font-size: 10px;
    padding: 2px 5px;
    border-radius: 50%;
}

/* PROFILE */
.profile-dropdown {
    position: relative;
}

.profile-box {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    white-space: nowrap;
}

.profile-box img {
    width: 38px;
    height: 38px;
    border-radius: 50%;
}

.profile-name {
    font-weight: bold;
}

.arrow-down {
    font-size: 13px;
}

/* DROPDOWN */
.dropdown-menu {
    position: absolute;
    top: 55px;
    right: 0;
    background: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    border-radius: 8px;
    width: 150px;
    display: none;
    flex-direction: column;
    padding: 8px 0;
    z-index: 2000;
}

.dropdown-menu a {
    padding: 10px 15px;
    text-decoration: none;
    color: #333;
    display: block;
}

.dropdown-menu a:hover {
    background: #f3f3f3;
}
</style>

<div class="header">

    <!-- LEFT: MENU -->
    <div class="header-left">
        <span class="menu-toggle">&#9776;</span>
    </div>

    <!-- CENTER LOGO -->
    <div class="header-logo">
        <img src="assets/img/logo_login.png" alt="Logo">
    </div>

    <!-- RIGHT: BELL + PROFILE -->
    <div class="header-right">

        <div class="profile-dropdown">
            <div class="profile-box" id="profileBox" onclick="toggleDropdown()">
                <img src="assets/img/admin.png" alt="Admin">
                <span class="profile-name">ADMIN</span>
                <span class="arrow-down">▼</span>
            </div>

            <div class="dropdown-menu" id="profileDropdownMenu">
                <a href="logout.php">Logout</a>
            </div>
        </div>

    </div>

</div>

<script>
function toggleDropdown() {
    const menu = document.getElementById('profileDropdownMenu');
    menu.style.display = (menu.style.display === "flex") ? "none" : "flex";
}

document.addEventListener("click", function(e) {
    const menu = document.getElementById('profileDropdownMenu');
    const box = document.getElementById('profileBox');
    if (!box.contains(e.target)) menu.style.display = "none";
});
</script>
