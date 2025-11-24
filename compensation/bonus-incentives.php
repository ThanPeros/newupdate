<?php
// bonus-incentives.php - Bonus & Incentive Programs
ob_start();
include '../config/db.php';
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_bonus'])) {
        addBonusRecord($pdo, $_POST);
    } elseif (isset($_POST['update_bonus'])) {
        updateBonusRecord($pdo, $_POST);
    } elseif (isset($_POST['delete_bonus'])) {
        deleteBonusRecord($pdo, $_POST['id']);
    } elseif (isset($_POST['add_sample_bonus'])) {
        addSampleBonusData($pdo);
    }
}

// Add Bonus Record
function addBonusRecord($pdo, $data)
{
    $sql = "
        INSERT INTO bonus_records (employee_id, employee_name, bonus_type, amount, bonus_date, description, status, payment_method, department)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['employee_id'],
            $data['employee_name'],
            $data['bonus_type'],
            $data['amount'],
            $data['bonus_date'],
            $data['description'],
            $data['status'],
            $data['payment_method'],
            $data['department']
        ]);

        $_SESSION['success_message'] = "Bonus record added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding bonus record: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Update Bonus Record
function updateBonusRecord($pdo, $data)
{
    $sql = "
        UPDATE bonus_records 
        SET employee_id = ?, employee_name = ?, bonus_type = ?, amount = ?, bonus_date = ?, description = ?, status = ?, payment_method = ?, department = ?
        WHERE id = ?
    ";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['employee_id'],
            $data['employee_name'],
            $data['bonus_type'],
            $data['amount'],
            $data['bonus_date'],
            $data['description'],
            $data['status'],
            $data['payment_method'],
            $data['department'],
            $data['id']
        ]);

        $_SESSION['success_message'] = "Bonus record updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating bonus record: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Delete Bonus Record
function deleteBonusRecord($pdo, $id)
{
    $sql = "DELETE FROM bonus_records WHERE id = ?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);

        $_SESSION['success_message'] = "Bonus record deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting bonus record: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Add Sample Bonus Data
function addSampleBonusData($pdo)
{
    $sample_data = [
        [101, 'Juan Dela Cruz', 'Performance Bonus', 15000.00, '2024-01-15', 'Q4 2023 Performance Bonus - Exceeded targets', 'Paid', 'Bank Transfer', 'IT'],
        [102, 'Maria Santos', 'Year-End Bonus', 25000.00, '2024-12-15', 'Year-End Bonus 2024', 'Pending', 'Bank Transfer', 'HR'],
        [103, 'Pedro Reyes', 'Project Completion', 10000.00, '2024-02-20', 'Successfully completed Project Alpha ahead of schedule', 'Paid', 'Cash', 'Engineering'],
        [104, 'Anna Lopez', 'Attendance Bonus', 5000.00, '2024-03-01', 'Perfect attendance for January 2024', 'Paid', 'Bank Transfer', 'Finance'],
        [105, 'Miguel Torres', 'Sales Incentive', 20000.00, '2024-02-28', 'Top Sales Performer - February 2024', 'Processing', 'Bank Transfer', 'Sales'],
        [106, 'Sofia Garcia', 'Retention Bonus', 30000.00, '2024-01-30', '3-year service anniversary retention bonus', 'Paid', 'Bank Transfer', 'Marketing'],
        [107, 'Carlos Lim', 'Referral Bonus', 8000.00, '2024-03-10', 'Successful employee referral - hired new developer', 'Pending', 'Cash', 'IT'],
        [108, 'Elena Mendoza', 'Performance Bonus', 12000.00, '2024-02-15', 'Q1 2024 Performance Bonus - Met all KPIs', 'Paid', 'Bank Transfer', 'Operations']
    ];

    $sql = "
        INSERT INTO bonus_records (employee_id, employee_name, bonus_type, amount, bonus_date, description, status, payment_method, department) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    try {
        $stmt = $pdo->prepare($sql);
        $added_count = 0;

        foreach ($sample_data as $data) {
            $stmt->execute($data);
            $added_count++;
        }

        $_SESSION['success_message'] = "Successfully added $added_count sample bonus records!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding sample data: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Create bonus_records table if not exists
$create_table_sql = "
CREATE TABLE IF NOT EXISTS bonus_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    employee_name VARCHAR(100) NOT NULL,
    bonus_type VARCHAR(50) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    bonus_date DATE NOT NULL,
    description TEXT,
    status ENUM('Pending', 'Processing', 'Paid', 'Cancelled') DEFAULT 'Pending',
    payment_method ENUM('Bank Transfer', 'Cash', 'Check', 'Payroll') DEFAULT 'Bank Transfer',
    department VARCHAR(50) DEFAULT 'General',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

try {
    $pdo->exec($create_table_sql);
} catch (PDOException $e) {
    die("Error creating bonus_records table: " . $e->getMessage());
}

// Check if table is empty and show sample data button
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bonus_records");
    $bonus_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    $show_sample_button = $bonus_count == 0;
} catch (PDOException $e) {
    $bonus_count = 0;
    $show_sample_button = true;
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$department_filter = $_GET['department'] ?? '';

// Build query with filters
$query = "SELECT * FROM bonus_records WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (employee_name LIKE ? OR bonus_type LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($department_filter)) {
    $query .= " AND department = ?";
    $params[] = $department_filter;
}

$query .= " ORDER BY bonus_date DESC, created_at DESC";

// Fetch filtered bonus records
try {
    $bonus_records_stmt = $pdo->prepare($query);
    $bonus_records_stmt->execute($params);
    $bonus_records = $bonus_records_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $bonus_records = [];
}

// Get bonus statistics for dashboard
try {
    $stats_query = "
        SELECT 
            COUNT(*) as total_bonuses,
            SUM(amount) as total_amount,
            AVG(amount) as avg_amount,
            MAX(amount) as max_bonus,
            COUNT(CASE WHEN status = 'Paid' THEN 1 END) as paid_count,
            SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END) as paid_amount
        FROM bonus_records 
    ";

    $stats_stmt = $pdo->query($stats_query);
    $bonus_stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $bonus_stats = [
        'total_bonuses' => 0,
        'total_amount' => 0,
        'avg_amount' => 0,
        'max_bonus' => 0,
        'paid_count' => 0,
        'paid_amount' => 0
    ];
}

// Get active employees for dropdown
try {
    $employees_stmt = $pdo->query("SELECT id, name FROM employees WHERE status = 'Active' ORDER BY name");
    $employees = $employees_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $employees = [];
}

// Get unique departments for filter
try {
    $dept_stmt = $pdo->query("SELECT DISTINCT department FROM bonus_records WHERE department IS NOT NULL AND department != '' ORDER BY department");
    $departments = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $departments = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bonus & Incentive Programs | HR System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Your existing CSS styles remain the same */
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
            --purple-color: #6f42c1;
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

        .stat-card.purple {
            border-left-color: var(--purple-color);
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
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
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

        /* Forms */
        .form-container {
            padding: 1.5rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin: 1.5rem;
        }

        body.dark-mode .form-container {
            background: var(--dark-card);
        }

        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .form-title {
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e3e6f0;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: all 0.3s;
        }

        body.dark-mode .form-input,
        body.dark-mode .form-select,
        body.dark-mode .form-textarea {
            background: #2d3748;
            border-color: #4a5568;
            color: white;
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
        }

        .form-textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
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

        .btn-purple {
            background: var(--purple-color);
            color: white;
        }

        .btn-purple:hover {
            background: #5a3596;
            transform: translateY(-1px);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        /* Search and Filter Section */
        .search-filter-container {
            padding: 1.5rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin: 1.5rem;
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }

        body.dark-mode .search-filter-container {
            background: var(--dark-card);
        }

        .search-box {
            flex: 1;
            min-width: 250px;
        }

        .filter-box {
            min-width: 200px;
        }

        .search-actions {
            display: flex;
            gap: 0.5rem;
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

        .amount {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            text-align: right;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        body.dark-mode .status-pending {
            background: #744210;
            color: #fbd38d;
        }

        .status-processing {
            background: #cce7ff;
            color: #004085;
        }

        body.dark-mode .status-processing {
            background: #2c5282;
            color: #90cdf4;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        body.dark-mode .status-paid {
            background: #22543d;
            color: #9ae6b4;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        body.dark-mode .status-cancelled {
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

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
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

            .search-filter-container {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box,
            .filter-box {
                min-width: auto;
            }
        }

        @media(max-width:480px) {
            .main-content {
                padding: 0.8rem;
            }

            .form-container {
                margin: 1rem;
                padding: 1rem;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .table-container {
                padding: 0 1rem 1rem;
            }

            .search-filter-container {
                margin: 1rem;
                padding: 1rem;
            }
        }
    </style>
</head>

<body class="<?php echo $currentTheme === 'dark' ? 'dark-mode' : ''; ?>">
    <!-- Theme Toggle -->
    <!-- Main Content -->
    <div class="main-content">
        <div class="content-area">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-gift"></i>
                    Bonus & Incentive Programs
                </h1>
                <p class="page-subtitle">Manage employee bonuses, incentives, and reward programs</p>
            </div>

            <!-- Navigation -->
            <div class="nav-container">
                <nav class="nav-breadcrumb">
                    <a href="../hr-dashboard/index.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Bonus & Incentives</span>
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
                        <h3><i class="fas fa-rocket"></i> Get Started with Sample Data</h3>
                        <p>Quickly populate your system with realistic bonus records to see how incentive management works.</p>
                    </div>
                    <form method="POST" action="">
                        <button type="submit" name="add_sample_bonus" class="btn btn-warning">
                            <i class="fas fa-magic"></i> Add Sample Bonus Records
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $bonus_stats['total_bonuses'] ?? 0; ?></div>
                    <div class="stat-label">Total Bonuses</div>
                    <i class="fas fa-gift" style="float: right; color: #4e73df; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card success">
                    <div class="stat-value">₱<?php echo number_format($bonus_stats['total_amount'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Amount</div>
                    <i class="fas fa-money-bill-wave" style="float: right; color: #1cc88a; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card info">
                    <div class="stat-value">₱<?php echo number_format($bonus_stats['avg_amount'] ?? 0, 2); ?></div>
                    <div class="stat-label">Average Bonus</div>
                    <i class="fas fa-chart-bar" style="float: right; color: #36b9cc; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card purple">
                    <div class="stat-value"><?php echo $bonus_stats['paid_count'] ?? 0; ?></div>
                    <div class="stat-label">Paid Bonuses</div>
                    <i class="fas fa-check-circle" style="float: right; color: #6f42c1; font-size: 1.5rem;"></i>
                </div>
            </div>

            <!-- Add/Edit Bonus Form -->
            <div class="form-container">
                <div class="form-header">
                    <h2 class="form-title">
                        <i class="fas fa-plus-circle"></i>
                        <?php echo isset($_GET['edit']) ? 'Edit Bonus Record' : 'Add New Bonus Record'; ?>
                    </h2>
                </div>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Employee *</label>
                            <select name="employee_id" class="form-select" required onchange="updateEmployeeName(this)">
                                <option value="">Select Employee</option>
                                <?php foreach ($employees as $employee):
                                    $selected = '';
                                    if (isset($_GET['edit'])) {
                                        foreach ($bonus_records as $bonus) {
                                            if ($bonus['id'] == $_GET['edit'] && $bonus['employee_id'] == $employee['id']) {
                                                $selected = 'selected';
                                                break;
                                            }
                                        }
                                    }
                                ?>
                                    <option value="<?php echo $employee['id']; ?>" data-name="<?php echo htmlspecialchars($employee['name']); ?>" <?php echo $selected; ?>>
                                        <?php echo htmlspecialchars($employee['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="employee_name" id="employee_name"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($bonus_records as $bonus) {
                                                if ($bonus['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($bonus['employee_name']);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Department *</label>
                            <select name="department" class="form-select" required>
                                <option value="">Select Department</option>
                                <option value="IT" <?php
                                                    if (isset($_GET['edit'])) {
                                                        foreach ($bonus_records as $bonus) {
                                                            if ($bonus['id'] == $_GET['edit'] && $bonus['department'] === 'IT') {
                                                                echo 'selected';
                                                                break;
                                                            }
                                                        }
                                                    }
                                                    ?>>IT</option>
                                <option value="HR" <?php
                                                    if (isset($_GET['edit'])) {
                                                        foreach ($bonus_records as $bonus) {
                                                            if ($bonus['id'] == $_GET['edit'] && $bonus['department'] === 'HR') {
                                                                echo 'selected';
                                                                break;
                                                            }
                                                        }
                                                    }
                                                    ?>>HR</option>
                                <option value="Finance" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['department'] === 'Finance') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Finance</option>
                                <option value="Sales" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['department'] === 'Sales') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Sales</option>
                                <option value="Marketing" <?php
                                                            if (isset($_GET['edit'])) {
                                                                foreach ($bonus_records as $bonus) {
                                                                    if ($bonus['id'] == $_GET['edit'] && $bonus['department'] === 'Marketing') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            ?>>Marketing</option>
                                <option value="Engineering" <?php
                                                            if (isset($_GET['edit'])) {
                                                                foreach ($bonus_records as $bonus) {
                                                                    if ($bonus['id'] == $_GET['edit'] && $bonus['department'] === 'Engineering') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            ?>>Engineering</option>
                                <option value="Operations" <?php
                                                            if (isset($_GET['edit'])) {
                                                                foreach ($bonus_records as $bonus) {
                                                                    if ($bonus['id'] == $_GET['edit'] && $bonus['department'] === 'Operations') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            ?>>Operations</option>
                                <option value="General" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['department'] === 'General') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>General</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bonus Type *</label>
                            <select name="bonus_type" class="form-select" required>
                                <option value="">Select Bonus Type</option>
                                <option value="Performance Bonus" <?php
                                                                    if (isset($_GET['edit'])) {
                                                                        foreach ($bonus_records as $bonus) {
                                                                            if ($bonus['id'] == $_GET['edit'] && $bonus['bonus_type'] === 'Performance Bonus') {
                                                                                echo 'selected';
                                                                                break;
                                                                            }
                                                                        }
                                                                    }
                                                                    ?>>Performance Bonus</option>
                                <option value="Year-End Bonus" <?php
                                                                if (isset($_GET['edit'])) {
                                                                    foreach ($bonus_records as $bonus) {
                                                                        if ($bonus['id'] == $_GET['edit'] && $bonus['bonus_type'] === 'Year-End Bonus') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Year-End Bonus</option>
                                <option value="Project Completion" <?php
                                                                    if (isset($_GET['edit'])) {
                                                                        foreach ($bonus_records as $bonus) {
                                                                            if ($bonus['id'] == $_GET['edit'] && $bonus['bonus_type'] === 'Project Completion') {
                                                                                echo 'selected';
                                                                                break;
                                                                            }
                                                                        }
                                                                    }
                                                                    ?>>Project Completion</option>
                                <option value="Attendance Bonus" <?php
                                                                    if (isset($_GET['edit'])) {
                                                                        foreach ($bonus_records as $bonus) {
                                                                            if ($bonus['id'] == $_GET['edit'] && $bonus['bonus_type'] === 'Attendance Bonus') {
                                                                                echo 'selected';
                                                                                break;
                                                                            }
                                                                        }
                                                                    }
                                                                    ?>>Attendance Bonus</option>
                                <option value="Sales Incentive" <?php
                                                                if (isset($_GET['edit'])) {
                                                                    foreach ($bonus_records as $bonus) {
                                                                        if ($bonus['id'] == $_GET['edit'] && $bonus['bonus_type'] === 'Sales Incentive') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Sales Incentive</option>
                                <option value="Retention Bonus" <?php
                                                                if (isset($_GET['edit'])) {
                                                                    foreach ($bonus_records as $bonus) {
                                                                        if ($bonus['id'] == $_GET['edit'] && $bonus['bonus_type'] === 'Retention Bonus') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Retention Bonus</option>
                                <option value="Referral Bonus" <?php
                                                                if (isset($_GET['edit'])) {
                                                                    foreach ($bonus_records as $bonus) {
                                                                        if ($bonus['id'] == $_GET['edit'] && $bonus['bonus_type'] === 'Referral Bonus') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Referral Bonus</option>
                                <option value="Other" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['bonus_type'] === 'Other') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Amount (₱) *</label>
                            <select name="amount" class="form-select" required>
                                <option value="">Select Amount</option>
                                <option value="5000" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['amount'] == 5000) {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>₱5,000</option>
                                <option value="8000" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['amount'] == 8000) {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>₱8,000</option>
                                <option value="10000" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['amount'] == 10000) {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>₱10,000</option>
                                <option value="12000" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['amount'] == 12000) {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>₱12,000</option>
                                <option value="15000" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['amount'] == 15000) {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>₱15,000</option>
                                <option value="20000" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['amount'] == 20000) {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>₱20,000</option>
                                <option value="25000" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['amount'] == 25000) {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>₱25,000</option>
                                <option value="30000" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['amount'] == 30000) {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>₱30,000</option>
                                <option value="custom">Custom Amount</option>
                            </select>
                            <input type="number" name="custom_amount" id="custom_amount" class="form-input" style="display: none; margin-top: 0.5rem;" step="0.01" min="0" placeholder="Enter custom amount">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bonus Date *</label>
                            <input type="date" name="bonus_date" class="form-input"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($bonus_records as $bonus) {
                                                if ($bonus['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($bonus['bonus_date']);
                                                    break;
                                                }
                                            }
                                        } else {
                                            echo date('Y-m-d');
                                        }
                                        ?>"
                                required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="Pending" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['status'] === 'Pending') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Pending</option>
                                <option value="Processing" <?php
                                                            if (isset($_GET['edit'])) {
                                                                foreach ($bonus_records as $bonus) {
                                                                    if ($bonus['id'] == $_GET['edit'] && $bonus['status'] === 'Processing') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            ?>>Processing</option>
                                <option value="Paid" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['status'] === 'Paid') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Paid</option>
                                <option value="Cancelled" <?php
                                                            if (isset($_GET['edit'])) {
                                                                foreach ($bonus_records as $bonus) {
                                                                    if ($bonus['id'] == $_GET['edit'] && $bonus['status'] === 'Cancelled') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="Bank Transfer" <?php
                                                                if (isset($_GET['edit'])) {
                                                                    foreach ($bonus_records as $bonus) {
                                                                        if ($bonus['id'] == $_GET['edit'] && $bonus['payment_method'] === 'Bank Transfer') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Bank Transfer</option>
                                <option value="Cash" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['payment_method'] === 'Cash') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Cash</option>
                                <option value="Check" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['payment_method'] === 'Check') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Check</option>
                                <option value="Payroll" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($bonus_records as $bonus) {
                                                                if ($bonus['id'] == $_GET['edit'] && $bonus['payment_method'] === 'Payroll') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Payroll</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-textarea" rows="3" placeholder="Enter bonus description, reason, or notes..."><?php
                                                                                                                                                if (isset($_GET['edit'])) {
                                                                                                                                                    foreach ($bonus_records as $bonus) {
                                                                                                                                                        if ($bonus['id'] == $_GET['edit']) {
                                                                                                                                                            echo htmlspecialchars($bonus['description'] ?? '');
                                                                                                                                                            break;
                                                                                                                                                        }
                                                                                                                                                    }
                                                                                                                                                }
                                                                                                                                                ?></textarea>
                    </div>
                    <div class="form-actions">
                        <?php if (isset($_GET['edit'])): ?>
                            <input type="hidden" name="id" value="<?php echo $_GET['edit']; ?>">
                            <button type="submit" name="update_bonus" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Bonus Record
                            </button>
                            <a href="bonus-incentives.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        <?php else: ?>
                            <button type="submit" name="add_bonus" class="btn btn-success">
                                <i class="fas fa-plus"></i> Add Bonus Record
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Search and Filter Section -->
            <div class="search-filter-container">
                <div class="search-box">
                    <label class="form-label">Search</label>
                    <form method="GET" action="" class="search-form">
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="text" name="search" class="form-input" placeholder="Search by employee name, bonus type, or description..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
                <div class="filter-box">
                    <label class="form-label">Filter by Department</label>
                    <form method="GET" action="" class="filter-form">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <select name="department" class="form-select" onchange="this.form.submit()">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['department']); ?>" <?php echo $department_filter === $dept['department'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['department']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="search-actions">
                    <?php if (!empty($search) || !empty($department_filter)): ?>
                        <a href="bonus-incentives.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Bonus Records Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Employee Name</th>
                            <th>Department</th>
                            <th>Bonus Type</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Payment Method</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bonus_records)): ?>
                            <?php foreach ($bonus_records as $bonus): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($bonus['employee_name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($bonus['department'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($bonus['bonus_type']); ?></td>
                                    <td class="amount">₱<?php echo number_format($bonus['amount'], 2); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($bonus['bonus_date'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($bonus['status']); ?>">
                                            <?php echo htmlspecialchars($bonus['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($bonus['payment_method']); ?></td>
                                    <td><?php echo htmlspecialchars($bonus['description'] ?? 'N/A'); ?></td>
                                    <td class="actions-cell">
                                        <a href="?edit=<?php echo $bonus['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($department_filter) ? '&department=' . urlencode($department_filter) : ''; ?>" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i> Update
                                        </a>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this bonus record?');">
                                            <input type="hidden" name="id" value="<?php echo $bonus['id']; ?>">
                                            <button type="submit" name="delete_bonus" class="btn btn-danger btn-sm">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 2rem;">
                                    <i class="fas fa-inbox" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                    <p>No bonus records found.</p>
                                    <p class="page-subtitle">
                                        <?php if (!empty($search) || !empty($department_filter)): ?>
                                            Try adjusting your search or filter criteria.
                                        <?php else: ?>
                                            Add your first bonus record using the form above or click "Add Sample Bonus Records".
                                        <?php endif; ?>
                                    </p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Update employee name when employee is selected
        function updateEmployeeName(select) {
            const selectedOption = select.options[select.selectedIndex];
            const employeeName = selectedOption.getAttribute('data-name');
            document.getElementById('employee_name').value = employeeName || '';
        }

        // Show/hide custom amount field
        document.addEventListener('DOMContentLoaded', function() {
            const amountSelect = document.querySelector('select[name="amount"]');
            const customAmountInput = document.getElementById('custom_amount');

            amountSelect.addEventListener('change', function() {
                if (this.value === 'custom') {
                    customAmountInput.style.display = 'block';
                    customAmountInput.required = true;
                } else {
                    customAmountInput.style.display = 'none';
                    customAmountInput.required = false;
                    customAmountInput.value = '';
                }
            });

            // Form validation
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const amountSelect = form.querySelector('select[name="amount"]');
                    const customAmount = form.querySelector('input[name="custom_amount"]');
                    let amount = 0;

                    if (amountSelect.value === 'custom') {
                        amount = parseFloat(customAmount.value);
                    } else {
                        amount = parseFloat(amountSelect.value);
                    }

                    if (amount <= 0) {
                        e.preventDefault();
                        alert('Bonus amount must be greater than 0');
                        return false;
                    }
                });
            });
        });
    </script>
</body>

</html>