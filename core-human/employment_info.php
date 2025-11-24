<?php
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
    echo '<script>window.location.href = "' . $current_url . '";</script>';
    exit;
}

$currentTheme = $_SESSION['theme'];

include '../config/db.php';

// Fetch departments and job titles from database
$departments_sql = "SELECT DISTINCT department FROM employees ORDER BY department";
$departments_result = $conn->query($departments_sql);
$departments = [];
while ($row = $departments_result->fetch_assoc()) {
    $departments[] = $row['department'];
}

$job_titles_sql = "SELECT DISTINCT job_title FROM employees ORDER BY job_title";
$job_titles_result = $conn->query($job_titles_sql);
$job_titles = [];
while ($row = $job_titles_result->fetch_assoc()) {
    $job_titles[] = $row['job_title'];
}

// Fetch pay grades for dropdown
$pay_grades_sql = "SELECT grade_level, grade_name, min_salary, max_salary FROM pay_grades WHERE status = 'Active' ORDER BY grade_level";
$pay_grades_result = $conn->query($pay_grades_sql);
$pay_grades = [];
while ($row = $pay_grades_result->fetch_assoc()) {
    $pay_grades[] = $row;
}

// Function to determine salary grade based on salary
function getSalaryGrade($salary, $pay_grades)
{
    foreach ($pay_grades as $grade) {
        if ($salary >= $grade['min_salary'] && $salary <= $grade['max_salary']) {
            return $grade;
        }
    }
    return null;
}

// Handle form submissions
$message = '';
$message_type = '';

// Check for session messages first
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Add Employee - DEFAULT EMPLOYMENT STATUS SET TO "CONTRACT"
if (isset($_POST['add_employee'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $department = $conn->real_escape_string($_POST['department']);
    $job_title = $conn->real_escape_string($_POST['job_title']);
    $employment_status = $conn->real_escape_string($_POST['employment_status']);
    $hire_date = $conn->real_escape_string($_POST['hire_date']);
    $status = $conn->real_escape_string($_POST['status']);
    $salary = $conn->real_escape_string($_POST['salary']);
    $salary_grade = $conn->real_escape_string($_POST['salary_grade']);

    $sql = "INSERT INTO employees (name, department, job_title, employment_status, hire_date, status, salary) 
            VALUES ('$name', '$department', '$job_title', '$employment_status', '$hire_date', '$status', '$salary')";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['message'] = "Employee added successfully!";
        $_SESSION['message_type'] = "success";
        echo '<script>window.location.href = "employment_info.php";</script>';
        exit;
    } else {
        $message = "Error adding employee: " . $conn->error;
        $message_type = "error";
    }
}

// Update Employee - First fetch employee data
$employee_to_edit = null;
if (isset($_GET['edit_id'])) {
    $edit_id = $conn->real_escape_string($_GET['edit_id']);
    $sql = "SELECT * FROM employees WHERE id = '$edit_id'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $employee_to_edit = $result->fetch_assoc();
        // Get salary grade for this employee
        if ($employee_to_edit['salary']) {
            $employee_grade = getSalaryGrade($employee_to_edit['salary'], $pay_grades);
            $employee_to_edit['salary_grade'] = $employee_grade ? $employee_grade['grade_level'] : 'Not Assigned';
            $employee_to_edit['salary_grade_name'] = $employee_grade ? $employee_grade['grade_name'] : 'Not Assigned';
        }
    }
}

// Update Employee - Process form submission
if (isset($_POST['update_employee'])) {
    $id = $conn->real_escape_string($_POST['employee_id']);
    $name = $conn->real_escape_string($_POST['name']);
    $department = $conn->real_escape_string($_POST['department']);
    $job_title = $conn->real_escape_string($_POST['job_title']);
    // EMPLOYMENT STATUS IS NOT UPDATED - RETAIN ORIGINAL VALUE
    $hire_date = $conn->real_escape_string($_POST['hire_date']);
    $status = $conn->real_escape_string($_POST['status']);
    $salary = $conn->real_escape_string($_POST['salary']);

    // UPDATE WITHOUT CHANGING EMPLOYMENT STATUS
    $sql = "UPDATE employees SET 
            name='$name', 
            department='$department', 
            job_title='$job_title', 
            hire_date='$hire_date', 
            status='$status',
            salary='$salary'
            WHERE id='$id'";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['message'] = "Employee updated successfully!";
        $_SESSION['message_type'] = "success";
        echo '<script>window.location.href = "employment_info.php";</script>';
        exit;
    } else {
        $message = "Error updating employee: " . $conn->error;
        $message_type = "error";
    }
}

// Delete Employee - First confirm deletion
$employee_to_delete = null;
if (isset($_GET['delete_id'])) {
    $delete_id = $conn->real_escape_string($_GET['delete_id']);
    $sql = "SELECT * FROM employees WHERE id = '$delete_id'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $employee_to_delete = $result->fetch_assoc();
        // Get salary grade for this employee
        if ($employee_to_delete['salary']) {
            $employee_grade = getSalaryGrade($employee_to_delete['salary'], $pay_grades);
            $employee_to_delete['salary_grade'] = $employee_grade ? $employee_grade['grade_level'] : 'Not Assigned';
            $employee_to_delete['salary_grade_name'] = $employee_grade ? $employee_grade['grade_name'] : 'Not Assigned';
        }
    }
}

// View Employee
$employee_to_view = null;
if (isset($_GET['view_id'])) {
    $view_id = $conn->real_escape_string($_GET['view_id']);
    $sql = "SELECT * FROM employees WHERE id = '$view_id'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $employee_to_view = $result->fetch_assoc();
        // Get salary grade for this employee
        if ($employee_to_view['salary']) {
            $employee_grade = getSalaryGrade($employee_to_view['salary'], $pay_grades);
            $employee_to_view['salary_grade'] = $employee_grade ? $employee_grade['grade_level'] : 'Not Assigned';
            $employee_to_view['salary_grade_name'] = $employee_grade ? $employee_grade['grade_name'] : 'Not Assigned';
            $employee_to_view['grade_min_salary'] = $employee_grade ? $employee_grade['min_salary'] : 0;
            $employee_to_view['grade_max_salary'] = $employee_grade ? $employee_grade['max_salary'] : 0;
        }
    }
}

// Contract Management Functions
// Add Contract
if (isset($_POST['add_contract'])) {
    $employee_id = $conn->real_escape_string($_POST['employee_id']);
    $contract_type = $conn->real_escape_string($_POST['contract_type']);
    $start_date = $conn->real_escape_string($_POST['start_date']);
    $end_date = $conn->real_escape_string($_POST['end_date']);
    $salary = $conn->real_escape_string($_POST['salary']);
    $status = $conn->real_escape_string($_POST['status']);

    $sql = "INSERT INTO contracts (employee_id, contract_type, start_date, end_date, salary, status) 
            VALUES ('$employee_id', '$contract_type', '$start_date', '$end_date', '$salary', '$status')";

    if ($conn->query($sql) === TRUE) {
        // Update employee's employment status and salary
        $update_sql = "UPDATE employees SET employment_status='$contract_type', salary='$salary' WHERE id='$employee_id'";
        $conn->query($update_sql);

        $_SESSION['message'] = "Contract added successfully!";
        $_SESSION['message_type'] = "success";
        echo '<script>window.location.href = "employment_info.php";</script>';
        exit;
    } else {
        $message = "Error adding contract: " . $conn->error;
        $message_type = "error";
    }
}

// Update Contract
if (isset($_POST['update_contract'])) {
    $contract_id = $conn->real_escape_string($_POST['contract_id']);
    $contract_type = $conn->real_escape_string($_POST['contract_type']);
    $start_date = $conn->real_escape_string($_POST['start_date']);
    $end_date = $conn->real_escape_string($_POST['end_date']);
    $salary = $conn->real_escape_string($_POST['salary']);
    $status = $conn->real_escape_string($_POST['status']);

    $sql = "UPDATE contracts SET 
            contract_type='$contract_type', 
            start_date='$start_date', 
            end_date='$end_date', 
            salary='$salary', 
            status='$status' 
            WHERE id='$contract_id'";

    if ($conn->query($sql) === TRUE) {
        // Update employee's employment status and salary
        $contract_data = $conn->query("SELECT employee_id FROM contracts WHERE id='$contract_id'")->fetch_assoc();
        $update_sql = "UPDATE employees SET employment_status='$contract_type', salary='$salary' WHERE id='{$contract_data['employee_id']}'";
        $conn->query($update_sql);

        $_SESSION['message'] = "Contract updated successfully!";
        $_SESSION['message_type'] = "success";
        echo '<script>window.location.href = "employment_info.php";</script>';
        exit;
    } else {
        $message = "Error updating contract: " . $conn->error;
        $message_type = "error";
    }
}

// Delete Contract
if (isset($_POST['delete_contract'])) {
    $contract_id = $conn->real_escape_string($_POST['contract_id']);

    $sql = "DELETE FROM contracts WHERE id='$contract_id'";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['message'] = "Contract deleted successfully!";
        $_SESSION['message_type'] = "success";
        echo '<script>window.location.href = "employment_info.php";</script>';
        exit;
    } else {
        $message = "Error deleting contract: " . $conn->error;
        $message_type = "error";
    }
}

// Fetch contract data for editing
$contract_to_edit = null;
if (isset($_GET['edit_contract_id'])) {
    $edit_contract_id = $conn->real_escape_string($_GET['edit_contract_id']);
    $sql = "SELECT * FROM contracts WHERE id = '$edit_contract_id'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $contract_to_edit = $result->fetch_assoc();
    }
}

// Fetch contract data for deletion
$contract_to_delete = null;
if (isset($_GET['delete_contract_id'])) {
    $delete_contract_id = $conn->real_escape_string($_GET['delete_contract_id']);
    $sql = "SELECT c.*, e.name as employee_name, e.department FROM contracts c 
            JOIN employees e ON c.employee_id = e.id 
            WHERE c.id = '$delete_contract_id'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $contract_to_delete = $result->fetch_assoc();
    }
}

// Handle filters
$employment_status_filter = isset($_GET['employment_status']) ? $_GET['employment_status'] : '';
$employee_status_filter = isset($_GET['employee_status']) ? $_GET['employee_status'] : '';
$department_filter = isset($_GET['department']) ? $_GET['department'] : '';

// Build WHERE clause for filters
$where_conditions = [];
if (!empty($employment_status_filter)) {
    $where_conditions[] = "employment_status = '" . $conn->real_escape_string($employment_status_filter) . "'";
}
if (!empty($employee_status_filter)) {
    $where_conditions[] = "status = '" . $conn->real_escape_string($employee_status_filter) . "'";
}
if (!empty($department_filter)) {
    $where_conditions[] = "department = '" . $conn->real_escape_string($department_filter) . "'";
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $where_conditions);
}

// Fetch employee data for table with filters - INCLUDING SALARY
$sql = "SELECT id, name, department, job_title, employment_status, hire_date, status, salary 
        FROM employees 
        $where_clause
        ORDER BY department, name";
$result = $conn->query($sql);

// Process employees to include salary grade information
$employees_with_grades = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $employee_grade = getSalaryGrade($row['salary'], $pay_grades);
        $row['salary_grade'] = $employee_grade ? $employee_grade['grade_level'] : 'Not Assigned';
        $row['salary_grade_name'] = $employee_grade ? $employee_grade['grade_name'] : 'Not Assigned';
        $employees_with_grades[] = $row;
    }
}

// Fetch contract data for display
$contracts_sql = "SELECT c.*, e.name as employee_name, e.department 
                  FROM contracts c 
                  JOIN employees e ON c.employee_id = e.id 
                  ORDER BY c.status, c.end_date";
$contracts_result = $conn->query($contracts_sql);

// Get statistics - UPDATED: New employment status options
$stats_sql = "SELECT 
                COUNT(*) as total_employees,
                COUNT(CASE WHEN status = 'Active' THEN 1 END) as active_employees,
                COUNT(CASE WHEN employment_status = 'Regular' THEN 1 END) as regular,
                COUNT(CASE WHEN employment_status = 'Probationary' THEN 1 END) as probationary,
                COUNT(CASE WHEN employment_status = 'Contract' THEN 1 END) as contract,
                COUNT(CASE WHEN employment_status = 'Project-Based' THEN 1 END) as project_based,
                COUNT(CASE WHEN employment_status = 'Seasonal' THEN 1 END) as seasonal,
                COUNT(CASE WHEN employment_status = 'Intern' THEN 1 END) as intern,
                COUNT(CASE WHEN employment_status = 'Trainee' THEN 1 END) as trainee,
                AVG(salary) as avg_salary,
                SUM(salary) as total_salary
              FROM employees";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Get contract statistics
$contract_stats_sql = "SELECT 
                        COUNT(*) as total_contracts,
                        COUNT(CASE WHEN status = 'Active' THEN 1 END) as active_contracts,
                        COUNT(CASE WHEN status = 'Expired' THEN 1 END) as expired_contracts,
                        COUNT(CASE WHEN status = 'Renewed' THEN 1 END) as renewed_contracts,
                        COUNT(CASE WHEN status = 'Terminated' THEN 1 END) as terminated_contracts,
                        AVG(salary) as avg_contract_salary,
                        SUM(salary) as total_contract_salary
                      FROM contracts";
$contract_stats_result = $conn->query($contract_stats_sql);
$contract_stats = $contract_stats_result->fetch_assoc();

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Employee & Contract Management</title>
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

        /* Tabs Styles */
        .tabs-container {
            padding: 1.5rem;
            border-bottom: 1px solid #e3e6f0;
            background: white;
        }

        body.dark-mode .tabs-container {
            background: var(--dark-card);
            border-bottom: 1px solid #4a5568;
        }

        .tabs {
            display: flex;
            gap: 0.5rem;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .tabs {
            border-bottom: 1px solid #4a5568;
        }

        .tab {
            padding: 0.75rem 1.5rem;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-weight: 600;
            color: #6c757d;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .tab:hover {
            color: var(--primary-color);
        }

        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        body.dark-mode .tab {
            color: #a0aec0;
        }

        body.dark-mode .tab:hover {
            color: #63b3ed;
        }

        body.dark-mode .tab.active {
            color: #63b3ed;
            border-bottom-color: #63b3ed;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Action Header */
        .action-header {
            padding: 1.5rem;
            background: white;
            border-bottom: 1px solid #e3e6f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        body.dark-mode .action-header {
            background: var(--dark-card);
            border-bottom: 1px solid #4a5568;
        }

        .action-title {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        /* Filter Styles */
        .filter-container {
            padding: 1.5rem;
            background: white;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .filter-container {
            background: var(--dark-card);
            border-bottom: 1px solid #4a5568;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #6c757d;
            font-size: 0.9rem;
        }

        body.dark-mode .filter-label {
            color: #a0aec0;
        }

        .filter-select {
            padding: 0.75rem;
            border: 1px solid #e3e6f0;
            border-radius: var(--border-radius);
            font-size: 1rem;
            background: white;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
        }

        body.dark-mode .filter-select {
            background: #2d3748;
            border-color: #4a5568;
            color: white;
        }

        body.dark-mode .filter-select:focus {
            border-color: #63b3ed;
            box-shadow: 0 0 0 3px rgba(99, 179, 237, 0.1);
        }

        .filter-actions {
            display: flex;
            gap: 0.5rem;
            align-items: end;
        }

        .filter-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-btn.apply {
            background: var(--primary-color);
            color: white;
        }

        .filter-btn.apply:hover {
            background: #2e59d9;
            transform: translateY(-2px);
        }

        .filter-btn.reset {
            background: #6c757d;
            color: white;
        }

        .filter-btn.reset:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .active-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
            padding: 0.75rem;
            background: #f8f9fa;
            border-radius: var(--border-radius);
        }

        body.dark-mode .active-filters {
            background: #2d3748;
        }

        .filter-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.8rem;
            background: var(--primary-color);
            color: white;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .filter-tag .remove {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            padding: 0;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .filter-tag .remove:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Message Styles */
        .message {
            padding: 1rem;
            margin: 1rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 600;
            animation: slideIn 0.3s ease-out;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        body.dark-mode .message.success {
            background: #22543d;
            color: #9ae6b4;
            border-color: #2d5a42;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        body.dark-mode .message.error {
            background: #742a2a;
            color: #feb2b2;
            border-color: #823434;
        }

        .message.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        body.dark-mode .message.info {
            background: #1a4a52;
            color: #a8e6f1;
            border-color: #1f5a63;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .modal-content {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow);
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        body.dark-mode .modal-content {
            background: var(--dark-card);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .modal-header {
            border-bottom: 1px solid #4a5568;
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #6c757d;
            transition: color 0.3s;
        }

        .close-btn:hover {
            color: #dc3545;
        }

        body.dark-mode .close-btn {
            color: #a0aec0;
        }

        body.dark-mode .close-btn:hover {
            color: #feb2b2;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .form-input,
        .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e3e6f0;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
        }

        body.dark-mode .form-input,
        body.dark-mode .form-select {
            background: #2d3748;
            border-color: #4a5568;
            color: white;
        }

        body.dark-mode .form-input:focus,
        body.dark-mode .form-select:focus {
            border-color: #63b3ed;
            box-shadow: 0 0 0 3px rgba(99, 179, 237, 0.1);
        }

        /* Disabled Field Styles */
        .disabled-field {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
            opacity: 0.8;
            border: 1px solid #e3e6f0;
        }

        body.dark-mode .disabled-field {
            background-color: #4a5568;
            color: #a0aec0;
            border-color: #4a5568;
        }

        .info-text {
            color: #6c757d;
            font-size: 0.8rem;
            margin-top: 0.25rem;
            display: block;
            font-style: italic;
        }

        body.dark-mode .info-text {
            color: #a0aec0;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #e3e6f0;
        }

        body.dark-mode .form-actions {
            border-top: 1px solid #4a5568;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #2e59d9;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-warning {
            background: #ffc107;
            color: #212529;
        }

        .btn-warning:hover {
            background: #e0a800;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .btn-info:hover {
            background: #138496;
        }

        /* Action buttons in table */
        .action-cell {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .table-btn {
            padding: 0.4rem 0.8rem;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-weight: 500;
        }

        .table-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .table-btn.view {
            background: #17a2b8;
            color: white;
        }

        .table-btn.view:hover {
            background: #138496;
        }

        .table-btn.edit {
            background: #ffc107;
            color: #212529;
        }

        .table-btn.edit:hover {
            background: #e0a800;
        }

        .table-btn.delete {
            background: #dc3545;
            color: white;
        }

        .table-btn.delete:hover {
            background: #c82333;
        }

        .table-btn.contract {
            background: #6f42c1;
            color: white;
        }

        .table-btn.contract:hover {
            background: #5a2d91;
        }

        /* View modal styles */
        .employee-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .detail-group {
            margin-bottom: 1rem;
        }

        .detail-label {
            font-weight: 600;
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        body.dark-mode .detail-label {
            color: #a0aec0;
        }

        .detail-value {
            font-size: 1rem;
            margin-top: 0.25rem;
            font-weight: 500;
        }

        /* Salary Grade Badge */
        .salary-grade-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #b8dae2;
        }

        body.dark-mode .salary-grade-badge {
            background: #1a4a52;
            color: #a8e6f1;
            border-color: #1f5a63;
        }

        .salary-grade-badge.high {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        body.dark-mode .salary-grade-badge.high {
            background: #22543d;
            color: #9ae6b4;
            border-color: #2d5a42;
        }

        .salary-grade-badge.medium {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        body.dark-mode .salary-grade-badge.medium {
            background: #5c4c0a;
            color: #fef3b2;
            border-color: #6b5a0b;
        }

        .salary-grade-badge.low {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        body.dark-mode .salary-grade-badge.low {
            background: #742a2a;
            color: #feb2b2;
            border-color: #823434;
        }

        /* Theme Toggle */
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

        .theme-toggle-btn:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }

        body.dark-mode .theme-toggle-btn {
            background: #2d3748;
            border-color: #4a5568;
            color: white;
        }

        body.dark-mode .theme-toggle-btn:hover {
            background: #4a5568;
        }

        /* Main Content */
        .main-content {
            padding: 2rem;
            min-height: 100vh;
            background-color: var(--secondary-color);
            width: 100%;
        }

        body.dark-mode .main-content {
            background-color: var(--dark-bg);
        }

        /* Content Area */
        .content-area {
            width: 100%;
            min-height: 100%;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: fadeIn 0.5s ease-out;
        }

        body.dark-mode .content-area {
            background: var(--dark-card);
        }

        /* Page Header */
        .page-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e3e6f0;
            background: #f8f9fc;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        body.dark-mode .page-header {
            background: #2d3748;
            border-bottom: 1px solid #4a5568;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: #6c757d;
            font-size: 0.9rem;
        }

        body.dark-mode .page-subtitle {
            color: #a0aec0;
        }

        /* Action Buttons */
        .action-btn {
            padding: 10px 20px;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .action-btn.add {
            background-color: #28a745;
            color: white;
        }

        .action-btn.add:hover {
            background-color: #218838;
        }

        .action-btn.update {
            background-color: #ffc107;
            color: #212529;
        }

        .action-btn.update:hover {
            background-color: #e0a800;
        }

        .action-btn.view {
            background-color: #17a2b8;
            color: white;
        }

        .action-btn.view:hover {
            background-color: #138496;
        }

        .action-btn.delete {
            background-color: #dc3545;
            color: white;
        }

        .action-btn.delete:hover {
            background-color: #c82333;
        }

        /* Statistics Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            padding: 1.5rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary-color);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        body.dark-mode .stat-card {
            background: #2d3748;
        }

        .stat-card.primary {
            border-left-color: #4e73df;
        }

        .stat-card.success {
            border-left-color: #1cc88a;
        }

        .stat-card.warning {
            border-left-color: #f6c23e;
        }

        .stat-card.danger {
            border-left-color: #e74a3b;
        }

        .stat-card.info {
            border-left-color: #36b9cc;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        body.dark-mode .stat-label {
            color: #a0aec0;
        }

        /* Table Styles */
        .table-container {
            padding: 0 1.5rem 1.5rem;
        }

        .employees-table,
        .contracts-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        body.dark-mode .employees-table,
        body.dark-mode .contracts-table {
            background: #2d3748;
        }

        .employees-table th,
        .contracts-table th {
            background: #f8f9fc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #4e73df;
            border-bottom: 2px solid #e3e6f0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.8rem;
        }

        body.dark-mode .employees-table th,
        body.dark-mode .contracts-table th {
            background: #2d3748;
            color: #63b3ed;
            border-bottom: 2px solid #4a5568;
        }

        .employees-table td,
        .contracts-table td {
            padding: 1rem;
            border-bottom: 1px solid #e3e6f0;
            transition: background-color 0.3s;
        }

        body.dark-mode .employees-table td,
        body.dark-mode .contracts-table td {
            border-bottom: 1px solid #4a5568;
        }

        .employees-table tr:hover,
        .contracts-table tr:hover {
            background: #f8f9fc;
        }

        body.dark-mode .employees-table tr:hover,
        body.dark-mode .contracts-table tr:hover {
            background: #2d3748;
        }

        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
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
            background: #742a2a;
            color: #feb2b2;
        }

        .employment-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-regular {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        body.dark-mode .badge-regular {
            background: #22543d;
            color: #9ae6b4;
            border-color: #2d5a42;
        }

        .badge-probationary {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        body.dark-mode .badge-probationary {
            background: #5c4c0a;
            color: #fef3b2;
            border-color: #6b5a0b;
        }

        .badge-contract {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #b8dae2;
        }

        body.dark-mode .badge-contract {
            background: #1a4a52;
            color: #a8e6f1;
            border-color: #1f5a63;
        }

        .badge-project-based {
            background: #e2e3e5;
            color: #383d41;
            border: 1px solid #d6d8db;
        }

        body.dark-mode .badge-project-based {
            background: #4a5568;
            color: #e2e8f0;
            border-color: #718096;
        }

        .badge-seasonal {
            background: #d6d8f9;
            color: #464a6e;
            border: 1px solid #c1c4f1;
        }

        body.dark-mode .badge-seasonal {
            background: #2d3748;
            color: #b2b7ff;
            border-color: #4a5568;
        }

        .badge-intern {
            background: #cce7ff;
            color: #004085;
            border: 1px solid #b3d7ff;
        }

        body.dark-mode .badge-intern {
            background: #1a365d;
            color: #90cdf4;
            border-color: #2d3748;
        }

        .badge-trainee {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        body.dark-mode .badge-trainee {
            background: #5c4c0a;
            color: #fef3b2;
            border-color: #6b5a0b;
        }

        /* Contract Status Badges */
        .contract-status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .contract-active {
            background: #d4edda;
            color: #155724;
        }

        body.dark-mode .contract-active {
            background: #22543d;
            color: #9ae6b4;
        }

        .contract-expired {
            background: #f8d7da;
            color: #721c24;
        }

        body.dark-mode .contract-expired {
            background: #742a2a;
            color: #feb2b2;
        }

        .contract-renewed {
            background: #d1ecf1;
            color: #0c5460;
        }

        body.dark-mode .contract-renewed {
            background: #1a4a52;
            color: #a8e6f1;
        }

        .contract-terminated {
            background: #e2e3e5;
            color: #383d41;
        }

        body.dark-mode .contract-terminated {
            background: #4a5568;
            color: #e2e8f0;
        }

        /* Responsive */
        @media(max-width:768px) {
            .main-content {
                padding: 1rem;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .employees-table,
            .contracts-table {
                display: block;
                overflow-x: auto;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .action-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .action-buttons {
                width: 100%;
                justify-content: space-between;
            }

            .action-btn {
                flex: 1;
                justify-content: center;
            }

            .employee-details {
                grid-template-columns: 1fr;
            }

            .action-cell {
                flex-direction: column;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .filter-actions {
                justify-content: stretch;
            }

            .filter-btn {
                flex: 1;
                justify-content: center;
            }

            .tabs {
                flex-direction: column;
            }

            .tab {
                width: 100%;
                justify-content: center;
            }
        }

        @media(max-width:480px) {
            .main-content {
                padding: 0.8rem;
            }

            .page-header {
                padding: 1rem;
            }

            .stats-container,
            .table-container {
                padding: 1rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .modal-content {
                padding: 1rem;
                margin: 1rem;
            }

            .form-actions {
                flex-direction: column;
            }

            .filter-container {
                padding: 1rem;
            }

            .tabs-container {
                padding: 1rem;
            }

            .action-header {
                padding: 1rem;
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
            <!-- Messages -->
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <i class="fas fa-<?php
                                        echo $message_type === 'success' ? 'check-circle' : ($message_type === 'error' ? 'exclamation-circle' : 'info-circle');
                                        ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1 class="page-title">Employee & Contract Management System</h1>
                    <p class="page-subtitle">Manage employee information, contracts, and employment status</p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs-container">
                <div class="tabs">
                    <button class="tab active" data-tab="employees">
                        <i class="fas fa-users"></i> Employees
                    </button>
                    <button class="tab" data-tab="contracts">
                        <i class="fas fa-file-contract"></i> Contracts
                    </button>
                </div>
            </div>

            <!-- Employees Tab Content -->
            <div class="tab-content active" id="employees-tab">
                <!-- Action Header -->
                <div class="action-header">
                    <h3 class="action-title">Employee Management</h3>
                    <div class="action-buttons">
                        <button class="btn btn-info" onclick="exportEmployees()">
                            <i class="fas fa-download"></i> Export
                        </button>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="filter-container">
                    <form method="GET" action="" class="filter-form">
                        <div class="filter-group">
                            <label class="filter-label">Contract Status</label>
                            <select class="filter-select" name="employment_status">
                                <option value="">All Employment Types</option>
                                <option value="Regular" <?php echo $employment_status_filter === 'Regular' ? 'selected' : ''; ?>>Regular</option>
                                <option value="Probationary" <?php echo $employment_status_filter === 'Probationary' ? 'selected' : ''; ?>>Probationary</option>
                                <option value="Contract" <?php echo $employment_status_filter === 'Contract' ? 'selected' : ''; ?>>Contract</option>
                                <option value="Project-Based" <?php echo $employment_status_filter === 'Project-Based' ? 'selected' : ''; ?>>Project-Based</option>
                                <option value="Seasonal" <?php echo $employment_status_filter === 'Seasonal' ? 'selected' : ''; ?>>Seasonal</option>
                                <option value="Intern" <?php echo $employment_status_filter === 'Intern' ? 'selected' : ''; ?>>Intern</option>
                                <option value="Trainee" <?php echo $employment_status_filter === 'Trainee' ? 'selected' : ''; ?>>Trainee</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label">Employee Status</label>
                            <select class="filter-select" name="employee_status">
                                <option value="">All Statuses</option>
                                <option value="Active" <?php echo $employee_status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
                                <option value="Inactive" <?php echo $employee_status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label">Department</label>
                            <select class="filter-select" name="department">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo $department_filter === $dept ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-actions">
                            <button type="submit" class="filter-btn apply">
                                <i class="fas fa-filter"></i> Apply Filters
                            </button>
                            <a href="employment_info.php" class="filter-btn reset">
                                <i class="fas fa-times"></i> Reset
                            </a>
                        </div>
                    </form>

                    <!-- Active Filters Display -->
                    <?php if (!empty($employment_status_filter) || !empty($employee_status_filter) || !empty($department_filter)): ?>
                        <div class="active-filters">
                            <span style="font-weight: 600; margin-right: 0.5rem;">Active Filters:</span>
                            <?php if (!empty($employment_status_filter)): ?>
                                <span class="filter-tag">
                                    Employment: <?php echo $employment_status_filter; ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['employment_status' => ''])); ?>" class="remove">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($employee_status_filter)): ?>
                                <span class="filter-tag">
                                    Status: <?php echo $employee_status_filter; ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['employee_status' => ''])); ?>" class="remove">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($department_filter)): ?>
                                <span class="filter-tag">
                                    Department: <?php echo $department_filter; ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['department' => ''])); ?>" class="remove">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Statistics Cards - UPDATED: New employment status options -->
                <div class="stats-container">
                    <div class="stat-card primary">
                        <div class="stat-value"><?php echo $stats['total_employees']; ?></div>
                        <div class="stat-label">Total Employees</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-value"><?php echo $stats['active_employees']; ?></div>
                        <div class="stat-label">Active Employees</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-value"><?php echo $stats['regular']; ?></div>
                        <div class="stat-label">Regular Employees</div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-value">₱<?php echo number_format($stats['avg_salary'], 2); ?></div>
                        <div class="stat-label">Average Salary</div>
                    </div>
                </div>

                <!-- Employees Table -->
                <div class="table-container">
                    <table class="employees-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Position</th>
                                <th>Contract Status</th>
                                <th>Salary</th>
                                <th>Salary Grade</th>
                                <th>Hire Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($employees_with_grades)): ?>
                                <?php foreach ($employees_with_grades as $row): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td>
                                            <div class="employee-name"><?php echo htmlspecialchars($row['name']); ?></div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['department']); ?></td>
                                        <td><?php echo htmlspecialchars($row['job_title']); ?></td>
                                        <td>
                                            <?php
                                            $badge_class = '';
                                            $badge_icon = '';
                                            switch ($row['employment_status']) {
                                                case 'Regular':
                                                    $badge_class = 'badge-regular';
                                                    $badge_icon = 'user-check';
                                                    break;
                                                case 'Probationary':
                                                    $badge_class = 'badge-probationary';
                                                    $badge_icon = 'user-clock';
                                                    break;
                                                case 'Contract':
                                                    $badge_class = 'badge-contract';
                                                    $badge_icon = 'file-contract';
                                                    break;
                                                case 'Project-Based':
                                                    $badge_class = 'badge-project-based';
                                                    $badge_icon = 'project-diagram';
                                                    break;
                                                case 'Seasonal':
                                                    $badge_class = 'badge-seasonal';
                                                    $badge_icon = 'calendar-alt';
                                                    break;
                                                case 'Intern':
                                                    $badge_class = 'badge-intern';
                                                    $badge_icon = 'user-graduate';
                                                    break;
                                                case 'Trainee':
                                                    $badge_class = 'badge-trainee';
                                                    $badge_icon = 'user-graduate';
                                                    break;
                                            }
                                            ?>
                                            <span class="employment-badge <?php echo $badge_class; ?>">
                                                <i class="fas fa-<?php echo $badge_icon; ?>"></i>
                                                <?php echo $row['employment_status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong>₱<?php echo number_format($row['salary'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <?php
                                            $grade_class = 'salary-grade-badge';
                                            if ($row['salary_grade'] !== 'Not Assigned') {
                                                if (strpos($row['salary_grade'], 'SG-1') !== false || strpos($row['salary_grade'], 'SG-2') !== false || strpos($row['salary_grade'], 'SG-3') !== false) {
                                                    $grade_class .= ' low';
                                                } elseif (strpos($row['salary_grade'], 'SG-4') !== false || strpos($row['salary_grade'], 'SG-5') !== false || strpos($row['salary_grade'], 'SG-6') !== false) {
                                                    $grade_class .= ' medium';
                                                } else {
                                                    $grade_class .= ' high';
                                                }
                                            }
                                            ?>
                                            <span class="<?php echo $grade_class; ?>">
                                                <i class="fas fa-chart-line"></i>
                                                <?php echo $row['salary_grade']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($row['hire_date'])); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $row['status'] === 'Active' ? 'status-active' : 'status-inactive'; ?>">
                                                <i class="fas fa-<?php echo $row['status'] === 'Active' ? 'check-circle' : 'times-circle'; ?>"></i>
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </td>
                                        <td class="action-cell">
                                            <button class="table-btn view" onclick="viewEmployee(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <button class="table-btn edit" onclick="editEmployee(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="table-btn contract" onclick="addContractForEmployee(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-file-contract"></i> Contract
                                            </button>
                                            <button class="table-btn delete" onclick="deleteEmployee(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" style="text-align: center; padding: 2rem;">
                                        <i class="fas fa-users" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                        <p>
                                            <?php if (!empty($employment_status_filter) || !empty($employee_status_filter) || !empty($department_filter)): ?>
                                                No employees found matching the selected filters.
                                            <?php else: ?>
                                                No employees found. Add your first employee to get started.
                                            <?php endif; ?>
                                        </p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Contracts Tab Content -->
            <div class="tab-content" id="contracts-tab">
                <!-- Action Header -->
                <div class="action-header">
                    <h3 class="action-title">Contract Management</h3>
                    <div class="action-buttons">
                        <button class="btn btn-success" onclick="openAddContractModal()">
                            <i class="fas fa-file-contract"></i> Update Contract
                        </button>
                        <button class="btn btn-info" onclick="exportContracts()">
                            <i class="fas fa-download"></i> Export
                        </button>
                    </div>
                </div>

                <!-- Contract Statistics -->
                <div class="stats-container">
                    <div class="stat-card primary">
                        <div class="stat-value"><?php echo $contract_stats['total_contracts']; ?></div>
                        <div class="stat-label">Total Contracts</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-value"><?php echo $contract_stats['active_contracts']; ?></div>
                        <div class="stat-label">Active Contracts</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-value"><?php echo $contract_stats['expired_contracts']; ?></div>
                        <div class="stat-label">Expired Contracts</div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-value">₱<?php echo number_format($contract_stats['avg_contract_salary'], 2); ?></div>
                        <div class="stat-label">Avg Contract Salary</div>
                    </div>
                </div>

                <!-- Contracts Table -->
                <div class="table-container">
                    <table class="contracts-table">
                        <thead>
                            <tr>
                                <th>Contract ID</th>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Contract Type</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Salary</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($contracts_result->num_rows > 0): ?>
                                <?php while ($row = $contracts_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['employee_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['department']); ?></td>
                                        <td>
                                            <?php
                                            $badge_class = '';
                                            switch ($row['contract_type']) {
                                                case 'Regular':
                                                    $badge_class = 'badge-regular';
                                                    break;
                                                case 'Probationary':
                                                    $badge_class = 'badge-probationary';
                                                    break;
                                                case 'Contract':
                                                    $badge_class = 'badge-contract';
                                                    break;
                                                case 'Project-Based':
                                                    $badge_class = 'badge-project-based';
                                                    break;
                                                case 'Seasonal':
                                                    $badge_class = 'badge-seasonal';
                                                    break;
                                                case 'Intern':
                                                    $badge_class = 'badge-intern';
                                                    break;
                                                case 'Trainee':
                                                    $badge_class = 'badge-trainee';
                                                    break;
                                            }
                                            ?>
                                            <span class="employment-badge <?php echo $badge_class; ?>">
                                                <?php echo $row['contract_type']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($row['start_date'])); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($row['end_date'])); ?></td>
                                        <td>₱<?php echo number_format($row['salary'], 2); ?></td>
                                        <td>
                                            <?php
                                            $contract_badge_class = '';
                                            switch ($row['status']) {
                                                case 'Active':
                                                    $contract_badge_class = 'contract-active';
                                                    break;
                                                case 'Expired':
                                                    $contract_badge_class = 'contract-expired';
                                                    break;
                                                case 'Renewed':
                                                    $contract_badge_class = 'contract-renewed';
                                                    break;
                                                case 'Terminated':
                                                    $contract_badge_class = 'contract-terminated';
                                                    break;
                                            }
                                            ?>
                                            <span class="contract-status-badge <?php echo $contract_badge_class; ?>">
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </td>
                                        <td class="action-cell">
                                            <button class="table-btn edit" onclick="editContract(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="table-btn delete" onclick="deleteContract(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 2rem;">
                                        <i class="fas fa-file-contract" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                        <p>No contracts found. Add your first contract to get started.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Employee Modal - DEFAULT EMPLOYMENT STATUS SET TO "CONTRACT" -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add New Employee</h3>
                <button class="close-btn" onclick="closeAddModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-input" name="name" placeholder="Enter employee full name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Department</label>
                    <select class="form-select" name="department" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
                        <?php endforeach; ?>
                        <option value="Other">Other (Please specify)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Job Title</label>
                    <select class="form-select" name="job_title" required>
                        <option value="">Select Job Title</option>
                        <?php foreach ($job_titles as $title): ?>
                            <option value="<?php echo htmlspecialchars($title); ?>"><?php echo htmlspecialchars($title); ?></option>
                        <?php endforeach; ?>
                        <option value="Other">Other (Please specify)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Employment Status</label>
                    <select class="form-select" name="employment_status" required>
                        <option value="Contract" selected>Contract</option>
                        <option value="Regular">Regular</option>
                        <option value="Probationary">Probationary</option>
                        <option value="Project-Based">Project-Based</option>
                        <option value="Seasonal">Seasonal</option>
                        <option value="Intern">Intern</option>
                        <option value="Trainee">Trainee</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Salary</label>
                    <input type="number" class="form-input" name="salary" step="0.01" min="0" placeholder="Enter salary amount" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Hire Date</label>
                    <input type="date" class="form-input" name="hire_date" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" name="add_employee">
                        <i class="fas fa-plus"></i> Add Employee
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Employee Modal - EMPLOYMENT STATUS FIELD DISABLED -->
    <?php if ($employee_to_edit): ?>
        <div id="editModal" class="modal" style="display: flex;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Edit Employee</h3>
                    <button class="close-btn" onclick="closeEditModal()">&times;</button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="employee_id" value="<?php echo $employee_to_edit['id']; ?>">
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-input" name="name" value="<?php echo htmlspecialchars($employee_to_edit['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Department</label>
                        <select class="form-select" name="department" required>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo $dept == $employee_to_edit['department'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Job Title</label>
                        <select class="form-select" name="job_title" required>
                            <?php foreach ($job_titles as $title): ?>
                                <option value="<?php echo htmlspecialchars($title); ?>" <?php echo $title == $employee_to_edit['job_title'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Employment Status</label>
                        <input type="text" class="form-input disabled-field" value="<?php echo $employee_to_edit['employment_status']; ?>" readonly disabled>
                        <input type="hidden" name="employment_status" value="<?php echo $employee_to_edit['employment_status']; ?>">
                        <span class="info-text">
                            <i class="fas fa-info-circle"></i> Employment status cannot be changed
                        </span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Salary</label>
                        <input type="number" class="form-input" name="salary" step="0.01" min="0" value="<?php echo $employee_to_edit['salary']; ?>" required>
                        <?php if ($employee_to_edit['salary_grade'] !== 'Not Assigned'): ?>
                            <span class="info-text">
                                <i class="fas fa-chart-line"></i> Current Salary Grade: <?php echo $employee_to_edit['salary_grade']; ?> - <?php echo $employee_to_edit['salary_grade_name']; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Hire Date</label>
                        <input type="date" class="form-input" name="hire_date" value="<?php echo $employee_to_edit['hire_date']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="Active" <?php echo $employee_to_edit['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo $employee_to_edit['status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeEditModal()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" name="update_employee">
                            <i class="fas fa-save"></i> Update Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Delete Confirmation Modal -->
    <?php if ($employee_to_delete): ?>
        <div id="deleteModal" class="modal" style="display: flex;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Delete Employee</h3>
                    <button class="close-btn" onclick="closeDeleteModal()">&times;</button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="employee_id" value="<?php echo $employee_to_delete['id']; ?>">
                    <div class="form-group">
                        <div style="text-align: center; margin-bottom: 1.5rem;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #dc3545;"></i>
                        </div>
                        <p style="color: #dc3545; font-weight: 600; margin-bottom: 1rem; text-align: center;">
                            Are you sure you want to delete this employee?
                        </p>
                        <div class="employee-details">
                            <div class="detail-group">
                                <div class="detail-label">ID</div>
                                <div class="detail-value"><?php echo $employee_to_delete['id']; ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Name</div>
                                <div class="detail-value"><?php echo htmlspecialchars($employee_to_delete['name']); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Department</div>
                                <div class="detail-value"><?php echo htmlspecialchars($employee_to_delete['department']); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Position</div>
                                <div class="detail-value"><?php echo htmlspecialchars($employee_to_delete['job_title']); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Employment Status</div>
                                <div class="detail-value">
                                    <span class="employment-badge <?php
                                                                    switch ($employee_to_delete['employment_status']) {
                                                                        case 'Regular':
                                                                            echo 'badge-regular';
                                                                            break;
                                                                        case 'Probationary':
                                                                            echo 'badge-probationary';
                                                                            break;
                                                                        case 'Contract':
                                                                            echo 'badge-contract';
                                                                            break;
                                                                        case 'Project-Based':
                                                                            echo 'badge-project-based';
                                                                            break;
                                                                        case 'Seasonal':
                                                                            echo 'badge-seasonal';
                                                                            break;
                                                                        case 'Intern':
                                                                            echo 'badge-intern';
                                                                            break;
                                                                        case 'Trainee':
                                                                            echo 'badge-trainee';
                                                                            break;
                                                                    }
                                                                    ?>">
                                        <?php echo $employee_to_delete['employment_status']; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Salary</div>
                                <div class="detail-value">₱<?php echo number_format($employee_to_delete['salary'], 2); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Salary Grade</div>
                                <div class="detail-value">
                                    <span class="salary-grade-badge">
                                        <?php echo $employee_to_delete['salary_grade']; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-danger" name="delete_employee">
                            <i class="fas fa-trash"></i> Delete Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- View Employee Modal -->
    <?php if ($employee_to_view): ?>
        <div id="viewModal" class="modal" style="display: flex;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Employee Details</h3>
                    <button class="close-btn" onclick="closeViewModal()">&times;</button>
                </div>
                <div class="employee-details">
                    <div class="detail-group">
                        <div class="detail-label">Employee ID</div>
                        <div class="detail-value">#<?php echo $employee_to_view['id']; ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">Full Name</div>
                        <div class="detail-value"><?php echo htmlspecialchars($employee_to_view['name']); ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">Department</div>
                        <div class="detail-value"><?php echo htmlspecialchars($employee_to_view['department']); ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">Job Title</div>
                        <div class="detail-value"><?php echo htmlspecialchars($employee_to_view['job_title']); ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">Employment Status</div>
                        <div class="detail-value">
                            <span class="employment-badge <?php
                                                            switch ($employee_to_view['employment_status']) {
                                                                case 'Regular':
                                                                    echo 'badge-regular';
                                                                    break;
                                                                case 'Probationary':
                                                                    echo 'badge-probationary';
                                                                    break;
                                                                case 'Contract':
                                                                    echo 'badge-contract';
                                                                    break;
                                                                case 'Project-Based':
                                                                    echo 'badge-project-based';
                                                                    break;
                                                                case 'Seasonal':
                                                                    echo 'badge-seasonal';
                                                                    break;
                                                                case 'Intern':
                                                                    echo 'badge-intern';
                                                                    break;
                                                                case 'Trainee':
                                                                    echo 'badge-trainee';
                                                                    break;
                                                            }
                                                            ?>">
                                <i class="fas fa-<?php
                                                    echo $employee_to_view['employment_status'] === 'Regular' ? 'user-check' : ($employee_to_view['employment_status'] === 'Probationary' ? 'user-clock' : ($employee_to_view['employment_status'] === 'Contract' ? 'file-contract' : ($employee_to_view['employment_status'] === 'Project-Based' ? 'project-diagram' : ($employee_to_view['employment_status'] === 'Seasonal' ? 'calendar-alt' : 'user-graduate'))));
                                                    ?>"></i>
                                <?php echo $employee_to_view['employment_status']; ?>
                            </span>
                        </div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">Salary</div>
                        <div class="detail-value">
                            <strong>₱<?php echo number_format($employee_to_view['salary'], 2); ?></strong>
                        </div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">Salary Grade</div>
                        <div class="detail-value">
                            <span class="salary-grade-badge">
                                <i class="fas fa-chart-line"></i>
                                <?php echo $employee_to_view['salary_grade']; ?> - <?php echo $employee_to_view['salary_grade_name']; ?>
                            </span>
                        </div>
                    </div>
                    <?php if ($employee_to_view['salary_grade'] !== 'Not Assigned'): ?>
                        <div class="detail-group">
                            <div class="detail-label">Grade Range</div>
                            <div class="detail-value">
                                ₱<?php echo number_format($employee_to_view['grade_min_salary'], 2); ?> - ₱<?php echo number_format($employee_to_view['grade_max_salary'], 2); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="detail-group">
                        <div class="detail-label">Hire Date</div>
                        <div class="detail-value"><?php echo date('F j, Y', strtotime($employee_to_view['hire_date'])); ?></div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">Status</div>
                        <div class="detail-value">
                            <span class="status-badge <?php echo $employee_to_view['status'] === 'Active' ? 'status-active' : 'status-inactive'; ?>">
                                <i class="fas fa-<?php echo $employee_to_view['status'] === 'Active' ? 'check-circle' : 'times-circle'; ?>"></i>
                                <?php echo $employee_to_view['status']; ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeViewModal()">
                        <i class="fas fa-times"></i> Close
                    </button>
                    <button type="button" class="btn btn-warning" onclick="editEmployee(<?php echo $employee_to_view['id']; ?>)">
                        <i class="fas fa-edit"></i> Edit Employee
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Add Contract Modal -->
    <div id="addContractModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add New Contract</h3>
                <button class="close-btn" onclick="closeAddContractModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Employee</label>
                    <select class="form-select" name="employee_id" required>
                        <option value="">Select Employee</option>
                        <?php
                        // Reconnect to fetch active employees
                        include '../config/db.php';
                        $active_employees_sql = "SELECT id, name FROM employees WHERE status = 'Active' ORDER BY name";
                        $active_employees_result = $conn->query($active_employees_sql);
                        if ($active_employees_result->num_rows > 0) {
                            while ($employee = $active_employees_result->fetch_assoc()) {
                                echo "<option value='{$employee['id']}'>{$employee['name']}</option>";
                            }
                        }
                        $conn->close();
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Contract Type</label>
                    <select class="form-select" name="contract_type" required>
                        <option value="Regular">Regular</option>
                        <option value="Probationary">Probationary</option>
                        <option value="Contract" selected>Contract</option>
                        <option value="Project-Based">Project-Based</option>
                        <option value="Seasonal">Seasonal</option>
                        <option value="Intern">Intern</option>
                        <option value="Trainee">Trainee</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Start Date</label>
                    <input type="date" class="form-input" name="start_date" required>
                </div>
                <div class="form-group">
                    <label class="form-label">End Date</label>
                    <input type="date" class="form-input" name="end_date" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Salary</label>
                    <input type="number" class="form-input" name="salary" step="0.01" min="0" placeholder="Enter salary amount" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status" required>
                        <option value="Active" selected>Active</option>
                        <option value="Expired">Expired</option>
                        <option value="Renewed">Renewed</option>
                        <option value="Terminated">Terminated</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddContractModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-success" name="add_contract">
                        <i class="fas fa-plus"></i> Add Contract
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Contract Modal -->
    <?php if ($contract_to_edit): ?>
        <div id="editContractModal" class="modal" style="display: flex;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Edit Contract</h3>
                    <button class="close-btn" onclick="closeEditContractModal()">&times;</button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="contract_id" value="<?php echo $contract_to_edit['id']; ?>">
                    <div class="form-group">
                        <label class="form-label">Contract Type</label>
                        <select class="form-select" name="contract_type" required>
                            <option value="Regular" <?php echo $contract_to_edit['contract_type'] == 'Regular' ? 'selected' : ''; ?>>Regular</option>
                            <option value="Probationary" <?php echo $contract_to_edit['contract_type'] == 'Probationary' ? 'selected' : ''; ?>>Probationary</option>
                            <option value="Contract" <?php echo $contract_to_edit['contract_type'] == 'Contract' ? 'selected' : ''; ?>>Contract</option>
                            <option value="Project-Based" <?php echo $contract_to_edit['contract_type'] == 'Project-Based' ? 'selected' : ''; ?>>Project-Based</option>
                            <option value="Seasonal" <?php echo $contract_to_edit['contract_type'] == 'Seasonal' ? 'selected' : ''; ?>>Seasonal</option>
                            <option value="Intern" <?php echo $contract_to_edit['contract_type'] == 'Intern' ? 'selected' : ''; ?>>Intern</option>
                            <option value="Trainee" <?php echo $contract_to_edit['contract_type'] == 'Trainee' ? 'selected' : ''; ?>>Trainee</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Start Date</label>
                        <input type="date" class="form-input" name="start_date" value="<?php echo $contract_to_edit['start_date']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Date</label>
                        <input type="date" class="form-input" name="end_date" value="<?php echo $contract_to_edit['end_date']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Salary</label>
                        <input type="number" class="form-input" name="salary" step="0.01" min="0" value="<?php echo $contract_to_edit['salary']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="Active" <?php echo $contract_to_edit['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="Expired" <?php echo $contract_to_edit['status'] == 'Expired' ? 'selected' : ''; ?>>Expired</option>
                            <option value="Renewed" <?php echo $contract_to_edit['status'] == 'Renewed' ? 'selected' : ''; ?>>Renewed</option>
                            <option value="Terminated" <?php echo $contract_to_edit['status'] == 'Terminated' ? 'selected' : ''; ?>>Terminated</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeEditContractModal()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" name="update_contract">
                            <i class="fas fa-save"></i> Update Contract
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Delete Contract Confirmation Modal -->
    <?php if ($contract_to_delete): ?>
        <div id="deleteContractModal" class="modal" style="display: flex;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Delete Contract</h3>
                    <button class="close-btn" onclick="closeDeleteContractModal()">&times;</button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="contract_id" value="<?php echo $contract_to_delete['id']; ?>">
                    <div class="form-group">
                        <div style="text-align: center; margin-bottom: 1.5rem;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #dc3545;"></i>
                        </div>
                        <p style="color: #dc3545; font-weight: 600; margin-bottom: 1rem; text-align: center;">
                            Are you sure you want to delete this contract?
                        </p>
                        <div class="employee-details">
                            <div class="detail-group">
                                <div class="detail-label">Contract ID</div>
                                <div class="detail-value">#<?php echo $contract_to_delete['id']; ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Employee</div>
                                <div class="detail-value"><?php echo htmlspecialchars($contract_to_delete['employee_name']); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Contract Type</div>
                                <div class="detail-value">
                                    <span class="employment-badge <?php
                                                                    switch ($contract_to_delete['contract_type']) {
                                                                        case 'Regular':
                                                                            echo 'badge-regular';
                                                                            break;
                                                                        case 'Probationary':
                                                                            echo 'badge-probationary';
                                                                            break;
                                                                        case 'Contract':
                                                                            echo 'badge-contract';
                                                                            break;
                                                                        case 'Project-Based':
                                                                            echo 'badge-project-based';
                                                                            break;
                                                                        case 'Seasonal':
                                                                            echo 'badge-seasonal';
                                                                            break;
                                                                        case 'Intern':
                                                                            echo 'badge-intern';
                                                                            break;
                                                                        case 'Trainee':
                                                                            echo 'badge-trainee';
                                                                            break;
                                                                    }
                                                                    ?>">
                                        <?php echo $contract_to_delete['contract_type']; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Start Date</div>
                                <div class="detail-value"><?php echo date('F j, Y', strtotime($contract_to_delete['start_date'])); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">End Date</div>
                                <div class="detail-value"><?php echo date('F j, Y', strtotime($contract_to_delete['end_date'])); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Salary</div>
                                <div class="detail-value">₱<?php echo number_format($contract_to_delete['salary'], 2); ?></div>
                            </div>
                            <div class="detail-group">
                                <div class="detail-label">Status</div>
                                <div class="detail-value">
                                    <span class="contract-status-badge <?php
                                                                        switch ($contract_to_delete['status']) {
                                                                            case 'Active':
                                                                                echo 'contract-active';
                                                                                break;
                                                                            case 'Expired':
                                                                                echo 'contract-expired';
                                                                                break;
                                                                            case 'Renewed':
                                                                                echo 'contract-renewed';
                                                                                break;
                                                                            case 'Terminated':
                                                                                echo 'contract-terminated';
                                                                                break;
                                                                        }
                                                                        ?>">
                                        <?php echo $contract_to_delete['status']; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeDeleteContractModal()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-danger" name="delete_contract">
                            <i class="fas fa-trash"></i> Delete Contract
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <script>
        // Tab functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('.tab');
            const tabContents = document.querySelectorAll('.tab-content');

            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const targetTab = this.getAttribute('data-tab');

                    // Update active tab
                    tabs.forEach(t => t.classList.remove('active'));
                    this.classList.add('active');

                    // Show target tab content
                    tabContents.forEach(content => {
                        content.classList.remove('active');
                        if (content.id === `${targetTab}-tab`) {
                            content.classList.add('active');
                        }
                    });
                });
            });
        });

        // Modal functions
        function openAddModal() {
            document.getElementById('addModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function closeEditModal() {
            window.location.href = window.location.pathname;
        }

        function closeDeleteModal() {
            window.location.href = window.location.pathname;
        }

        function closeViewModal() {
            window.location.href = window.location.pathname;
        }

        function openAddContractModal() {
            document.getElementById('addContractModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeAddContractModal() {
            document.getElementById('addContractModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function closeEditContractModal() {
            window.location.href = window.location.pathname;
        }

        function closeDeleteContractModal() {
            window.location.href = window.location.pathname;
        }

        // Employee action functions
        function viewEmployee(employeeId) {
            window.location.href = '?view_id=' + employeeId;
        }

        function editEmployee(employeeId) {
            window.location.href = '?edit_id=' + employeeId;
        }

        function deleteEmployee(employeeId) {
            if (confirm('Are you sure you want to delete this employee?')) {
                window.location.href = '?delete_id=' + employeeId;
            }
        }

        function addContractForEmployee(employeeId) {
            // Set the employee in the contract form and open modal
            const employeeSelect = document.querySelector('#addContractModal select[name="employee_id"]');
            if (employeeSelect) {
                employeeSelect.value = employeeId;
            }
            openAddContractModal();
        }

        // Contract action functions
        function editContract(contractId) {
            window.location.href = '?edit_contract_id=' + contractId;
        }

        function deleteContract(contractId) {
            if (confirm('Are you sure you want to delete this contract?')) {
                window.location.href = '?delete_contract_id=' + contractId;
            }
        }

        // Export functions
        function exportEmployees() {
            alert('Exporting employee data... This would generate a CSV/Excel file in a real application.');
            // In a real application, this would redirect to an export script
            // window.location.href = 'export_employees.php';
        }

        function exportContracts() {
            alert('Exporting contract data... This would generate a CSV/Excel file in a real application.');
            // In a real application, this would redirect to an export script
            // window.location.href = 'export_contracts.php';
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    if (modal.id === 'editModal' || modal.id === 'deleteModal' || modal.id === 'viewModal' ||
                        modal.id === 'editContractModal' || modal.id === 'deleteContractModal') {
                        window.location.href = window.location.pathname;
                    } else {
                        modal.style.display = 'none';
                        document.body.style.overflow = 'auto';
                    }
                }
            });
        }

        // Close modals with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    if (modal.style.display === 'flex') {
                        if (modal.id === 'editModal' || modal.id === 'deleteModal' || modal.id === 'viewModal' ||
                            modal.id === 'editContractModal' || modal.id === 'deleteContractModal') {
                            window.location.href = window.location.pathname;
                        } else {
                            modal.style.display = 'none';
                            document.body.style.overflow = 'auto';
                        }
                    }
                });
            }
        });

        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                message.style.display = 'none';
            });
        }, 5000);

        // Enhance department and job title selects for "Other" option
        document.addEventListener('DOMContentLoaded', function() {
            const departmentSelect = document.querySelector('select[name="department"]');
            const jobTitleSelect = document.querySelector('select[name="job_title"]');

            function replaceWithInput(selectElement) {
                const input = document.createElement('input');
                input.type = 'text';
                input.name = selectElement.name;
                input.className = 'form-input';
                input.placeholder = 'Enter ' + (selectElement.name === 'department' ? 'department name' : 'job title');
                input.required = true;
                selectElement.parentNode.replaceChild(input, selectElement);
                input.focus();
            }

            if (departmentSelect) {
                departmentSelect.addEventListener('change', function() {
                    if (this.value === 'Other') {
                        replaceWithInput(this);
                    }
                });
            }

            if (jobTitleSelect) {
                jobTitleSelect.addEventListener('change', function() {
                    if (this.value === 'Other') {
                        replaceWithInput(this);
                    }
                });
            }

            // Add hover effects to table rows
            const tableRows = document.querySelectorAll('.employees-table tbody tr, .contracts-table tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                });
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });

        // Smooth scrolling for better UX
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>

</html>