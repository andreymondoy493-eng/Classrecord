<?php

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'grading_db');

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$msg = "";
$students = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']); 
    
    $avg = isset($_POST['avg_hidden']) ? $_POST['avg_hidden'] : 'N/A';
    $status = isset($_POST['status_hidden']) ? $_POST['status_hidden'] : 'Error'; 
    $final_score = isset($_POST['final_score_hidden']) ? $_POST['final_score_hidden'] : '5';

    $activity_score = isset($_POST['activity_score']) && $_POST['activity_score'] !== '' ? (int)$_POST['activity_score'] : 0;
    $groupings_score = isset($_POST['groupings_score']) && $_POST['groupings_score'] !== '' ? (int)$_POST['groupings_score'] : 0;
    $performance_task = isset($_POST['performance_task']) && $_POST['performance_task'] !== '' ? (int)$_POST['performance_task'] : 0;

    $avg_db = $avg === 'N/A' ? 0.00 : (float)$avg;

    $sql = "INSERT INTO students (name, activity_score, groupings_score, performance_task, final_avg, final_score, final_status) VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("siiidss", $name, $activity_score, $groupings_score, $performance_task, $avg_db, $final_score, $status);
        
        if ($stmt->execute()) {
            $msg = "<div class='alert success'>Student " . htmlspecialchars($name) . " added successfully! Average: {$avg}%, Status: {$status}.</div>";
        } else {
            $msg = "<div class='alert error'>Error saving record: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } else {
        $msg = "<div class='alert error'>Database error: Could not prepare statement.</div>";
    }
}

$sql_select = "SELECT id, name, final_avg, final_score, final_status FROM students ORDER BY id DESC";
$result = $conn->query($sql_select);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $students[] = [
            'name' => htmlspecialchars($row['name']),
            'avg' => $row['final_avg'] > 0 ? $row['final_avg'] : 'N/A',
            'final_score' => $row['final_score'],
            'status' => $row['final_status']
        ];
    }
}
$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weighted Grading System (1-5)</title>
    
    <style>
        :root {
            --primary: #4a90e2;
            --bg: #19690eff; 
            --white: #c9d8c8ff; 
            --text: #030303ff;
            --input-border: #ddd;
            --button-primary: #007bff; 
        }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background-color: var(--bg); 
            color: var(--text); 
            display: flex; 
            justify-content: center; 
            padding: 20px; 
        }
        .container { 
            width: 100%; 
            max-width: 900px; 
            background: var(--white); 
            box-shadow: 0 4px 15px rgba(0,0,0,0.4); 
            border-radius: 8px; 
            overflow: hidden; 
            display: flex; 
            flex-wrap: wrap; 
        }
        
        .form-section { 
            flex: 1; 
            padding: 30px; 
            border-right: 1px solid #ddd; 
            min-width: 300px; 
            background-color: #f0f0f0; 
        }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; }
        input[type="text"], input[type="number"] { 
            width: 100%; 
            padding: 10px; 
            border: 1px solid var(--input-border); 
            border-radius: 4px; 
            font-size: 16px; 
            box-sizing: border-box;
        }
        button { 
            width: 100%; 
            padding: 12px; 
            background: var(--button-primary); 
            color: white; 
            border: none; 
            border-radius: 4px; 
            font-size: 16px; 
            cursor: pointer; 
            transition: 0.3s; 
            margin-top: 15px;
        }
        button:hover { background: #0056b3; }

        .table-section { 
            flex: 1.5; 
            padding: 30px; 
            min-width: 300px; 
            background-color: var(--white); 
        }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; background: white; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #e9e9e9; }
        
        #final-report-box {
            border: 2px dashed #333; 
            padding: 15px;
            margin-top: 25px;
            text-align: center;
            background-color: #fff;
        }
        #final-report-box h3 { margin-top: 0; font-size: 1.2em; }
        #final-avg { font-size: 2.5em; font-weight: bold; margin: 10px 0; display: block; }
        #final-status { font-weight: bold; padding: 5px 10px; border-radius: 5px; display: inline-block; color: white; margin-top: 10px; }

        .status-Passed { background-color: #28a745; }  
        .status-Incomplete { background-color: #ffc107; color: #333; } 
        .status-Failed { background-color: #dc3545; } 
        .status-N-A { background-color: #ccc; } 
        
        .alert { padding: 10px; margin-bottom: 15px; border-radius: 4px; text-align: center; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

<div class="container">
    
    <div class="form-section">
        <h2>Weighted Score Entry</h2>
        <?php echo $msg; ?>
        
        <form id="gradingForm" method="POST" action="" onsubmit="return validateSubmission()">
            <div class="form-group">
                <label>Student Name</label>
                <input type="text" name="name" id="name" placeholder="Enter name..." required>
            </div>

            <div class="form-group">
                <label>Activity Score (30%)</label>
                <input type="number" name="activity_score" id="activity_score" min="0" max="100" placeholder="0 - 100" oninput="calculateRealTime()" >
            </div>
            
            <div class="form-group">
                <label>Groupings Score (30%)</label>
                <input type="number" name="groupings_score" id="groupings_score" min="0" max="100" placeholder="0 - 100" oninput="calculateRealTime()" >
            </div>
            
            <div class="form-group">
                <label>Performance Task (40%)</label>
                <input type="number" name="performance_task" id="performance_task" min="0" max="100" placeholder="0 - 100" oninput="calculateRealTime()" >
            </div>
            
            <button type="submit">SAVE RECORD</button>
            
            <div id="final-report-box">
                <h3>Final Report for: <span id="report-name">N/A</span></h3>
                <span id="final-avg">Avg: N/A</span>
                <p>Final Score: <span id="final-score">N/A</span></p>
                <div id="final-status" class="status-N-A">Status: N/A</div>
            </div>
            
            <input type="hidden" name="avg_hidden" id="avg_hidden">
            <input type="hidden" name="status_hidden" id="status_hidden">
            <input type="hidden" name="final_score_hidden" id="final_score_hidden">

        </form>
    </div>

    <div class="table-section">
        <h2>Class Record</h2>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Avg (%)</th>
                    <th>Score (1-5)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (!empty($students)) {
                    foreach($students as $student) {
                        $status_for_class = str_replace([' ', '(', ')', 'Missing Data'], '', $student['status']);
                        $status_class = "status-" . $status_for_class;

                        echo "<tr>";
                        echo "<td>" . $student['name'] . "</td>";
                        echo "<td>" . $student['avg'] . "</td>";
                        echo "<td>" . $student['final_score'] . "</td>";
                        echo "<td class='{$status_class}'>" . $student['status'] . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No students recorded yet.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const nameInput = document.getElementById('name');
    const activityInput = document.getElementById('activity_score');
    const groupingsInput = document.getElementById('groupings_score');
    const performanceInput = document.getElementById('performance_task');
    
    const reportName = document.getElementById('report-name');
    const finalAvg = document.getElementById('final-avg');
    const finalScore = document.getElementById('final-score');
    const finalStatus = document.getElementById('final-status');

    const avgHidden = document.getElementById('avg_hidden');
    const statusHidden = document.getElementById('status_hidden');
    const finalScoreHidden = document.getElementById('final_score_hidden');
    
    function validateSubmission() {
        calculateRealTime();

        const actVal = activityInput.value.trim();
        const grpVal = groupingsInput.value.trim();
        const perfVal = performanceInput.value.trim();
        const nameVal = nameInput.value.trim();
        
        if (nameVal === "") {
            alert("Please enter the Student Name.");
            return false;
        }

        const isMissingScore = actVal === "" || grpVal === "" || perfVal === "";

        if (isMissingScore) {
            avgHidden.value = 'N/A';
            statusHidden.value = 'Incomplete';
            finalScoreHidden.value = '4';
            
            const confirmSubmission = confirm(
                "Warning: One or more scores are missing. The student will be marked as 'Incomplete' (Score 4).\n\n" +
                "Click OK to save as INCOMPLETE, or Cancel to go back and add the scores."
            );
            
            if (confirmSubmission) {
                return true; 
            } else {
                return false; 
            }
        }
        
        return true; 
    }

    function calculateRealTime() {
        const name = nameInput.value.trim();
        const actVal = activityInput.value.trim();
        const grpVal = groupingsInput.value.trim();
        const perfVal = performanceInput.value.trim();

        const act = parseFloat(actVal) || 0;
        const grp = parseFloat(grpVal) || 0;
        const perf = parseFloat(perfVal) || 0;

        const isMissingScore = actVal === "" || grpVal === "" || perfVal === "";
        const isValidRange = (score) => score >= 0 && score <= 100;

        if (!isValidRange(act) || !isValidRange(grp) || !isValidRange(perf)) {
            finalAvg.innerText = 'Avg: N/A';
            finalScore.innerText = 'N/A';
            finalStatus.innerText = 'Status: Invalid Score';
            finalStatus.className = 'status-Failed'; 
            reportName.innerText = name || 'N/A';
            return;
        }
        
        if (isMissingScore) {
            finalAvg.innerText = 'Avg: N/A';
            finalScore.innerText = '4';
            finalStatus.innerText = 'Status: Incomplete (Missing Data)';
            finalStatus.className = 'status-Incomplete'; 
            reportName.innerText = name || 'N/A';
            
            avgHidden.value = 'N/A';
            statusHidden.value = 'Incomplete';
            finalScoreHidden.value = '4';
            return;
        }

        const weightedAvg = (act * 0.30) + (grp * 0.30) + (perf * 0.40);
        const finalAvgValue = weightedAvg.toFixed(2);
        
        let finalScoreValue = '';
        let status = '';
        let statusClass = '';

        if (weightedAvg >= 95) {
            finalScoreValue = '1';
            status = 'Passed';
            statusClass = 'status-Passed';
        } else if (weightedAvg >= 85) {
            finalScoreValue = '2';
            status = 'Passed';
            statusClass = 'status-Passed';
        } else if (weightedAvg >= 75) {
            finalScoreValue = '3';
            status = 'Passed';
            statusClass = 'status-Passed';
        } else if (weightedAvg >= 70) {
            finalScoreValue = '4';
            status = 'Incomplete';
            statusClass = 'status-Incomplete';
        } else {
            finalScoreValue = '5';
            status = 'Failed';
            statusClass = 'status-Failed';
        }

        reportName.innerText = name || 'N/A';
        finalAvg.innerText = `Avg: ${finalAvgValue}%`;
        finalScore.innerText = finalScoreValue;
        finalStatus.innerText = `Status: ${status}`;
        finalStatus.className = statusClass;
        
        avgHidden.value = finalAvgValue;
        statusHidden.value = status;
        finalScoreHidden.value = finalScoreValue;
    }

    nameInput.addEventListener('input', calculateRealTime);
    activityInput.addEventListener('input', calculateRealTime);
    groupingsInput.addEventListener('input', calculateRealTime);
    performanceInput.addEventListener('input', calculateRealTime);
    
    calculateRealTime(); 
</script>

</body>
</html>