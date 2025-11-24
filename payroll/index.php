<?php
// payroll-management.php - Fixed Payroll Management System with Direct Print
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
    if (isset($_POST['add_payroll'])) {
        addPayrollRecord($pdo, $_POST);
    } elseif (isset($_POST['update_payroll'])) {
        updatePayrollRecord($pdo, $_POST);
    } elseif (isset($_POST['delete_payroll'])) {
        deletePayrollRecord($pdo, $_POST['id']);
    } elseif (isset($_POST['process_payroll'])) {
        processPayroll($pdo, $_POST);
    } elseif (isset($_POST['print_payslip'])) {
        printPayslip($pdo, $_POST);
    } elseif (isset($_POST['create_budget'])) {
        createBudget($pdo, $_POST);
    }
}

// Create Budget (Automatically submits for financial approval)
function createBudget($pdo, $data)
{
    $budgetName = $data['budget_name'];
    $budgetAmount = $data['budget_amount'];
    $payPeriodStart = $data['pay_period_start'];
    $payPeriodEnd = $data['pay_period_end'];

    $sql = "
        INSERT INTO payroll_budget (
            budget_name, budget_amount, remaining_amount, pay_period_start, pay_period_end, status
        ) VALUES (?, ?, ?, ?, ?, 'For Approval')
    ";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $budgetName,
            $budgetAmount,
            $budgetAmount, // Initially, remaining amount equals budget amount
            $payPeriodStart,
            $payPeriodEnd
        ]);

        $_SESSION['success_message'] = "Payroll budget created successfully! Submitted for financial approval.";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error creating budget: " . $e->getMessage();
    }

    header('Location: index.php');
    exit;
}

// Check if budget is available for payroll
function checkBudgetAvailability($pdo, $payPeriodStart, $payPeriodEnd, $requiredAmount)
{
    $sql = "SELECT * FROM payroll_budget 
            WHERE pay_period_start = ? AND pay_period_end = ? AND status = 'Approved' 
            AND remaining_amount >= ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$payPeriodStart, $payPeriodEnd, $requiredAmount]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Allocate budget for payroll
function allocateBudget($pdo, $budgetId, $amount)
{
    $sql = "UPDATE payroll_budget 
            SET allocated_amount = allocated_amount + ?, 
                remaining_amount = remaining_amount - ? 
            WHERE id = ? AND remaining_amount >= ?";

    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$amount, $amount, $budgetId, $amount]);
}

// Get Employee Data function - Simplified without contract data
function getEmployeeData($pdo, $employeeId)
{
    // Get employee data from employees table with correct column names
    $sql = "SELECT id, name, department, job_title as position, employment_status, salary 
            FROM employees 
            WHERE id = ? AND status = 'Active'";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$employeeId]);
    $employeeData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$employeeData) {
        return false; // Employee not found or not active
    }

    return $employeeData;
}

// Add Payroll Record - Simplified without contract data
function addPayrollRecord($pdo, $data)
{
    // Calculate all values based on employee data
    $employeeData = getEmployeeData($pdo, $data['employee_id']);

    if (!$employeeData) {
        $_SESSION['error_message'] = "Employee not found or not active!";
        header('Location: index.php');
        exit;
    }

    $calculations = calculatePayroll($employeeData, $data);

    // Check budget availability before adding payroll
    $payPeriodStart = $data['pay_period_start'];
    $payPeriodEnd = $data['pay_period_end'];
    $netPay = $calculations['net_pay'];

    $availableBudget = checkBudgetAvailability($pdo, $payPeriodStart, $payPeriodEnd, $netPay);

    if (!$availableBudget) {
        $_SESSION['error_message'] = "Insufficient budget for this payroll period! Required: ₱" . number_format($netPay, 2);
        header('Location: index.php');
        exit;
    }

    $sql = "
        INSERT INTO payroll_records (
            employee_id, employee_name, department, pay_period_start, pay_period_end, 
            basic_salary, overtime_hours, overtime_pay, night_diff_hours, night_diff_pay,
            holiday_pay, allowances, bonuses, gross_pay, sss_deduction, philhealth_deduction,
            pagibig_deduction, tax_deduction, late_deduction, absence_deduction, 
            loan_deduction, other_deductions, total_deductions, net_pay, status, 
            approved_by, approved_date, payment_date
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['employee_id'],
            $calculations['employee_name'],
            $calculations['department'],
            $payPeriodStart,
            $payPeriodEnd,
            $calculations['basic_salary'],
            $calculations['overtime_hours'],
            $calculations['overtime_pay'],
            $calculations['night_diff_hours'],
            $calculations['night_diff_pay'],
            $calculations['holiday_pay'],
            $calculations['allowances'],
            $calculations['bonuses'],
            $calculations['gross_pay'],
            $calculations['sss_deduction'],
            $calculations['philhealth_deduction'],
            $calculations['pagibig_deduction'],
            $calculations['tax_deduction'],
            $calculations['late_deduction'],
            $calculations['absence_deduction'],
            $calculations['loan_deduction'],
            $calculations['other_deductions'],
            $calculations['total_deductions'],
            $calculations['net_pay'],
            'Pending',
            null,
            null,
            null
        ]);

        // Allocate budget for this payroll
        allocateBudget($pdo, $availableBudget['id'], $netPay);

        $_SESSION['success_message'] = "Payroll record added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error adding payroll record: " . $e->getMessage();
    }

    header('Location: index.php');
    exit;
}

// Update Payroll Record - FIXED: Keep employee name when updating
function updatePayrollRecord($pdo, $data)
{
    // If status is being changed to "Paid", set the payment date to current date
    $paymentDate = null;
    if (($data['status'] ?? '') === 'Paid') {
        $paymentDate = date('Y-m-d');
    }

    // Get current record to preserve employee name
    $currentRecord = null;
    try {
        $sql = "SELECT employee_name, department FROM payroll_records WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$data['id']]);
        $currentRecord = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error fetching current record: " . $e->getMessage();
        header('Location: index.php');
        exit;
    }

    $sql = "
        UPDATE payroll_records 
        SET employee_id = ?, employee_name = ?, department = ?, pay_period_start = ?, pay_period_end = ?,
            basic_salary = ?, overtime_hours = ?, overtime_pay = ?, night_diff_hours = ?, night_diff_pay = ?,
            holiday_pay = ?, allowances = ?, bonuses = ?, gross_pay = ?, sss_deduction = ?, philhealth_deduction = ?,
            pagibig_deduction = ?, tax_deduction = ?, late_deduction = ?, absence_deduction = ?,
            loan_deduction = ?, other_deductions = ?, total_deductions = ?, net_pay = ?, status = ?, payment_date = ?
        WHERE id = ?
    ";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['employee_id'],
            $currentRecord['employee_name'], // Keep the original employee name
            $currentRecord['department'], // Keep the original department
            $data['pay_period_start'],
            $data['pay_period_end'],
            $data['basic_salary'],
            $data['overtime_hours'] ?? 0,
            $data['overtime_pay'] ?? 0,
            $data['night_diff_hours'] ?? 0,
            $data['night_diff_pay'] ?? 0,
            $data['holiday_pay'] ?? 0,
            $data['allowances'] ?? 0,
            $data['bonuses'] ?? 0,
            $data['gross_pay'],
            $data['sss_deduction'] ?? 0,
            $data['philhealth_deduction'] ?? 0,
            $data['pagibig_deduction'] ?? 0,
            $data['tax_deduction'] ?? 0,
            $data['late_deduction'] ?? 0,
            $data['absence_deduction'] ?? 0,
            $data['loan_deduction'] ?? 0,
            $data['other_deductions'] ?? 0,
            $data['total_deductions'],
            $data['net_pay'],
            $data['status'] ?? 'Pending',
            $paymentDate,
            $data['id']
        ]);

        $_SESSION['success_message'] = "Payroll record updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating payroll record: " . $e->getMessage();
    }

    header('Location: index.php');
    exit;
}

// Delete Payroll Record
function deletePayrollRecord($pdo, $id)
{
    $sql = "DELETE FROM payroll_records WHERE id = ?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);

        $_SESSION['success_message'] = "Payroll record deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting payroll record: " . $e->getMessage();
    }

    header('Location: index.php');
    exit;
}

// Process Payroll for Multiple Employees - Simplified without contract data
function processPayroll($pdo, $data)
{
    $payPeriodStart = $data['pay_period_start'];
    $payPeriodEnd = $data['pay_period_end'];
    $employeeIds = $data['employee_ids'] ?? [];

    if (empty($employeeIds)) {
        $_SESSION['error_message'] = "No employees selected for payroll processing!";
        header('Location: index.php');
        exit;
    }

    // Calculate total payroll amount first
    $totalPayrollAmount = 0;
    $employeeCalculations = [];

    foreach ($employeeIds as $employeeId) {
        $employeeData = getEmployeeData($pdo, $employeeId);
        if (!$employeeData) {
            continue; // Skip invalid employees
        }
        $calculations = calculatePayroll($employeeData, $data);
        $totalPayrollAmount += $calculations['net_pay'];
        $employeeCalculations[$employeeId] = $calculations;
    }

    // Check budget availability
    $availableBudget = checkBudgetAvailability($pdo, $payPeriodStart, $payPeriodEnd, $totalPayrollAmount);

    if (!$availableBudget) {
        $_SESSION['error_message'] = "Insufficient budget for this payroll period! Required: ₱" . number_format($totalPayrollAmount, 2);
        header('Location: index.php');
        exit;
    }

    $processedCount = 0;
    $errors = [];

    foreach ($employeeIds as $employeeId) {
        try {
            if (!isset($employeeCalculations[$employeeId])) {
                continue; // Skip if calculation failed
            }

            $calculations = $employeeCalculations[$employeeId];
            $employeeData = getEmployeeData($pdo, $employeeId);

            // Insert payroll record
            $sql = "
                INSERT INTO payroll_records (
                    employee_id, employee_name, department, pay_period_start, pay_period_end, 
                    basic_salary, overtime_hours, overtime_pay, night_diff_hours, night_diff_pay,
                    holiday_pay, allowances, bonuses, gross_pay, sss_deduction, philhealth_deduction,
                    pagibig_deduction, tax_deduction, late_deduction, absence_deduction, 
                    loan_deduction, other_deductions, total_deductions, net_pay, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $employeeData['id'],
                $employeeData['name'],
                $employeeData['department'],
                $payPeriodStart,
                $payPeriodEnd,
                $calculations['basic_salary'],
                $calculations['overtime_hours'],
                $calculations['overtime_pay'],
                $calculations['night_diff_hours'],
                $calculations['night_diff_pay'],
                $calculations['holiday_pay'],
                $calculations['allowances'],
                $calculations['bonuses'],
                $calculations['gross_pay'],
                $calculations['sss_deduction'],
                $calculations['philhealth_deduction'],
                $calculations['pagibig_deduction'],
                $calculations['tax_deduction'],
                $calculations['late_deduction'],
                $calculations['absence_deduction'],
                $calculations['loan_deduction'],
                $calculations['other_deductions'],
                $calculations['total_deductions'],
                $calculations['net_pay'],
                'Pending'
            ]);

            $processedCount++;
        } catch (PDOException $e) {
            $errors[] = "Error processing payroll for employee ID $employeeId: " . $e->getMessage();
        }
    }

    if ($processedCount > 0) {
        // Allocate budget for the processed payroll
        allocateBudget($pdo, $availableBudget['id'], $totalPayrollAmount);
        $_SESSION['success_message'] = "Successfully processed payroll for $processedCount employees! Budget allocated: ₱" . number_format($totalPayrollAmount, 2);
    }

    if (!empty($errors)) {
        $_SESSION['error_message'] = "Some errors occurred: " . implode(', ', $errors);
    }

    header('Location: index.php');
    exit;
}

// Print Payslip - Direct Print Version
function printPayslip($pdo, $data)
{
    $recordId = $data['record_id'];

    // Get payroll record data
    try {
        $sql = "SELECT * FROM payroll_records WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$recordId]);
        $payrollRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($payrollRecord) {
            // Generate direct print payslip
            generateDirectPrintPayslip($payrollRecord);
            exit;
        } else {
            $_SESSION['error_message'] = "Payroll record not found!";
        }
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error generating payslip: " . $e->getMessage();
    }

    header('Location: index.php');
    exit;
}

// NEW: Generate Direct Print Payslip (Auto-print and close)
function generateDirectPrintPayslip($payrollRecord)
{
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <title>Payslip - ' . $payrollRecord['employee_name'] . '</title>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: Arial, sans-serif;
                margin: 0;
                padding: 0;
                background: white;
                line-height: 1.4;
                font-size: 12px;
            }
            
            .payslip-container {
                width: 210mm;
                min-height: 297mm;
                margin: 0 auto;
                padding: 10mm;
                background: white;
                border: none;
            }
            
            .header { 
                text-align: center; 
                border-bottom: 2px solid #333; 
                padding-bottom: 10px; 
                margin-bottom: 15px; 
            }
            
            .company-name { 
                font-size: 20px; 
                font-weight: bold; 
                color: #2c3e50;
            }
            
            .payslip-title { 
                font-size: 16px; 
                margin: 8px 0; 
                color: #34495e;
            }
            
            .details { 
                width: 100%; 
                border-collapse: collapse; 
                margin: 15px 0; 
                font-size: 11px;
            }
            
            .details td, .details th { 
                padding: 6px; 
                border: 1px solid #000; 
            }
            
            .details th { 
                background-color: #f5f5f5 !important; 
                text-align: left; 
                font-weight: bold;
            }
            
            .amount { 
                text-align: right; 
                font-family: "Courier New", monospace;
            }
            
            .total { 
                font-weight: bold; 
                background-color: #f0f0f0 !important; 
            }
            
            .section-title {
                background-color: #2c3e50 !important;
                color: white;
                padding: 8px;
                margin: 15px 0 8px 0;
                font-weight: bold;
                font-size: 13px;
            }
            
            .footer { 
                text-align: center; 
                margin-top: 20px; 
                font-size: 10px; 
                color: #666; 
                border-top: 1px solid #ddd;
                padding-top: 8px;
            }
            
            /* Print-specific styles */
            @media print {
                @page {
                    margin: 0;
                    size: A4 portrait;
                }
                
                body {
                    margin: 0;
                    padding: 0;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
                
                .payslip-container {
                    width: 100%;
                    height: 100%;
                    margin: 0;
                    padding: 10mm;
                    border: none;
                    box-shadow: none;
                }
                
                .no-print {
                    display: none !important;
                }
                
                .section-title, .details th, .total {
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
            }
        </style>
        <script>
            // Auto-print and close
            window.onload = function() {
                // Delay printing to ensure all elements are rendered
                setTimeout(function() {
                    window.print();
                    
                    // Close window after printing (for most browsers)
                    setTimeout(function() {
                        window.close();
                    }, 500);
                    
                }, 500);
            };
            
            // Fallback for browsers that block window.close()
            window.onafterprint = function() {
                setTimeout(function() {
                    window.close();
                }, 1000);
            };
        </script>
    </head>
    <body>
        <div class="payslip-container">
            <div class="header">
                <div class="company-name">YOUR COMPANY NAME</div>
                <div class="payslip-title">EMPLOYEE PAYSLIP</div>
                <div>Pay Period: ' . $payrollRecord['pay_period_start'] . ' to ' . $payrollRecord['pay_period_end'] . '</div>
            </div>
            
            <div class="section-title">EMPLOYEE INFORMATION</div>
            <table class="details">
                <tr>
                    <th width="25%">Employee Name:</th>
                    <td width="25%"><strong>' . $payrollRecord['employee_name'] . '</strong></td>
                    <th width="25%">Employee ID:</th>
                    <td width="25%">' . $payrollRecord['employee_id'] . '</td>
                </tr>
                <tr>
                    <th>Department:</th>
                    <td>' . $payrollRecord['department'] . '</td>
                    <th>Payment Date:</th>
                    <td>' . ($payrollRecord['payment_date'] ? date('M j, Y', strtotime($payrollRecord['payment_date'])) : 'Pending') . '</td>
                </tr>
            </table>
            
            <div class="section-title">EARNINGS</div>
            <table class="details">
                <tr><th width="60%">Description</th><th width="20%">Hours/Qty</th><th class="amount" width="20%">Amount (₱)</th></tr>
                <tr><td>Basic Salary</td><td></td><td class="amount">' . number_format($payrollRecord['basic_salary'], 2) . '</td></tr>
                <tr><td>Overtime Pay</td><td>' . $payrollRecord['overtime_hours'] . ' hours</td><td class="amount">' . number_format($payrollRecord['overtime_pay'], 2) . '</td></tr>
                <tr><td>Night Differential</td><td>' . $payrollRecord['night_diff_hours'] . ' hours</td><td class="amount">' . number_format($payrollRecord['night_diff_pay'], 2) . '</td></tr>
                <tr><td>Allowances</td><td></td><td class="amount">' . number_format($payrollRecord['allowances'], 2) . '</td></tr>
                <tr><td>Bonuses</td><td></td><td class="amount">' . number_format($payrollRecord['bonuses'], 2) . '</td></tr>
                <tr><td>Holiday Pay</td><td></td><td class="amount">' . number_format($payrollRecord['holiday_pay'], 2) . '</td></tr>
                <tr class="total"><td colspan="2"><strong>TOTAL GROSS PAY</strong></td><td class="amount"><strong>' . number_format($payrollRecord['gross_pay'], 2) . '</strong></td></tr>
            </table>
            
            <div class="section-title">DEDUCTIONS</div>
            <table class="details">
                <tr><th width="80%">Description</th><th class="amount" width="20%">Amount (₱)</th></tr>
                <tr><td>SSS Contribution</td><td class="amount">' . number_format($payrollRecord['sss_deduction'], 2) . '</td></tr>
                <tr><td>PhilHealth Contribution</td><td class="amount">' . number_format($payrollRecord['philhealth_deduction'], 2) . '</td></tr>
                <tr><td>Pag-IBIG Contribution</td><td class="amount">' . number_format($payrollRecord['pagibig_deduction'], 2) . '</td></tr>
                <tr><td>Withholding Tax</td><td class="amount">' . number_format($payrollRecord['tax_deduction'], 2) . '</td></tr>
                <tr><td>Late Deductions</td><td class="amount">' . number_format($payrollRecord['late_deduction'], 2) . '</td></tr>
                <tr><td>Absence Deductions</td><td class="amount">' . number_format($payrollRecord['absence_deduction'], 2) . '</td></tr>
                <tr><td>Loan Deductions</td><td class="amount">' . number_format($payrollRecord['loan_deduction'], 2) . '</td></tr>
                <tr><td>Other Deductions</td><td class="amount">' . number_format($payrollRecord['other_deductions'], 2) . '</td></tr>
                <tr class="total"><td><strong>TOTAL DEDUCTIONS</strong></td><td class="amount"><strong>' . number_format($payrollRecord['total_deductions'], 2) . '</strong></td></tr>
            </table>
            
            <div class="section-title">NET PAY</div>
            <table class="details">
                <tr class="total"><td width="80%"><strong>NET PAY (Take Home Pay)</strong></td><td class="amount" width="20%"><strong>₱' . number_format($payrollRecord['net_pay'], 2) . '</strong></td></tr>
            </table>
            
            <div class="footer">
                <p><strong>Generated on:</strong> ' . date('F j, Y g:i A') . '</p>
                <p>This is a computer-generated document. No signature is required.</p>
                <p>For inquiries, please contact HR Department.</p>
            </div>
        </div>
    </body>
    </html>';

    echo $html;
    exit;
}

// Calculate Payroll - Simplified without contract data
function calculatePayroll($employeeData, $data)
{
    $basicSalary = $employeeData['salary'];

    // Calculate overtime (sample calculation)
    $overtimeHours = $data['overtime_hours'] ?? rand(0, 20);
    $overtimePay = $overtimeHours * ($basicSalary / 160) * 1.25;

    // Calculate night differential (sample calculation)
    $nightDiffHours = $data['night_diff_hours'] ?? rand(0, 10);
    $nightDiffPay = $nightDiffHours * ($basicSalary / 160) * 0.10;

    // Allowances based on employment status
    $allowances = calculateAllowances($employeeData['employment_status']);

    // Bonuses
    $bonuses = $data['bonuses'] ?? 0;

    // Gross pay
    $grossPay = $basicSalary + $overtimePay + $nightDiffPay + $allowances + $bonuses;

    // Fixed deductions based on employment status
    $deductions = calculateFixedDeductions($employeeData['employment_status'], $grossPay);

    // Other deductions
    $lateDeduction = $data['late_deduction'] ?? rand(0, 500);
    $absenceDeduction = $data['absence_deduction'] ?? 0;
    $loanDeduction = $data['loan_deduction'] ?? rand(0, 1000);
    $otherDeductions = $data['other_deductions'] ?? rand(0, 500);

    $totalDeductions = $deductions['sss'] + $deductions['philhealth'] + $deductions['pagibig'] +
        $deductions['tax'] + $lateDeduction + $absenceDeduction +
        $loanDeduction + $otherDeductions;

    $netPay = $grossPay - $totalDeductions;

    return [
        'employee_name' => $employeeData['name'],
        'department' => $employeeData['department'],
        'basic_salary' => $basicSalary,
        'overtime_hours' => $overtimeHours,
        'overtime_pay' => $overtimePay,
        'night_diff_hours' => $nightDiffHours,
        'night_diff_pay' => $nightDiffPay,
        'holiday_pay' => 0,
        'allowances' => $allowances,
        'bonuses' => $bonuses,
        'gross_pay' => $grossPay,
        'sss_deduction' => $deductions['sss'],
        'philhealth_deduction' => $deductions['philhealth'],
        'pagibig_deduction' => $deductions['pagibig'],
        'tax_deduction' => $deductions['tax'],
        'late_deduction' => $lateDeduction,
        'absence_deduction' => $absenceDeduction,
        'loan_deduction' => $loanDeduction,
        'other_deductions' => $otherDeductions,
        'total_deductions' => $totalDeductions,
        'net_pay' => $netPay
    ];
}

// Calculate Allowances based on Employment Status
function calculateAllowances($employmentStatus)
{
    $allowances = [
        'Regular' => 2000,
        'Contract' => 1500,
        'Probationary' => 1000,
        'Project-Based' => 800,
        'Seasonal' => 500,
        'Intern' => 300,
        'Trainee' => 400
    ];

    return $allowances[$employmentStatus] ?? 0;
}

// Calculate Fixed Deductions based on Employment Status
function calculateFixedDeductions($employmentStatus, $grossPay)
{
    // Regular employees have full deductions
    if ($employmentStatus === 'Regular') {
        return [
            'sss' => calculateSSS($grossPay),
            'philhealth' => calculatePhilhealth($grossPay),
            'pagibig' => calculatePagibig($grossPay),
            'tax' => calculateTax($grossPay)
        ];
    }
    // Contract employees have basic deductions only
    elseif ($employmentStatus === 'Contract') {
        return [
            'sss' => calculateSSS($grossPay) * 0.3,
            'philhealth' => calculatePhilhealth($grossPay) * 0.3,
            'pagibig' => calculatePagibig($grossPay) * 0.3,
            'tax' => calculateTax($grossPay)
        ];
    }
    // Probationary employees have partial deductions
    elseif ($employmentStatus === 'Probationary') {
        return [
            'sss' => calculateSSS($grossPay) * 0.5,
            'philhealth' => calculatePhilhealth($grossPay) * 0.5,
            'pagibig' => calculatePagibig($grossPay) * 0.5,
            'tax' => calculateTax($grossPay) * 0.5
        ];
    }
    // Other employment types have minimal or no deductions
    else {
        return [
            'sss' => 0,
            'philhealth' => 0,
            'pagibig' => calculatePagibig($grossPay) * 0.2,
            'tax' => calculateTax($grossPay) * 0.2
        ];
    }
}

// Helper functions for calculations
function calculateSSS($grossPay)
{
    // SSS calculation based on Philippine brackets
    if ($grossPay <= 10000) return 400;
    if ($grossPay <= 20000) return 800;
    if ($grossPay <= 30000) return 1200;
    if ($grossPay <= 40000) return 1600;
    return 2000;
}

function calculatePhilhealth($grossPay)
{
    // Philhealth calculation (2.75% of gross pay, split between employee and employer)
    return $grossPay * 0.0275 / 2;
}

function calculatePagibig($grossPay)
{
    // Pag-IBIG calculation
    return ($grossPay > 1500) ? 100 : $grossPay * 0.02;
}

function calculateTax($grossPay)
{
    // Philippine tax calculation
    if ($grossPay <= 20832) return 0;
    if ($grossPay <= 33333) return ($grossPay - 20833) * 0.20;
    if ($grossPay <= 66667) return 2500 + ($grossPay - 33333) * 0.25;
    if ($grossPay <= 166667) return 10833 + ($grossPay - 66667) * 0.30;
    if ($grossPay <= 666667) return 40833.33 + ($grossPay - 166667) * 0.32;
    return 200833.33 + ($grossPay - 666667) * 0.35;
}

// Create payroll_budget table if not exists
$create_budget_table_sql = "
CREATE TABLE IF NOT EXISTS payroll_budget (
    id INT PRIMARY KEY AUTO_INCREMENT,
    budget_name VARCHAR(100) NOT NULL,
    budget_amount DECIMAL(15,2) NOT NULL,
    allocated_amount DECIMAL(15,2) DEFAULT 0,
    remaining_amount DECIMAL(15,2) NOT NULL,
    pay_period_start DATE NOT NULL,
    pay_period_end DATE NOT NULL,
    status ENUM('Draft', 'For Approval', 'Approved', 'Rejected') DEFAULT 'Draft',
    approved_by VARCHAR(100) NULL,
    approved_date DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pay_period (pay_period_start, pay_period_end),
    INDEX idx_status (status)
)";

try {
    $pdo->exec($create_budget_table_sql);
} catch (PDOException $e) {
    error_log("Error creating payroll_budget table: " . $e->getMessage());
}

// Create payroll_records table if not exists - Simplified without contract_type
$create_table_sql = "
CREATE TABLE IF NOT EXISTS payroll_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    employee_name VARCHAR(100) NOT NULL,
    department VARCHAR(50) NOT NULL,
    pay_period_start DATE NOT NULL,
    pay_period_end DATE NOT NULL,
    basic_salary DECIMAL(12,2) NOT NULL,
    overtime_hours DECIMAL(5,2) DEFAULT 0,
    overtime_pay DECIMAL(10,2) DEFAULT 0,
    night_diff_hours DECIMAL(5,2) DEFAULT 0,
    night_diff_pay DECIMAL(10,2) DEFAULT 0,
    holiday_pay DECIMAL(10,2) DEFAULT 0,
    allowances DECIMAL(10,2) DEFAULT 0,
    bonuses DECIMAL(10,2) DEFAULT 0,
    gross_pay DECIMAL(12,2) NOT NULL,
    sss_deduction DECIMAL(10,2) DEFAULT 0,
    philhealth_deduction DECIMAL(10,2) DEFAULT 0,
    pagibig_deduction DECIMAL(10,2) DEFAULT 0,
    tax_deduction DECIMAL(10,2) DEFAULT 0,
    late_deduction DECIMAL(10,2) DEFAULT 0,
    absence_deduction DECIMAL(10,2) DEFAULT 0,
    loan_deduction DECIMAL(10,2) DEFAULT 0,
    other_deductions DECIMAL(10,2) DEFAULT 0,
    total_deductions DECIMAL(12,2) NOT NULL,
    net_pay DECIMAL(12,2) NOT NULL,
    status ENUM('Pending', 'Paid', 'Cancelled') DEFAULT 'Pending',
    approved_by VARCHAR(100) NULL,
    approved_date DATETIME NULL,
    payment_date DATE NULL,
    payslip_generated TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_employee_id (employee_id),
    INDEX idx_pay_period (pay_period_start, pay_period_end),
    INDEX idx_status (status)
)";

try {
    $pdo->exec($create_table_sql);
} catch (PDOException $e) {
    error_log("Error creating/updating payroll_records table: " . $e->getMessage());
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$department_filter = $_GET['department'] ?? '';
$status_filter = $_GET['status'] ?? '';
$pay_period = $_GET['pay_period'] ?? '';

// Build query with filters
$query = "SELECT * FROM payroll_records WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (employee_name LIKE ? OR employee_id LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($department_filter)) {
    $query .= " AND department = ?";
    $params[] = $department_filter;
}

if (!empty($status_filter)) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

if (!empty($pay_period)) {
    $query .= " AND pay_period_start = ?";
    $params[] = $pay_period;
}

$query .= " ORDER BY pay_period_start DESC, created_at DESC";

// Fetch filtered payroll records
try {
    $payroll_records_stmt = $pdo->prepare($query);
    $payroll_records_stmt->execute($params);
    $payroll_records = $payroll_records_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $payroll_records = [];
}

// Get payroll statistics for dashboard
try {
    $stats_query = "
        SELECT 
            COUNT(*) as total_records,
            SUM(gross_pay) as total_gross_pay,
            SUM(total_deductions) as total_deductions,
            SUM(net_pay) as total_net_pay,
            COUNT(CASE WHEN status = 'Paid' THEN 1 END) as paid_count,
            SUM(CASE WHEN status = 'Paid' THEN net_pay ELSE 0 END) as paid_amount,
            COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending_count
        FROM payroll_records 
    ";

    $stats_stmt = $pdo->query($stats_query);
    $payroll_stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $payroll_stats = [
        'total_records' => 0,
        'total_gross_pay' => 0,
        'total_deductions' => 0,
        'total_net_pay' => 0,
        'paid_count' => 0,
        'paid_amount' => 0,
        'pending_count' => 0
    ];
}

// Get budget information
try {
    $budget_stmt = $pdo->query("
        SELECT * FROM payroll_budget 
        ORDER BY pay_period_start DESC, created_at DESC
    ");
    $budgets = $budget_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $budgets = [];
}

// Get active employees for dropdown
try {
    $employees_stmt = $pdo->query("
        SELECT id, name, department, job_title as position, employment_status, salary 
        FROM employees 
        WHERE status = 'Active' 
        ORDER BY name
    ");
    $employees = $employees_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $employees = [];
    error_log("Error fetching employees: " . $e->getMessage());
}

// Get unique departments for filter
try {
    $dept_stmt = $pdo->query("SELECT DISTINCT department FROM payroll_records WHERE department IS NOT NULL AND department != '' ORDER BY department");
    $departments = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $departments = [];
}

// Get unique pay periods for filter
try {
    $period_stmt = $pdo->query("SELECT DISTINCT pay_period_start FROM payroll_records ORDER BY pay_period_start DESC");
    $pay_periods = $period_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pay_periods = [];
}
?>

<!-- HTML CODE -->
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Management | HR System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Your existing CSS styles remain exactly the same */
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

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        body.dark-mode .status-pending {
            background: #744210;
            color: #fbd38d;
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

        /* Payroll Processing Section */
        .payroll-processing {
            padding: 1.5rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin: 1.5rem;
        }

        body.dark-mode .payroll-processing {
            background: var(--dark-card);
        }

        .employee-selection {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e3e6f0;
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-bottom: 1rem;
        }

        body.dark-mode .employee-selection {
            border-color: #4a5568;
        }

        .employee-checkbox {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            border-bottom: 1px solid #e3e6f0;
        }

        body.dark-mode .employee-checkbox {
            border-bottom-color: #4a5568;
        }

        .employee-checkbox:last-child {
            border-bottom: none;
        }

        /* Budget Management Section */
        .budget-management {
            padding: 1.5rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin: 1.5rem;
        }

        body.dark-mode .budget-management {
            background: var(--dark-card);
        }

        .budget-card {
            border: 1px solid #e3e6f0;
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fc;
        }

        body.dark-mode .budget-card {
            background: #2d3748;
            border-color: #4a5568;
        }

        .budget-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .budget-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .budget-stat {
            text-align: center;
            padding: 0.5rem;
            background: white;
            border-radius: var(--border-radius);
            border: 1px solid #e3e6f0;
        }

        body.dark-mode .budget-stat {
            background: #1a202c;
            border-color: #4a5568;
        }

        .progress-bar {
            width: 100%;
            height: 10px;
            background: #e9ecef;
            border-radius: 5px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        body.dark-mode .progress-bar {
            background: #4a5568;
        }

        .progress-fill {
            height: 100%;
            background: var(--success-color);
            transition: width 0.3s;
        }

        .progress-warning {
            background: var(--warning-color);
        }

        .progress-danger {
            background: var(--danger-color);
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

            .budget-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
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
                    Payroll Management
                </h1>
                <p class="page-subtitle">Manage employee payroll and generate payslips</p>
            </div>

            <!-- Navigation -->
            <div class="nav-container">
                <nav class="nav-breadcrumb">
                    <a href="../hr-dashboard/index.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Payroll Management</span>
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
                    <div class="stat-value"><?php echo $payroll_stats['total_records'] ?? 0; ?></div>
                    <div class="stat-label">Total Records</div>
                    <i class="fas fa-file-invoice" style="float: right; color: #4e73df; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card success">
                    <div class="stat-value">₱<?php echo number_format($payroll_stats['total_net_pay'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Net Pay</div>
                    <i class="fas fa-money-bill-wave" style="float: right; color: #1cc88a; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card info">
                    <div class="stat-value"><?php echo $payroll_stats['pending_count'] ?? 0; ?></div>
                    <div class="stat-label">Pending Records</div>
                    <i class="fas fa-clock" style="float: right; color: #36b9cc; font-size: 1.5rem;"></i>
                </div>
                <div class="stat-card purple">
                    <div class="stat-value"><?php echo $payroll_stats['paid_count'] ?? 0; ?></div>
                    <div class="stat-label">Paid Records</div>
                    <i class="fas fa-check-circle" style="float: right; color: #6f42c1; font-size: 1.5rem;"></i>
                </div>
            </div>

            <!-- Budget Management Section -->
            <div class="budget-management">
                <div class="form-header">
                    <h2 class="form-title">
                        <i class="fas fa-wallet"></i>
                        Payroll Budget Management
                    </h2>
                </div>

                <!-- Create Budget Form -->
                <div class="form-container">
                    <div class="form-header">
                        <h3 class="form-title">
                            <i class="fas fa-plus-circle"></i>
                            Create New Budget
                        </h3>
                    </div>
                    <form method="POST" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Budget Name *</label>
                                <input type="text" name="budget_name" class="form-input" placeholder="e.g., January 2024 Payroll Budget" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Budget Amount (₱) *</label>
                                <input type="number" name="budget_amount" class="form-input" step="0.01" min="0" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Pay Period Start *</label>
                                <input type="date" name="pay_period_start" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Pay Period End *</label>
                                <input type="date" name="pay_period_end" class="form-input" required>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="create_budget" class="btn btn-success">
                                <i class="fas fa-save"></i> Create Budget
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Budget List -->
                <?php if (!empty($budgets)): ?>
                    <div class="form-header" style="margin-top: 2rem;">
                        <h3 class="form-title">
                            <i class="fas fa-list"></i>
                            Existing Budgets
                        </h3>
                    </div>
                    <?php foreach ($budgets as $budget): ?>
                        <div class="budget-card">
                            <div class="budget-header">
                                <div>
                                    <h4><?php echo htmlspecialchars($budget['budget_name']); ?></h4>
                                    <p>Period: <?php echo date('M j, Y', strtotime($budget['pay_period_start'])); ?> to <?php echo date('M j, Y', strtotime($budget['pay_period_end'])); ?></p>
                                    <p>Status: <span class="status-badge status-<?php echo strtolower($budget['status']); ?>"><?php echo htmlspecialchars($budget['status']); ?></span></p>
                                    <?php if ($budget['approved_by']): ?>
                                        <p>Approved by: <?php echo htmlspecialchars($budget['approved_by']); ?> on <?php echo date('M j, Y', strtotime($budget['approved_date'])); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="form-actions">
                                    <span class="btn btn-secondary" style="cursor: default;">
                                        <i class="fas fa-info-circle"></i> Awaiting Financial Approval
                                    </span>
                                </div>
                            </div>
                            <div class="budget-details">
                                <div class="budget-stat">
                                    <div class="stat-value">₱<?php echo number_format($budget['budget_amount'], 2); ?></div>
                                    <div class="stat-label">Total Budget</div>
                                </div>
                                <div class="budget-stat">
                                    <div class="stat-value">₱<?php echo number_format($budget['allocated_amount'], 2); ?></div>
                                    <div class="stat-label">Allocated</div>
                                </div>
                                <div class="budget-stat">
                                    <div class="stat-value">₱<?php echo number_format($budget['remaining_amount'], 2); ?></div>
                                    <div class="stat-label">Remaining</div>
                                </div>
                                <div class="budget-stat">
                                    <div class="stat-value"><?php echo number_format(($budget['allocated_amount'] / $budget['budget_amount']) * 100, 1); ?>%</div>
                                    <div class="stat-label">Utilization</div>
                                </div>
                            </div>
                            <div class="progress-bar">
                                <?php
                                $utilization = ($budget['allocated_amount'] / $budget['budget_amount']) * 100;
                                $progressClass = $utilization > 80 ? 'progress-danger' : ($utilization > 60 ? 'progress-warning' : '');
                                ?>
                                <div class="progress-fill <?php echo $progressClass; ?>" style="width: <?php echo min($utilization, 100); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No budgets created yet. Create your first budget above.</p>
                <?php endif; ?>
            </div>

            <!-- Payroll Processing Section -->
            <div class="payroll-processing">
                <div class="form-header">
                    <h2 class="form-title">
                        <i class="fas fa-calculator"></i>
                        Process Payroll
                    </h2>
                </div>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Pay Period Start *</label>
                            <input type="date" name="pay_period_start" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pay Period End *</label>
                            <input type="date" name="pay_period_end" class="form-input" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Select Employees</label>
                        <div class="employee-selection">
                            <?php if (!empty($employees)): ?>
                                <?php foreach ($employees as $employee): ?>
                                    <div class="employee-checkbox">
                                        <input type="checkbox" name="employee_ids[]" value="<?php echo $employee['id']; ?>" id="emp_<?php echo $employee['id']; ?>">
                                        <label for="emp_<?php echo $employee['id']; ?>">
                                            <?php echo htmlspecialchars($employee['name']); ?> -
                                            <?php echo htmlspecialchars($employee['department']); ?> -
                                            <?php echo htmlspecialchars($employee['employment_status']); ?> -
                                            ₱<?php echo number_format($employee['salary'], 2); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>No active employees found.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="process_payroll" class="btn btn-success">
                            <i class="fas fa-calculator"></i> Process Payroll
                        </button>
                    </div>
                </form>
            </div>

            <!-- Add/Edit Payroll Form -->
            <div class="form-container">
                <div class="form-header">
                    <h2 class="form-title">
                        <i class="fas fa-plus-circle"></i>
                        <?php echo isset($_GET['edit']) ? 'Edit Payroll Record' : 'Add New Payroll Record'; ?>
                    </h2>
                </div>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Employee *</label>
                            <select name="employee_id" class="form-select" required onchange="updateEmployeeDetails(this)">
                                <option value="">Select Employee</option>
                                <?php foreach ($employees as $employee):
                                    $selected = '';
                                    if (isset($_GET['edit'])) {
                                        foreach ($payroll_records as $record) {
                                            if ($record['id'] == $_GET['edit'] && $record['employee_id'] == $employee['id']) {
                                                $selected = 'selected';
                                                break;
                                            }
                                        }
                                    }
                                ?>
                                    <option value="<?php echo $employee['id']; ?>" data-name="<?php echo htmlspecialchars($employee['name']); ?>" data-department="<?php echo htmlspecialchars($employee['department']); ?>" data-status="<?php echo htmlspecialchars($employee['employment_status']); ?>" data-salary="<?php echo $employee['salary']; ?>" <?php echo $selected; ?>>
                                        <?php echo htmlspecialchars($employee['name']); ?> - <?php echo htmlspecialchars($employee['department']); ?> (<?php echo htmlspecialchars($employee['employment_status']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="employee_name" id="employee_name">
                            <input type="hidden" name="department" id="department">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pay Period Start *</label>
                            <input type="date" name="pay_period_start" class="form-input"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['pay_period_start']);
                                                    break;
                                                }
                                            }
                                        } else {
                                            echo date('Y-m-01');
                                        }
                                        ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pay Period End *</label>
                            <input type="date" name="pay_period_end" class="form-input"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['pay_period_end']);
                                                    break;
                                                }
                                            }
                                        } else {
                                            echo date('Y-m-t');
                                        }
                                        ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Basic Salary (₱) *</label>
                            <input type="number" name="basic_salary" id="basic_salary" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['basic_salary']);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Overtime Hours</label>
                            <input type="number" name="overtime_hours" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['overtime_hours'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Overtime Pay (₱)</label>
                            <input type="number" name="overtime_pay" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['overtime_pay'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Allowances (₱)</label>
                            <input type="number" name="allowances" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['allowances'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bonuses (₱)</label>
                            <input type="number" name="bonuses" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['bonuses'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">SSS Deduction (₱)</label>
                            <input type="number" name="sss_deduction" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['sss_deduction'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">PhilHealth Deduction (₱)</label>
                            <input type="number" name="philhealth_deduction" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['philhealth_deduction'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pag-IBIG Deduction (₱)</label>
                            <input type="number" name="pagibig_deduction" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['pagibig_deduction'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tax Deduction (₱)</label>
                            <input type="number" name="tax_deduction" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['tax_deduction'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Loan Deduction (₱)</label>
                            <input type="number" name="loan_deduction" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['loan_deduction'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Other Deductions (₱)</label>
                            <input type="number" name="other_deductions" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['other_deductions'] ?? 0);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gross Pay (₱) *</label>
                            <input type="number" name="gross_pay" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['gross_pay']);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Total Deductions (₱) *</label>
                            <input type="number" name="total_deductions" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['total_deductions']);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Net Pay (₱) *</label>
                            <input type="number" name="net_pay" class="form-input" step="0.01" min="0"
                                value="<?php
                                        if (isset($_GET['edit'])) {
                                            foreach ($payroll_records as $record) {
                                                if ($record['id'] == $_GET['edit']) {
                                                    echo htmlspecialchars($record['net_pay']);
                                                    break;
                                                }
                                            }
                                        }
                                        ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="Pending" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($payroll_records as $record) {
                                                                if ($record['id'] == $_GET['edit'] && $record['status'] === 'Pending') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Pending</option>
                                <option value="Paid" <?php
                                                        if (isset($_GET['edit'])) {
                                                            foreach ($payroll_records as $record) {
                                                                if ($record['id'] == $_GET['edit'] && $record['status'] === 'Paid') {
                                                                    echo 'selected';
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>>Paid</option>
                                <option value="Cancelled" <?php
                                                            if (isset($_GET['edit'])) {
                                                                foreach ($payroll_records as $record) {
                                                                    if ($record['id'] == $_GET['edit'] && $record['status'] === 'Cancelled') {
                                                                        echo 'selected';
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            ?>>Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-actions">
                        <?php if (isset($_GET['edit'])): ?>
                            <input type="hidden" name="id" value="<?php echo $_GET['edit']; ?>">
                            <button type="submit" name="update_payroll" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Payroll Record
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        <?php else: ?>
                            <button type="submit" name="add_payroll" class="btn btn-success">
                                <i class="fas fa-plus"></i> Add Payroll Record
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
                            <input type="text" name="search" class="form-input" placeholder="Search by employee name or ID..." value="<?php echo htmlspecialchars($search); ?>">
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
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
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
                <div class="filter-box">
                    <label class="form-label">Filter by Status</label>
                    <form method="GET" action="" class="filter-form">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="department" value="<?php echo htmlspecialchars($department_filter); ?>">
                        <select name="status" class="form-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Paid" <?php echo $status_filter === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="Cancelled" <?php echo $status_filter === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </form>
                </div>
                <div class="filter-box">
                    <label class="form-label">Filter by Pay Period</label>
                    <form method="GET" action="" class="filter-form">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="department" value="<?php echo htmlspecialchars($department_filter); ?>">
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                        <select name="pay_period" class="form-select" onchange="this.form.submit()">
                            <option value="">All Periods</option>
                            <?php foreach ($pay_periods as $period): ?>
                                <option value="<?php echo htmlspecialchars($period['pay_period_start']); ?>" <?php echo $pay_period === $period['pay_period_start'] ? 'selected' : ''; ?>>
                                    <?php echo date('M Y', strtotime($period['pay_period_start'])); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="search-actions">
                    <?php if (!empty($search) || !empty($department_filter) || !empty($status_filter) || !empty($pay_period)): ?>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payroll Records Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Employee Name</th>
                            <th>Department</th>
                            <th>Pay Period</th>
                            <th>Basic Salary</th>
                            <th>Gross Pay</th>
                            <th>Deductions</th>
                            <th>Net Pay</th>
                            <th>Status</th>
                            <th>Payment Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($payroll_records)): ?>
                            <?php foreach ($payroll_records as $record): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($record['employee_name']); ?></strong>
                                        <br><small>ID: <?php echo htmlspecialchars($record['employee_id']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['department']); ?></td>
                                    <td>
                                        <?php echo date('M j', strtotime($record['pay_period_start'])); ?> -
                                        <?php echo date('M j, Y', strtotime($record['pay_period_end'])); ?>
                                    </td>
                                    <td class="amount">₱<?php echo number_format($record['basic_salary'], 2); ?></td>
                                    <td class="amount">₱<?php echo number_format($record['gross_pay'], 2); ?></td>
                                    <td class="amount">₱<?php echo number_format($record['total_deductions'], 2); ?></td>
                                    <td class="amount"><strong>₱<?php echo number_format($record['net_pay'], 2); ?></strong></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($record['status']); ?>">
                                            <?php echo htmlspecialchars($record['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        if ($record['payment_date']) {
                                            $paymentDate = strtotime($record['payment_date']);
                                            // Fix for invalid dates showing as -001
                                            if ($paymentDate !== false && $paymentDate > 0) {
                                                echo date('M j, Y', $paymentDate);
                                            } else {
                                                echo 'Invalid Date';
                                            }
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </td>
                                    <td class="actions-cell">
                                        <a href="?edit=<?php echo $record['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($department_filter) ? '&department=' . urlencode($department_filter) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($pay_period) ? '&pay_period=' . urlencode($pay_period) : ''; ?>" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i> Update
                                        </a>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this payroll record?');">
                                            <input type="hidden" name="id" value="<?php echo $record['id']; ?>">
                                            <button type="submit" name="delete_payroll" class="btn btn-danger btn-sm">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                        <?php if ($record['status'] === 'Paid'): ?>
                                            <form method="POST" action="" style="display: inline;" target="_blank">
                                                <input type="hidden" name="record_id" value="<?php echo $record['id']; ?>">
                                                <button type="submit" name="print_payslip" class="btn btn-info btn-sm">
                                                    <i class="fas fa-print"></i> Print
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 2rem;">
                                    <i class="fas fa-inbox" style="font-size: 3rem; color: #6c757d; margin-bottom: 1rem;"></i>
                                    <p>No payroll records found.</p>
                                    <p class="page-subtitle">
                                        <?php if (!empty($search) || !empty($department_filter) || !empty($status_filter) || !empty($pay_period)): ?>
                                            Try adjusting your search or filter criteria.
                                        <?php else: ?>
                                            Add your first payroll record using the form above or process payroll for multiple employees.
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
        // Update employee details when employee is selected
        function updateEmployeeDetails(select) {
            const selectedOption = select.options[select.selectedIndex];
            const employeeName = selectedOption.getAttribute('data-name');
            const department = selectedOption.getAttribute('data-department');
            const employmentStatus = selectedOption.getAttribute('data-status');
            const salary = selectedOption.getAttribute('data-salary');

            document.getElementById('employee_name').value = employeeName || '';
            document.getElementById('department').value = department || '';
            document.getElementById('basic_salary').value = salary || '';

            // Auto-calculate based on employment status
            calculatePayrollValues(employmentStatus);
        }

        // Auto-calculate payroll values based on employment status
        function calculatePayrollValues(employmentStatus) {
            const basicSalary = parseFloat(document.getElementById('basic_salary').value) || 0;

            if (!employmentStatus || !basicSalary) return;

            // Calculate allowances based on employment status
            const allowances = calculateAllowances(employmentStatus);

            // Calculate fixed deductions based on employment status
            const grossPay = basicSalary + allowances;
            const deductions = calculateFixedDeductions(employmentStatus, grossPay);

            // Update form fields
            const allowancesInput = document.querySelector('input[name="allowances"]');
            const sssInput = document.querySelector('input[name="sss_deduction"]');
            const philhealthInput = document.querySelector('input[name="philhealth_deduction"]');
            const pagibigInput = document.querySelector('input[name="pagibig_deduction"]');
            const taxInput = document.querySelector('input[name="tax_deduction"]');
            const grossPayInput = document.querySelector('input[name="gross_pay"]');
            const totalDeductionsInput = document.querySelector('input[name="total_deductions"]');
            const netPayInput = document.querySelector('input[name="net_pay"]');

            if (allowancesInput) allowancesInput.value = allowances.toFixed(2);
            if (sssInput) sssInput.value = deductions.sss.toFixed(2);
            if (philhealthInput) philhealthInput.value = deductions.philhealth.toFixed(2);
            if (pagibigInput) pagibigInput.value = deductions.pagibig.toFixed(2);
            if (taxInput) taxInput.value = deductions.tax.toFixed(2);
            if (grossPayInput) grossPayInput.value = grossPay.toFixed(2);

            const totalDeductions = deductions.sss + deductions.philhealth + deductions.pagibig + deductions.tax;
            const netPay = grossPay - totalDeductions;

            if (totalDeductionsInput) totalDeductionsInput.value = totalDeductions.toFixed(2);
            if (netPayInput) netPayInput.value = netPay.toFixed(2);
        }

        // Calculate allowances based on employment status
        function calculateAllowances(employmentStatus) {
            const allowances = {
                'Regular': 2000,
                'Contract': 1500,
                'Probationary': 1000,
                'Project-Based': 800,
                'Seasonal': 500,
                'Intern': 300,
                'Trainee': 400
            };

            return allowances[employmentStatus] || 0;
        }

        // Calculate fixed deductions based on employment status
        function calculateFixedDeductions(employmentStatus, grossPay) {
            // Regular employees have full deductions
            if (employmentStatus === 'Regular') {
                return {
                    sss: calculateSSS(grossPay),
                    philhealth: calculatePhilhealth(grossPay),
                    pagibig: calculatePagibig(grossPay),
                    tax: calculateTax(grossPay)
                };
            }
            // Contract employees have basic deductions only
            else if (employmentStatus === 'Contract') {
                return {
                    sss: calculateSSS(grossPay) * 0.3,
                    philhealth: calculatePhilhealth(grossPay) * 0.3,
                    pagibig: calculatePagibig(grossPay) * 0.3,
                    tax: calculateTax(grossPay)
                };
            }
            // Probationary employees have partial deductions
            else if (employmentStatus === 'Probationary') {
                return {
                    sss: calculateSSS(grossPay) * 0.5,
                    philhealth: calculatePhilhealth(grossPay) * 0.5,
                    pagibig: calculatePagibig(grossPay) * 0.5,
                    tax: calculateTax(grossPay) * 0.5
                };
            }
            // Other employment types have minimal or no deductions
            else {
                return {
                    sss: 0,
                    philhealth: 0,
                    pagibig: calculatePagibig(grossPay) * 0.2,
                    tax: calculateTax(grossPay) * 0.2
                };
            }
        }

        // Helper functions for calculations
        function calculateSSS(grossPay) {
            if (grossPay <= 10000) return 400;
            if (grossPay <= 20000) return 800;
            if (grossPay <= 30000) return 1200;
            if (grossPay <= 40000) return 1600;
            return 2000;
        }

        function calculatePhilhealth(grossPay) {
            return grossPay * 0.0275 / 2;
        }

        function calculatePagibig(grossPay) {
            return (grossPay > 1500) ? 100 : grossPay * 0.02;
        }

        function calculateTax(grossPay) {
            if (grossPay <= 20832) return 0;
            if (grossPay <= 33333) return (grossPay - 20833) * 0.20;
            if (grossPay <= 66667) return 2500 + (grossPay - 33333) * 0.25;
            if (grossPay <= 166667) return 10833 + (grossPay - 66667) * 0.30;
            if (grossPay <= 666667) return 40833.33 + (grossPay - 166667) * 0.32;
            return 200833.33 + (grossPay - 666667) * 0.35;
        }

        // Auto-calculate when basic salary changes
        document.addEventListener('DOMContentLoaded', function() {
            const basicSalaryInput = document.getElementById('basic_salary');
            if (basicSalaryInput) {
                basicSalaryInput.addEventListener('input', function() {
                    const employeeSelect = document.querySelector('select[name="employee_id"]');
                    const selectedOption = employeeSelect.options[employeeSelect.selectedIndex];
                    const employmentStatus = selectedOption ? selectedOption.getAttribute('data-status') : '';
                    calculatePayrollValues(employmentStatus);
                });
            }

            // Initial calculation if employee is selected
            const employeeSelect = document.querySelector('select[name="employee_id"]');
            if (employeeSelect && employeeSelect.value) {
                const selectedOption = employeeSelect.options[employeeSelect.selectedIndex];
                const employmentStatus = selectedOption.getAttribute('data-status');
                calculatePayrollValues(employmentStatus);
            }
        });
    </script>
</body>

</html>
<?php ob_end_flush(); ?>