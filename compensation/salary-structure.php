<?php
// compensation-planning.php - Compensation Planning System
ob_start();
session_start();
include '../includes/sidebar.php';
// Initialize theme if not set
if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = 'light';
}

// Handle theme toggle
if (isset($_GET['toggle_theme'])) {
    $_SESSION['theme'] = ($_SESSION['theme'] === 'light') ? 'dark' : 'light';
    $current_url = strtok($_SERVER["REQUEST_URI"], '?');
    ob_end_clean();
    header('Location: ' . $current_url);
    exit;
}

$currentTheme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';

include '../config/db.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_pay_grade'])) {
        addPayGrade($conn, $_POST);
    } elseif (isset($_POST['update_pay_grade'])) {
        updatePayGrade($conn, $_POST);
    } elseif (isset($_POST['delete_pay_grade'])) {
        deletePayGrade($conn, $_POST['id']);
    } elseif (isset($_POST['add_sample_data'])) {
        addSampleData($conn);
    }
}

// Add Pay Grade
function addPayGrade($conn, $data)
{
    $stmt = $conn->prepare("
        INSERT INTO pay_grades (grade_level, grade_name, min_salary, mid_salary, max_salary, description, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "ssdddss",
        $data['grade_level'],
        $data['grade_name'],
        $data['min_salary'],
        $data['mid_salary'],
        $data['max_salary'],
        $data['description'],
        $data['status']
    );

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Pay grade added successfully!";
    } else {
        $_SESSION['error_message'] = "Error adding pay grade: " . $conn->error;
    }
    $stmt->close();

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Update Pay Grade
function updatePayGrade($conn, $data)
{
    $stmt = $conn->prepare("
        UPDATE pay_grades 
        SET grade_level = ?, grade_name = ?, min_salary = ?, mid_salary = ?, max_salary = ?, description = ?, status = ?
        WHERE id = ?
    ");
    $stmt->bind_param(
        "ssdddssi",
        $data['grade_level'],
        $data['grade_name'],
        $data['min_salary'],
        $data['mid_salary'],
        $data['max_salary'],
        $data['description'],
        $data['status'],
        $data['id']
    );

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Pay grade updated successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating pay grade: " . $conn->error;
    }
    $stmt->close();

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Delete Pay Grade
function deletePayGrade($conn, $id)
{
    $stmt = $conn->prepare("DELETE FROM pay_grades WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Pay grade deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting pay grade: " . $conn->error;
    }
    $stmt->close();

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Add Sample Data - Updated with your salary data and descriptions
function addSampleData($conn)
{
    $sample_data = [
        ['SG-1', 'Salary Grade 1', 14061.00, 15500.00, 17000.00, 'Fresh graduates and entry-level positions with 0-2 years experience', 'Active'],
        ['SG-2', 'Salary Grade 2', 14925.00, 16500.00, 18200.00, 'Fresh graduates and entry-level positions with 0-2 years experience', 'Active'],
        ['SG-3', 'Salary Grade 3', 15852.00, 17500.00, 19300.00, 'Fresh graduates and entry-level positions with 0-2 years experience', 'Active'],
        ['SG-4', 'Salary Grade 4', 16833.00, 18600.00, 20500.00, 'Fresh graduates and entry-level positions with 0-2 years experience', 'Active'],
        ['SG-5', 'Salary Grade 5', 17866.00, 19800.00, 21800.00, 'Junior roles with 2-4 years of relevant experience', 'Active'],
        ['SG-6', 'Salary Grade 6', 18957.00, 21000.00, 23200.00, 'Junior roles with 2-4 years of relevant experience', 'Active'],
        ['SG-7', 'Salary Grade 7', 20110.00, 22300.00, 24600.00, 'Junior roles with 2-4 years of relevant experience', 'Active'],
        ['SG-8', 'Salary Grade 8', 21448.00, 23800.00, 26300.00, 'Mid-level professionals with 4-6 years experience', 'Active'],
        ['SG-9', 'Salary Grade 9', 23226.00, 25800.00, 28500.00, 'Mid-level professionals with 4-6 years experience', 'Active'],
        ['SG-10', 'Salary Grade 10', 25586.00, 28400.00, 31400.00, 'Mid-level professionals with 4-6 years experience', 'Active'],
        ['SG-11', 'Salary Grade 11', 30024.00, 33300.00, 36800.00, 'Experienced professionals with 6-8 years in specialized roles', 'Active'],
        ['SG-12', 'Salary Grade 12', 32245.00, 35800.00, 39500.00, 'Experienced professionals with 6-8 years in specialized roles', 'Active'],
        ['SG-13', 'Salary Grade 13', 34421.00, 38200.00, 42200.00, 'Experienced professionals with 6-8 years in specialized roles', 'Active'],
        ['SG-14', 'Salary Grade 14', 37024.00, 41100.00, 45400.00, 'Team leadership roles with supervisory responsibilities', 'Active'],
        ['SG-15', 'Salary Grade 15', 40208.00, 44600.00, 49300.00, 'Team leadership roles with supervisory responsibilities', 'Active'],
        ['SG-16', 'Salary Grade 16', 43560.00, 48300.00, 53400.00, 'Junior management positions with department oversight', 'Active'],
        ['SG-17', 'Salary Grade 17', 47247.00, 52400.00, 57900.00, 'Junior management positions with department oversight', 'Active'],
        ['SG-18', 'Salary Grade 18', 51304.00, 56900.00, 62900.00, 'Department managers with budget and team management', 'Active'],
        ['SG-19', 'Salary Grade 19', 56390.00, 62500.00, 69100.00, 'Department managers with budget and team management', 'Active'],
        ['SG-20', 'Salary Grade 20', 62967.00, 69800.00, 77200.00, 'Senior management with multiple team oversight', 'Active'],
        ['SG-21', 'Salary Grade 21', 70103.00, 77700.00, 85900.00, 'Senior management with multiple team oversight', 'Active'],
        ['SG-22', 'Salary Grade 22', 78162.00, 86600.00, 95800.00, 'Executive leadership with strategic planning responsibilities', 'Active'],
        ['SG-23', 'Salary Grade 23', 87315.00, 96800.00, 107100.00, 'Executive leadership with strategic planning responsibilities', 'Active'],
        ['SG-24', 'Salary Grade 24', 98185.00, 108800.00, 120400.00, 'C-suite executives with company-wide impact', 'Active'],
        ['SG-25', 'Salary Grade 25', 111727.00, 123800.00, 137000.00, 'C-suite executives with company-wide impact', 'Active'],
        ['SG-26', 'Salary Grade 26', 126252.00, 139800.00, 154700.00, 'C-suite executives with company-wide impact', 'Active'],
        ['SG-27', 'Salary Grade 27', 142663.00, 158000.00, 174800.00, 'C-suite executives with company-wide impact', 'Active'],
        ['SG-28', 'Salary Grade 28', 160469.00, 177700.00, 196600.00, 'C-suite executives with company-wide impact', 'Active'],
        ['SG-29', 'Salary Grade 29', 180492.00, 199800.00, 221100.00, 'C-suite executives with company-wide impact', 'Active'],
        ['SG-30', 'Salary Grade 30', 203200.00, 225000.00, 249000.00, 'C-suite executives with company-wide impact', 'Active'],
        ['SG-31', 'Salary Grade 31', 293191.00, 324600.00, 359200.00, 'C-suite executives with company-wide impact', 'Active'],
        ['SG-32', 'Salary Grade 32', 347888.00, 385200.00, 426300.00, 'C-suite executives with company-wide impact', 'Active'],
        ['SG-33', 'Salary Grade 33', 438844.00, 485800.00, 537600.00, 'C-suite executives with company-wide impact', 'Active']
    ];

    $stmt = $conn->prepare("
        INSERT INTO pay_grades (grade_level, grade_name, min_salary, mid_salary, max_salary, description, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $added_count = 0;
    foreach ($sample_data as $data) {
        $stmt->bind_param("ssdddss", $data[0], $data[1], $data[2], $data[3], $data[4], $data[5], $data[6]);
        if ($stmt->execute()) {
            $added_count++;
        }
    }
    $stmt->close();

    $_SESSION['success_message'] = "Successfully added $added_count Philippine Government Salary Grades!";
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Create pay_grades table if not exists
$create_table_sql = "
CREATE TABLE IF NOT EXISTS pay_grades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    grade_level VARCHAR(10) NOT NULL,
    grade_name VARCHAR(100) NOT NULL,
    min_salary DECIMAL(12,2) NOT NULL,
    mid_salary DECIMAL(12,2) NOT NULL,
    max_salary DECIMAL(12,2) NOT NULL,
    description TEXT,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_grade_level (grade_level)
)";

if (!$conn->query($create_table_sql)) {
    die("Error creating pay_grades table: " . $conn->error);
}

// Check if table is empty and show sample data button
$grade_count = $conn->query("SELECT COUNT(*) as count FROM pay_grades")->fetch_assoc()['count'];
$show_sample_button = $grade_count == 0;

// Fetch all pay grades
$pay_grades = $conn->query("SELECT * FROM pay_grades ORDER BY grade_level");

// Get salary statistics for dashboard
$salary_stats = $conn->query("
    SELECT 
        COUNT(*) as total_grades,
        AVG(min_salary) as avg_min_salary,
        AVG(max_salary) as avg_max_salary,
        MIN(min_salary) as overall_min_salary,
        MAX(max_salary) as overall_max_salary
    FROM pay_grades 
    WHERE status = 'Active'
")->fetch_assoc();

// Get total employees count
$total_employees = $conn->query("SELECT COUNT(*) as total FROM employees WHERE status = 'Active'")->fetch_assoc();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compensation Planning | HR System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #f8f9fc;
            --dark-bg: #2c3e50;
            --dark-card: #34495e;
            --text-light: #f8f9fa;
            --text-dark: #212529;
            --border-radius: 0.35rem;
            --shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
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
            line-height: 1.4;
            overflow-x: hidden;
        }

        body.dark-mode {
            background-color: var(--dark-bg);
            color: var(--text-light);
        }

        .theme-toggle-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        .theme-toggle-btn {
            background: #f8f9fc;
            border: 1px solid #e3e6f0;
            border-radius: 20px;
            padding: 10px 15px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            box-shadow: var(--shadow);
        }

        body.dark-mode .theme-toggle-btn {
            background: #2d3748;
            border-color: #4a5568;
            color: white;
        }

        .theme-toggle-btn:hover {
            background: #e9ecef;
            transform: translateY(-1px);
        }

        body.dark-mode .theme-toggle-btn:hover {
            background: #4a5568;
        }

        .main-content {
            padding: 2rem;
            min-height: 100vh;
            background-color: var(--secondary-color);
            width: 100%;
        }

        body.dark-mode .main-content {
            background-color: var(--dark-bg);
        }

        .content-area {
            width: 100%;
            min-height: 100%;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        body.dark-mode .content-area {
            background: var(--dark-card);
        }

        .page-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e3e6f0;
            background: #f8f9fc;
        }

        body.dark-mode .page-header {
            background: #2d3748;
            border-bottom: 1px solid #4a5568;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-subtitle {
            color: #6c757d;
            font-size: 0.9rem;
        }

        body.dark-mode .page-subtitle {
            color: #a0aec0;
        }

        .nav-container {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e3e6f0;
            background: #f8f9fc;
        }

        body.dark-mode .nav-container {
            background: #2d3748;
            border-bottom: 1px solid #4a5568;
        }

        .nav-breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        .nav-link {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.3s;
        }

        .nav-link:hover {
            color: #2e59d9;
        }

        /* Stats Cards */
        .stats-container {
            padding: 1.5rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s;
        }

        body.dark-mode .stat-card {
            background: var(--dark-card);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.2);
        }

        .stat-card.warning {
            border-left-color: var(--warning-color);
        }

        .stat-card.success {
            border-left-color: var(--success-color);
        }

        .stat-card.info {
            border-left-color: var(--info-color);
        }

        .stat-card.danger {
            border-left-color: var(--danger-color);
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        body.dark-mode .stat-label {
            color: #a0aec0;
        }

        /* Sample Data Banner */
        .sample-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            margin: 1.5rem;
            border-radius: var(--border-radius);
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
        }

        .sample-banner-content h3 {
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }

        .sample-banner-content p {
            opacity: 0.9;
            margin-bottom: 0;
        }

        /* Buttons */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #2e59d9;
            transform: translateY(-1px);
        }

        .btn-success {
            background: var(--success-color);
            color: white;
        }

        .btn-success:hover {
            background: #17a673;
            transform: translateY(-1px);
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background: #dc3545;
            transform: translateY(-1px);
        }

        .btn-warning {
            background: var(--warning-color);
            color: #212529;
        }

        .btn-warning:hover {
            background: #e0a800;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }

        .btn-info {
            background: var(--info-color);
            color: white;
        }

        .btn-info:hover {
            background: #2c9faf;
            transform: translateY(-1px);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        /* Table */
        .table-container {
            padding: 0 1.5rem 1.5rem;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        body.dark-mode .data-table {
            background: #2d3748;
        }

        .data-table th {
            background: #f8f9fc;
            padding: 0.75rem;
            text-align: left;
            font-weight: 600;
            color: #4e73df;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .data-table th {
            background: #2d3748;
            color: #63b3ed;
            border-bottom: 1px solid #4a5568;
        }

        .data-table td {
            padding: 0.75rem;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .data-table td {
            border-bottom: 1px solid #4a5568;
        }

        .data-table tr:hover {
            background: #f8f9fc;
        }

        body.dark-mode .data-table tr:hover {
            background: #2d3748;
        }

        .salary-range {
            font-family: 'Courier New', monospace;
            font-weight: 600;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        body.dark-mode .status-active {
            background: #22543d;
            color: #9ae6b4;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        body.dark-mode .status-inactive {
            background: #744210;
            color: #fbd38d;
        }

        .actions-cell {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        /* Messages */
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin: 1rem 1.5rem;
            border-left: 4px solid;
        }

        .alert-success {
            background: #d4edda;
            border-color: var(--success-color);
            color: #155724;
        }

        body.dark-mode .alert-success {
            background: #22543d;
            color: #9ae6b4;
        }

        .alert-error {
            background: #f8d7da;
            border-color: var(--danger-color);
            color: #721c24;
        }

        body.dark-mode .alert-error {
            background: #744210;
            color: #fbd38d;
        }

        @media(max-width:768px) {
            .main-content {
                padding: 1rem;
            }

            .data-table {
                display: block;
                overflow-x: auto;
            }

            .actions-cell {
                flex-direction: column;
            }

            .sample-banner {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }

        @media(max-width:480px) {
            .main-content {
                padding: 0.8rem;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .table-container {
                padding: 0 1rem 1rem;
            }
        }
    </style>
</head>

<body class="<?php echo $currentTheme === 'dark' ? 'dark-mode' : ''; ?>">


    <!-- Main Content -->
    <div class="main-content">
        <div class="content-area">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-chart-line"></i>
                    Compensation Planning
                </h1>
                <p class="page-subtitle">Manage Philippine Government Salary Grades and compensation structures</p>
            </div>

            <!-- Navigation -->
            <div class="nav-container">
                <nav class="nav-breadcrumb">
                    <a href="../hr-dashboard/index.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Compensation Planning</span>
                </nav>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success_message']; ?>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error_message']; ?>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>

            <!-- Sample Data Banner -->
            <?php if ($show_sample_button): ?>
                <div class="sample-banner">
                    <div class="sample-banner-content">
                        <h3><i class="fas fa-flag"></i> Load Philippine Government Salary Grades</h3>
                        <p>Quickly populate your system with official Philippine Government Salary Grades (SG-1 to SG-33) based on the latest compensation standards.</p>
                    </div>
                    <form method="POST" action="">
                        <button type="submit" name="add_sample_data" class="btn btn-info">
                            <i class="fas fa-database"></i> Load Government Salary Grades
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $salary_stats['total_grades'] ?? 0; ?></div>
                    <div class="stat-label">Total Salary Grades</div>
                    <i class="fas fa-layer-group" style="float: right; color: #4e73df; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card warning">
                    <div class="stat-value">₱<?php echo number_format(14061, 2); ?></div>
                    <div class="stat-label">Minimum Salary (SG-1)</div>
                    <i class="fas fa-money-bill-wave" style="float: right; color: #f6c23e; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card success">
                    <div class="stat-value">₱<?php echo number_format(537600, 2); ?></div>
                    <div class="stat-label">Maximum Salary (SG-33)</div>
                    <i class="fas fa-chart-line" style="float: right; color: #1cc88a; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card info">
                    <div class="stat-value"><?php echo $total_employees['total'] ?? 0; ?></div>
                    <div class="stat-label">Active Employees</div>
                    <i class="fas fa-users" style="float: right; color: #36b9cc; font-size: 1.5rem;"></i>
                </div>
            </div>

            <!-- Pay Grades Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Grade Level</th>
                            <th>Grade Name</th>
                            <th>Salary Range</th>
                            <th>Midpoint</th>
                            <th>Spread</th>
                            <th>Status</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Reset pointer and loop through pay grades
                        $pay_grades->data_seek(0);
                        while ($grade = $pay_grades->fetch_assoc()):
                            $spread = (($grade['max_salary'] - $grade['min_salary']) / $grade['min_salary']) * 100;
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($grade['grade_level']); ?></strong></td>
                                <td><?php echo htmlspecialchars($grade['grade_name']); ?></td>
                                <td class="salary-range">
                                    ₱<?php echo number_format($grade['min_salary'], 2); ?> - ₱<?php echo number_format($grade['max_salary'], 2); ?>
                                </td>
                                <td class="salary-range">₱<?php echo number_format($grade['mid_salary'], 2); ?></td>
                                <td><?php echo number_format($spread, 1); ?>%</td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($grade['status']); ?>">
                                        <?php echo htmlspecialchars($grade['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($grade['description'] ?? 'N/A'); ?></td>
                                <td class="actions-cell">
                                    <a href="?edit=<?php echo $grade['id']; ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this salary grade?');">
                                        <input type="hidden" name="id" value="<?php echo $grade['id']; ?>">
                                        <button type="submit" name="delete_pay_grade" class="btn btn-danger btn-sm">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if ($pay_grades->num_rows === 0): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2rem;">
                                    <i class="fas fa-inbox" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                    <p>No salary grades found.</p>
                                    <p class="page-subtitle">Click "Load Government Salary Grades" to add sample data.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Simple validation for salary ranges
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const minSalary = parseFloat(form.querySelector('input[name="min_salary"]').value);
                    const midSalary = parseFloat(form.querySelector('input[name="mid_salary"]').value);
                    const maxSalary = parseFloat(form.querySelector('input[name="max_salary"]').value);

                    if (minSalary >= midSalary || midSalary >= maxSalary) {
                        e.preventDefault();
                        alert('Salary ranges must be in order: Minimum < Midpoint < Maximum');
                        return false;
                    }
                });
            });
        });
    </script>
</body>

</html>