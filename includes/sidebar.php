<?php
session_start();

// Check if user is logged in, if not redirect to login
if (!isset($_SESSION['user']) || !isset($_SESSION['role'])) {
    header('Location: ../index.php');
    exit;
}

// Handle logout
if (isset($_GET['logout'])) {
    // Clear all session variables
    $_SESSION = array();

    // Destroy the session
    session_destroy();

    // Clear session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // Clear remember me cookie
    setcookie('remember_login', '', time() - 3600, "/");

    // Redirect to login page
    header('Location: ../index.php');
    exit;
}

// Initialize theme if not set
if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = 'light';
}

// Handle theme toggle
if (isset($_GET['toggle_theme'])) {
    $_SESSION['theme'] = ($_SESSION['theme'] === 'light') ? 'dark' : 'light';
    $current_url = strtok($_SERVER["REQUEST_URI"], '?');
    header('Location: ' . $current_url);
    exit;
}

// Initialize sidebar state if not set
if (!isset($_SESSION['sidebar_state'])) {
    $_SESSION['sidebar_state'] = 'open';
}

// Handle sidebar toggle
if (isset($_GET['toggle_sidebar'])) {
    $_SESSION['sidebar_state'] = ($_SESSION['sidebar_state'] === 'open') ? 'closed' : 'open';
    $current_url = strtok($_SERVER["REQUEST_URI"], '?');
    header('Location: ' . $current_url);
    exit;
}

$currentTheme = $_SESSION['theme'];
$sidebarState = $_SESSION['sidebar_state'];
$userRole = $_SESSION['role'];
$userName = htmlspecialchars($_SESSION['name'] ?? 'User', ENT_QUOTES, 'UTF-8');

// Format role for display
$displayRole = strtoupper(str_replace('_', ' ', $userRole));
$welcomeRole = 'HR ' . ucfirst(str_replace('hr_', '', $userRole));

// Define accessible modules based on role
$accessibleModules = [];
if ($userRole === 'hr_manager') {
    // Full access to all modules
    $accessibleModules = [
        'dashboard' => true,
        'core_human_capital' => true,
        'payroll_management' => true,
        'compensation_planning' => true,
        'hmo_benefits' => true
    ];
} elseif ($userRole === 'hr_staff') {
    // Limited access - only dashboard and core human capital
    $accessibleModules = [
        'dashboard' => true,
        'core_human_capital' => true,
        'payroll_management' => false,
        'compensation_planning' => false,
        'hmo_benefits' => false
    ];
} else {
    // Default minimal access for unknown roles
    $accessibleModules = [
        'dashboard' => true,
        'core_human_capital' => false,
        'payroll_management' => false,
        'compensation_planning' => false,
        'hmo_benefits' => false
    ];
}

// Function to check if module is accessible
function canAccess($module)
{
    global $accessibleModules;
    return isset($accessibleModules[$module]) && $accessibleModules[$module];
}

// Get current page for active menu highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Human Resources 4</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --sidebar-width: 250px;
            --header-height: 60px;
            --primary-color: #4e73df;
            --secondary-color: #f8f9fc;
            --dark-bg: #2c3e50;
            --dark-card: #34495e;
            --text-light: #f8f9fa;
            --text-dark: #212529;
            --border-radius: 0.35rem;
            --shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-dark);
            transition: background 0.3s, color 0.3s;
            min-height: 100vh;
        }

        body.dark-mode {
            background-color: var(--dark-bg);
            color: var(--text-light);
        }

        /* Header */
        .dashboard-header {
            position: fixed;
            top: 0;
            left: <?php echo $sidebarState === 'open' ? 'var(--sidebar-width)' : '0'; ?>;
            right: 0;
            height: var(--header-height);
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            box-shadow: var(--shadow);
            z-index: 800;
            transition: left 0.3s ease;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .dashboard-header {
            background: var(--dark-card);
            border-bottom: 1px solid #4a5568;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .hamburger {
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            background: #f8f9fc;
            border-radius: 4px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s, color 0.3s;
            border: none;
        }

        body.dark-mode .hamburger {
            background: #2d3748;
            color: white;
        }

        .hamburger:hover {
            background: #e9ecef;
        }

        body.dark-mode .hamburger:hover {
            background: #4a5568;
        }

        .header-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        body.dark-mode .header-title {
            color: var(--text-light);
        }

        .system-title {
            font-size: 1rem;
            opacity: 0.8;
            font-weight: 400;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 0.9rem;
        }

        .theme-toggle-header {
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 4px;
            transition: background 0.3s, color 0.3s;
            color: var(--text-dark);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        body.dark-mode .theme-toggle-header {
            color: var(--text-light);
        }

        .theme-toggle-header:hover {
            background: #e9ecef;
        }

        body.dark-mode .theme-toggle-header:hover {
            background: #4a5568;
        }

        .user-role {
            background: var(--primary-color);
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: #2c3e50;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar.closed {
            transform: translateX(-100%);
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 280px;
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .dashboard-header {
                left: 0;
            }

            .header-title .system-title {
                display: none;
            }
        }

        .sidebar .logo {
            padding: 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar .logo img {
            max-width: 100%;
            height: auto;
            max-height: 60px;
        }

        .system-name {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.8);
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar a {
            display: block;
            color: rgba(255, 255, 255, 0.8);
            padding: 0.8rem 1rem;
            text-decoration: none;
            border-left: 3px solid transparent;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 3px solid white;
        }

        /* Submenu Styles */
        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background-color: rgba(0, 0, 0, 0.1);
        }

        .submenu.active {
            max-height: 300px;
        }

        .submenu a {
            padding-left: 2rem;
            font-size: 0.85rem;
            border-left: 3px solid transparent;
        }

        .submenu a:hover {
            border-left: 3px solid #4e73df;
        }

        .menu-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
        }

        .menu-item .arrow {
            transition: transform 0.3s;
            font-size: 0.8rem;
        }

        .menu-item.active .arrow {
            transform: rotate(90deg);
        }

        .theme-toggle-sidebar {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin: 0.5rem 0;
            padding: 0.5rem 0;
        }

        .theme-toggle-sidebar a {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0.6rem 1rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-left: 3px solid transparent;
            font-size: 0.85rem;
        }

        .theme-toggle-sidebar a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 3px solid #f39c12;
        }

        .logout-link {
            background-color: #e74a3b;
            color: white !important;
            text-align: center;
            margin: 0.5rem;
            border-radius: var(--border-radius);
            padding: 0.8rem;
            font-weight: 500;
            font-size: 0.9rem;
            transition: background 0.3s;
        }

        .logout-link:hover {
            background-color: #c0392b;
        }

        /* Restricted access styling */
        .restricted-module {
            opacity: 0.6;
            position: relative;
        }

        .restricted-module::after {
            content: "Access Restricted";
            position: absolute;
            top: 50%;
            right: 10px;
            transform: translateY(-50%);
            background: #e74a3b;
            color: white;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.7rem;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .restricted-module:hover::after {
            opacity: 1;
        }

        /* Mobile overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        @media (max-width: 768px) {
            .sidebar.open+.sidebar-overlay {
                display: block;
            }
        }

        /* Theme Toggle Switch */
        .theme-toggle-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .theme-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 30px;
        }

        .theme-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: #4e73df;
        }

        input:checked+.slider:before {
            transform: translateX(30px);
        }

        .slider-icons {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 100%;
            display: flex;
            justify-content: space-between;
            padding: 0 8px;
            pointer-events: none;
        }

        .slider-icons i {
            font-size: 12px;
            color: white;
        }

        .theme-label {
            font-size: 0.8rem;
            font-weight: 500;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }

        .header-text {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .separator {
            color: #6c757d;
            margin: 0 5px;
        }
    </style>
</head>

<body class="<?php echo $currentTheme === 'dark' ? 'dark-mode' : ''; ?>">

    <!-- Dashboard Header -->
    <div class="dashboard-header" id="dashboardHeader">
        <div class="header-content">
            <div class="header-text">
                <button class="hamburger" id="hamburger" onclick="toggleSidebar()" aria-label="Toggle sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="header-title">
                    <span>HR Dashboard</span>
                    <span class="separator">|</span>
                    <span>Welcome, <?php echo $welcomeRole; ?></span>
                </div>
            </div>
            <div class="theme-toggle-container">
                <span class="theme-label"><?php echo $currentTheme === 'light' ? 'Light' : 'Dark'; ?></span>
                <label class="theme-switch">
                    <input type="checkbox" id="themeToggle" <?php echo $currentTheme === 'dark' ? 'checked' : ''; ?> onchange="toggleTheme()">
                    <span class="slider">
                        <div class="slider-icons">
                            <i class="fas fa-sun"></i>
                            <i class="fas fa-moon"></i>
                        </div>
                    </span>
                </label>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar <?php echo $sidebarState; ?>" id="sidebar">
        <div>
            <div class="logo">
                <img src="../resources/logo.png" alt="SLATE Logo" onerror="this.style.display='none'">
            </div>
            <div class="system-name">HR ANALYTICS DASHBOARD</div>

            <!-- Dashboard - Always accessible -->
            <a href="../dashboard/index.php" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>

            <!-- Core Human Capital with Submenu - Accessible to both roles -->
            <?php if (canAccess('core_human_capital')): ?>
                <div class="menu-item" onclick="toggleSubmenu('coreHumanCapital')">
                    <a href="javascript:void(0)" style="flex: 1;">
                        <i class="fas fa-users"></i> Core Human Capital
                    </a>
                    <span class="arrow">›</span>
                </div>
                <div class="submenu" id="coreHumanCapital">
                    <a href="../core-human/employee-prof.php"><i class="fas fa-id-card"></i> Employee Profiles</a>
                    <a href="../core-human/employment_info.php"><i class="fas fa-briefcase"></i> Employment Management</a>
                    <a href="../core-human/report.php"><i class="fas fa-chart-bar"></i> Reports</a>
                </div>
            <?php endif; ?>

            <!-- Payroll Management - Direct link without submenu - HR Manager only -->
            <?php if (canAccess('payroll_management')): ?>
                <a href="../payroll/index.php" class="<?php echo strpos($currentPage, 'payroll') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-money-bill-wave"></i> Payroll Management
                </a>
            <?php else: ?>
                <!-- Show restricted module for HR Staff -->
                <a href="javascript:void(0)" class="restricted-module" onclick="showAccessDenied()">
                    <i class="fas fa-money-bill-wave"></i> Payroll Management
                </a>
            <?php endif; ?>

            <!-- Compensation Planning - Direct link without submenu - HR Manager only -->
            <?php if (canAccess('compensation_planning')): ?>
                <a href="../compensation/index.php" class="<?php echo strpos($currentPage, 'compensation') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i> Compensation Planning
                </a>
            <?php else: ?>
                <!-- Show restricted module for HR Staff -->
                <a href="javascript:void(0)" class="restricted-module" onclick="showAccessDenied()">
                    <i class="fas fa-chart-line"></i> Compensation Planning
                </a>
            <?php endif; ?>

            <!-- HMO and Benefits Administration - Direct link without submenu - HR Manager only -->
            <?php if (canAccess('hmo_benefits')): ?>
                <a href="../hmo-benefits/index.php" class="<?php echo strpos($currentPage, 'hmo-benefits') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-heartbeat"></i> HMO and Benefits Administration
                </a>
            <?php else: ?>
                <!-- Show restricted module for HR Staff -->
                <a href="javascript:void(0)" class="restricted-module" onclick="showAccessDenied()">
                    <i class="fas fa-heartbeat"></i> HMO and Benefits Administration
                </a>
            <?php endif; ?>

            <div class="theme-toggle-sidebar">
                <a href="?toggle_theme=1" id="sidebarThemeToggle">
                    <i class="fas fa-<?php echo $currentTheme === 'light' ? 'moon' : 'sun'; ?>"></i>
                    <span>Switch to <?php echo $currentTheme === 'light' ? 'Dark' : 'Light'; ?> Mode</span>
                </a>
            </div>
        </div>
        <!-- Logout link using PHP logout handler -->
        <a href="?logout=1" class="logout-link" onclick="return confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>

    <!-- Mobile overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const themeToggle = document.getElementById('themeToggle');

        function confirmLogout() {
            return confirm('Are you sure you want to logout?');
        }

        function toggleTheme() {
            window.location.href = '?toggle_theme=1';
        }

        function toggleSidebar() {
            window.location.href = '?toggle_sidebar=1';
        }

        window.toggleSubmenu = function(menuId) {
            const submenu = document.getElementById(menuId);
            const menuItem = submenu.previousElementSibling;

            submenu.classList.toggle('active');
            menuItem.classList.toggle('active');
        };

        window.showAccessDenied = function() {
            alert('Access Denied: This module is only available to HR Managers. Please contact your administrator.');
        };

        // Close sidebar when clicking on overlay
        sidebarOverlay.addEventListener('click', function() {
            toggleSidebar();
        });

        // Close sidebar when a menu item is clicked on mobile
        document.querySelectorAll('.sidebar a[href!="javascript:void(0)"]').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    toggleSidebar();
                }
            });
        });
    </script>
</body>

</html>