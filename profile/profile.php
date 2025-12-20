<?php
global $conn;
include 'db.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;

if (!$user_id) {
    header('Location: login.php'); // redirect if not logged in
    exit;
}

// Fetch user info
$stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$name = $stmt->get_result()->fetch_assoc()['name'] ?? '';
$email = $stmt->get_result()->fetch_assoc()['email'] ?? '';
$stmt->bind_result($name, $email);
$stmt->fetch();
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
$completedLessons = $stmt->get_result()->fetch_assoc()['completed'] ?? 0;
$stmt->bind_result($completedLessons);
$stmt->fetch();
$stmt->close();

$overallPercent = $totalLessons > 0 ? ($completedLessons / $totalLessons) * 100 : 0;

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile</title>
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
#donut {
    width: 170px;
    height: 170px;
    position: relative;
}
</style>
</head>
<body>
<div id="bar">
    <ul class="barList">
        <li><img src="/web-fall-project/img/logoWhite.png" width="50px" height="50px"></li>
        <li><a href="../main/main.php">Courses</a></li>
        <li><a href="../question/quitons.php">Quiz</a></li>
        <li>Rooms</li>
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
                <h5 style="margin: 0px ;color: white;">ID: #<?= $user_id ?></h5>
                <h5 style="margin: 0px ;color: white;">Level: 7</h5>
                <h5 style="margin: 0px ;color: white;">Streak: 5🔥</h5>
            </div>
            <div class="progress">
                <div id="donut"></div>
            </div>
        </div>
        <div class="badges">
            <img src="../img/Begginer.png" height="200px" width="200px" style="margin-top: -50px;">
            <img src="../img/intermediate.png" height="201px" width="201px" style="margin-top: -50px;">
            <img src="../img/pro.png" height="201px" width="201px" style="margin-top: -50px;">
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
