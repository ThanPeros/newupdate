<?php
// benefits-hmo-management.php - Employee Benefits & HMO Management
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
    if (isset($_POST['add_provider'])) {
        addProvider($pdo, $_POST);
    } elseif (isset($_POST['update_provider'])) {
        updateProvider($pdo, $_POST);
    } elseif (isset($_POST['delete_provider'])) {
        deleteProvider($pdo, $_POST['id']);
    } elseif (isset($_POST['enroll_employee'])) {
        enrollEmployee($pdo, $_POST);
    } elseif (isset($_POST['update_enrollment'])) {
        updateEnrollment($pdo, $_POST);
    } elseif (isset($_POST['delete_enrollment'])) {
        deleteEnrollment($pdo, $_POST['id']);
    } elseif (isset($_POST['add_dependent'])) {
        addDependent($pdo, $_POST);
    } elseif (isset($_POST['update_dependent'])) {
        updateDependent($pdo, $_POST);
    } elseif (isset($_POST['delete_dependent'])) {
        deleteDependent($pdo, $_POST['id']);
    } elseif (isset($_POST['add_document'])) {
        addDocument($pdo, $_POST);
    } elseif (isset($_POST['delete_document'])) {
        deleteDocument($pdo, $_POST['id']);
    }
}

// Provider Management Functions
function addProvider($pdo, $data)
{
    $sql = "INSERT INTO providers (provider_name, provider_type, contact_person, email, phone, address, city, state, zip_code, country, website, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['provider_name'],
            $data['provider_type'],
            $data['contact_person'],
            $data['email'],
            $data['phone'],
            $data['address'],
            $data['city'],
            $data['state'],
            $data['zip_code'],
            $data['country'],
            $data['website'],
            $data['notes']
        ]);

        $_SESSION['success_message'] = "Provider added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding provider: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

function updateProvider($pdo, $data)
{
    $sql = "UPDATE providers SET provider_name=?, provider_type=?, contact_person=?, email=?, phone=?, address=?, city=?, state=?, zip_code=?, country=?, website=?, notes=? WHERE id=?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['provider_name'],
            $data['provider_type'],
            $data['contact_person'],
            $data['email'],
            $data['phone'],
            $data['address'],
            $data['city'],
            $data['state'],
            $data['zip_code'],
            $data['country'],
            $data['website'],
            $data['notes'],
            $data['id']
        ]);

        $_SESSION['success_message'] = "Provider updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating provider: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

function deleteProvider($pdo, $id)
{
    $sql = "DELETE FROM providers WHERE id = ?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);

        $_SESSION['success_message'] = "Provider deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting provider: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Employee Enrollment Functions
function enrollEmployee($pdo, $data)
{
    // Get employee details
    $employee_stmt = $pdo->prepare("SELECT name, department FROM employees WHERE id = ?");
    $employee_stmt->execute([$data['employee_id']]);
    $employee = $employee_stmt->fetch(PDO::FETCH_ASSOC);

    $sql = "INSERT INTO employee_enrollments (employee_id, employee_name, department, provider_id, plan_id, enrollment_date, status, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['employee_id'],
            $employee['name'],
            $employee['department'],
            $data['provider_id'],
            $data['plan_id'],
            $data['enrollment_date'],
            'Active',
            $data['notes']
        ]);

        $_SESSION['success_message'] = "Employee enrolled successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error enrolling employee: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

function updateEnrollment($pdo, $data)
{
    $sql = "UPDATE employee_enrollments SET provider_id=?, plan_id=?, enrollment_date=?, notes=? WHERE id=?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['provider_id'],
            $data['plan_id'],
            $data['enrollment_date'],
            $data['notes'],
            $data['id']
        ]);

        $_SESSION['success_message'] = "Enrollment updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating enrollment: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

function deleteEnrollment($pdo, $id)
{
    $sql = "DELETE FROM employee_enrollments WHERE id = ?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);

        $_SESSION['success_message'] = "Enrollment deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting enrollment: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Dependent Management Functions
function addDependent($pdo, $data)
{
    $sql = "INSERT INTO dependents (employee_id, name, relationship, age, included_in_plan, additional_cost, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['employee_id'],
            $data['name'],
            $data['relationship'],
            $data['age'],
            $data['included_in_plan'],
            $data['additional_cost'],
            'Active'
        ]);

        $_SESSION['success_message'] = "Dependent added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding dependent: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

function updateDependent($pdo, $data)
{
    $sql = "UPDATE dependents SET name=?, relationship=?, age=?, included_in_plan=?, additional_cost=? WHERE id=?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['name'],
            $data['relationship'],
            $data['age'],
            $data['included_in_plan'],
            $data['additional_cost'],
            $data['id']
        ]);

        $_SESSION['success_message'] = "Dependent updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating dependent: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

function deleteDependent($pdo, $id)
{
    $sql = "DELETE FROM dependents WHERE id = ?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);

        $_SESSION['success_message'] = "Dependent deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting dependent: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Document Management Functions
function addDocument($pdo, $data)
{
    $sql = "INSERT INTO benefit_documents (document_name, document_type, provider_id, description) 
            VALUES (?, ?, ?, ?)";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['document_name'],
            $data['document_type'],
            $data['provider_id'],
            $data['description']
        ]);

        $_SESSION['success_message'] = "Document added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding document: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

function deleteDocument($pdo, $id)
{
    $sql = "DELETE FROM benefit_documents WHERE id = ?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);

        $_SESSION['success_message'] = "Document deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting document: " . $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch data for display
$providers = [];
$plans = [];
$enrollments = [];
$dependents = [];
$documents = [];
$employees = [];

try {
    // Fetch providers
    $providers_stmt = $pdo->query("SELECT * FROM providers WHERE status = 'Active' ORDER BY provider_name");
    $providers = $providers_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch plans with provider names
    $plans_stmt = $pdo->query("
        SELECT p.*, pr.provider_name 
        FROM plans p 
        LEFT JOIN providers pr ON p.provider_id = pr.id 
        WHERE p.status = 'Active' 
        ORDER BY pr.provider_name, p.plan_name
    ");
    $plans = $plans_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch enrollments with details
    $enrollments_stmt = $pdo->query("
        SELECT ee.*, e.name as employee_name, e.department, pr.provider_name, pl.plan_name 
        FROM employee_enrollments ee 
        LEFT JOIN employees e ON ee.employee_id = e.id 
        LEFT JOIN providers pr ON ee.provider_id = pr.id 
        LEFT JOIN plans pl ON ee.plan_id = pl.id 
        ORDER BY e.name
    ");
    $enrollments = $enrollments_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch dependents with employee names
    $dependents_stmt = $pdo->query("
        SELECT d.*, e.name as employee_name 
        FROM dependents d 
        LEFT JOIN employees e ON d.employee_id = e.id 
        WHERE d.status = 'Active' 
        ORDER BY e.name, d.name
    ");
    $dependents = $dependents_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch documents with provider names
    $documents_stmt = $pdo->query("
        SELECT bd.*, pr.provider_name 
        FROM benefit_documents bd 
        LEFT JOIN providers pr ON bd.provider_id = pr.id 
        ORDER BY bd.document_type, bd.document_name
    ");
    $documents = $documents_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch active employees
    $employees_stmt = $pdo->query("SELECT id, name, department FROM employees WHERE status = 'Active' ORDER BY name");
    $employees = $employees_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle errors silently
}

// Get statistics for dashboard
$stats = [
    'total_providers' => count($providers),
    'total_plans' => count($plans),
    'total_enrollments' => count($enrollments),
    'total_dependents' => count($dependents),
    'total_documents' => count($documents)
];

// Get provider counts
$provider_counts = [];
foreach ($providers as $provider) {
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM employee_enrollments WHERE provider_id = ?");
    $count_stmt->execute([$provider['id']]);
    $count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    $provider_counts[$provider['provider_name']] = $count;
}

// Get dependent counts by provider
$dependent_counts = [];
foreach ($providers as $provider) {
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM dependents d 
        JOIN employee_enrollments ee ON d.employee_id = ee.employee_id 
        WHERE ee.provider_id = ? AND d.status = 'Active'
    ");
    $count_stmt->execute([$provider['id']]);
    $count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    $dependent_counts[$provider['provider_name']] = $count;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benefits & HMO Management | HR System</title>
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

        /* Tabs */
        .tabs-container {
            padding: 1.5rem;
        }

        .tabs {
            display: flex;
            border-bottom: 1px solid #e3e6f0;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        body.dark-mode .tabs {
            border-bottom: 1px solid #4a5568;
        }

        .tab {
            padding: 0.75rem 1.5rem;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: #6c757d;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .tab:hover {
            color: var(--primary-color);
        }

        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Print Styles */
        @media print {
            .no-print {
                display: none !important;
            }

            .main-content {
                padding: 0;
            }

            .content-area {
                box-shadow: none;
                border-radius: 0;
            }

            .page-header,
            .nav-container,
            .form-container,
            .theme-toggle-container {
                display: none;
            }

            .stats-container {
                padding: 1rem;
                grid-template-columns: repeat(4, 1fr);
            }

            .stat-card {
                box-shadow: none;
                border: 1px solid #e3e6f0;
            }

            .data-table {
                box-shadow: none;
                border: 1px solid #e3e6f0;
            }

            .tabs-container {
                padding: 0;
            }

            .tabs {
                display: none;
            }

            .tab-content {
                display: block !important;
            }

            .actions-cell {
                display: none;
            }

            body,
            body.dark-mode {
                background: white;
                color: black;
            }

            .stat-label {
                color: #6c757d;
            }
        }

        /* Print Report Button */
        .print-btn {
            background: var(--info-color);
            color: white;
        }

        .print-btn:hover {
            background: #2c9faf;
            transform: translateY(-1px);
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

            .search-filter-container {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box,
            .filter-box {
                min-width: auto;
            }

            .tabs {
                flex-direction: column;
            }

            .tab {
                border-bottom: 1px solid #e3e6f0;
                border-left: 3px solid transparent;
            }

            body.dark-mode .tab {
                border-bottom: 1px solid #4a5568;
            }

            .tab.active {
                border-left-color: var(--primary-color);
                border-bottom-color: #e3e6f0;
            }

            body.dark-mode .tab.active {
                border-bottom-color: #4a5568;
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

            .tabs-container {
                padding: 1rem;
            }
        }
    </style>
</head>

<body class="<?php echo $currentTheme === 'dark' ? 'dark-mode' : ''; ?>">
    <!-- Theme Toggle -->
    <div class="theme-toggle-container no-print">
        <a href="?toggle_theme=true" class="theme-toggle-btn">
            <i class="fas fa-<?php echo $currentTheme === 'dark' ? 'sun' : 'moon'; ?>"></i>
            <?php echo $currentTheme === 'dark' ? 'Light Mode' : 'Dark Mode'; ?>
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="content-area">
            <!-- Page Header -->
            <div class="page-header no-print">
                <h1 class="page-title">
                    <i class="fas fa-heartbeat"></i>
                    Benefits & HMO Management
                </h1>
                <p class="page-subtitle">Manage employee benefits, HMO providers, plans, and enrollments</p>
            </div>

            <!-- Navigation -->
            <div class="nav-container no-print">
                <nav class="nav-breadcrumb">
                    <a href="../hr-dashboard/index.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Benefits & HMO Management</span>
                </nav>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success no-print">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success_message']; ?>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error no-print">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error_message']; ?>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $stats['total_providers']; ?></div>
                    <div class="stat-label">Providers</div>
                    <i class="fas fa-building" style="float: right; color: #4e73df; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card success">
                    <div class="stat-value"><?php echo $stats['total_plans']; ?></div>
                    <div class="stat-label">Plans</div>
                    <i class="fas fa-file-medical" style="float: right; color: #1cc88a; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card info">
                    <div class="stat-value"><?php echo $stats['total_enrollments']; ?></div>
                    <div class="stat-label">Enrollments</div>
                    <i class="fas fa-users" style="float: right; color: #36b9cc; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card purple">
                    <div class="stat-value"><?php echo $stats['total_dependents']; ?></div>
                    <div class="stat-label">Dependents</div>
                    <i class="fas fa-user-friends" style="float: right; color: #6f42c1; font-size: 1.5rem;"></i>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <div class="tabs-container">
                <div class="tabs no-print">
                    <button class="tab active" data-tab="providers">Providers</button>
                    <button class="tab" data-tab="plans">Available Plans</button>
                    <button class="tab" data-tab="enrollments">Enrollments</button>
                    <button class="tab" data-tab="dependents">Dependents</button>
                    <button class="tab" data-tab="documents">Documents</button>
                    <button class="tab" data-tab="reports">Reports</button>
                </div>

                <!-- Providers Tab -->
                <div id="providers" class="tab-content active">
                    <!-- Add Provider Form -->
                    <div class="form-container no-print">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-plus-circle"></i>
                                <?php echo isset($_GET['edit_provider']) ? 'Edit Provider' : 'Add New Provider'; ?>
                            </h2>
                        </div>
                        <form method="POST" action="">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Provider Name *</label>
                                    <input type="text" name="provider_name" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['provider_name']);
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Provider Type *</label>
                                    <select name="provider_type" class="form-select" required>
                                        <option value="">Select Type</option>
                                        <option value="HMO" <?php
                                                            if (isset($_GET['edit_provider'])) {
                                                                foreach ($providers as $provider) {
                                                                    if ($provider['id'] == $_GET['edit_provider'] && $provider['provider_type'] === 'HMO') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            ?>>HMO</option>
                                        <option value="Insurance" <?php
                                                                    if (isset($_GET['edit_provider'])) {
                                                                        foreach ($providers as $provider) {
                                                                            if ($provider['id'] == $_GET['edit_provider'] && $provider['provider_type'] === 'Insurance') {
                                                                                echo 'selected';
                                                                                break;
                                                                            }
                                                                        }
                                                                    }
                                                                    ?>>Insurance</option>
                                        <option value="Dental" <?php
                                                                if (isset($_GET['edit_provider'])) {
                                                                    foreach ($providers as $provider) {
                                                                        if ($provider['id'] == $_GET['edit_provider'] && $provider['provider_type'] === 'Dental') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Dental</option>
                                        <option value="Vision" <?php
                                                                if (isset($_GET['edit_provider'])) {
                                                                    foreach ($providers as $provider) {
                                                                        if ($provider['id'] == $_GET['edit_provider'] && $provider['provider_type'] === 'Vision') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Vision</option>
                                        <option value="Retirement" <?php
                                                                    if (isset($_GET['edit_provider'])) {
                                                                        foreach ($providers as $provider) {
                                                                            if ($provider['id'] == $_GET['edit_provider'] && $provider['provider_type'] === 'Retirement') {
                                                                                echo 'selected';
                                                                                break;
                                                                            }
                                                                        }
                                                                    }
                                                                    ?>>Retirement</option>
                                        <option value="Other" <?php
                                                                if (isset($_GET['edit_provider'])) {
                                                                    foreach ($providers as $provider) {
                                                                        if ($provider['id'] == $_GET['edit_provider'] && $provider['provider_type'] === 'Other') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Contact Person</label>
                                    <input type="text" name="contact_person" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['contact_person'] ?? '');
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['email'] ?? '');
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['phone'] ?? '');
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Website</label>
                                    <input type="url" name="website" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['website'] ?? '');
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>">
                                </div>
                            </div>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Address</label>
                                    <input type="text" name="address" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['address'] ?? '');
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['city'] ?? '');
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">State</label>
                                    <input type="text" name="state" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['state'] ?? '');
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">ZIP Code</label>
                                    <input type="text" name="zip_code" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['zip_code'] ?? '');
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Country</label>
                                    <input type="text" name="country" class="form-input" value="Philippines"
                                        value="<?php
                                                if (isset($_GET['edit_provider'])) {
                                                    foreach ($providers as $provider) {
                                                        if ($provider['id'] == $_GET['edit_provider']) {
                                                            echo htmlspecialchars($provider['country'] ?? 'Philippines');
                                                            break;
                                                        }
                                                    }
                                                } else {
                                                    echo 'Philippines';
                                                }
                                                ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-textarea" rows="3" placeholder="Additional notes about the provider..."><?php
                                                                                                                                            if (isset($_GET['edit_provider'])) {
                                                                                                                                                foreach ($providers as $provider) {
                                                                                                                                                    if ($provider['id'] == $_GET['edit_provider']) {
                                                                                                                                                        echo htmlspecialchars($provider['notes'] ?? '');
                                                                                                                                                        break;
                                                                                                                                                    }
                                                                                                                                                }
                                                                                                                                            }
                                                                                                                                            ?></textarea>
                            </div>
                            <div class="form-actions">
                                <?php if (isset($_GET['edit_provider'])): ?>
                                    <input type="hidden" name="id" value="<?php echo $_GET['edit_provider']; ?>">
                                    <button type="submit" name="update_provider" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update Provider
                                    </button>
                                    <a href="benefits-hmo-management.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                <?php else: ?>
                                    <button type="submit" name="add_provider" class="btn btn-success">
                                        <i class="fas fa-plus"></i> Add Provider
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Providers Table -->
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Provider Name</th>
                                    <th>Type</th>
                                    <th>Contact Person</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Website</th>
                                    <th class="no-print">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($providers)): ?>
                                    <?php foreach ($providers as $provider): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($provider['provider_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($provider['provider_type']); ?></td>
                                            <td><?php echo htmlspecialchars($provider['contact_person'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($provider['email'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($provider['phone'] ?? 'N/A'); ?></td>
                                            <td>
                                                <?php if (!empty($provider['website'])): ?>
                                                    <a href="<?php echo htmlspecialchars($provider['website']); ?>" target="_blank">Visit</a>
                                                <?php else: ?>
                                                    N/A
                                                <?php endif; ?>
                                            </td>
                                            <td class="actions-cell no-print">
                                                <a href="?edit_provider=<?php echo $provider['id']; ?>" class="btn btn-warning btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this provider?');">
                                                    <input type="hidden" name="id" value="<?php echo $provider['id']; ?>">
                                                    <button type="submit" name="delete_provider" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 2rem;">
                                            <i class="fas fa-building" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                            <p>No providers found.</p>
                                            <p class="page-subtitle">Add your first provider using the form above.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Plans Tab -->
                <div id="plans" class="tab-content">
                    <!-- Plans Information -->
                    <div class="form-container">
                        <h2 class="form-title">
                            <i class="fas fa-file-medical"></i>
                            Available Provider Plans
                        </h2>
                        <p class="page-subtitle">These are the plans offered by our HMO and benefits providers. Contact providers directly for plan updates and modifications.</p>
                    </div>

                    <!-- Plans Table -->
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Plan Name</th>
                                    <th>Provider</th>
                                    <th>Annual Limit</th>
                                    <th>Room & Board</th>
                                    <th>Employee Premium</th>
                                    <th>Dependent Premium</th>
                                    <th class="no-print">Coverage Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($plans)): ?>
                                    <?php foreach ($plans as $plan): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($plan['plan_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($plan['provider_name']); ?></td>
                                            <td class="amount">
                                                <?php if (!empty($plan['annual_limit'])): ?>
                                                    ₱<?php echo number_format($plan['annual_limit'], 2); ?>
                                                <?php else: ?>
                                                    N/A
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($plan['room_board_type'] ?? 'N/A'); ?></td>
                                            <td class="amount">
                                                <?php if (!empty($plan['premium_employee'])): ?>
                                                    ₱<?php echo number_format($plan['premium_employee'], 2); ?>
                                                <?php else: ?>
                                                    N/A
                                                <?php endif; ?>
                                            </td>
                                            <td class="amount">
                                                <?php if (!empty($plan['premium_dependent'])): ?>
                                                    ₱<?php echo number_format($plan['premium_dependent'], 2); ?>
                                                <?php else: ?>
                                                    N/A
                                                <?php endif; ?>
                                            </td>
                                            <td class="actions-cell no-print">
                                                <button type="button" class="btn btn-info btn-sm" onclick="showPlanDetails(<?php echo $plan['id']; ?>)">
                                                    <i class="fas fa-eye"></i> View Details
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 2rem;">
                                            <i class="fas fa-file-medical" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                            <p>No plans found.</p>
                                            <p class="page-subtitle">Plans will appear here once providers are added and their plans are recorded.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Enrollments Tab -->
                <div id="enrollments" class="tab-content">
                    <!-- Add Enrollment Form -->
                    <div class="form-container no-print">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-plus-circle"></i>
                                <?php echo isset($_GET['edit_enrollment']) ? 'Edit Enrollment' : 'Enroll Employee'; ?>
                            </h2>
                        </div>
                        <form method="POST" action="">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Employee *</label>
                                    <select name="employee_id" class="form-select" required>
                                        <option value="">Select Employee</option>
                                        <?php foreach ($employees as $employee):
                                            $selected = '';
                                            if (isset($_GET['edit_enrollment'])) {
                                                foreach ($enrollments as $enrollment) {
                                                    if ($enrollment['id'] == $_GET['edit_enrollment'] && $enrollment['employee_id'] == $employee['id']) {
                                                        $selected = 'selected';
                                                        break;
                                                    }
                                                }
                                            }
                                        ?>
                                            <option value="<?php echo $employee['id']; ?>" <?php echo $selected; ?>>
                                                <?php echo htmlspecialchars($employee['name']); ?> (<?php echo htmlspecialchars($employee['department']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Provider *</label>
                                    <select name="provider_id" class="form-select" required id="provider_select">
                                        <option value="">Select Provider</option>
                                        <?php foreach ($providers as $provider):
                                            $selected = '';
                                            if (isset($_GET['edit_enrollment'])) {
                                                foreach ($enrollments as $enrollment) {
                                                    if ($enrollment['id'] == $_GET['edit_enrollment'] && $enrollment['provider_id'] == $provider['id']) {
                                                        $selected = 'selected';
                                                        break;
                                                    }
                                                }
                                            }
                                        ?>
                                            <option value="<?php echo $provider['id']; ?>" <?php echo $selected; ?>>
                                                <?php echo htmlspecialchars($provider['provider_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Plan *</label>
                                    <select name="plan_id" class="form-select" required id="plan_select">
                                        <option value="">Select Plan</option>
                                        <?php foreach ($plans as $plan):
                                            $selected = '';
                                            if (isset($_GET['edit_enrollment'])) {
                                                foreach ($enrollments as $enrollment) {
                                                    if ($enrollment['id'] == $_GET['edit_enrollment'] && $enrollment['plan_id'] == $plan['id']) {
                                                        $selected = 'selected';
                                                        break;
                                                    }
                                                }
                                            }
                                        ?>
                                            <option value="<?php echo $plan['id']; ?>" data-provider="<?php echo $plan['provider_id']; ?>" <?php echo $selected; ?>>
                                                <?php echo htmlspecialchars($plan['plan_name']); ?> - <?php echo htmlspecialchars($plan['provider_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Enrollment Date *</label>
                                    <input type="date" name="enrollment_date" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_enrollment'])) {
                                                    foreach ($enrollments as $enrollment) {
                                                        if ($enrollment['id'] == $_GET['edit_enrollment']) {
                                                            echo htmlspecialchars($enrollment['enrollment_date']);
                                                            break;
                                                        }
                                                    }
                                                } else {
                                                    echo date('Y-m-d');
                                                }
                                                ?>" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-textarea" rows="3" placeholder="Additional notes about this enrollment..."><?php
                                                                                                                                                if (isset($_GET['edit_enrollment'])) {
                                                                                                                                                    foreach ($enrollments as $enrollment) {
                                                                                                                                                        if ($enrollment['id'] == $_GET['edit_enrollment']) {
                                                                                                                                                            echo htmlspecialchars($enrollment['notes'] ?? '');
                                                                                                                                                            break;
                                                                                                                                                        }
                                                                                                                                                    }
                                                                                                                                                }
                                                                                                                                                ?></textarea>
                            </div>
                            <div class="form-actions">
                                <?php if (isset($_GET['edit_enrollment'])): ?>
                                    <input type="hidden" name="id" value="<?php echo $_GET['edit_enrollment']; ?>">
                                    <button type="submit" name="update_enrollment" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update Enrollment
                                    </button>
                                    <a href="benefits-hmo-management.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                <?php else: ?>
                                    <button type="submit" name="enroll_employee" class="btn btn-success">
                                        <i class="fas fa-user-plus"></i> Enroll Employee
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Enrollments Table -->
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Employee Name</th>
                                    <th>Department</th>
                                    <th>Provider</th>
                                    <th>Plan</th>
                                    <th>Enrollment Date</th>
                                    <th>Status</th>
                                    <th class="no-print">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($enrollments)): ?>
                                    <?php foreach ($enrollments as $enrollment): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($enrollment['employee_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($enrollment['department']); ?></td>
                                            <td><?php echo htmlspecialchars($enrollment['provider_name']); ?></td>
                                            <td><?php echo htmlspecialchars($enrollment['plan_name']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($enrollment['enrollment_date'])); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($enrollment['status']); ?>">
                                                    <?php echo htmlspecialchars($enrollment['status']); ?>
                                                </span>
                                            </td>
                                            <td class="actions-cell no-print">
                                                <a href="?edit_enrollment=<?php echo $enrollment['id']; ?>" class="btn btn-warning btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this enrollment?');">
                                                    <input type="hidden" name="id" value="<?php echo $enrollment['id']; ?>">
                                                    <button type="submit" name="delete_enrollment" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 2rem;">
                                            <i class="fas fa-users" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                            <p>No enrollments found.</p>
                                            <p class="page-subtitle">Enroll your first employee using the form above.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Dependents Tab -->
                <div id="dependents" class="tab-content">
                    <!-- Add Dependent Form -->
                    <div class="form-container no-print">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-plus-circle"></i>
                                <?php echo isset($_GET['edit_dependent']) ? 'Edit Dependent' : 'Add Dependent'; ?>
                            </h2>
                        </div>
                        <form method="POST" action="">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Employee *</label>
                                    <select name="employee_id" class="form-select" required>
                                        <option value="">Select Employee</option>
                                        <?php foreach ($employees as $employee):
                                            $selected = '';
                                            if (isset($_GET['edit_dependent'])) {
                                                foreach ($dependents as $dependent) {
                                                    if ($dependent['id'] == $_GET['edit_dependent'] && $dependent['employee_id'] == $employee['id']) {
                                                        $selected = 'selected';
                                                        break;
                                                    }
                                                }
                                            }
                                        ?>
                                            <option value="<?php echo $employee['id']; ?>" <?php echo $selected; ?>>
                                                <?php echo htmlspecialchars($employee['name']); ?> (<?php echo htmlspecialchars($employee['department']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Dependent Name *</label>
                                    <input type="text" name="name" class="form-input"
                                        value="<?php
                                                if (isset($_GET['edit_dependent'])) {
                                                    foreach ($dependents as $dependent) {
                                                        if ($dependent['id'] == $_GET['edit_dependent']) {
                                                            echo htmlspecialchars($dependent['name']);
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Relationship *</label>
                                    <select name="relationship" class="form-select" required>
                                        <option value="">Select Relationship</option>
                                        <option value="Spouse" <?php
                                                                if (isset($_GET['edit_dependent'])) {
                                                                    foreach ($dependents as $dependent) {
                                                                        if ($dependent['id'] == $_GET['edit_dependent'] && $dependent['relationship'] === 'Spouse') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Spouse</option>
                                        <option value="Child" <?php
                                                                if (isset($_GET['edit_dependent'])) {
                                                                    foreach ($dependents as $dependent) {
                                                                        if ($dependent['id'] == $_GET['edit_dependent'] && $dependent['relationship'] === 'Child') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Child</option>
                                        <option value="Parent" <?php
                                                                if (isset($_GET['edit_dependent'])) {
                                                                    foreach ($dependents as $dependent) {
                                                                        if ($dependent['id'] == $_GET['edit_dependent'] && $dependent['relationship'] === 'Parent') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Parent</option>
                                        <option value="Other" <?php
                                                                if (isset($_GET['edit_dependent'])) {
                                                                    foreach ($dependents as $dependent) {
                                                                        if ($dependent['id'] == $_GET['edit_dependent'] && $dependent['relationship'] === 'Other') {
                                                                            echo 'selected';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                ?>>Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Age</label>
                                    <input type="number" name="age" class="form-input" min="0" max="120"
                                        value="<?php
                                                if (isset($_GET['edit_dependent'])) {
                                                    foreach ($dependents as $dependent) {
                                                        if ($dependent['id'] == $_GET['edit_dependent']) {
                                                            echo htmlspecialchars($dependent['age'] ?? '');
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Included in Plan</label>
                                    <select name="included_in_plan" class="form-select" required>
                                        <option value="1" <?php
                                                            if (isset($_GET['edit_dependent'])) {
                                                                foreach ($dependents as $dependent) {
                                                                    if ($dependent['id'] == $_GET['edit_dependent'] && $dependent['included_in_plan'] == 1) {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                            } else {
                                                                echo 'selected';
                                                            }
                                                            ?>>Yes</option>
                                        <option value="0" <?php
                                                            if (isset($_GET['edit_dependent'])) {
                                                                foreach ($dependents as $dependent) {
                                                                    if ($dependent['id'] == $_GET['edit_dependent'] && $dependent['included_in_plan'] == 0) {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            ?>>No</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Additional Cost (₱)</label>
                                    <input type="number" name="additional_cost" class="form-input" step="0.01" min="0"
                                        value="<?php
                                                if (isset($_GET['edit_dependent'])) {
                                                    foreach ($dependents as $dependent) {
                                                        if ($dependent['id'] == $_GET['edit_dependent']) {
                                                            echo htmlspecialchars($dependent['additional_cost'] ?? '0');
                                                            break;
                                                        }
                                                    }
                                                } else {
                                                    echo '0';
                                                }
                                                ?>">
                                </div>
                            </div>
                            <div class="form-actions">
                                <?php if (isset($_GET['edit_dependent'])): ?>
                                    <input type="hidden" name="id" value="<?php echo $_GET['edit_dependent']; ?>">
                                    <button type="submit" name="update_dependent" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update Dependent
                                    </button>
                                    <a href="benefits-hmo-management.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                <?php else: ?>
                                    <button type="submit" name="add_dependent" class="btn btn-success">
                                        <i class="fas fa-plus"></i> Add Dependent
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Dependents Table -->
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Dependent Name</th>
                                    <th>Employee</th>
                                    <th>Relationship</th>
                                    <th>Age</th>
                                    <th>Included in Plan</th>
                                    <th>Additional Cost</th>
                                    <th class="no-print">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($dependents)): ?>
                                    <?php foreach ($dependents as $dependent): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($dependent['name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($dependent['employee_name']); ?></td>
                                            <td><?php echo htmlspecialchars($dependent['relationship']); ?></td>
                                            <td><?php echo htmlspecialchars($dependent['age'] ?? 'N/A'); ?></td>
                                            <td>
                                                <?php if ($dependent['included_in_plan']): ?>
                                                    <span class="status-badge status-active">Yes</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-inactive">No</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="amount">₱<?php echo number_format($dependent['additional_cost'], 2); ?></td>
                                            <td class="actions-cell no-print">
                                                <a href="?edit_dependent=<?php echo $dependent['id']; ?>" class="btn btn-warning btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this dependent?');">
                                                    <input type="hidden" name="id" value="<?php echo $dependent['id']; ?>">
                                                    <button type="submit" name="delete_dependent" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 2rem;">
                                            <i class="fas fa-user-friends" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                            <p>No dependents found.</p>
                                            <p class="page-subtitle">Add your first dependent using the form above.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Documents Tab -->
                <div id="documents" class="tab-content">
                    <!-- Add Document Form -->
                    <div class="form-container no-print">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-plus-circle"></i>
                                Add Document
                            </h2>
                        </div>
                        <form method="POST" action="">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Document Name *</label>
                                    <input type="text" name="document_name" class="form-input" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Document Type *</label>
                                    <select name="document_type" class="form-select" required>
                                        <option value="">Select Type</option>
                                        <option value="Plan Booklet">Plan Booklet</option>
                                        <option value="Hospital List">Hospital List</option>
                                        <option value="Guidelines">Guidelines</option>
                                        <option value="Handbook">Handbook</option>
                                        <option value="Policy">Policy</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Provider</label>
                                    <select name="provider_id" class="form-select">
                                        <option value="">Select Provider (Optional)</option>
                                        <?php foreach ($providers as $provider): ?>
                                            <option value="<?php echo $provider['id']; ?>">
                                                <?php echo htmlspecialchars($provider['provider_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-textarea" rows="3" placeholder="Document description..."></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="submit" name="add_document" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Add Document
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Documents Table -->
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Document Name</th>
                                    <th>Type</th>
                                    <th>Provider</th>
                                    <th>Description</th>
                                    <th>Uploaded</th>
                                    <th class="no-print">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($documents)): ?>
                                    <?php foreach ($documents as $document): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($document['document_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($document['document_type']); ?></td>
                                            <td><?php echo htmlspecialchars($document['provider_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($document['description'] ?? 'N/A'); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($document['uploaded_at'])); ?></td>
                                            <td class="actions-cell no-print">
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this document?');">
                                                    <input type="hidden" name="id" value="<?php echo $document['id']; ?>">
                                                    <button type="submit" name="delete_document" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 2rem;">
                                            <i class="fas fa-file-alt" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                            <p>No documents found.</p>
                                            <p class="page-subtitle">Add your first document using the form above.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Reports Tab -->
                <div id="reports" class="tab-content">
                    <div class="form-container no-print">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-chart-bar"></i>
                                Benefits & HMO Reports
                            </h2>
                            <button onclick="window.print()" class="btn print-btn">
                                <i class="fas fa-print"></i> Print Report
                            </button>
                        </div>
                        <p>Generate printable reports of benefits enrollment and provider utilization.</p>
                    </div>

                    <div class="stats-container">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $stats['total_enrollments']; ?></div>
                            <div class="stat-label">Total Employees with HMO</div>
                            <i class="fas fa-users" style="float: right; color: #4e73df; font-size: 1.5rem;"></i>
                        </div>
                        <div class="stat-card success">
                            <div class="stat-value"><?php echo $stats['total_dependents']; ?></div>
                            <div class="stat-label">Total Dependents</div>
                            <i class="fas fa-user-friends" style="float: right; color: #1cc88a; font-size: 1.5rem;"></i>
                        </div>
                        <div class="stat-card info">
                            <div class="stat-value"><?php echo $stats['total_providers']; ?></div>
                            <div class="stat-label">Active Providers</div>
                            <i class="fas fa-building" style="float: right; color: #36b9cc; font-size: 1.5rem;"></i>
                        </div>
                        <div class="stat-card purple">
                            <div class="stat-value"><?php echo $stats['total_plans']; ?></div>
                            <div class="stat-label">Available Plans</div>
                            <i class="fas fa-file-medical" style="float: right; color: #6f42c1; font-size: 1.5rem;"></i>
                        </div>
                    </div>

                    <div class="form-container">
                        <h2 class="form-title">
                            <i class="fas fa-chart-pie"></i>
                            Enrollment by Provider
                        </h2>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Provider</th>
                                    <th>Employee Count</th>
                                    <th>Dependent Count</th>
                                    <th>Total Coverage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($providers)): ?>
                                    <?php foreach ($providers as $provider): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($provider['provider_name']); ?></strong></td>
                                            <td><?php echo $provider_counts[$provider['provider_name']] ?? 0; ?></td>
                                            <td><?php echo $dependent_counts[$provider['provider_name']] ?? 0; ?></td>
                                            <td><strong><?php echo ($provider_counts[$provider['provider_name']] ?? 0) + ($dependent_counts[$provider['provider_name']] ?? 0); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; padding: 2rem;">
                                            <i class="fas fa-chart-bar" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                            <p>No provider data available.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="form-container">
                        <h2 class="form-title">
                            <i class="fas fa-list"></i>
                            Employee Enrollment List
                        </h2>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Employee Name</th>
                                    <th>Department</th>
                                    <th>Provider</th>
                                    <th>Plan</th>
                                    <th>Enrollment Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($enrollments)): ?>
                                    <?php foreach ($enrollments as $enrollment): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($enrollment['employee_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($enrollment['department']); ?></td>
                                            <td><?php echo htmlspecialchars($enrollment['provider_name']); ?></td>
                                            <td><?php echo htmlspecialchars($enrollment['plan_name']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($enrollment['enrollment_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 2rem;">
                                            <i class="fas fa-users" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                            <p>No enrollment data available.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="form-container">
                        <h2 class="form-title">
                            <i class="fas fa-user-friends"></i>
                            Dependent List
                        </h2>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Dependent Name</th>
                                    <th>Employee</th>
                                    <th>Relationship</th>
                                    <th>Age</th>
                                    <th>Included in Plan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($dependents)): ?>
                                    <?php foreach ($dependents as $dependent): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($dependent['name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($dependent['employee_name']); ?></td>
                                            <td><?php echo htmlspecialchars($dependent['relationship']); ?></td>
                                            <td><?php echo htmlspecialchars($dependent['age'] ?? 'N/A'); ?></td>
                                            <td>
                                                <?php if ($dependent['included_in_plan']): ?>
                                                    <span class="status-badge status-active">Yes</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-inactive">No</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 2rem;">
                                            <i class="fas fa-user-friends" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                            <p>No dependent data available.</p>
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

    <!-- Plan Details Modal -->
    <div id="planDetailsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 2rem; border-radius: var(--border-radius); max-width: 800px; width: 90%; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="margin: 0;" id="modalPlanName">Plan Details</h3>
                <button onclick="closePlanDetails()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div id="planDetailsContent">
                <!-- Plan details will be loaded here -->
            </div>
            <div style="margin-top: 1.5rem; text-align: right;">
                <button onclick="closePlanDetails()" class="btn btn-secondary">Close</button>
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

            // Plan filtering based on provider selection
            const providerSelect = document.getElementById('provider_select');
            const planSelect = document.getElementById('plan_select');

            if (providerSelect && planSelect) {
                providerSelect.addEventListener('change', function() {
                    const providerId = this.value;
                    const planOptions = planSelect.querySelectorAll('option');

                    // Show all options if no provider is selected
                    if (!providerId) {
                        planOptions.forEach(option => {
                            option.style.display = '';
                        });
                        return;
                    }

                    // Show only plans for the selected provider
                    planOptions.forEach(option => {
                        if (option.value === '' || option.getAttribute('data-provider') === providerId) {
                            option.style.display = '';
                        } else {
                            option.style.display = 'none';
                        }
                    });

                    // Reset plan selection if the current selection doesn't match the provider
                    const selectedPlanProvider = planSelect.options[planSelect.selectedIndex]?.getAttribute('data-provider');
                    if (selectedPlanProvider && selectedPlanProvider !== providerId) {
                        planSelect.value = '';
                    }
                });

                // Trigger change event on page load if a provider is already selected
                if (providerSelect.value) {
                    providerSelect.dispatchEvent(new Event('change'));
                }
            }
        });

        // Plan details modal functions
        function showPlanDetails(planId) {
            // In a real implementation, you would fetch plan details via AJAX
            // For now, we'll use the existing plan data
            const plans = <?php echo json_encode($plans); ?>;
            const plan = plans.find(p => p.id == planId);

            if (plan) {
                document.getElementById('modalPlanName').textContent = plan.plan_name + ' - ' + plan.provider_name;

                let content = `
                    <div style="margin-bottom: 1rem;">
                        <strong>Provider:</strong> ${plan.provider_name}
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong>Annual Limit:</strong> ${plan.annual_limit ? '₱' + parseFloat(plan.annual_limit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : 'N/A'}
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong>Room & Board:</strong> ${plan.room_board_type || 'N/A'}
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong>Employee Premium:</strong> ${plan.premium_employee ? '₱' + parseFloat(plan.premium_employee).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : 'N/A'}
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong>Dependent Premium:</strong> ${plan.premium_dependent ? '₱' + parseFloat(plan.premium_dependent).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : 'N/A'}
                    </div>
                `;

                if (plan.coverage_outpatient) {
                    content += `
                        <div style="margin-bottom: 1rem;">
                            <strong>Outpatient Coverage:</strong>
                            <div style="margin-top: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 0.25rem;">${plan.coverage_outpatient}</div>
                        </div>
                    `;
                }

                if (plan.coverage_inpatient) {
                    content += `
                        <div style="margin-bottom: 1rem;">
                            <strong>Inpatient Coverage:</strong>
                            <div style="margin-top: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 0.25rem;">${plan.coverage_inpatient}</div>
                        </div>
                    `;
                }

                if (plan.coverage_emergency) {
                    content += `
                        <div style="margin-bottom: 1rem;">
                            <strong>Emergency Coverage:</strong>
                            <div style="margin-top: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 0.25rem;">${plan.coverage_emergency}</div>
                        </div>
                    `;
                }

                if (plan.coverage_dental) {
                    content += `
                        <div style="margin-bottom: 1rem;">
                            <strong>Dental Coverage:</strong>
                            <div style="margin-top: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 0.25rem;">${plan.coverage_dental}</div>
                        </div>
                    `;
                }

                if (plan.coverage_vision) {
                    content += `
                        <div style="margin-bottom: 1rem;">
                            <strong>Vision Coverage:</strong>
                            <div style="margin-top: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 0.25rem;">${plan.coverage_vision}</div>
                        </div>
                    `;
                }

                if (plan.addon_benefits) {
                    content += `
                        <div style="margin-bottom: 1rem;">
                            <strong>Add-on Benefits:</strong>
                            <div style="margin-top: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 0.25rem;">${plan.addon_benefits}</div>
                        </div>
                    `;
                }

                if (plan.exclusions) {
                    content += `
                        <div style="margin-bottom: 1rem;">
                            <strong>Exclusions:</strong>
                            <div style="margin-top: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 0.25rem;">${plan.exclusions}</div>
                        </div>
                    `;
                }

                document.getElementById('planDetailsContent').innerHTML = content;
                document.getElementById('planDetailsModal').style.display = 'flex';
            }
        }

        function closePlanDetails() {
            document.getElementById('planDetailsModal').style.display = 'none';
        }
    </script>
</body>

</html>
<?php ob_end_flush(); ?>