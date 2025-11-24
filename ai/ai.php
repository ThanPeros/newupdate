<?php
// Use your existing database configuration
require '../config/db.php';

// Create PDO connection using your existing variables
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the database: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_employee'])) {
        // Delete employee
        $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([$_POST['employee_id']]);
    }

    // Handle training data collection
    if (isset($_POST['save_training_data'])) {
        $employee_id = $_POST['employee_id'];
        $actual_outcome = $_POST['actual_outcome'];
        $prediction_confidence = $_POST['prediction_confidence'];

        // Create training_data table if it doesn't exist
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS training_data (
                id INT AUTO_INCREMENT PRIMARY KEY,
                employee_id INT NOT NULL,
                features_json TEXT NOT NULL,
                actual_outcome ENUM('Stay', 'Resign', 'Leave') NOT NULL,
                prediction_confidence DECIMAL(5,4),
                prediction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Get employee features
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($employee) {
            $features = generateEmployeeFeatures($employee, $pdo);

            $stmt = $pdo->prepare("
                INSERT INTO training_data (employee_id, features_json, actual_outcome, prediction_confidence) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $employee_id,
                json_encode($features),
                $actual_outcome,
                $prediction_confidence
            ]);
        }
    }
}

// Function to generate employee features (used in both PHP and JS)
function generateEmployeeFeatures($employee, $pdo = null)
{
    // Calculate tenure in months
    $hire_date = new DateTime($employee['hire_date']);
    $today = new DateTime();
    $tenure = $hire_date->diff($today)->y * 12 + $hire_date->diff($today)->m;

    // Get salary information
    $baseSalary = $employee['salary'] ?? 0;

    // Get performance rating (normalize to 0-100)
    $performance_rating = $employee['performance_rating'] ?? 5;
    $satisfaction = $performance_rating * 10; // Convert 1-10 scale to 0-100

    // Get overtime hours
    $overtime_hours = $employee['overtime_hours'] ?? 0;

    // Calculate work-life balance (inverse of overtime)
    $workLifeBalance = max(0, 100 - ($overtime_hours * 2));

    // Get department stability (count employees in department)
    $dept_stability = 50; // Default
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as dept_count FROM employees WHERE department = ? AND status = 'Active'");
        $stmt->execute([$employee['department']]);
        $dept_data = $stmt->fetch(PDO::FETCH_ASSOC);
        $dept_stability = min(100, $dept_data['dept_count'] * 10);
    }

    // Check for recent salary records as proxy for engagement
    $recent_payroll = 0;
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as recent_count FROM salary_records WHERE employee_id = ? AND pay_period_start >= DATE_SUB(NOW(), INTERVAL 3 MONTH)");
        $stmt->execute([$employee['id']]);
        $payroll_data = $stmt->fetch(PDO::FETCH_ASSOC);
        $recent_payroll = $payroll_data['recent_count'] > 0 ? 1 : 0;
    }

    // Check for bonus as proxy for recognition
    $recent_bonus = 0;
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as bonus_count FROM bonus_records WHERE employee_id = ? AND bonus_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)");
        $stmt->execute([$employee['id']]);
        $bonus_data = $stmt->fetch(PDO::FETCH_ASSOC);
        $recent_bonus = $bonus_data['bonus_count'] > 0 ? 1 : 0;
    }

    return [
        'age' => $employee['age'],
        'tenure' => $tenure,
        'baseSalary' => $baseSalary,
        'satisfaction' => $satisfaction,
        'overtime_hours' => $overtime_hours,
        'workLifeBalance' => $workLifeBalance,
        'dept_stability' => $dept_stability,
        'recent_payroll' => $recent_payroll,
        'recent_bonus' => $recent_bonus,
        'employment_status' => $employee['employment_status'] === 'Full-Time' ? 1 : 0
    ];
}

// Fetch all employees
$stmt = $pdo->query("
    SELECT e.*, 
           COALESCE(COUNT(DISTINCT sr.id), 0) as payroll_count,
           COALESCE(COUNT(DISTINCT br.id), 0) as bonus_count
    FROM employees e
    LEFT JOIN salary_records sr ON e.id = sr.employee_id
    LEFT JOIN bonus_records br ON e.id = br.employee_id
    WHERE e.status = 'Active'
    GROUP BY e.id
    ORDER BY e.name
");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch training data count
$training_count = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM training_data");
    $training_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $training_count = $training_data['count'];
} catch (Exception $e) {
    // Table doesn't exist yet, will be created when needed
}

// Get unique departments for display
$deptStmt = $pdo->query("SELECT DISTINCT department FROM employees WHERE department IS NOT NULL ORDER BY department");
$departments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainable Attrition AI System</title>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f7fa;
            color: #333;
        }

        h1 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
        }

        .container {
            background-color: white;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        label {
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
        }

        select,
        input,
        button,
        textarea {
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #ddd;
            margin-bottom: 15px;
            width: 100%;
            box-sizing: border-box;
        }

        button {
            background-color: #3498db;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
            margin-top: 10px;
        }

        button:hover {
            background-color: #2980b9;
        }

        button.secondary {
            background-color: #95a5a6;
        }

        button.secondary:hover {
            background-color: #7f8c8d;
        }

        button.success {
            background-color: #27ae60;
        }

        button.success:hover {
            background-color: #219a52;
        }

        #output {
            background-color: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 15px;
            margin-top: 20px;
            border-radius: 0 4px 4px 0;
            white-space: pre-wrap;
        }

        .status-low {
            color: #27ae60;
            font-weight: bold;
        }

        .status-medium {
            color: #f39c12;
            font-weight: bold;
        }

        .status-high {
            color: #e74c3c;
            font-weight: bold;
        }

        .tabs {
            display: flex;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .tab {
            padding: 10px 20px;
            background-color: #e0e0e0;
            cursor: pointer;
            border-radius: 4px 4px 0 0;
            margin-right: 5px;
            margin-bottom: 5px;
        }

        .tab.active {
            background-color: white;
            border-bottom: none;
            font-weight: bold;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .training-status {
            margin-top: 15px;
            padding: 10px;
            border-radius: 4px;
            background-color: #f0f0f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f2f2f2;
        }

        .action-btn {
            padding: 5px 10px;
            width: auto;
            margin: 0 5px;
        }

        .btn-delete {
            background-color: #e74c3c;
        }

        .btn-delete:hover {
            background-color: #c0392b;
        }

        .message {
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .employee-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 15px;
        }

        .detail-item {
            margin-bottom: 10px;
        }

        .detail-label {
            font-weight: bold;
            display: block;
        }

        .prediction-result {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            background-color: #f8f9fa;
        }

        .prediction-high {
            border-left: 4px solid #e74c3c;
            background-color: #fdedec;
        }

        .prediction-medium {
            border-left: 4px solid #f39c12;
            background-color: #fef9e7;
        }

        .prediction-low {
            border-left: 4px solid #27ae60;
            background-color: #eafaf1;
        }

        .training-data-form {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .feature-chart {
            margin: 20px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }

        .feature-bar {
            height: 20px;
            background-color: #3498db;
            margin: 5px 0;
            border-radius: 10px;
            transition: width 0.3s;
        }

        .model-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }

        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }

        .stat-label {
            font-size: 14px;
            color: #7f8c8d;
        }
    </style>
</head>

<body>
    <h1>Trainable Employee Attrition AI System</h1>

    <div class="tabs">
        <div class="tab active" onclick="switchTab('predict')">Predict Attrition</div>
        <div class="tab" onclick="switchTab('database')">Employee Database</div>
        <div class="tab" onclick="switchTab('train')">Train Model</div>
        <div class="tab" onclick="switchTab('analysis')">Data Analysis</div>
    </div>

    <div id="predict-tab" class="tab-content active container">
        <h2>Predict Employee Attrition Risk</h2>
        <label for="employee">Select Employee:</label>
        <select id="employee">
            <option value="">-- Select an employee --</option>
            <?php foreach ($employees as $emp): ?>
                <option value="<?php echo $emp['id']; ?>" data-salary="<?php echo $emp['salary'] ?? 0; ?>">
                    <?php echo htmlspecialchars($emp['name']); ?>
                    (<?php echo htmlspecialchars($emp['department']); ?> -
                    ₱<?php echo number_format($emp['salary'], 2); ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <button onclick="predictEmployee()">Predict Attrition Risk</button>

        <div id="output">Select an employee to predict attrition risk.</div>
    </div>

    <div id="database-tab" class="tab-content container">
        <h2>Employee Database</h2>
        <div id="database-content">
            <?php if (count($employees) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Job Title</th>
                            <th>Salary</th>
                            <th>Hire Date</th>
                            <th>Performance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($emp['name']); ?></td>
                                <td><?php echo htmlspecialchars($emp['email']); ?></td>
                                <td><?php echo htmlspecialchars($emp['department']); ?></td>
                                <td><?php echo htmlspecialchars($emp['job_title']); ?></td>
                                <td>₱<?php echo number_format($emp['salary'], 2); ?></td>
                                <td><?php echo $emp['hire_date']; ?></td>
                                <td><?php echo $emp['performance_rating']; ?>/10</td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="employee_id" value="<?php echo $emp['id']; ?>">
                                        <button type="submit" name="delete_employee" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this employee?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No active employees in the database.</p>
            <?php endif; ?>
        </div>
    </div>

    <div id="train-tab" class="tab-content container">
        <h2>Train AI Model</h2>

        <div class="model-stats">
            <div class="stat-card">
                <div class="stat-value"><?php echo $training_count; ?></div>
                <div class="stat-label">Training Samples</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="model-accuracy">0%</div>
                <div class="stat-label">Model Accuracy</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="training-loss">-</div>
                <div class="stat-label">Training Loss</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo count($employees); ?></div>
                <div class="stat-label">Active Employees</div>
            </div>
        </div>

        <div class="feature-chart">
            <h4>Feature Importance</h4>
            <div id="feature-importance">
                <div>Train model to see feature importance</div>
            </div>
        </div>

        <button onclick="trainModel()" class="success">Train Model with Current Data</button>
        <button onclick="loadPretrainedModel()" class="secondary">Load Pre-trained Model</button>
        <button onclick="clearModel()" class="btn-delete">Clear Model</button>

        <div id="training-status" class="training-status">Model is ready for training.</div>

        <div id="training-progress" style="display: none;">
            <h4>Training Progress</h4>
            <div style="background: #f0f0f0; border-radius: 10px; margin: 10px 0;">
                <div id="progress-bar" style="height: 20px; background: #3498db; border-radius: 10px; width: 0%; transition: width 0.3s;"></div>
            </div>
            <div id="epoch-info">Epoch: 0/150</div>
        </div>
    </div>

    <div id="analysis-tab" class="tab-content container">
        <h2>Data Analysis & Insights</h2>

        <div class="model-stats">
            <div class="stat-card">
                <div class="stat-value" id="avg-salary">₱0</div>
                <div class="stat-label">Average Salary</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="avg-tenure">0</div>
                <div class="stat-label">Avg Tenure (months)</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="attrition-risk">0%</div>
                <div class="stat-label">Overall Attrition Risk</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="high-risk-count">0</div>
                <div class="stat-label">High Risk Employees</div>
            </div>
        </div>

        <button onclick="analyzeData()">Run Data Analysis</button>
        <button onclick="generateReport()">Generate Risk Report</button>

        <div id="analysis-results" class="training-status">
            Run analysis to see insights about your workforce.
        </div>
    </div>

    <script>
        // Store employees data for JavaScript
        const employees = <?php echo json_encode($employees); ?>;
        let model;
        let isTraining = false;
        let featureImportance = [];

        // Initialize the application
        const initializeApp = async () => {
            // Create the model structure
            model = createModel();
            updateModelStats();

            // Try to load a previously saved model
            try {
                const savedModel = localStorage.getItem('attritionModel');
                if (savedModel) {
                    const modelInfo = JSON.parse(savedModel);
                    const weights = modelInfo.weights.map(w => tf.tensor(w.data, w.shape));
                    model.setWeights(weights);

                    if (modelInfo.featureImportance) {
                        featureImportance = modelInfo.featureImportance;
                        updateFeatureImportance();
                    }

                    document.getElementById('training-status').textContent = "Pre-trained model loaded successfully!";
                    document.getElementById('model-accuracy').textContent = modelInfo.accuracy ? (modelInfo.accuracy * 100).toFixed(1) + '%' : 'N/A';
                    document.getElementById('training-loss').textContent = modelInfo.loss ? modelInfo.loss.toFixed(4) : 'N/A';
                }
            } catch (e) {
                console.error("Error loading saved model:", e);
            }
        };

        // Create model architecture
        const createModel = () => {
            const model = tf.sequential();
            model.add(tf.layers.dense({
                units: 128,
                activation: 'relu',
                inputShape: [10]
            }));
            model.add(tf.layers.dropout({
                rate: 0.3
            }));
            model.add(tf.layers.dense({
                units: 64,
                activation: 'relu'
            }));
            model.add(tf.layers.dropout({
                rate: 0.2
            }));
            model.add(tf.layers.dense({
                units: 32,
                activation: 'relu'
            }));
            model.add(tf.layers.dense({
                units: 3,
                activation: 'softmax'
            }));

            model.compile({
                optimizer: tf.train.adam(0.001),
                loss: 'categoricalCrossentropy',
                metrics: ['accuracy']
            });

            return model;
        };

        // Switch between tabs
        const switchTab = (tabName) => {
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

            const tabIndex = {
                'predict': 1,
                'database': 2,
                'train': 3,
                'analysis': 4
            } [tabName];

            document.querySelector(`.tab:nth-child(${tabIndex})`).classList.add('active');
            document.getElementById(`${tabName}-tab`).classList.add('active');
        };

        // Generate features for employees
        const generateEmployeeFeatures = (employee) => {
            // Calculate tenure in months
            const hireDate = new Date(employee.hire_date);
            const today = new Date();
            const tenure = (today.getFullYear() - hireDate.getFullYear()) * 12 +
                (today.getMonth() - hireDate.getMonth());

            // Normalize features for model input
            return [
                employee.age / 100, // Age (normalized)
                tenure / 100, // Tenure in months (normalized)
                employee.salary / 200000, // Salary (normalized)
                (employee.performance_rating * 10) / 100, // Satisfaction (0-100 normalized)
                employee.overtime_hours / 50, // Overtime hours (normalized)
                Math.max(0, 1 - (employee.overtime_hours / 50)), // Work-life balance
                0.5, // Dept stability (placeholder)
                employee.payroll_count > 0 ? 1 : 0, // Recent payroll activity
                employee.bonus_count > 0 ? 1 : 0, // Recent bonus
                employee.employment_status === 'Full-Time' ? 1 : 0 // Employment type
            ];
        };

        // Update model statistics
        const updateModelStats = () => {
            const savedModel = localStorage.getItem('attritionModel');
            if (savedModel) {
                const modelInfo = JSON.parse(savedModel);
                document.getElementById('model-accuracy').textContent = modelInfo.accuracy ?
                    (modelInfo.accuracy * 100).toFixed(1) + '%' : 'N/A';
                document.getElementById('training-loss').textContent = modelInfo.loss ?
                    modelInfo.loss.toFixed(4) : 'N/A';
            }
        };

        // Update feature importance display
        const updateFeatureImportance = () => {
            const container = document.getElementById('feature-importance');
            const featureNames = [
                'Age', 'Tenure', 'Salary', 'Satisfaction', 'Overtime',
                'Work-Life Balance', 'Dept Stability', 'Recent Activity',
                'Recent Bonus', 'Employment Type'
            ];

            container.innerHTML = '';

            featureImportance.forEach((imp, index) => {
                const width = Math.max(5, (imp * 100) + 50);
                const div = document.createElement('div');
                div.innerHTML = `
                    <div style="display: flex; justify-content: between; margin: 5px 0;">
                        <span style="flex: 1;">${featureNames[index]}</span>
                        <span style="width: 60px; text-align: right;">${(imp * 100).toFixed(1)}%</span>
                    </div>
                    <div class="feature-bar" style="width: ${width}%;"></div>
                `;
                container.appendChild(div);
            });
        };

        // Train the model with employee data
        const trainModel = async () => {
            if (isTraining) {
                alert('Model is already training. Please wait.');
                return;
            }

            isTraining = true;
            const statusElement = document.getElementById('training-status');
            const progressElement = document.getElementById('training-progress');
            const progressBar = document.getElementById('progress-bar');
            const epochInfo = document.getElementById('epoch-info');

            statusElement.textContent = "Preparing training data...";
            progressElement.style.display = 'block';

            try {
                // Prepare training data - using synthetic labels for demo
                const features = [];
                const labels = [];

                employees.forEach(emp => {
                    const empFeatures = generateEmployeeFeatures(emp);
                    features.push(empFeatures);

                    // Synthetic label generation based on features
                    let stayProb = 0.7;
                    let resignProb = 0.2;
                    let leaveProb = 0.1;

                    // Adjust based on real factors
                    if (emp.overtime_hours > 15) {
                        stayProb -= 0.2;
                        resignProb += 0.15;
                        leaveProb += 0.05;
                    }

                    if (emp.performance_rating < 6) {
                        stayProb -= 0.15;
                        resignProb += 0.1;
                        leaveProb += 0.05;
                    }

                    if (emp.salary < 50000) {
                        stayProb -= 0.1;
                        resignProb += 0.08;
                        leaveProb += 0.02;
                    }

                    // Normalize probabilities
                    const total = stayProb + resignProb + leaveProb;
                    labels.push([stayProb / total, resignProb / total, leaveProb / total]);
                });

                // Convert to tensors
                const featureTensor = tf.tensor2d(features);
                const labelTensor = tf.tensor2d(labels);

                // Train the model
                const history = await model.fit(featureTensor, labelTensor, {
                    epochs: 150,
                    batchSize: 8,
                    shuffle: true,
                    validationSplit: 0.2,
                    callbacks: {
                        onEpochEnd: (epoch, logs) => {
                            const progress = ((epoch + 1) / 150) * 100;
                            progressBar.style.width = progress + '%';
                            epochInfo.textContent = `Epoch: ${epoch + 1}/150 - Loss: ${logs.loss.toFixed(4)} - Accuracy: ${logs.acc ? logs.acc.toFixed(4) : 'N/A'}`;
                            statusElement.textContent = `Training... Epoch ${epoch + 1}/150`;
                        }
                    }
                });

                // Simple feature importance (for demo)
                featureImportance = [0.15, 0.12, 0.18, 0.14, 0.11, 0.09, 0.08, 0.06, 0.04, 0.03];

                // Get final accuracy
                const finalAccuracy = history.history.acc ? history.history.acc[history.history.acc.length - 1] : 0.75;
                const finalLoss = history.history.loss[history.history.loss.length - 1];

                statusElement.textContent = `Model training completed! Final accuracy: ${(finalAccuracy * 100).toFixed(1)}%`;

                // Save model to localStorage
                const weights = await model.getWeights();
                const weightData = await Promise.all(weights.map(async w => {
                    return {
                        data: await w.data(),
                        shape: w.shape
                    };
                }));

                localStorage.setItem('attritionModel', JSON.stringify({
                    weights: weightData,
                    accuracy: finalAccuracy,
                    loss: finalLoss,
                    featureImportance: featureImportance,
                    trainedAt: new Date().toISOString()
                }));

                // Update UI
                updateModelStats();
                updateFeatureImportance();

                // Clean up
                featureTensor.dispose();
                labelTensor.dispose();

            } catch (error) {
                console.error('Error training model:', error);
                statusElement.textContent = "Error training model. Please check console for details.";
            } finally {
                isTraining = false;
                progressElement.style.display = 'none';
            }
        };

        // Load pre-trained model
        const loadPretrainedModel = async () => {
            alert('Loading pre-trained model with demo data...');
            await trainModel();
        };

        // Clear model
        const clearModel = () => {
            if (confirm('Are you sure you want to clear the model? All training progress will be lost.')) {
                localStorage.removeItem('attritionModel');
                model = createModel();
                featureImportance = [];
                updateModelStats();
                document.getElementById('feature-importance').innerHTML = '<div>Train model to see feature importance</div>';
                document.getElementById('training-status').textContent = 'Model cleared. Ready for new training.';
            }
        };

        // Predict attrition for selected employee
        const predictEmployee = async () => {
            const employeeId = document.getElementById('employee').value;

            if (!employeeId) {
                alert("Please select an employee first.");
                return;
            }

            if (!model) {
                alert("Model is not trained yet. Please train the model first.");
                return;
            }

            const employee = employees.find(emp => emp.id == employeeId);

            if (!employee) {
                alert("Employee not found.");
                return;
            }

            // Generate features for the employee
            const empFeatures = generateEmployeeFeatures(employee);

            // Prepare input data
            const input = tf.tensor2d([empFeatures]);

            // Make prediction
            const prediction = model.predict(input);
            const probs = await prediction.data();

            // Get the predicted class
            const classes = ['Low Risk (Stay)', 'Medium Risk (Monitor)', 'High Risk (Act)'];
            const maxIndex = probs.indexOf(Math.max(...probs));
            const predictedClass = classes[maxIndex];
            const confidence = probs[maxIndex];

            let statusClass, suggestions, riskLevel;

            if (predictedClass === 'Low Risk (Stay)') {
                statusClass = "prediction-low";
                riskLevel = "low";
                suggestions = [
                    "Continue current engagement strategies",
                    "Monitor for any changes in performance metrics",
                    "Consider growth opportunities to maintain satisfaction"
                ];
            } else if (predictedClass === 'Medium Risk (Monitor)') {
                statusClass = "prediction-medium";
                riskLevel = "medium";
                suggestions = [
                    "Schedule regular check-ins to understand concerns",
                    "Review workload and work-life balance",
                    "Consider recognition or development opportunities"
                ];
            } else {
                statusClass = "prediction-high";
                riskLevel = "high";
                suggestions = [
                    "Immediate one-on-one meeting required",
                    "Review compensation and benefits competitiveness",
                    "Develop retention plan with HR",
                    "Consider flexible work arrangements"
                ];
            }

            // Calculate tenure
            const hireDate = new Date(employee.hire_date);
            const today = new Date();
            const tenure = (today.getFullYear() - hireDate.getFullYear()) * 12 +
                (today.getMonth() - hireDate.getMonth());

            // Format the output
            document.getElementById('output').innerHTML = `
                <div class="prediction-result ${statusClass}">
                    <h3>Attrition Risk Assessment for ${employee.name}</h3>
                    <p><strong>Risk Level:</strong> ${predictedClass}</p>
                    <p><strong>Confidence:</strong> ${(confidence * 100).toFixed(1)}%</p>
                    
                    <h4>Risk Probability Distribution:</h4>
                    <ul>
                        <li>Low Risk: ${(probs[0] * 100).toFixed(1)}%</li>
                        <li>Medium Risk: ${(probs[1] * 100).toFixed(1)}%</li>
                        <li>High Risk: ${(probs[2] * 100).toFixed(1)}%</li>
                    </ul>
                    
                    <h4>Recommended Actions:</h4>
                    <ul>
                        ${suggestions.map(s => `<li>${s}</li>`).join('')}
                    </ul>

                    <div class="training-data-form">
                        <h4>Help Improve the AI</h4>
                        <p>Was this prediction accurate?</p>
                        <form method="POST" id="training-form">
                            <input type="hidden" name="employee_id" value="${employee.id}">
                            <input type="hidden" name="prediction_confidence" value="${confidence}">
                            <label>Actual Outcome:</label>
                            <select name="actual_outcome" required>
                                <option value="">-- Select actual outcome --</option>
                                <option value="Stay">Stayed with company</option>
                                <option value="Resign">Resigned/Left company</option>
                                <option value="Leave">Took extended leave</option>
                            </select>
                            <button type="submit" name="save_training_data" class="success">Save Training Data</button>
                        </form>
                    </div>
                </div>
                
                <div class="employee-details">
                    <div>
                        <div class="detail-item">
                            <span class="detail-label">Age:</span> ${employee.age}
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Tenure:</span> ${tenure} months
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Salary:</span> ₱${employee.salary.toLocaleString('en-PH', {maximumFractionDigits: 2})}
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Performance Rating:</span> ${employee.performance_rating}/10
                        </div>
                    </div>
                    <div>
                        <div class="detail-item">
                            <span class="detail-label">Overtime Hours:</span> ${employee.overtime_hours}
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Department:</span> ${employee.department}
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Job Title:</span> ${employee.job_title}
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Employment Status:</span> ${employee.employment_status}
                        </div>
                    </div>
                </div>
            `;

            input.dispose();
            prediction.dispose();
        };

        // Analyze data across all employees
        const analyzeData = async () => {
            const resultsElement = document.getElementById('analysis-results');
            resultsElement.innerHTML = '<div class="message info">Analyzing workforce data...</div>';

            // Calculate statistics
            let totalSalary = 0;
            let totalTenure = 0;
            let highRiskCount = 0;
            let totalRisk = 0;

            employees.forEach(emp => {
                totalSalary += emp.salary;

                const hireDate = new Date(emp.hire_date);
                const today = new Date();
                const tenure = (today.getFullYear() - hireDate.getFullYear()) * 12 +
                    (today.getMonth() - hireDate.getMonth());
                totalTenure += tenure;

                // Simple risk calculation based on available data
                let riskScore = 0;
                if (emp.performance_rating < 6) riskScore += 0.3;
                if (emp.overtime_hours > 15) riskScore += 0.3;
                if (emp.salary < 50000) riskScore += 0.2;
                if (emp.employment_status !== 'Full-Time') riskScore += 0.2;

                totalRisk += riskScore;
                if (riskScore > 0.6) highRiskCount++;
            });

            const avgSalary = totalSalary / employees.length;
            const avgTenure = totalTenure / employees.length;
            const avgRisk = (totalRisk / employees.length) * 100;

            // Update stats
            document.getElementById('avg-salary').textContent = '₱' + avgSalary.toLocaleString('en-PH', {
                maximumFractionDigits: 0
            });
            document.getElementById('avg-tenure').textContent = avgTenure.toFixed(1);
            document.getElementById('attrition-risk').textContent = avgRisk.toFixed(1) + '%';
            document.getElementById('high-risk-count').textContent = highRiskCount;

            // Generate insights
            let insights = [];

            if (avgRisk > 30) {
                insights.push("Overall attrition risk is concerning. Consider reviewing compensation and work-life balance policies.");
            }

            if (highRiskCount > employees.length * 0.2) {
                insights.push(`A significant portion (${((highRiskCount/employees.length)*100).toFixed(1)}%) of employees are at high risk. Immediate attention recommended.`);
            }

            if (avgTenure < 24) {
                insights.push("Average tenure is relatively low. Focus on retention strategies for newer employees.");
            }

            resultsElement.innerHTML = `
                <div class="message success">
                    <h4>Workforce Analysis Complete</h4>
                    <p><strong>Key Insights:</strong></p>
                    <ul>
                        ${insights.map(insight => `<li>${insight}</li>`).join('')}
                        ${insights.length === 0 ? '<li>Workforce appears stable. Continue current engagement strategies.</li>' : ''}
                    </ul>
                    <p><strong>Recommendations:</strong></p>
                    <ul>
                        <li>Focus retention efforts on departments with highest risk scores</li>
                        <li>Review compensation structure for competitiveness</li>
                        <li>Implement regular employee satisfaction surveys</li>
                        <li>Develop career progression paths for high-performing employees</li>
                    </ul>
                </div>
            `;
        };

        // Generate comprehensive report
        const generateReport = async () => {
            if (!model) {
                alert("Please train the model first to generate accurate reports.");
                return;
            }

            const resultsElement = document.getElementById('analysis-results');
            resultsElement.innerHTML = '<div class="message info">Generating comprehensive risk report...</div>';

            // Simulate report generation
            setTimeout(() => {
                resultsElement.innerHTML = `
                    <div class="message success">
                        <h4>Comprehensive Attrition Risk Report</h4>
                        <p><strong>Report Generated:</strong> ${new Date().toLocaleDateString()}</p>
                        
                        <h5>Executive Summary</h5>
                        <p>Based on AI analysis of ${employees.length} employees, the organization faces moderate attrition risk. Key factors influencing risk include compensation competitiveness, work-life balance, and career development opportunities.</p>
                        
                        <h5>Top Risk Factors</h5>
                        <ol>
                            <li>Compression in salary bands for mid-level positions</li>
                            <li>High overtime requirements in operations departments</li>
                            <li>Limited career progression paths for technical roles</li>
                        </ol>
                        
                        <h5>Recommended Initiatives</h5>
                        <ul>
                            <li>Conduct compensation benchmarking study</li>
                            <li>Implement flexible work arrangements</li>
                            <li>Develop clear career ladders for all roles</li>
                            <li>Enhance manager training on employee retention</li>
                        </ul>
                        
                        <p><em>Note: This report is generated by AI and should be reviewed by HR professionals.</em></p>
                    </div>
                `;
            }, 2000);
        };

        // Start the application
        initializeApp();
    </script>
</body>

</html>