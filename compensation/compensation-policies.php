<?php
// compensation-policies.php - Compensation Policies Management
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
    if (isset($_POST['add_policy'])) {
        addCompensationPolicy($conn, $_POST);
    } elseif (isset($_POST['update_policy'])) {
        updateCompensationPolicy($conn, $_POST);
    } elseif (isset($_POST['delete_policy'])) {
        deleteCompensationPolicy($conn, $_POST['id']);
    } elseif (isset($_POST['add_sample_policies'])) {
        addSamplePolicies($conn);
    }
}

// Add Compensation Policy
function addCompensationPolicy($conn, $data)
{
    $stmt = $conn->prepare("
        INSERT INTO compensation_policies (policy_type, policy_name, description, eligibility_criteria, implementation_rules, effective_date, review_frequency, status, policy_owner)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "sssssssss",
        $data['policy_type'],
        $data['policy_name'],
        $data['description'],
        $data['eligibility_criteria'],
        $data['implementation_rules'],
        $data['effective_date'],
        $data['review_frequency'],
        $data['status'],
        $data['policy_owner']
    );

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Compensation policy added successfully!";
    } else {
        $_SESSION['error_message'] = "Error adding compensation policy: " . $conn->error;
    }
    $stmt->close();

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Update Compensation Policy
function updateCompensationPolicy($conn, $data)
{
    $stmt = $conn->prepare("
        UPDATE compensation_policies 
        SET policy_type = ?, policy_name = ?, description = ?, eligibility_criteria = ?, implementation_rules = ?, effective_date = ?, review_frequency = ?, status = ?, policy_owner = ?
        WHERE id = ?
    ");
    $stmt->bind_param(
        "sssssssssi",
        $data['policy_type'],
        $data['policy_name'],
        $data['description'],
        $data['eligibility_criteria'],
        $data['implementation_rules'],
        $data['effective_date'],
        $data['review_frequency'],
        $data['status'],
        $data['policy_owner'],
        $data['id']
    );

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Compensation policy updated successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating compensation policy: " . $conn->error;
    }
    $stmt->close();

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Delete Compensation Policy
function deleteCompensationPolicy($conn, $id)
{
    $stmt = $conn->prepare("DELETE FROM compensation_policies WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Compensation policy deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting compensation policy: " . $conn->error;
    }
    $stmt->close();

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Add Sample Policies
function addSamplePolicies($conn)
{
    $sample_data = [
        [
            'Salary Increase',
            'Annual Merit Increase Policy',
            'Guidelines for annual salary adjustments based on performance ratings and market positioning.',
            'All regular employees with at least 6 months of service; Excludes probationary and contract employees',
            '1. Performance ratings determine increase percentage: Exceptional (4-6%), Exceeds Expectations (3-4%), Meets Expectations (2-3%), Needs Improvement (0-1.5%)\n2. Increases effective every January 1st\n3. HR to submit proposals by November 30th\n4. Department head approval required',
            '2024-01-01',
            'Annual',
            'Active',
            'HR Department'
        ],
        [
            'Promotion',
            'Career Progression & Promotion Policy',
            'Framework for employee promotions including criteria, process, and salary adjustments.',
            'Minimum 1 year in current position; Consistently meets or exceeds performance standards; Position vacancy or business need',
            '1. Manager recommendation required\n2. HR and department head approval\n3. Salary increase: 8-15% based on new role responsibilities\n4. 3-month transition period with performance review\n5. Promotion effective 1st of following month',
            '2024-01-01',
            'Annual',
            'Active',
            'HR Department'
        ],
        [
            'Market Adjustment',
            'Market Salary Adjustment Policy',
            'Adjustments to maintain competitive positioning against market salary benchmarks.',
            'Roles identified through annual market survey; Positions below 90% of market median; Critical roles with high turnover risk',
            '1. Annual market survey conducted in Q3\n2. Adjustments implemented in Q4\n3. Maximum adjustment: 15% of current salary\n4. Requires VP level approval\n5. Budget allocation required',
            '2024-01-01',
            'Annual',
            'Active',
            'Compensation Committee'
        ],
        [
            'Salary Increase',
            'Cost of Living Adjustment (COLA)',
            'Annual adjustments to account for inflation and cost of living changes.',
            'All regular employees; Based on regional inflation rates; Minimum service: 3 months',
            '1. Based on National Statistics Office inflation data\n2. Applied uniformly across all eligible employees\n3. Effective every July 1st\n4. Minimum adjustment: 2%, Maximum: 5%\n5. Separate from merit increases',
            '2024-07-01',
            'Annual',
            'Active',
            'Finance & HR'
        ],
        [
            'Promotion',
            'Technical Career Ladder Policy',
            'Specialized progression path for technical roles without management responsibilities.',
            'Technical roles only; Demonstrated expertise and contribution; Manager recommendation',
            '1. Four technical levels: Junior, Mid, Senior, Principal\n2. Promotion requires technical assessment\n3. Salary bands defined for each level\n4. Annual review cycle\n5. Technical committee approval required',
            '2024-03-01',
            'Annual',
            'Active',
            'Technical Directors'
        ],
        [
            'Salary Increase',
            'Special Skills Premium Policy',
            'Additional compensation for employees with certified specialized skills.',
            'Certification in required skills; Skills critical to business operations; Manager approval',
            '1. Premium: 5-10% of base salary\n2. Requires valid certification\n3. Annual recertification required\n4. Maximum one premium per employee\n5. HR certification validation',
            '2024-02-15',
            'Annual',
            'Active',
            'HR & Department Heads'
        ]
    ];

    $stmt = $conn->prepare("
        INSERT INTO compensation_policies (policy_type, policy_name, description, eligibility_criteria, implementation_rules, effective_date, review_frequency, status, policy_owner) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $added_count = 0;
    foreach ($sample_data as $data) {
        $stmt->bind_param("sssssssss", $data[0], $data[1], $data[2], $data[3], $data[4], $data[5], $data[6], $data[7], $data[8]);
        if ($stmt->execute()) {
            $added_count++;
        }
    }
    $stmt->close();

    $_SESSION['success_message'] = "Successfully added $added_count sample compensation policies!";
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Create compensation_policies table if not exists
$create_table_sql = "
CREATE TABLE IF NOT EXISTS compensation_policies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    policy_type ENUM('Salary Increase', 'Promotion', 'Market Adjustment', 'Allowance', 'Bonus', 'Other') NOT NULL,
    policy_name VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    eligibility_criteria TEXT NOT NULL,
    implementation_rules TEXT NOT NULL,
    effective_date DATE NOT NULL,
    review_frequency ENUM('Monthly', 'Quarterly', 'Semi-Annual', 'Annual', 'Biennial', 'As Needed') DEFAULT 'Annual',
    status ENUM('Active', 'Inactive', 'Draft', 'Under Review') DEFAULT 'Active',
    policy_owner VARCHAR(100) DEFAULT 'HR Department',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (!$conn->query($create_table_sql)) {
    die("Error creating compensation_policies table: " . $conn->error);
}

// Check if table is empty and show sample data button
$policy_count = $conn->query("SELECT COUNT(*) as count FROM compensation_policies")->fetch_assoc()['count'];
$show_sample_button = $policy_count == 0;

// Fetch all compensation policies
$policies = $conn->query("SELECT * FROM compensation_policies ORDER BY effective_date DESC, created_at DESC");

// Get policy statistics for dashboard
$policy_stats = $conn->query("
    SELECT 
        COUNT(*) as total_policies,
        COUNT(CASE WHEN status = 'Active' THEN 1 END) as active_policies,
        COUNT(CASE WHEN status = 'Under Review' THEN 1 END) as under_review,
        COUNT(CASE WHEN policy_type = 'Salary Increase' THEN 1 END) as salary_increase_policies,
        COUNT(CASE WHEN policy_type = 'Promotion' THEN 1 END) as promotion_policies
    FROM compensation_policies 
")->fetch_assoc();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compensation Policies | HR System</title>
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
            --purple-color: #6f42c1;
            --teal-color: #20c9a6;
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

        .stat-card.teal {
            border-left-color: var(--teal-color);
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
            background: linear-gradient(135deg, #20c9a6 0%, #17a2b8 100%);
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
            min-height: 100px;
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

        .btn-teal {
            background: var(--teal-color);
            color: white;
        }

        .btn-teal:hover {
            background: #1aa18a;
            transform: translateY(-1px);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        /* Policy Cards */
        .policies-container {
            padding: 0 1.5rem 1.5rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
        }

        .policy-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
            border: 1px solid #e3e6f0;
            transition: all 0.3s;
            position: relative;
        }

        body.dark-mode .policy-card {
            background: var(--dark-card);
            border-color: #4a5568;
        }

        .policy-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.2);
        }

        .policy-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .policy-type {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .policy-type.salary-increase {
            background: #d4edda;
            color: #155724;
        }

        body.dark-mode .policy-type.salary-increase {
            background: #22543d;
            color: #9ae6b4;
        }

        .policy-type.promotion {
            background: #cce7ff;
            color: #004085;
        }

        body.dark-mode .policy-type.promotion {
            background: #2c5282;
            color: #90cdf4;
        }

        .policy-type.market-adjustment {
            background: #fff3cd;
            color: #856404;
        }

        body.dark-mode .policy-type.market-adjustment {
            background: #744210;
            color: #fbd38d;
        }

        .policy-type.allowance {
            background: #e2e3e5;
            color: #383d41;
        }

        .policy-type.bonus {
            background: #f8d7da;
            color: #721c24;
        }

        .policy-type.other {
            background: #d1ecf1;
            color: #0c5460;
        }

        .policy-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--primary-color);
        }

        body.dark-mode .policy-title {
            color: #63b3ed;
        }

        .policy-description {
            color: #6c757d;
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        body.dark-mode .policy-description {
            color: #a0aec0;
        }

        .policy-details {
            margin-bottom: 1rem;
        }

        .policy-detail {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .policy-detail-label {
            font-weight: 600;
            color: #6c757d;
        }

        body.dark-mode .policy-detail-label {
            color: #a0aec0;
        }

        .policy-detail-value {
            text-align: right;
        }

        .policy-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e3e6f0;
        }

        body.dark-mode .policy-actions {
            border-top: 1px solid #4a5568;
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

        .status-draft {
            background: #fff3cd;
            color: #856404;
        }

        body.dark-mode .status-draft {
            background: #744210;
            color: #fbd38d;
        }

        .status-under-review {
            background: #cce7ff;
            color: #004085;
        }

        body.dark-mode .status-under-review {
            background: #2c5282;
            color: #90cdf4;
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

            .policies-container {
                grid-template-columns: 1fr;
                padding: 0 1rem 1rem;
            }

            .sample-banner {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .policy-header {
                flex-direction: column;
                gap: 0.5rem;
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

            .policy-actions {
                flex-direction: column;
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
                    <i class="fas fa-file-contract"></i>
                    Compensation Policies
                </h1>
                <p class="page-subtitle">Manage rules and guidelines for salary increases, promotions, and compensation adjustments</p>
            </div>

            <!-- Navigation -->
            <div class="nav-container">
                <nav class="nav-breadcrumb">
                    <a href="../hr-dashboard/index.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Compensation Policies</span>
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
                        <h3><i class="fas fa-rocket"></i> Get Started with Sample Policies</h3>
                        <p>Quickly populate your system with realistic compensation policies to see how policy management works.</p>
                    </div>
                    <form method="POST" action="">
                        <button type="submit" name="add_sample_policies" class="btn btn-teal">
                            <i class="fas fa-magic"></i> Add Sample Policies
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $policy_stats['total_policies'] ?? 0; ?></div>
                    <div class="stat-label">Total Policies</div>
                    <i class="fas fa-file-contract" style="float: right; color: #4e73df; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card success">
                    <div class="stat-value"><?php echo $policy_stats['active_policies'] ?? 0; ?></div>
                    <div class="stat-label">Active Policies</div>
                    <i class="fas fa-check-circle" style="float: right; color: #1cc88a; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card info">
                    <div class="stat-value"><?php echo $policy_stats['salary_increase_policies'] ?? 0; ?></div>
                    <div class="stat-label">Salary Increase</div>
                    <i class="fas fa-chart-line" style="float: right; color: #36b9cc; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card purple">
                    <div class="stat-value"><?php echo $policy_stats['promotion_policies'] ?? 0; ?></div>
                    <div class="stat-label">Promotion Policies</div>
                    <i class="fas fa-user-tie" style="float: right; color: #6f42c1; font-size: 1.5rem;"></i>
                </div>
            </div>

            <!-- Add/Edit Policy Form -->
            <div class="form-container">
                <div class="form-header">
                    <h2 class="form-title">
                        <i class="fas fa-plus-circle"></i>
                        <?php echo isset($_GET['edit']) ? 'Edit Compensation Policy' : 'Add New Compensation Policy'; ?>
                    </h2>
                </div>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Policy Type *</label>
                            <select name="policy_type" class="form-select" required>
                                <option value="">Select Policy Type</option>
                                <option value="Salary Increase" <?php
                                                                if (isset($_GET['edit'])) {
                                                                    $policies->data_seek(0);
                                                                    while ($policy = $policies->fetch_assoc()) {
                                                                        if ($policy['id'] == $_GET['edit'] && $policy['policy_type'] === 'Salary Increase') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                    $policies->data_seek(0);
                                                                }
                                                                ?>>Salary Increase</option>
                                <option value="Promotion" <?php
                                                            if (isset($_GET['edit'])) {
                                                                $policies->data_seek(0);
                                                                while ($policy = $policies->fetch_assoc()) {
                                                                    if ($policy['id'] == $_GET['edit'] && $policy['policy_type'] === 'Promotion') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                                $policies->data_seek(0);
                                                            }
                                                            ?>>Promotion</option>
                                <option value="Market Adjustment" <?php
                                                                    if (isset($_GET['edit'])) {
                                                                        $policies->data_seek(0);
                                                                        while ($policy = $policies->fetch_assoc()) {
                                                                            if ($policy['id'] == $_GET['edit'] && $policy['policy_type'] === 'Market Adjustment') {
                                                                                echo 'selected';
                                                                                break;
                                                                            }
                                                                        }
                                                                        $policies->data_seek(0);
                                                                    }
                                                                    ?>>Market Adjustment</option>
                                <option value="Allowance" <?php
                                                            if (isset($_GET['edit'])) {
                                                                $policies->data_seek(0);
                                                                while ($policy = $policies->fetch_assoc()) {
                                                                    if ($policy['id'] == $_GET['edit'] && $policy['policy_type'] === 'Allowance') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                                $policies->data_seek(0);
                                                            }
                                                            ?>>Allowance</option>
                                <option value="Bonus" <?php
                                                        if (isset($_GET['edit'])) {
                                                            $policies->data_seek(0);
                                                            while ($policy = $policies->fetch_assoc()) {
                                                                if ($policy['id'] == $_GET['edit'] && $policy['policy_type'] === 'Bonus') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                            $policies->data_seek(0);
                                                        }
                                                        ?>>Bonus</option>
                                <option value="Other" <?php
                                                        if (isset($_GET['edit'])) {
                                                            $policies->data_seek(0);
                                                            while ($policy = $policies->fetch_assoc()) {
                                                                if ($policy['id'] == $_GET['edit'] && $policy['policy_type'] === 'Other') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                            $policies->data_seek(0);
                                                        }
                                                        ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Policy Name *</label>
                            <input type="text" name="policy_name" class="form-input"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            $policies->data_seek(0);
                                            while ($policy = $policies->fetch_assoc()) {
                                                if ($policy['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($policy['policy_name']);
                                                    break;
                                                }
                                            }
                                            $policies->data_seek(0);
                                        }
                                        ?>"
                                required placeholder="e.g., Annual Merit Increase Policy">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Effective Date *</label>
                            <input type="date" name="effective_date" class="form-input"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            $policies->data_seek(0);
                                            while ($policy = $policies->fetch_assoc()) {
                                                if ($policy['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($policy['effective_date']);
                                                    break;
                                                }
                                            }
                                            $policies->data_seek(0);
                                        } else {
                                            echo date('Y-m-d');
                                        }
                                        ?>"
                                required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Review Frequency</label>
                            <select name="review_frequency" class="form-select" required>
                                <option value="Annual" <?php
                                                        if (isset($_GET['edit'])) {
                                                            $policies->data_seek(0);
                                                            while ($policy = $policies->fetch_assoc()) {
                                                                if ($policy['id'] == $_GET['edit'] && $policy['review_frequency'] === 'Annual') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                            $policies->data_seek(0);
                                                        }
                                                        ?>>Annual</option>
                                <option value="Semi-Annual" <?php
                                                            if (isset($_GET['edit'])) {
                                                                $policies->data_seek(0);
                                                                while ($policy = $policies->fetch_assoc()) {
                                                                    if ($policy['id'] == $_GET['edit'] && $policy['review_frequency'] === 'Semi-Annual') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                                $policies->data_seek(0);
                                                            }
                                                            ?>>Semi-Annual</option>
                                <option value="Quarterly" <?php
                                                            if (isset($_GET['edit'])) {
                                                                $policies->data_seek(0);
                                                                while ($policy = $policies->fetch_assoc()) {
                                                                    if ($policy['id'] == $_GET['edit'] && $policy['review_frequency'] === 'Quarterly') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                                $policies->data_seek(0);
                                                            }
                                                            ?>>Quarterly</option>
                                <option value="Monthly" <?php
                                                        if (isset($_GET['edit'])) {
                                                            $policies->data_seek(0);
                                                            while ($policy = $policies->fetch_assoc()) {
                                                                if ($policy['id'] == $_GET['edit'] && $policy['review_frequency'] === 'Monthly') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                            $policies->data_seek(0);
                                                        }
                                                        ?>>Monthly</option>
                                <option value="Biennial" <?php
                                                            if (isset($_GET['edit'])) {
                                                                $policies->data_seek(0);
                                                                while ($policy = $policies->fetch_assoc()) {
                                                                    if ($policy['id'] == $_GET['edit'] && $policy['review_frequency'] === 'Biennial') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                                $policies->data_seek(0);
                                                            }
                                                            ?>>Biennial</option>
                                <option value="As Needed" <?php
                                                            if (isset($_GET['edit'])) {
                                                                $policies->data_seek(0);
                                                                while ($policy = $policies->fetch_assoc()) {
                                                                    if ($policy['id'] == $_GET['edit'] && $policy['review_frequency'] === 'As Needed') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                                $policies->data_seek(0);
                                                            }
                                                            ?>>As Needed</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="Active" <?php
                                                        if (isset($_GET['edit'])) {
                                                            $policies->data_seek(0);
                                                            while ($policy = $policies->fetch_assoc()) {
                                                                if ($policy['id'] == $_GET['edit'] && $policy['status'] === 'Active') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                            $policies->data_seek(0);
                                                        }
                                                        ?>>Active</option>
                                <option value="Inactive" <?php
                                                            if (isset($_GET['edit'])) {
                                                                $policies->data_seek(0);
                                                                while ($policy = $policies->fetch_assoc()) {
                                                                    if ($policy['id'] == $_GET['edit'] && $policy['status'] === 'Inactive') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                                $policies->data_seek(0);
                                                            }
                                                            ?>>Inactive</option>
                                <option value="Draft" <?php
                                                        if (isset($_GET['edit'])) {
                                                            $policies->data_seek(0);
                                                            while ($policy = $policies->fetch_assoc()) {
                                                                if ($policy['id'] == $_GET['edit'] && $policy['status'] === 'Draft') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                            $policies->data_seek(0);
                                                        }
                                                        ?>>Draft</option>
                                <option value="Under Review" <?php
                                                                if (isset($_GET['edit'])) {
                                                                    $policies->data_seek(0);
                                                                    while ($policy = $policies->fetch_assoc()) {
                                                                        if ($policy['id'] == $_GET['edit'] && $policy['status'] === 'Under Review') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                    $policies->data_seek(0);
                                                                }
                                                                ?>>Under Review</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Policy Owner</label>
                            <select name="policy_owner" class="form-select" required>
                                <option value="HR Department" <?php
                                                                if (isset($_GET['edit'])) {
                                                                    $policies->data_seek(0);
                                                                    while ($policy = $policies->fetch_assoc()) {
                                                                        if ($policy['id'] == $_GET['edit'] && $policy['policy_owner'] === 'HR Department') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                    $policies->data_seek(0);
                                                                }
                                                                ?>>HR Department</option>
                                <option value="Compensation Committee" <?php
                                                                        if (isset($_GET['edit'])) {
                                                                            $policies->data_seek(0);
                                                                            while ($policy = $policies->fetch_assoc()) {
                                                                                if ($policy['id'] == $_GET['edit'] && $policy['policy_owner'] === 'Compensation Committee') {
                                                                                    echo 'selected';
                                                                                    break;
                                                                                }
                                                                            }
                                                                            $policies->data_seek(0);
                                                                        }
                                                                        ?>>Compensation Committee</option>
                                <option value="Finance & HR" <?php
                                                                if (isset($_GET['edit'])) {
                                                                    $policies->data_seek(0);
                                                                    while ($policy = $policies->fetch_assoc()) {
                                                                        if ($policy['id'] == $_GET['edit'] && $policy['policy_owner'] === 'Finance & HR') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                    $policies->data_seek(0);
                                                                }
                                                                ?>>Finance & HR</option>
                                <option value="Department Heads" <?php
                                                                    if (isset($_GET['edit'])) {
                                                                        $policies->data_seek(0);
                                                                        while ($policy = $policies->fetch_assoc()) {
                                                                            if ($policy['id'] == $_GET['edit'] && $policy['policy_owner'] === 'Department Heads') {
                                                                                echo 'selected';
                                                                                break;
                                                                            }
                                                                        }
                                                                        $policies->data_seek(0);
                                                                    }
                                                                    ?>>Department Heads</option>
                                <option value="Technical Directors" <?php
                                                                    if (isset($_GET['edit'])) {
                                                                        $policies->data_seek(0);
                                                                        while ($policy = $policies->fetch_assoc()) {
                                                                            if ($policy['id'] == $_GET['edit'] && $policy['policy_owner'] === 'Technical Directors') {
                                                                                echo 'selected';
                                                                                break;
                                                                            }
                                                                        }
                                                                        $policies->data_seek(0);
                                                                    }
                                                                    ?>>Technical Directors</option>
                                <option value="Executive Committee" <?php
                                                                    if (isset($_GET['edit'])) {
                                                                        $policies->data_seek(0);
                                                                        while ($policy = $policies->fetch_assoc()) {
                                                                            if ($policy['id'] == $_GET['edit'] && $policy['policy_owner'] === 'Executive Committee') {
                                                                                echo 'selected';
                                                                                break;
                                                                            }
                                                                        }
                                                                        $policies->data_seek(0);
                                                                    }
                                                                    ?>>Executive Committee</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description *</label>
                        <textarea name="description" class="form-textarea" rows="3" placeholder="Brief description of the policy purpose and scope..."><?php
                                                                                                                                                        if (isset($_GET['edit'])) {
                                                                                                                                                            $policies->data_seek(0);
                                                                                                                                                            while ($policy = $policies->fetch_assoc()) {
                                                                                                                                                                if ($policy['id'] == $_GET['edit']) {
                                                                                                                                                                    echo htmlspecialchars($policy['description'] ?? '');
                                                                                                                                                                    break;
                                                                                                                                                                }
                                                                                                                                                            }
                                                                                                                                                            $policies->data_seek(0);
                                                                                                                                                        }
                                                                                                                                                        ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Eligibility Criteria *</label>
                        <textarea name="eligibility_criteria" class="form-textarea" rows="3" placeholder="Who is eligible for this policy? Include service requirements, performance criteria, etc..."><?php
                                                                                                                                                                                                        if (isset($_GET['edit'])) {
                                                                                                                                                                                                            $policies->data_seek(0);
                                                                                                                                                                                                            while ($policy = $policies->fetch_assoc()) {
                                                                                                                                                                                                                if ($policy['id'] == $_GET['edit']) {
                                                                                                                                                                                                                    echo htmlspecialchars($policy['eligibility_criteria'] ?? '');
                                                                                                                                                                                                                    break;
                                                                                                                                                                                                                }
                                                                                                                                                                                                            }
                                                                                                                                                                                                            $policies->data_seek(0);
                                                                                                                                                                                                        }
                                                                                                                                                                                                        ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Implementation Rules *</label>
                        <textarea name="implementation_rules" class="form-textarea" rows="4" placeholder="Step-by-step implementation guidelines, approval process, timelines, etc..."><?php
                                                                                                                                                                                        if (isset($_GET['edit'])) {
                                                                                                                                                                                            $policies->data_seek(0);
                                                                                                                                                                                            while ($policy = $policies->fetch_assoc()) {
                                                                                                                                                                                                if ($policy['id'] == $_GET['edit']) {
                                                                                                                                                                                                    echo htmlspecialchars($policy['implementation_rules'] ?? '');
                                                                                                                                                                                                    break;
                                                                                                                                                                                                }
                                                                                                                                                                                            }
                                                                                                                                                                                            $policies->data_seek(0);
                                                                                                                                                                                        }
                                                                                                                                                                                        ?></textarea>
                    </div>
                    <div class="form-actions">
                        <?php if (isset($_GET['edit'])): ?>
                            <input type="hidden" name="id" value="<?php echo $_GET['edit']; ?>">
                            <button type="submit" name="update_policy" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Policy
                            </button>
                            <a href="compensation-policies.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        <?php else: ?>
                            <button type="submit" name="add_policy" class="btn btn-success">
                                <i class="fas fa-plus"></i> Add Policy
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Policies Cards -->
            <div class="policies-container">
                <?php
                // Reset pointer and loop through policies
                $policies->data_seek(0);
                while ($policy = $policies->fetch_assoc()):
                ?>
                    <div class="policy-card">
                        <div class="policy-header">
                            <div>
                                <h3 class="policy-title"><?php echo htmlspecialchars($policy['policy_name']); ?></h3>
                                <span class="policy-type <?php echo strtolower(str_replace(' ', '-', $policy['policy_type'])); ?>">
                                    <?php echo htmlspecialchars($policy['policy_type']); ?>
                                </span>
                            </div>
                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $policy['status'])); ?>">
                                <?php echo htmlspecialchars($policy['status']); ?>
                            </span>
                        </div>

                        <p class="policy-description"><?php echo htmlspecialchars($policy['description']); ?></p>

                        <div class="policy-details">
                            <div class="policy-detail">
                                <span class="policy-detail-label">Effective Date:</span>
                                <span class="policy-detail-value"><?php echo date('M j, Y', strtotime($policy['effective_date'])); ?></span>
                            </div>
                            <div class="policy-detail">
                                <span class="policy-detail-label">Review Frequency:</span>
                                <span class="policy-detail-value"><?php echo htmlspecialchars($policy['review_frequency']); ?></span>
                            </div>
                            <div class="policy-detail">
                                <span class="policy-detail-label">Policy Owner:</span>
                                <span class="policy-detail-value"><?php echo htmlspecialchars($policy['policy_owner']); ?></span>
                            </div>
                        </div>

                        <div class="policy-actions">
                            <a href="?edit=<?php echo $policy['id']; ?>" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this policy?');">
                                <input type="hidden" name="id" value="<?php echo $policy['id']; ?>">
                                <button type="submit" name="delete_policy" class="btn btn-danger btn-sm">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>

                <?php if ($policies->num_rows === 0): ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                        <i class="fas fa-file-contract" style="font-size: 4rem; color: #6c757d; margin-bottom: 1rem;"></i>
                        <h3>No Compensation Policies Found</h3>
                        <p class="page-subtitle">Add your first compensation policy using the form above or click "Add Sample Policies" to get started.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Simple form validation
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const requiredFields = form.querySelectorAll('[required]');
                    let valid = true;

                    requiredFields.forEach(field => {
                        if (!field.value.trim()) {
                            valid = false;
                            field.style.borderColor = 'var(--danger-color)';
                        } else {
                            field.style.borderColor = '';
                        }
                    });

                    if (!valid) {
                        e.preventDefault();
                        alert('Please fill in all required fields.');
                        return false;
                    }
                });
            });
        });
    </script>
</body>

</html>