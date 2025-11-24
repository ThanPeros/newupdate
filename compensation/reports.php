<?php
// compensation-reports.php - Compensation & Benefits Reports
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

// Include database connection
include '../config/db.php';

// Function to fetch bonus records
function getBonusRecords($pdo, $filters = [])
{
    try {
        $sql = "SELECT * FROM bonus_records WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['bonus_type'])) {
            $sql .= " AND bonus_type = ?";
            $params[] = $filters['bonus_type'];
        }

        if (!empty($filters['start_date'])) {
            $sql .= " AND bonus_date >= ?";
            $params[] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $sql .= " AND bonus_date <= ?";
            $params[] = $filters['end_date'];
        }

        $sql .= " ORDER BY bonus_date DESC, employee_name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Bonus records error: " . $e->getMessage());
        return [];
    }
}

// Function to fetch compensation policies
function getCompensationPolicies($pdo, $status = 'Active')
{
    try {
        $sql = "SELECT * FROM compensation_policies WHERE status = ? ORDER BY effective_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$status]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Compensation policies error: " . $e->getMessage());
        return [];
    }
}

// Function to fetch pay grades
function getPayGrades($pdo, $status = 'Active')
{
    try {
        $sql = "SELECT * FROM pay_grades WHERE status = ? ORDER BY grade_level ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$status]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Pay grades error: " . $e->getMessage());
        return [];
    }
}

// Function to get bonus statistics - USING ONLY BONUS_RECORDS TABLE
function getBonusStatistics($pdo)
{
    try {
        $stats = [];

        // Total bonuses by status
        $sql = "SELECT status, COUNT(*) as count, SUM(amount) as total_amount 
                FROM bonus_records 
                GROUP BY status";
        $stmt = $pdo->query($sql);
        $stats['by_status'] = $stmt->fetchAll();

        // Total bonuses by type
        $sql = "SELECT bonus_type, COUNT(*) as count, SUM(amount) as total_amount 
                FROM bonus_records 
                GROUP BY bonus_type 
                ORDER BY total_amount DESC";
        $stmt = $pdo->query($sql);
        $stats['by_type'] = $stmt->fetchAll();

        // Monthly bonus totals (last 6 months)
        $sql = "SELECT YEAR(bonus_date) as year, MONTH(bonus_date) as month, 
                COUNT(*) as count, SUM(amount) as total_amount 
                FROM bonus_records 
                WHERE bonus_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY YEAR(bonus_date), MONTH(bonus_date) 
                ORDER BY year DESC, month DESC";
        $stmt = $pdo->query($sql);
        $stats['monthly'] = $stmt->fetchAll();

        // Payment method distribution
        $sql = "SELECT payment_method, COUNT(*) as count, SUM(amount) as total_amount 
                FROM bonus_records 
                GROUP BY payment_method 
                ORDER BY total_amount DESC";
        $stmt = $pdo->query($sql);
        $stats['by_payment'] = $stmt->fetchAll();

        return $stats;
    } catch (PDOException $e) {
        error_log("Bonus statistics error: " . $e->getMessage());
        return [];
    }
}

// Function to get compensation policy statistics
function getPolicyStatistics($pdo)
{
    try {
        $stats = [];

        // Policies by type
        $sql = "SELECT policy_type, COUNT(*) as count 
                FROM compensation_policies 
                WHERE status = 'Active'
                GROUP BY policy_type 
                ORDER BY count DESC";
        $stmt = $pdo->query($sql);
        $stats['by_type'] = $stmt->fetchAll();

        // Policies by review frequency
        $sql = "SELECT review_frequency, COUNT(*) as count 
                FROM compensation_policies 
                WHERE status = 'Active'
                GROUP BY review_frequency 
                ORDER BY count DESC";
        $stmt = $pdo->query($sql);
        $stats['by_review'] = $stmt->fetchAll();

        return $stats;
    } catch (PDOException $e) {
        error_log("Policy statistics error: " . $e->getMessage());
        return [];
    }
}

// Function to get pay grade statistics
function getPayGradeStatistics($pdo)
{
    try {
        $stats = [];

        // Salary range analysis
        $sql = "SELECT 
                COUNT(*) as total_grades,
                MIN(min_salary) as lowest_min,
                MAX(max_salary) as highest_max,
                AVG(min_salary) as avg_min,
                AVG(max_salary) as avg_max
                FROM pay_grades 
                WHERE status = 'Active'";
        $stmt = $pdo->query($sql);
        $stats['salary_range'] = $stmt->fetch();

        return $stats;
    } catch (PDOException $e) {
        error_log("Pay grade statistics error: " . $e->getMessage());
        return [];
    }
}

// Handle filters
$filters = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['status'])) $filters['status'] = $_POST['status'];
    if (!empty($_POST['bonus_type'])) $filters['bonus_type'] = $_POST['bonus_type'];
    if (!empty($_POST['start_date'])) $filters['start_date'] = $_POST['start_date'];
    if (!empty($_POST['end_date'])) $filters['end_date'] = $_POST['end_date'];
}

// Fetch data from ALL 3 TABLES ONLY
$bonus_records = getBonusRecords($pdo, $filters);
$compensation_policies = getCompensationPolicies($pdo);
$pay_grades = getPayGrades($pdo);
$bonus_stats = getBonusStatistics($pdo);
$policy_stats = getPolicyStatistics($pdo);
$paygrade_stats = getPayGradeStatistics($pdo);

// Calculate totals from BONUS_RECORDS only
$total_bonus_amount = 0;
$total_paid_bonuses = 0;
$total_pending_bonuses = 0;
$total_processing_bonuses = 0;

foreach ($bonus_records as $bonus) {
    $total_bonus_amount += $bonus['amount'];
    if ($bonus['status'] === 'Paid') {
        $total_paid_bonuses += $bonus['amount'];
    } elseif ($bonus['status'] === 'Pending') {
        $total_pending_bonuses += $bonus['amount'];
    } elseif ($bonus['status'] === 'Processing') {
        $total_processing_bonuses += $bonus['amount'];
    }
}

// Get unique values for filters from BONUS_RECORDS only
try {
    $bonus_types = $pdo->query("SELECT DISTINCT bonus_type FROM bonus_records ORDER BY bonus_type")->fetchAll(PDO::FETCH_COLUMN);
    $statuses = $pdo->query("SELECT DISTINCT status FROM bonus_records ORDER BY status")->fetchAll(PDO::FETCH_COLUMN);
    $payment_methods = $pdo->query("SELECT DISTINCT payment_method FROM bonus_records ORDER BY payment_method")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Filter values error: " . $e->getMessage());
    $bonus_types = $statuses = $payment_methods = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compensation Reports | HR System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        /* Same CSS styles as before - unchanged */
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
            --teal-color: #20c9a6;
            --orange-color: #fd7e14;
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

        .stat-card.teal {
            border-left-color: var(--teal-color);
        }

        .stat-card.orange {
            border-left-color: var(--orange-color);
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

        .filter-container {
            padding: 1.5rem;
            background: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .filter-container {
            background: #2d3748;
            border-bottom-color: #4a5568;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .form-select,
        .form-input {
            padding: 0.75rem;
            border: 1px solid #d1d3e2;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            background: white;
        }

        body.dark-mode .form-select,
        body.dark-mode .form-input {
            background: #4a5568;
            border-color: #6c757d;
            color: white;
        }

        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
            padding: 1.5rem;
        }

        .report-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
            transition: all 0.3s;
        }

        body.dark-mode .report-card {
            background: var(--dark-card);
        }

        .report-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.2);
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .report-header {
            border-bottom-color: #4a5568;
        }

        .report-title {
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        th,
        td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode th,
        body.dark-mode td {
            border-bottom-color: #4a5568;
        }

        th {
            background: #f8f9fc;
            font-weight: 600;
            font-size: 0.9rem;
        }

        body.dark-mode th {
            background: #2d3748;
        }

        tr:hover {
            background: #f8f9fc;
        }

        body.dark-mode tr:hover {
            background: #2d3748;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: #fef5e7;
            color: #f6c23e;
        }

        .status-paid {
            background: #d1f2eb;
            color: #1cc88a;
        }

        .status-processing {
            background: #d1ecf1;
            color: #36b9cc;
        }

        .status-cancelled {
            background: #fde8e8;
            color: #e74a3b;
        }

        body.dark-mode .status-pending {
            background: #44320a;
            color: #f6c23e;
        }

        body.dark-mode .status-paid {
            background: #0d4432;
            color: #1cc88a;
        }

        body.dark-mode .status-processing {
            background: #0d3c44;
            color: #36b9cc;
        }

        body.dark-mode .status-cancelled {
            background: #44201f;
            color: #e74a3b;
        }

        .usage-bar {
            background: #e9ecef;
            border-radius: 10px;
            height: 20px;
            margin: 0.5rem 0;
            overflow: hidden;
        }

        body.dark-mode .usage-bar {
            background: #4a5568;
        }

        .usage-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.3s ease;
        }

        .usage-fill.primary {
            background: var(--primary-color);
        }

        .usage-fill.success {
            background: var(--success-color);
        }

        .usage-fill.warning {
            background: var(--warning-color);
        }

        .usage-fill.danger {
            background: var(--danger-color);
        }

        .usage-fill.info {
            background: var(--info-color);
        }

        .usage-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .usage-item {
            border-bottom-color: #4a5568;
        }

        .usage-label {
            font-weight: 600;
            flex: 1;
        }

        .usage-value {
            font-weight: 600;
            color: var(--primary-color);
        }

        body.dark-mode .usage-value {
            color: var(--info-color);
        }

        .chart-container {
            height: 200px;
            display: flex;
            align-items: flex-end;
            gap: 10px;
            margin-top: 1rem;
            padding: 1rem;
            background: #f8f9fc;
            border-radius: var(--border-radius);
        }

        body.dark-mode .chart-container {
            background: #2d3748;
        }

        .chart-bar {
            flex: 1;
            background: var(--primary-color);
            border-radius: 4px 4px 0 0;
            transition: all 0.3s;
            position: relative;
            min-height: 20px;
        }

        .chart-bar:hover {
            opacity: 0.8;
            transform: scaleY(1.05);
        }

        .chart-label {
            position: absolute;
            bottom: -25px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 0.8rem;
            color: #6c757d;
        }

        body.dark-mode .chart-label {
            color: #a0aec0;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        body.dark-mode .empty-state {
            color: #a0aec0;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #dee2e6;
        }

        body.dark-mode .empty-state i {
            color: #4a5568;
        }

        @media(max-width:768px) {
            .main-content {
                padding: 1rem;
            }

            .reports-grid {
                grid-template-columns: 1fr;
            }

            .chart-container {
                height: 150px;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width:480px) {
            .main-content {
                padding: 0.8rem;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .report-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>

<body class="<?php echo $currentTheme === 'dark' ? 'dark-mode' : ''; ?>">

    <!-- Theme Toggle -->
    <div class="theme-toggle-container">
        <a href="?toggle_theme=true" class="theme-toggle-btn">
            <i class="fas fa-<?php echo $currentTheme === 'dark' ? 'sun' : 'moon'; ?>"></i>
            <?php echo $currentTheme === 'dark' ? 'Light Mode' : 'Dark Mode'; ?>
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="content-area">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-money-bill-wave"></i>
                    Compensation & Benefits Reports
                </h1>
                <p class="page-subtitle">View comprehensive reports and analytics for compensation, bonuses, and pay grades</p>
            </div>

            <!-- Navigation -->
            <div class="nav-container">
                <nav class="nav-breadcrumb">
                    <a href="../hr-dashboard/index.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Compensation Reports</span>
                </nav>
            </div>

            <!-- Filter Section -->
            <div class="filter-container">
                <form method="POST" class="filter-form">
                    <div class="form-group">
                        <label class="form-label">Bonus Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <?php foreach ($statuses as $status): ?>
                                <option value="<?php echo $status; ?>" <?php echo isset($filters['status']) && $filters['status'] === $status ? 'selected' : ''; ?>>
                                    <?php echo $status; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bonus Type</label>
                        <select name="bonus_type" class="form-select">
                            <option value="">All Types</option>
                            <?php foreach ($bonus_types as $type): ?>
                                <option value="<?php echo $type; ?>" <?php echo isset($filters['bonus_type']) && $filters['bonus_type'] === $type ? 'selected' : ''; ?>>
                                    <?php echo $type; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-input" value="<?php echo $filters['start_date'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-input" value="<?php echo $filters['end_date'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-value">₱<?php echo number_format($total_bonus_amount, 2); ?></div>
                    <div class="stat-label">Total Bonus Amount</div>
                    <i class="fas fa-money-bill-wave" style="float: right; color: #4e73df; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card success">
                    <div class="stat-value">₱<?php echo number_format($total_paid_bonuses, 2); ?></div>
                    <div class="stat-label">Paid Bonuses</div>
                    <i class="fas fa-check-circle" style="float: right; color: #1cc88a; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card warning">
                    <div class="stat-value">₱<?php echo number_format($total_pending_bonuses, 2); ?></div>
                    <div class="stat-label">Pending Bonuses</div>
                    <i class="fas fa-clock" style="float: right; color: #f6c23e; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card info">
                    <div class="stat-value"><?php echo count($bonus_records); ?></div>
                    <div class="stat-label">Total Bonus Records</div>
                    <i class="fas fa-list" style="float: right; color: #36b9cc; font-size: 1.5rem;"></i>
                </div>
            </div>

            <!-- Reports Section -->
            <div class="reports-grid">
                <!-- Bonus Records -->
                <div class="report-card">
                    <div class="report-header">
                        <h2 class="report-title">
                            <i class="fas fa-gift"></i>
                            Bonus Records
                        </h2>
                        <button class="btn btn-primary btn-sm" onclick="exportToPDF('bonus-records')">
                            <i class="fas fa-download"></i> Export PDF
                        </button>
                    </div>
                    <?php if (!empty($bonus_records)): ?>
                        <div style="max-height: 400px; overflow-y: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bonus_records as $bonus): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($bonus['employee_name']); ?></td>
                                            <td><?php echo htmlspecialchars($bonus['bonus_type']); ?></td>
                                            <td>₱<?php echo number_format($bonus['amount'], 2); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($bonus['status']); ?>">
                                                    <?php echo $bonus['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($bonus['bonus_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-gift"></i>
                            <h3>No Bonus Records</h3>
                            <p>No bonus records found matching your criteria.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Bonus Statistics -->
                <div class="report-card">
                    <div class="report-header">
                        <h2 class="report-title">
                            <i class="fas fa-chart-pie"></i>
                            Bonus Statistics
                        </h2>
                        <button class="btn btn-primary btn-sm" onclick="exportToPDF('bonus-stats')">
                            <i class="fas fa-download"></i> Export PDF
                        </button>
                    </div>
                    <?php if (!empty($bonus_stats['by_type'])): ?>
                        <?php
                        $max_amount = max(array_column($bonus_stats['by_type'], 'total_amount'));
                        foreach ($bonus_stats['by_type'] as $type):
                            $percentage = ($type['total_amount'] / $max_amount) * 100;
                        ?>
                            <div class="usage-item">
                                <div class="usage-label">
                                    <?php echo htmlspecialchars($type['bonus_type']); ?>
                                    <small>(<?php echo $type['count']; ?> records)</small>
                                </div>
                                <div class="usage-value">₱<?php echo number_format($type['total_amount'], 2); ?></div>
                            </div>
                            <div class="usage-bar">
                                <div class="usage-fill primary" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-pie"></i>
                            <h3>No Statistics</h3>
                            <p>No bonus statistics available.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Status Distribution -->
                <div class="report-card">
                    <div class="report-header">
                        <h2 class="report-title">
                            <i class="fas fa-chart-bar"></i>
                            Status Distribution
                        </h2>
                        <button class="btn btn-primary btn-sm" onclick="exportToPDF('status-distribution')">
                            <i class="fas fa-download"></i> Export PDF
                        </button>
                    </div>
                    <?php if (!empty($bonus_stats['by_status'])): ?>
                        <?php foreach ($bonus_stats['by_status'] as $status): ?>
                            <div class="usage-item">
                                <div class="usage-label">
                                    <span class="status-badge status-<?php echo strtolower($status['status']); ?>">
                                        <?php echo $status['status']; ?>
                                    </span>
                                    <small>(<?php echo $status['count']; ?> records)</small>
                                </div>
                                <div class="usage-value">₱<?php echo number_format($status['total_amount'], 2); ?></div>
                            </div>
                            <div class="usage-bar">
                                <div class="usage-fill <?php echo strtolower($status['status']) === 'paid' ? 'success' : (strtolower($status['status']) === 'pending' ? 'warning' : 'info'); ?>"
                                    style="width: <?php echo ($status['total_amount'] / $total_bonus_amount) * 100; ?>%">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-bar"></i>
                            <h3>No Status Data</h3>
                            <p>No status distribution data available.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Payment Method Distribution -->
                <div class="report-card">
                    <div class="report-header">
                        <h2 class="report-title">
                            <i class="fas fa-credit-card"></i>
                            Payment Methods
                        </h2>
                        <button class="btn btn-primary btn-sm" onclick="exportToPDF('payment-methods')">
                            <i class="fas fa-download"></i> Export PDF
                        </button>
                    </div>
                    <?php if (!empty($bonus_stats['by_payment'])): ?>
                        <div class="chart-container">
                            <?php
                            $max_payment = max(array_column($bonus_stats['by_payment'], 'total_amount'));
                            $colors = ['primary', 'success', 'warning', 'danger', 'info'];
                            $color_index = 0;
                            foreach ($bonus_stats['by_payment'] as $payment):
                                $height = ($payment['total_amount'] / $max_payment) * 100;
                                $color_class = $colors[$color_index % count($colors)];
                                $color_index++;
                            ?>
                                <div class="chart-bar <?php echo $color_class; ?>" style="height: <?php echo $height; ?>%" title="<?php echo $payment['payment_method']; ?>: ₱<?php echo number_format($payment['total_amount'], 2); ?>">
                                    <div class="chart-label"><?php echo $payment['payment_method']; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-credit-card"></i>
                            <h3>No Payment Data</h3>
                            <p>No payment method data available.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Compensation Policies -->
                <div class="report-card">
                    <div class="report-header">
                        <h2 class="report-title">
                            <i class="fas fa-file-contract"></i>
                            Compensation Policies
                        </h2>
                        <span class="stat-value"><?php echo count($compensation_policies); ?> active</span>
                    </div>
                    <?php if (!empty($compensation_policies)): ?>
                        <div style="max-height: 400px; overflow-y: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Policy Name</th>
                                        <th>Type</th>
                                        <th>Effective Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($compensation_policies as $policy): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($policy['policy_name']); ?></td>
                                            <td><?php echo htmlspecialchars($policy['policy_type']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($policy['effective_date'])); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($policy['status']); ?>">
                                                    <?php echo $policy['status']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-file-contract"></i>
                            <h3>No Policies</h3>
                            <p>No compensation policies found.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pay Grades -->
                <div class="report-card">
                    <div class="report-header">
                        <h2 class="report-title">
                            <i class="fas fa-layer-group"></i>
                            Pay Grades Structure
                        </h2>
                        <span class="stat-value"><?php echo count($pay_grades); ?> grades</span>
                    </div>
                    <?php if (!empty($pay_grades)): ?>
                        <div style="max-height: 400px; overflow-y: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Grade Level</th>
                                        <th>Grade Name</th>
                                        <th>Min Salary</th>
                                        <th>Max Salary</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pay_grades as $grade): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($grade['grade_level']); ?></td>
                                            <td><?php echo htmlspecialchars($grade['grade_name']); ?></td>
                                            <td>₱<?php echo number_format($grade['min_salary'], 2); ?></td>
                                            <td>₱<?php echo number_format($grade['max_salary'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-layer-group"></i>
                            <h3>No Pay Grades</h3>
                            <p>No pay grade structure found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize jsPDF
        const {
            jsPDF
        } = window.jspdf;

        function exportToPDF(section) {
            const element = document.querySelector('.content-area');

            html2canvas(element, {
                scale: 2,
                useCORS: true,
                logging: false,
                windowHeight: element.scrollHeight
            }).then(canvas => {
                const imgData = canvas.toDataURL('image/png');
                const pdf = new jsPDF('p', 'mm', 'a4');
                const imgWidth = 210; // A4 width in mm
                const pageHeight = 295; // A4 height in mm
                const imgHeight = canvas.height * imgWidth / canvas.width;
                let heightLeft = imgHeight;
                let position = 0;

                pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                heightLeft -= pageHeight;

                while (heightLeft >= 0) {
                    position = heightLeft - imgHeight;
                    pdf.addPage();
                    pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                    heightLeft -= pageHeight;
                }

                pdf.save(`compensation-report-${section}-${new Date().toISOString().split('T')[0]}.pdf`);
            });
        }

        // Animate chart bars on page load
        document.addEventListener('DOMContentLoaded', function() {
            const chartBars = document.querySelectorAll('.chart-bar');
            chartBars.forEach(bar => {
                const height = bar.style.height;
                bar.style.height = '0%';
                setTimeout(() => {
                    bar.style.height = height;
                }, 100);
            });
        });
    </script>
</body>

</html>