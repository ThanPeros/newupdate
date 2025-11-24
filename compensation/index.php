<?php
// compensation-planning.php - Compensation Planning System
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
    if (isset($_POST['add_salary_grade'])) {
        addSalaryGrade($pdo, $_POST);
    } elseif (isset($_POST['update_salary_grade'])) {
        updateSalaryGrade($pdo, $_POST);
    } elseif (isset($_POST['add_allowance'])) {
        addAllowance($pdo, $_POST);
    } elseif (isset($_POST['update_allowance'])) {
        updateAllowance($pdo, $_POST);
    } elseif (isset($_POST['add_compensation_rule'])) {
        addCompensationRule($pdo, $_POST);
    } elseif (isset($_POST['add_salary_movement'])) {
        addSalaryMovement($pdo, $_POST);
    } elseif (isset($_POST['add_bonus_structure'])) {
        addBonusStructure($pdo, $_POST);
    }
}

// Database table creation functions
function createCompensationTables($pdo)
{
    $tables = [
        "salary_grades" => "CREATE TABLE IF NOT EXISTS salary_grades (
            id INT AUTO_INCREMENT PRIMARY KEY,
            grade_level VARCHAR(10) NOT NULL UNIQUE,
            grade_name VARCHAR(100) NOT NULL,
            min_salary DECIMAL(12,2) NOT NULL,
            mid_salary DECIMAL(12,2) NOT NULL,
            max_salary DECIMAL(12,2) NOT NULL,
            step_count INT DEFAULT 5,
            description TEXT,
            status ENUM('Active','Inactive') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",

        "position_grade_mapping" => "CREATE TABLE IF NOT EXISTS position_grade_mapping (
            id INT AUTO_INCREMENT PRIMARY KEY,
            position_title VARCHAR(100) NOT NULL,
            department VARCHAR(50) NOT NULL,
            salary_grade VARCHAR(10) NOT NULL,
            step_level INT DEFAULT 1,
            effective_date DATE NOT NULL,
            status ENUM('Active','Inactive') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",

        "allowance_matrix" => "CREATE TABLE IF NOT EXISTS allowance_matrix (
            id INT AUTO_INCREMENT PRIMARY KEY,
            allowance_type ENUM('Transportation','Meal','Communication','Housing','Position','Other') NOT NULL,
            allowance_name VARCHAR(100) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            amount_type ENUM('Fixed','Percentage') DEFAULT 'Fixed',
            eligibility_criteria TEXT,
            department VARCHAR(50),
            employment_type ENUM('Regular','Contract','Probationary','All') DEFAULT 'All',
            status ENUM('Active','Inactive') DEFAULT 'Active',
            effective_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",

        "compensation_rules" => "CREATE TABLE IF NOT EXISTS compensation_rules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            rule_name VARCHAR(200) NOT NULL,
            rule_type ENUM('Employment Type','Position Level','Department','Shift','Other') NOT NULL,
            description TEXT NOT NULL,
            eligibility_criteria TEXT NOT NULL,
            application_rules TEXT NOT NULL,
            effective_date DATE NOT NULL,
            status ENUM('Active','Inactive') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",

        "salary_movements" => "CREATE TABLE IF NOT EXISTS salary_movements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            movement_type ENUM('Annual Review','Merit Increase','Promotion','COLA','Step Movement','Other') NOT NULL,
            employee_id INT,
            employee_name VARCHAR(100),
            department VARCHAR(50),
            previous_salary DECIMAL(12,2),
            new_salary DECIMAL(12,2),
            increase_amount DECIMAL(12,2),
            increase_percentage DECIMAL(5,2),
            effective_date DATE NOT NULL,
            reason TEXT,
            approved_by VARCHAR(100),
            status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",

        "bonus_structures" => "CREATE TABLE IF NOT EXISTS bonus_structures (
            id INT AUTO_INCREMENT PRIMARY KEY,
            bonus_type ENUM('Performance','Attendance','Productivity','13th Month','Special','Other') NOT NULL,
            bonus_name VARCHAR(200) NOT NULL,
            calculation_method ENUM('Fixed Amount','Percentage','Tiered','Formula') DEFAULT 'Fixed Amount',
            eligibility_criteria TEXT NOT NULL,
            amount DECIMAL(12,2),
            percentage DECIMAL(5,2),
            formula TEXT,
            payment_schedule VARCHAR(100),
            status ENUM('Active','Inactive') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )"
    ];

    foreach ($tables as $tableName => $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            // Table might already exist
        }
    }
}

// Initialize tables and insert sample data
createCompensationTables($pdo);
insertSampleData($pdo);

function insertSampleData($pdo)
{
    // Insert sample salary grades
    $salaryGrades = [
        ['SG-1', 'Entry Level', 15000.00, 18000.00, 22000.00, 5, 'Fresh graduates and entry-level positions with 0-2 years experience'],
        ['SG-2', 'Junior Associate', 18000.00, 22000.00, 27000.00, 5, 'Junior roles with 2-3 years of relevant experience'],
        ['SG-3', 'Associate', 22000.00, 28000.00, 35000.00, 5, 'Mid-level professionals with 3-5 years experience'],
        ['SG-4', 'Senior Associate', 28000.00, 35000.00, 45000.00, 5, 'Experienced professionals with 5-7 years in specialized roles'],
        ['SG-5', 'Team Lead', 35000.00, 45000.00, 60000.00, 5, 'Team leadership roles with supervisory responsibilities'],
        ['SG-6', 'Manager', 45000.00, 60000.00, 80000.00, 5, 'Management positions with department oversight'],
        ['SG-7', 'Senior Manager', 60000.00, 80000.00, 100000.00, 5, 'Senior management with multiple team oversight'],
        ['SG-8', 'Director', 80000.00, 100000.00, 130000.00, 5, 'Executive leadership with strategic planning responsibilities']
    ];

    foreach ($salaryGrades as $grade) {
        $checkSql = "SELECT COUNT(*) FROM salary_grades WHERE grade_level = ?";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$grade[0]]);
        $count = $stmt->fetchColumn();

        if ($count == 0) {
            $sql = "INSERT INTO salary_grades (grade_level, grade_name, min_salary, mid_salary, max_salary, step_count, description) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($grade);
        }
    }

    // Insert sample allowances
    $allowances = [
        ['Transportation', 'Monthly Transport Allowance', 2000.00, 'Fixed', 'All regular employees', 'All', 'Regular', '2024-01-01'],
        ['Meal', 'Daily Meal Allowance', 150.00, 'Fixed', 'Employees working onsite', 'All', 'All', '2024-01-01'],
        ['Communication', 'Monthly Communication', 1000.00, 'Fixed', 'Employees requiring regular client communication', 'All', 'Regular', '2024-01-01'],
        ['Position', 'Manager Position Allowance', 5000.00, 'Fixed', 'All managerial positions', 'All', 'Regular', '2024-01-01'],
        ['Housing', 'Housing Allowance', 8000.00, 'Fixed', 'Relocated employees and senior managers', 'All', 'Regular', '2024-01-01'],
        ['Transportation', 'Project Transport', 3000.00, 'Fixed', 'Employees assigned to offsite projects', 'IT', 'Contract', '2024-01-01']
    ];

    foreach ($allowances as $allowance) {
        $checkSql = "SELECT COUNT(*) FROM allowance_matrix WHERE allowance_name = ?";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$allowance[1]]);
        $count = $stmt->fetchColumn();

        if ($count == 0) {
            $sql = "INSERT INTO allowance_matrix (allowance_type, allowance_name, amount, amount_type, eligibility_criteria, department, employment_type, effective_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($allowance);
        }
    }

    // Insert sample compensation rules
    $rules = [
        [
            'Night Shift Differential',
            'Shift',
            'Additional compensation for employees working night shifts (10PM-6AM)',
            'All employees working night shift schedule',
            'Additional 10% of basic salary for hours worked between 10PM-6AM',
            '2024-01-01'
        ],
        [
            'Hazard Pay',
            'Department',
            'Additional compensation for employees working in hazardous conditions',
            'Engineering and Operations department employees in field roles',
            'Fixed ₱2,000 monthly additional to basic salary',
            '2024-01-01'
        ],
        [
            'Overtime Compensation',
            'Employment Type',
            'Overtime pay calculation rules for different employment types',
            'All regular and probationary employees',
            '125% of hourly rate for first 8 hours overtime, 130% for beyond 8 hours',
            '2024-01-01'
        ]
    ];

    foreach ($rules as $rule) {
        $checkSql = "SELECT COUNT(*) FROM compensation_rules WHERE rule_name = ?";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$rule[0]]);
        $count = $stmt->fetchColumn();

        if ($count == 0) {
            $sql = "INSERT INTO compensation_rules (rule_name, rule_type, description, eligibility_criteria, application_rules, effective_date) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($rule);
        }
    }

    // Insert sample salary movements
    $movements = [
        ['Annual Review', 101, 'Juan Dela Cruz', 'IT', 45000.00, 48000.00, 3000.00, 6.67, '2024-01-15', 'Annual performance-based increase', 'Pending'],
        ['Promotion', 102, 'Maria Santos', 'HR', 38000.00, 45000.00, 7000.00, 18.42, '2024-02-01', 'Promotion to Senior HR Specialist', 'Approved'],
        ['Merit Increase', 103, 'Pedro Reyes', 'Finance', 52000.00, 55000.00, 3000.00, 5.77, '2024-01-20', 'Exceptional performance rating', 'Pending'],
        ['COLA', 104, 'Anna Lopez', 'Marketing', 42000.00, 43680.00, 1680.00, 4.00, '2024-03-01', 'Cost of Living Adjustment', 'Approved']
    ];

    foreach ($movements as $movement) {
        $checkSql = "SELECT COUNT(*) FROM salary_movements WHERE employee_id = ? AND movement_type = ? AND effective_date = ?";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$movement[1], $movement[0], $movement[8]]);
        $count = $stmt->fetchColumn();

        if ($count == 0) {
            $sql = "INSERT INTO salary_movements (movement_type, employee_id, employee_name, department, previous_salary, new_salary, increase_amount, increase_percentage, effective_date, reason, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($movement);
        }
    }

    // Insert sample bonus structures
    $bonuses = [
        ['Performance', 'Q4 Performance Bonus', 'Percentage', 'All employees with minimum 6 months service and meets performance targets', 0.00, 15.00, 'Basic Salary × Performance Rating × 0.15', 'End of Quarter'],
        ['13th Month', '13th Month Pay', 'Fixed Amount', 'All employees with at least 1 month service', 30000.00, 0.00, '', 'December'],
        ['Attendance', 'Perfect Attendance Bonus', 'Fixed Amount', 'Employees with no absences and tardiness for the quarter', 5000.00, 0.00, '', 'Quarterly'],
        ['Productivity', 'Team Productivity Bonus', 'Tiered', 'Teams exceeding productivity targets by 10% or more', 0.00, 0.00, 'Base Amount × Team Performance Multiplier', 'Monthly']
    ];

    foreach ($bonuses as $bonus) {
        $checkSql = "SELECT COUNT(*) FROM bonus_structures WHERE bonus_name = ?";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$bonus[1]]);
        $count = $stmt->fetchColumn();

        if ($count == 0) {
            $sql = "INSERT INTO bonus_structures (bonus_type, bonus_name, calculation_method, eligibility_criteria, amount, percentage, formula, payment_schedule) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($bonus);
        }
    }
}

// Function implementations
function addSalaryGrade($pdo, $data)
{
    try {
        $sql = "INSERT INTO salary_grades (grade_level, grade_name, min_salary, mid_salary, max_salary, step_count, description, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['grade_level'],
            $data['grade_name'],
            $data['min_salary'],
            $data['mid_salary'],
            $data['max_salary'],
            $data['step_count'],
            $data['description'],
            'Active'
        ]);
        $_SESSION['success_message'] = "Salary grade added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding salary grade: " . $e->getMessage();
    }
}

function updateSalaryGrade($pdo, $data)
{
    try {
        $sql = "UPDATE salary_grades SET grade_name = ?, min_salary = ?, mid_salary = ?, max_salary = ?, step_count = ?, description = ?, status = ? WHERE grade_level = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['grade_name'],
            $data['min_salary'],
            $data['mid_salary'],
            $data['max_salary'],
            $data['step_count'],
            $data['description'],
            $data['status'],
            $data['grade_level']
        ]);
        $_SESSION['success_message'] = "Salary grade updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating salary grade: " . $e->getMessage();
    }
}

function addAllowance($pdo, $data)
{
    try {
        $sql = "INSERT INTO allowance_matrix (allowance_type, allowance_name, amount, amount_type, eligibility_criteria, department, employment_type, effective_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['allowance_type'],
            $data['allowance_name'],
            $data['amount'],
            $data['amount_type'],
            $data['eligibility_criteria'],
            $data['department'],
            $data['employment_type'],
            $data['effective_date'],
            'Active'
        ]);
        $_SESSION['success_message'] = "Allowance added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding allowance: " . $e->getMessage();
    }
}

function updateAllowance($pdo, $data)
{
    try {
        $sql = "UPDATE allowance_matrix SET allowance_type = ?, amount = ?, amount_type = ?, eligibility_criteria = ?, department = ?, employment_type = ?, effective_date = ?, status = ? WHERE allowance_name = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['allowance_type'],
            $data['amount'],
            $data['amount_type'],
            $data['eligibility_criteria'],
            $data['department'],
            $data['employment_type'],
            $data['effective_date'],
            $data['status'],
            $data['allowance_name']
        ]);
        $_SESSION['success_message'] = "Allowance updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating allowance: " . $e->getMessage();
    }
}

function addCompensationRule($pdo, $data)
{
    try {
        $sql = "INSERT INTO compensation_rules (rule_name, rule_type, description, eligibility_criteria, application_rules, effective_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['rule_name'],
            $data['rule_type'],
            $data['description'],
            $data['eligibility_criteria'],
            $data['application_rules'],
            $data['effective_date'],
            'Active'
        ]);
        $_SESSION['success_message'] = "Compensation rule added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding compensation rule: " . $e->getMessage();
    }
}

function addSalaryMovement($pdo, $data)
{
    try {
        $increase_amount = $data['new_salary'] - $data['previous_salary'];
        $increase_percentage = ($increase_amount / $data['previous_salary']) * 100;

        $sql = "INSERT INTO salary_movements (movement_type, employee_id, employee_name, department, previous_salary, new_salary, increase_amount, increase_percentage, effective_date, reason, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['movement_type'],
            $data['employee_id'],
            $data['employee_name'],
            $data['department'],
            $data['previous_salary'],
            $data['new_salary'],
            $increase_amount,
            round($increase_percentage, 2),
            $data['effective_date'],
            $data['reason'],
            'Pending'
        ]);
        $_SESSION['success_message'] = "Salary movement request submitted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error submitting salary movement: " . $e->getMessage();
    }
}

function addBonusStructure($pdo, $data)
{
    try {
        $sql = "INSERT INTO bonus_structures (bonus_type, bonus_name, calculation_method, eligibility_criteria, amount, percentage, formula, payment_schedule, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['bonus_type'],
            $data['bonus_name'],
            $data['calculation_method'],
            $data['eligibility_criteria'],
            $data['amount'] ?? null,
            $data['percentage'] ?? null,
            $data['formula'] ?? null,
            $data['payment_schedule'],
            'Active'
        ]);
        $_SESSION['success_message'] = "Bonus structure added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding bonus structure: " . $e->getMessage();
    }
}

// Fetch data for display
try {
    $salary_grades = $pdo->query("SELECT * FROM salary_grades ORDER BY grade_level")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $salary_grades = [];
}

try {
    $allowances = $pdo->query("SELECT * FROM allowance_matrix ORDER BY allowance_type, allowance_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allowances = [];
}

try {
    $compensation_rules = $pdo->query("SELECT * FROM compensation_rules ORDER BY rule_type, rule_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $compensation_rules = [];
}

try {
    $salary_movements = $pdo->query("SELECT * FROM salary_movements ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $salary_movements = [];
}

try {
    $bonus_structures = $pdo->query("SELECT * FROM bonus_structures ORDER BY bonus_type, bonus_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $bonus_structures = [];
}

// Get employee data for dropdowns with current salary
try {
    $employees = $pdo->query("SELECT id, employee_id, name, department, job_title, salary FROM employees WHERE status = 'Active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $employees = [];
    error_log("Error fetching employees: " . $e->getMessage());
}

// Get departments for dropdown
try {
    $departments = $pdo->query("SELECT DISTINCT department FROM employees WHERE department IS NOT NULL ORDER BY department")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $departments = [];
}

// Get statistics
try {
    $stats_stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM salary_grades WHERE status = 'Active') as active_grades,
            (SELECT COUNT(*) FROM allowance_matrix WHERE status = 'Active') as active_allowances,
            (SELECT COUNT(*) FROM compensation_rules WHERE status = 'Active') as active_rules,
            (SELECT COUNT(*) FROM salary_movements WHERE status = 'Pending') as pending_movements,
            (SELECT COUNT(*) FROM bonus_structures WHERE status = 'Active') as active_bonuses,
            (SELECT AVG(mid_salary) FROM salary_grades WHERE status = 'Active') as avg_mid_salary
    ");
    $compensation_stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $compensation_stats = [
        'active_grades' => 0,
        'active_allowances' => 0,
        'active_rules' => 0,
        'pending_movements' => 0,
        'active_bonuses' => 0,
        'avg_mid_salary' => 0
    ];
}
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

        /* Tabs */
        .tabs-container {
            padding: 0 1.5rem;
        }

        .tabs {
            display: flex;
            border-bottom: 1px solid #e3e6f0;
            background: white;
        }

        body.dark-mode .tabs {
            background: var(--dark-card);
            border-bottom-color: #4a5568;
        }

        .tab {
            padding: 1rem 1.5rem;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            font-weight: 600;
            color: #6c757d;
        }

        body.dark-mode .tab {
            color: #a0aec0;
        }

        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
            background: #f8f9fc;
        }

        body.dark-mode .tab.active {
            background: #2d3748;
        }

        .tab:hover {
            background: #f8f9fc;
            color: var(--primary-color);
        }

        body.dark-mode .tab:hover {
            background: #2d3748;
        }

        .tab-content {
            display: none;
            padding: 1.5rem;
            background: white;
        }

        body.dark-mode .tab-content {
            background: var(--dark-card);
        }

        .tab-content.active {
            display: block;
        }

        /* Forms */
        .form-container {
            padding: 1.5rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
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

        /* Tables */
        .table-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        body.dark-mode .table-container {
            background: var(--dark-card);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .table th,
        body.dark-mode .table td {
            border-bottom-color: #4a5568;
        }

        .table th {
            background: #f8f9fc;
            font-weight: 600;
            color: #6c757d;
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        body.dark-mode .table th {
            background: #2d3748;
            color: #a0aec0;
        }

        .table tbody tr:hover {
            background: #f8f9fc;
        }

        body.dark-mode .table tbody tr:hover {
            background: #2d3748;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e3e6f0;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: border-color 0.3s;
        }

        body.dark-mode .form-control {
            background: #2d3748;
            border-color: #4a5568;
            color: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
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

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        body.dark-mode .status-active {
            background: #22543d;
            color: #9ae6b4;
        }

        body.dark-mode .status-inactive {
            background: #744210;
            color: #fbd38d;
        }

        body.dark-mode .status-pending {
            background: #744210;
            color: #fbd38d;
        }

        @media(max-width:768px) {
            .main-content {
                padding: 1rem;
            }

            .tabs {
                flex-wrap: wrap;
            }

            .tab {
                flex: 1;
                min-width: 120px;
                text-align: center;
            }

            .form-row {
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

            .table-container {
                overflow-x: auto;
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
                    Compensation Planning
                </h1>
                <p class="page-subtitle">Manage salary structures, allowances, and compensation rules</p>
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

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $compensation_stats['active_grades'] ?? 0; ?></div>
                    <div class="stat-label">Salary Grades</div>
                    <i class="fas fa-layer-group" style="float: right; color: #4e73df; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card success">
                    <div class="stat-value"><?php echo $compensation_stats['active_allowances'] ?? 0; ?></div>
                    <div class="stat-label">Allowances</div>
                    <i class="fas fa-hand-holding-usd" style="float: right; color: #1cc88a; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card info">
                    <div class="stat-value"><?php echo $compensation_stats['active_rules'] ?? 0; ?></div>
                    <div class="stat-label">Compensation Rules</div>
                    <i class="fas fa-cogs" style="float: right; color: #36b9cc; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card warning">
                    <div class="stat-value"><?php echo $compensation_stats['pending_movements'] ?? 0; ?></div>
                    <div class="stat-label">Pending Movements</div>
                    <i class="fas fa-exchange-alt" style="float: right; color: #f6c23e; font-size: 1.5rem;"></i>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs-container">
                <div class="tabs">
                    <div class="tab active" data-tab="salary-structure">Salary Structure</div>
                    <div class="tab" data-tab="allowance-matrix">Allowance Matrix</div>
                    <div class="tab" data-tab="compensation-rules">Compensation Rules</div>
                    <div class="tab" data-tab="salary-movements">Salary Movements</div>
                    <div class="tab" data-tab="bonus-structure">Bonus Structure</div>
                </div>

                <!-- Salary Structure Tab -->
                <div class="tab-content active" id="salary-structure">
                    <!-- Add Salary Grade Form -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-plus-circle"></i>
                                Add New Salary Grade
                            </h2>
                        </div>
                        <form method="POST" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Grade Level</label>
                                    <input type="text" name="grade_level" class="form-control" required placeholder="e.g., SG-1">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Grade Name</label>
                                    <input type="text" name="grade_name" class="form-control" required placeholder="e.g., Entry Level">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Step Count</label>
                                    <input type="number" name="step_count" class="form-control" value="5" min="1" max="10">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Minimum Salary</label>
                                    <input type="number" name="min_salary" class="form-control" required step="0.01" placeholder="0.00">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Mid Salary</label>
                                    <input type="number" name="mid_salary" class="form-control" required step="0.01" placeholder="0.00">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Maximum Salary</label>
                                    <input type="number" name="max_salary" class="form-control" required step="0.01" placeholder="0.00">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" placeholder="Grade description and typical positions..."></textarea>
                            </div>
                            <button type="submit" name="add_salary_grade" class="btn btn-primary">
                                <i class="fas fa-save"></i> Add Salary Grade
                            </button>
                        </form>
                    </div>

                    <!-- Salary Grades Table -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-table"></i>
                                Salary Grades Structure
                            </h2>
                        </div>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Grade Level</th>
                                        <th>Grade Name</th>
                                        <th>Min Salary</th>
                                        <th>Mid Salary</th>
                                        <th>Max Salary</th>
                                        <th>Steps</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($salary_grades)): ?>
                                        <?php foreach ($salary_grades as $grade): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($grade['grade_level']); ?></td>
                                                <td><?php echo htmlspecialchars($grade['grade_name']); ?></td>
                                                <td>₱<?php echo number_format($grade['min_salary'], 2); ?></td>
                                                <td>₱<?php echo number_format($grade['mid_salary'], 2); ?></td>
                                                <td>₱<?php echo number_format($grade['max_salary'], 2); ?></td>
                                                <td><?php echo $grade['step_count']; ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo strtolower($grade['status']); ?>">
                                                        <?php echo htmlspecialchars($grade['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" style="text-align: center; padding: 2rem; color: #6c757d;">
                                                <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 1rem;"></i><br>
                                                No salary grades found.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Allowance Matrix Tab -->
                <div class="tab-content" id="allowance-matrix">
                    <!-- Add Allowance Form -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-plus-circle"></i>
                                Add New Allowance
                            </h2>
                        </div>
                        <form method="POST" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Allowance Type</label>
                                    <select name="allowance_type" class="form-control" required>
                                        <option value="">Select Type</option>
                                        <option value="Transportation">Transportation</option>
                                        <option value="Meal">Meal</option>
                                        <option value="Communication">Communication</option>
                                        <option value="Housing">Housing</option>
                                        <option value="Position">Position</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Allowance Name</label>
                                    <input type="text" name="allowance_name" class="form-control" required placeholder="e.g., Transportation Allowance">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Amount Type</label>
                                    <select name="amount_type" class="form-control" required>
                                        <option value="Fixed">Fixed Amount</option>
                                        <option value="Percentage">Percentage</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Amount</label>
                                    <input type="number" name="amount" class="form-control" required step="0.01" placeholder="0.00">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Department</label>
                                    <input type="text" name="department" class="form-control" placeholder="Leave blank for all departments">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Employment Type</label>
                                    <select name="employment_type" class="form-control">
                                        <option value="All">All Types</option>
                                        <option value="Regular">Regular</option>
                                        <option value="Contract">Contract</option>
                                        <option value="Probationary">Probationary</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Eligibility Criteria</label>
                                <textarea name="eligibility_criteria" class="form-control" placeholder="Specific criteria for this allowance..."></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Effective Date</label>
                                <input type="date" name="effective_date" class="form-control" required>
                            </div>
                            <button type="submit" name="add_allowance" class="btn btn-primary">
                                <i class="fas fa-save"></i> Add Allowance
                            </button>
                        </form>
                    </div>

                    <!-- Allowances Table -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-table"></i>
                                Allowance Matrix
                            </h2>
                        </div>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Name</th>
                                        <th>Amount</th>
                                        <th>Department</th>
                                        <th>Employment Type</th>
                                        <th>Effective Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($allowances)): ?>
                                        <?php foreach ($allowances as $allowance): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($allowance['allowance_type']); ?></td>
                                                <td><?php echo htmlspecialchars($allowance['allowance_name']); ?></td>
                                                <td>
                                                    <?php
                                                    if ($allowance['amount_type'] === 'Percentage') {
                                                        echo $allowance['amount'] . '%';
                                                    } else {
                                                        echo '₱' . number_format($allowance['amount'], 2);
                                                    }
                                                    ?>
                                                </td>
                                                <td><?php echo $allowance['department'] ? htmlspecialchars($allowance['department']) : 'All'; ?></td>
                                                <td><?php echo htmlspecialchars($allowance['employment_type']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($allowance['effective_date'])); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo strtolower($allowance['status']); ?>">
                                                        <?php echo htmlspecialchars($allowance['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" style="text-align: center; padding: 2rem; color: #6c757d;">
                                                <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 1rem;"></i><br>
                                                No allowances found.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Compensation Rules Tab -->
                <div class="tab-content" id="compensation-rules">
                    <!-- Add Rule Form -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-plus-circle"></i>
                                Add Compensation Rule
                            </h2>
                        </div>
                        <form method="POST" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Rule Name</label>
                                    <input type="text" name="rule_name" class="form-control" required placeholder="e.g., Night Shift Differential">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Rule Type</label>
                                    <select name="rule_type" class="form-control" required>
                                        <option value="">Select Type</option>
                                        <option value="Employment Type">Employment Type</option>
                                        <option value="Position Level">Position Level</option>
                                        <option value="Department">Department</option>
                                        <option value="Shift">Shift</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" required placeholder="Rule description..."></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Eligibility Criteria</label>
                                <textarea name="eligibility_criteria" class="form-control" required placeholder="Who qualifies for this rule..."></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Application Rules</label>
                                <textarea name="application_rules" class="form-control" required placeholder="How this rule is applied..."></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Effective Date</label>
                                <input type="date" name="effective_date" class="form-control" required>
                            </div>
                            <button type="submit" name="add_compensation_rule" class="btn btn-primary">
                                <i class="fas fa-save"></i> Add Rule
                            </button>
                        </form>
                    </div>

                    <!-- Rules Table -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-table"></i>
                                Compensation Rules
                            </h2>
                        </div>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Rule Name</th>
                                        <th>Type</th>
                                        <th>Description</th>
                                        <th>Effective Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($compensation_rules)): ?>
                                        <?php foreach ($compensation_rules as $rule): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($rule['rule_name']); ?></td>
                                                <td><?php echo htmlspecialchars($rule['rule_type']); ?></td>
                                                <td><?php echo htmlspecialchars(substr($rule['description'], 0, 100)) . '...'; ?></td>
                                                <td><?php echo date('M j, Y', strtotime($rule['effective_date'])); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo strtolower($rule['status']); ?>">
                                                        <?php echo htmlspecialchars($rule['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; padding: 2rem; color: #6c757d;">
                                                <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 1rem;"></i><br>
                                                No compensation rules found.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Salary Movements Tab -->
                <div class="tab-content" id="salary-movements">
                    <!-- Add Movement Form -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-plus-circle"></i>
                                Request Salary Movement
                            </h2>
                        </div>
                        <form method="POST" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Movement Type</label>
                                    <select name="movement_type" class="form-control" required>
                                        <option value="">Select Type</option>
                                        <option value="Annual Review">Annual Review</option>
                                        <option value="Merit Increase">Merit Increase</option>
                                        <option value="Promotion">Promotion</option>
                                        <option value="COLA">COLA Adjustment</option>
                                        <option value="Step Movement">Step Movement</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Employee</label>
                                    <select name="employee_id" class="form-control" required id="employee-select">
                                        <option value="">Select Employee</option>
                                        <?php if (!empty($employees)): ?>
                                            <?php foreach ($employees as $employee): ?>
                                                <option value="<?php echo $employee['id']; ?>"
                                                    data-department="<?php echo htmlspecialchars($employee['department']); ?>"
                                                    data-salary="<?php echo htmlspecialchars($employee['salary']); ?>"
                                                    data-name="<?php echo htmlspecialchars($employee['name']); ?>">
                                                    <?php echo htmlspecialchars($employee['name']); ?> (ID: <?php echo $employee['employee_id']; ?>) - <?php echo htmlspecialchars($employee['department']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Department</label>
                                    <input type="text" name="department" class="form-control" required id="department-input" readonly>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Previous Salary</label>
                                    <input type="number" name="previous_salary" class="form-control" required step="0.01" id="previous-salary" placeholder="Current salary will auto-fill">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">New Salary</label>
                                    <input type="number" name="new_salary" class="form-control" required step="0.01" id="new-salary" placeholder="Enter proposed new salary">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Increase Details</label>
                                    <div style="padding: 0.75rem; background: #f8f9fc; border-radius: var(--border-radius);">
                                        <div id="increase-amount">Increase: ₱0.00</div>
                                        <div id="increase-percentage">Percentage: 0%</div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Reason</label>
                                <textarea name="reason" class="form-control" required placeholder="Reason for salary movement..."></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Effective Date</label>
                                <input type="date" name="effective_date" class="form-control" required>
                            </div>
                            <button type="submit" name="add_salary_movement" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Submit Request
                            </button>
                        </form>
                    </div>

                    <!-- Movements Table -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-table"></i>
                                Salary Movement History
                            </h2>
                        </div>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Type</th>
                                        <th>Department</th>
                                        <th>Previous Salary</th>
                                        <th>New Salary</th>
                                        <th>Increase</th>
                                        <th>Status</th>
                                        <th>Effective Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($salary_movements)): ?>
                                        <?php foreach ($salary_movements as $movement): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($movement['employee_name']); ?></strong><br>
                                                    <small>ID: <?php echo $movement['employee_id']; ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($movement['movement_type']); ?></td>
                                                <td><?php echo htmlspecialchars($movement['department']); ?></td>
                                                <td>₱<?php echo number_format($movement['previous_salary'], 2); ?></td>
                                                <td>₱<?php echo number_format($movement['new_salary'], 2); ?></td>
                                                <td>
                                                    ₱<?php echo number_format($movement['increase_amount'], 2); ?><br>
                                                    <small><?php echo $movement['increase_percentage']; ?>%</small>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo strtolower($movement['status']); ?>">
                                                        <?php echo htmlspecialchars($movement['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($movement['effective_date'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" style="text-align: center; padding: 2rem; color: #6c757d;">
                                                <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 1rem;"></i><br>
                                                No salary movements found.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Bonus Structure Tab -->
                <div class="tab-content" id="bonus-structure">
                    <!-- Add Bonus Form -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-plus-circle"></i>
                                Add Bonus Structure
                            </h2>
                        </div>
                        <form method="POST" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Bonus Type</label>
                                    <select name="bonus_type" class="form-control" required>
                                        <option value="">Select Type</option>
                                        <option value="Performance">Performance Bonus</option>
                                        <option value="Attendance">Attendance Incentive</option>
                                        <option value="Productivity">Productivity Incentive</option>
                                        <option value="13th Month">13th Month Pay</option>
                                        <option value="Special">Special Bonus</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Bonus Name</label>
                                    <input type="text" name="bonus_name" class="form-control" required placeholder="e.g., Q4 Performance Bonus">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Calculation Method</label>
                                    <select name="calculation_method" class="form-control" required>
                                        <option value="Fixed Amount">Fixed Amount</option>
                                        <option value="Percentage">Percentage</option>
                                        <option value="Tiered">Tiered</option>
                                        <option value="Formula">Formula</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Amount</label>
                                    <input type="number" name="amount" class="form-control" step="0.01" placeholder="For fixed amount">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Percentage</label>
                                    <input type="number" name="percentage" class="form-control" step="0.01" placeholder="For percentage calculation">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Payment Schedule</label>
                                    <input type="text" name="payment_schedule" class="form-control" required placeholder="e.g., End of Year">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Eligibility Criteria</label>
                                <textarea name="eligibility_criteria" class="form-control" required placeholder="Who qualifies for this bonus..."></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Formula (if applicable)</label>
                                <textarea name="formula" class="form-control" placeholder="Calculation formula..."></textarea>
                            </div>
                            <button type="submit" name="add_bonus_structure" class="btn btn-primary">
                                <i class="fas fa-save"></i> Add Bonus Structure
                            </button>
                        </form>
                    </div>

                    <!-- Bonus Structures Table -->
                    <div class="form-container">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-table"></i>
                                Bonus Structures
                            </h2>
                        </div>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Bonus Type</th>
                                        <th>Bonus Name</th>
                                        <th>Calculation Method</th>
                                        <th>Amount/Percentage</th>
                                        <th>Payment Schedule</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($bonus_structures)): ?>
                                        <?php foreach ($bonus_structures as $bonus): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($bonus['bonus_type']); ?></td>
                                                <td><?php echo htmlspecialchars($bonus['bonus_name']); ?></td>
                                                <td><?php echo htmlspecialchars($bonus['calculation_method']); ?></td>
                                                <td>
                                                    <?php
                                                    if ($bonus['calculation_method'] === 'Percentage') {
                                                        echo $bonus['percentage'] . '%';
                                                    } else if ($bonus['calculation_method'] === 'Fixed Amount') {
                                                        echo '₱' . number_format($bonus['amount'], 2);
                                                    } else {
                                                        echo 'Custom';
                                                    }
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($bonus['payment_schedule']); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo strtolower($bonus['status']); ?>">
                                                        <?php echo htmlspecialchars($bonus['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; padding: 2rem; color: #6c757d;">
                                                <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 1rem;"></i><br>
                                                No bonus structures found.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('.tab');
            const tabContents = document.querySelectorAll('.tab-content');

            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');

                    // Remove active class from all tabs and contents
                    tabs.forEach(t => t.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));

                    // Add active class to current tab and content
                    this.classList.add('active');
                    document.getElementById(tabId).classList.add('active');
                });
            });

            // Auto-calculate increase amount and percentage
            const prevSalaryInput = document.querySelector('input[name="previous_salary"]');
            const newSalaryInput = document.querySelector('input[name="new_salary"]');
            const increaseAmountDiv = document.getElementById('increase-amount');
            const increasePercentageDiv = document.getElementById('increase-percentage');

            function calculateIncrease() {
                const prevSalary = parseFloat(prevSalaryInput.value) || 0;
                const newSalary = parseFloat(newSalaryInput.value) || 0;

                if (prevSalary > 0 && newSalary > 0) {
                    const increaseAmount = newSalary - prevSalary;
                    const increasePercentage = ((increaseAmount / prevSalary) * 100).toFixed(2);

                    increaseAmountDiv.textContent = `Increase: ₱${increaseAmount.toFixed(2)}`;
                    increasePercentageDiv.textContent = `Percentage: ${increasePercentage}%`;
                } else {
                    increaseAmountDiv.textContent = 'Increase: ₱0.00';
                    increasePercentageDiv.textContent = 'Percentage: 0%';
                }
            }

            if (prevSalaryInput && newSalaryInput) {
                prevSalaryInput.addEventListener('input', calculateIncrease);
                newSalaryInput.addEventListener('input', calculateIncrease);
            }

            // Employee selection functionality
            const employeeSelect = document.getElementById('employee-select');
            const departmentInput = document.getElementById('department-input');
            const previousSalaryInput = document.getElementById('previous-salary');

            if (employeeSelect && departmentInput && previousSalaryInput) {
                employeeSelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    if (selectedOption.value) {
                        const department = selectedOption.getAttribute('data-department');
                        const salary = selectedOption.getAttribute('data-salary');
                        const name = selectedOption.getAttribute('data-name');

                        // Set the department based on selected employee
                        departmentInput.value = department || '';

                        // Auto-fill the previous salary with current salary
                        previousSalaryInput.value = salary || '';

                        // Trigger calculation if new salary is already entered
                        if (newSalaryInput.value) {
                            calculateIncrease();
                        }
                    } else {
                        departmentInput.value = '';
                        previousSalaryInput.value = '';
                    }
                });
            }
        });
    </script>
</body>

</html>
<?php ob_end_flush(); ?>