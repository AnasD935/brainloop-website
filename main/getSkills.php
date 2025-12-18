<?php
session_start();
require __DIR__ . '/db.php';

header('Content-Type: application/json');

$debugFile = __DIR__ . '/debug.txt';
function logD($msg) {
    global $debugFile;
    file_put_contents($debugFile, "[".date("H:i:s")."] $msg\n", FILE_APPEND);
}

logD("===== New Request =====");

// Get user_id from session
$user_id = $_SESSION['user_id'];
logD("Processing request for user_id = $user_id");

// Debug: Log all rows (for debugging purposes only - remove in production)
$all = $conn->query("SELECT * FROM user_matrix");
if(!$all) {
    logD("DEBUG: Error fetching all user_matrix data: ".$conn->error);
} else {
    logD("DEBUG: Total rows in user_matrix = ".$all->num_rows);
    while($r = $all->fetch_assoc()) {
        logD("DEBUG: ROW: ".json_encode($r));
    }
}

// Prepare and execute query with parameterized statement for security
$stmt = $conn->prepare("SELECT * FROM user_matrix WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

if(!$res) {
    $error = $conn->error;
    logD("ERROR: Failed to fetch user data: $error");
    echo json_encode(["error" => "database_error", "message" => "Failed to fetch user data"]);
    exit;
}

// If user has no entry in user_matrix, create one with default values
if($res->num_rows === 0) {
    logD("No entry found for user_id=$user_id. Creating default entry...");
    
    // Default skill values (all set to 0)
    $defaultValues = [
        'syntax_fundamentals' => 0,
        'control_flow_logic' => 0,
        'data_structures' => 0,
        'oop_design' => 0,
        'algorithms_complexity' => 0,
        'debugging_problem_solving' => 0
    ];
    
    // Insert new row with default values
    $insertStmt = $conn->prepare("
        INSERT INTO user_matrix (
            user_id, 
            syntax_fundamentals, 
            control_flow_logic, 
            data_structures, 
            oop_design, 
            algorithms_complexity, 
            debugging_problem_solving
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $insertStmt->bind_param(
        "iiiiiii",
        $user_id,
        $defaultValues['syntax_fundamentals'],
        $defaultValues['control_flow_logic'],
        $defaultValues['data_structures'],
        $defaultValues['oop_design'],
        $defaultValues['algorithms_complexity'],
        $defaultValues['debugging_problem_solving']
    );
    
    if(!$insertStmt->execute()) {
        $error = $conn->error;
        logD("ERROR: Failed to create default entry for user_id=$user_id: $error");
        echo json_encode(["error" => "database_error", "message" => "Failed to initialize user data"]);
        exit;
    }
    
    logD("Created default entry for user_id=$user_id");
    $row = $defaultValues;
    $row['user_id'] = $user_id;
} else {
    // User has existing entry, fetch it
    $row = $res->fetch_assoc();
    logD("Fetched existing data for user_id=$user_id: ".json_encode($row));
}

// Prepare response
$response = [
    "syntax_fundamentals"       => (int)$row["syntax_fundamentals"],
    "control_flow_logic"        => (int)$row["control_flow_logic"],
    "data_structures"           => (int)$row["data_structures"],
    "oop_design"                => (int)$row["oop_design"],
    "algorithms_complexity"     => (int)$row["algorithms_complexity"],
    "debugging_problem_solving" => (int)$row["debugging_problem_solving"]
];

logD("Sending response: ".json_encode($response));
logD("===== END =====\n");

echo json_encode($response);
