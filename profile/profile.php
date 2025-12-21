<?php
global $conn;
include 'db.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;

if (!$user_id) {
    header('Location: login.php'); // redirect if not logged in
    exit;
}

// Fetch user info + subscription
$stmt = $conn->prepare("SELECT name, email, is_subscriber FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$userData = $result->fetch_assoc();
$name = $userData['name'] ?? '';
$email = $userData['email'] ?? '';
$is_subscriber = $userData['is_subscriber'] ?? 0; // 1 = Premium, 0 = Free
$stmt->close();

// Determine current plan
$currentPlan = $is_subscriber ? "Premium" : "Free";

// Fetch last completed course from user_courses
$lastCourseQuery = "
SELECT uc.course_id
FROM user_courses uc
WHERE uc.user_id = ? AND uc.status = 'completed'
ORDER BY uc.completed_at DESC
LIMIT 1
";

$stmt = $conn->prepare($lastCourseQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$lastCourseData = $result->fetch_assoc();
$lastCourseId = $lastCourseData['course_id'] ?? 0;
$stmt->close();

// Convert course_id to name
switch ($lastCourseId) {
    case 1:
        $lastCourse = "Beginner";
        break;
    case 2:
        $lastCourse = "Intermediate";
        break;
    case 3:
        $lastCourse = "Professional";
        break;
    default:
        $lastCourse = "None";
        break;
}

// Fetch all completed courses for badges
$completedCoursesQuery = "
SELECT course_id
FROM user_courses
WHERE user_id = ? AND status = 'completed'
";
$stmt = $conn->prepare($completedCoursesQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$completedCourses = [];
while ($row = $result->fetch_assoc()) {
    $completedCourses[] = $row['course_id'];
}
$stmt->close();

// Fetch overall progress from lessons
$totalQuery = "SELECT COUNT(*) as total FROM lessons";
$totalResult = $conn->query($totalQuery);
$totalLessons = $totalResult->fetch_assoc()['total'] ?? 0;

$completedQuery = "
SELECT COUNT(ul.lesson_id) as completed
FROM lessons l
LEFT JOIN user_lessons ul
  ON ul.lesson_id = l.id AND ul.user_id = ? AND ul.completed = 1
";
$stmt = $conn->prepare($completedQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$completedData = $result->fetch_assoc();
$completedLessons = $completedData['completed'] ?? 0;
$stmt->close();

$overallPercent = $totalLessons > 0 ? ($completedLessons / $totalLessons) * 100 : 0;

// Update user's progress in the users table
$stmt = $conn->prepare("UPDATE users SET progress = ? WHERE id = ?");
$overallPercentRounded = round($overallPercent, 2); // round to 2 decimals
$stmt->bind_param("di", $overallPercentRounded, $user_id);
$stmt->execute();
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile</title>
<link rel="icon" type="image/png" href="../favicon-96x96.png" sizes="200x200" />
<link rel="icon" type="image/svg+xml" href="../favicon.svg" />
<link rel="shortcut icon" href="../favicon.ico" />
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
<link rel="manifest" href="/site.webmanifest" />
<link href="style.css" rel="stylesheet">
<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
<script>
google.charts.load("current", {packages:["corechart"]});
google.charts.setOnLoadCallback(drawChart);

function drawChart() {
    var percent = <?= round($overallPercent, 2) ?>;

    var data = google.visualization.arrayToDataTable([
        ['Task', 'Percent'],
        ['Completed', percent],
        ['Remaining', 100 - percent]
    ]);

    var options = {
        pieHole: 0.65,
        colors: ['#00E098', '#E0E0E0'],
        legend: 'none',
        pieSliceText: 'none',
        chartArea: { width: '90%', height: '90%' },
    };

    var chart = new google.visualization.PieChart(document.getElementById('donut'));
    chart.draw(data, options);

    let centerText = document.createElement("div");
    centerText.innerHTML = Math.round(percent) + "%";
    centerText.style.position = "relative";
    centerText.style.top = "-120px";
    centerText.style.left = "0";
    centerText.style.textAlign = "center";
    centerText.style.fontSize = "30px";
    centerText.style.fontWeight = "700";
    centerText.style.color = "#00E098";
    centerText.style.marginTop = "20px";
    document.getElementById("donut").appendChild(centerText);
}
</script>
<style>
#donut { width: 170px; height: 170px; position: relative; }
/* rest of your CSS goes here */
</style>
</head>
<body>
<div id="bar">
    <ul class="barList">
        <li><img src="/web-fall-project/img/logoWhite.png" width="50px" height="50px"></li>
        <li><a href="../main/main.php">Courses</a></li>
        <li><a href="../question/quitons.php">Quiz</a></li>
        <li><a href="../pricing/pricing.html">Change plan</a></li>
        <li><a href="../sandBox.html">Sandbox</a></li>
    </ul>
    <a href="../profile/profile.php">
    <img id="profile" src="/web-fall-project/img/user.png" height="35" width="35" style="margin: 8px 24px 8px 0px;">
    </a>
</div>

<div class="main">
    <div class="profile">
        <div class="up">
            <div> 
                <img src="../img/user.png" height="200px" width="200px" style="margin-left: 20px;">
            </div>
            <div class="info">
                <h4><?= htmlspecialchars($name) ?></h4>
                <h5 style="margin: 0px; margin-top: 5px; color: white;">Email: <?= htmlspecialchars($email) ?></h5>
                <h5 style="margin: 0px; color: white;">ID: #<?= $user_id ?></h5>
                <h5 style="margin: 0px; color: white;">Current plan: <?= htmlspecialchars($currentPlan) ?></h5>
                <h5 style="margin: 0px; color: white;">Level: <?= htmlspecialchars($lastCourse) ?></h5>
                <h5 style="margin: 0px; color: white;">Streak: 5🔥</h5>
            </div>
            <div class="progress">
                <div id="donut"></div>
            </div>
        </div>

        <div class="badges">
            <?php if (in_array(1, $completedCourses)): ?>
                <img src="../img/Begginer.png" height="200px" width="200px" style="margin-top: -50px;">
            <?php endif; ?>
            <?php if (in_array(2, $completedCourses)): ?>
                <img src="../img/intermediate.png" height="201px" width="201px" style="margin-top: -50px;">
            <?php endif; ?>
            <?php if (in_array(3, $completedCourses)): ?>
                <img src="../img/pro.png" height="201px" width="201px" style="margin-top: -50px;">
            <?php endif; ?>
        </div>

        <div class="footer">
            <form action="logout.php" method="post">
                <button type="submit" class="logout-btn">
                    <img src="../img/logout.png" height="20px" width="20px">
                    Log out
                </button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
