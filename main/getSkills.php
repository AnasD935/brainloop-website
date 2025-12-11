<?php
session_start();
require __DIR__ . '/db.php';

header('Content-Type: application/json');

$debugFile = __DIR__ . '/debug.txt';
function logD($msg){
    global $debugFile;
    file_put_contents($debugFile, "[".date("H:i:s")."] $msg\n", FILE_APPEND);
}

logD("===== New Request =====");

$user_id = $_SESSION['user_id'];
logD("Using FIXED user_id = $user_id");

// 1) طباعة كل الجدول للتأكد أنه مش فاضي
$all = $conn->query("SELECT * FROM user_matrix");

if(!$all){
    logD("ALL DATA ERROR: ".$conn->error);
} else {
    logD("Total rows in user_skills = ".$all->num_rows);
    while($r = $all->fetch_assoc()){
        logD("ROW: ".json_encode($r));
    }
}

// 2) الاستعلام الأساسي
$sql = "SELECT * FROM user_matrix WHERE user_id = $user_id";
logD("SQL = $sql");

$res = $conn->query($sql);

if(!$res){
    logD("SQL ERROR: ".$conn->error);
    echo json_encode(["error"=>"sql_error"]);
    exit;
}

logD("Rows for user_id=3: ".$res->num_rows);

// 3) لو وجدنا نتيجة
if($res->num_rows > 0){
    $row = $res->fetch_assoc();
    logD("Fetched exact row: ".json_encode($row));
}
else {
    // 4) فشلت؟ روح هات أول صف موجود
    logD("No row for user_id=3… Trying fallback…");

    $fallback = $conn->query("SELECT * FROM user_matrix LIMIT 1");

    if($fallback && $fallback->num_rows > 0){
        $row = $fallback->fetch_assoc();
        logD("Fallback row used: ".json_encode($row));
    } else {
        logD("ERROR: No data in user_skills at all!");
        echo json_encode(["error"=>"no_data"]);
        exit;
    }
}

// 5) تجهيز الريسبونس
$response = [
    "syntax_fundamentals"       => (int)$row["syntax_fundamentals"],
    "control_flow_logic"        => (int)$row["control_flow_logic"],
    "data_structures"           => (int)$row["data_structures"],
    "oop_design"                => (int)$row["oop_design"],
    "algorithms_complexity"     => (int)$row["algorithms_complexity"],
    "debugging_problem_solving" => (int)$row["debugging_problem_solving"]
];

logD("Final response: ".json_encode($response));
logD("===== END =====\n");

echo json_encode($response);
