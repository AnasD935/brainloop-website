<?php
include 'db.php';

session_start();

$user_id = $_SESSION['user_id'] ?? 0;
$is_subscriber = 0;

if ($user_id) {
    $stmt = $conn->prepare("SELECT is_subscriber FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($is_subscriber);
    $stmt->fetch();
    $stmt->close();
}


$sql = "SELECT syntax_fundamentals, control_flow_logic, data_structures, oop_design, algorithms_complexity, debugging_problem_solving 
        FROM user_matrix 
        WHERE user_id = 3";

$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {
    // convert DB values to JS array
    $skills_js = json_encode(array_values($row));
} else {
    // fallback values
    $skills_js = json_encode([0,0,0,0,0,0]);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="style.css" rel="stylesheet">
    <title>main</title>
    <link rel="icon" type="image/png" href="../favicon-96x96.png" sizes="100x100" />
    <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
    <link rel="shortcut icon" href="../favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
    <link rel="manifest" href="/site.webmanifest" />
    <script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
    <script type="text/javascript">
        google.charts.load('current', {'packages':['corechart']});
        google.charts.setOnLoadCallback(drawChart);

        function drawChart() {
            var data = google.visualization.arrayToDataTable([
                ['Day', 'Score'],
                ['Sat',  20],
                ['Sun',  14],
                ['Mon',  16],
                ['Tue',  9],
                ['Wed',  17],
                ['Thu',  11],
                ['Fri',  13]
            ]);

            var options = {
                title: 'Weekly Activity',
                hAxis: {
                    title: 'Days',
                    titleTextStyle: {color: '#333'}
                },
                vAxis: {minValue: 0},
                colors: ['#00E098'], // main theme color
                areaOpacity: 0.3, // transparency for gradient feel
                curveType: 'function', // smooth lines
                legend: { position: 'none' }
            };

            var chart = new google.visualization.AreaChart(document.getElementById('chart_div'));
            chart.draw(data, options);
        }
    </script>
    <script>
    const IS_SUBSCRIBER = <?= (int)$is_subscriber ?>;
</script>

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
<div id="content">

    <div class="progress">
        <div class="road" style="padding-top: 40px;">
            <div class="dot" ></div>
        </div>
        <div class="road" style="position:relative; display:flex; justify-content:center; align-items:center; flex-direction:column;">
            <div class="dot">
            <img src="/web-fall-project/img/lock.png" width="13px" height="16px">
            </div>
            <!-- Second line moved up -->
            <div style="position:absolute; top:30px; left:50%; transform:translateX(-50%); width:2px; height:80px; background:white;"></div>
        </div>
        <div class="road">
            <div class="dot">
                <img src="/web-fall-project/img/lock.png" width="13px" height="16px">
            </div>
            <!-- ADD CERTIFICATE BUTTON -->
        <button id="certificateBtn" style="
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 18px;
            background-color: #00E098;
            color: #1E1E1E;
            border-radius: 50px;
            cursor: pointer;
            width: 40px;
            height: 40px;
            border: 3px solid white;
            box-shadow:
                0 0 5px 1px #00E098,
                0 0 3px 2px rgba(0, 224, 152, 0.5);
        "><img src="/web-fall-project/img/cer.png" width="25px" height="27px">
        </button>
        </div>
    </div>

    <div id="courseContent">
        <a href="../courses/bigener/intro.html" class="course-link">
        <div class="course">
            <div class="left">
                <div style="font-size: 14px; margin: 13px 47px 0px 0px;">COURSE</div>
                <div style="font-size: 20px; margin: 10px 0px 0px 6px;">Beginner</div>
                <img src="../img/arrow.png" height="60" width="40">
            </div>
            <div class="right">
                <p style="padding-left: 10px;">Learn the fundamentals of Python, perfect for absolute beginners!</p>
                <div class="course-progress">
                    <div id="beginnerProgressFill" class="course-progress-fill"></div>
                </div>
                <div id="beginnerProgressText" class="course-progress-text">0/0 completed</div>
            </div>
        </div>
        </a>

        <a href="../courses/intermediate/function.html" class="course-link">
        <div class="course">
            <div class="left">
                <div style="font-size: 14px; margin: 13px 47px 0px 0px;">COURSE</div>
                <div style="font-size: 20px; margin: 10px 0px 0px 6px;">Intermediate</div>
                <img src="../img/arrow.png" height="60" width="40">
            </div>
            <div class="right">
                <p style="padding-left: 10px;">
                    Strengthen your logic and coding skills by solving real challenges!
                </p>
                <div class="course-progress">
                    <div id="intermediateProgressFill" class="course-progress-fill"></div>
                </div>
                <div id="intermediateProgressText" class="course-progress-text">0% completed</div>
            </div>
        </div>
        </a>

        <!-- Professional -->
<a href="../courses/pro/oop.html" class="course-link">
<div class="course">
    <div class="left">
        <div style="font-size: 14px; margin: 13px 47px 0px 0px;">COURSE</div>
        <div style="font-size: 20px; margin-top: 10px;">Professional</div>
        <img src="../img/arrow.png" height="60" width="40">
    </div>
    <div class="right">
        <p style="padding-left: 10px;">
            Master advanced Python concepts to prepare for professional development!
        </p>
        <div class="course-progress">
            <div id="professionalProgressFill" class="course-progress-fill"></div>
        </div>
        <div id="professionalProgressText" class="course-progress-text">0% completed</div>

        
    </div>
</div>
</a>

<script>
document.getElementById('certificateBtn').addEventListener('click', function(e){
    e.preventDefault(); // prevent navigating to course link
    window.location.href = '../certificateTest/certificate.php';
});
</script>
    </div>
    
    <div id="dashBoard">
        <div class="hex">
            <!-- Outer hex layers -->
            <div class="skillHex" style="background:gray; width:210px; height:182px;"></div>
            <div class="skillHex" style="background:white; width:205px; height:177px; margin-top:2px;"></div>

            <!-- SVG for inner data hex -->
            <svg id="dataHexSVG" width="210" height="182" viewBox="0 0 210 182"
                 style="position:absolute; top:0; left:0; z-index:10;">
                <polygon id="dataHexPolygon" points="" fill="rgba(0,224,152,0.4)" stroke="#00E098" stroke-width="2"/>
            </svg>

            <div class="skillHex" style="background:#000; width:150px; height:130px; margin-top:30px;"></div>
            <div class="skillHex" style="background:white; width:148px; height:128px; margin-top:31px;"></div>
            <div class="skillHex" style="background:#000; width:95px; height:82px; margin-top:54px;"></div>
            <div class="skillHex" style="background:white; width:93px; height:80px; margin-top:55px;"></div>

            <!-- Labels -->
            <div class="hexText top">Debugging</div>
            <div class="hexText top-right">Syntax</div>
            <div class="hexText bottom-right">Flow Logic</div>
            <div class="hexText bottom">Data Structure</div>
            <div class="hexText bottom-left">OOP</div>
            <div class="hexText top-left">Algorithm</div>
        </div>

        <!-- Activity chart -->
        <div class="activity">
            <div id="chart_div" style="width: 100%; height: 100%;"></div>
        </div>
    </div>

   <script src="script.js"></script>
   <script>
document.addEventListener('DOMContentLoaded', () => {
    const courses = [
        { 
            id: 1, 
            fillId: 'beginnerProgressFill', 
            textId: 'beginnerProgressText', 
            linkSelector: '.course-link:nth-child(1)', 
            lockSelector: '.progress .road:nth-child(1) img' 
        },
        { 
            id: 2, 
            fillId: 'intermediateProgressFill', 
            textId: 'intermediateProgressText', 
            linkSelector: '.course-link:nth-child(2)', 
            lockSelector: '.progress .road:nth-child(2) img' 
        },
        { 
            id: 3, 
            fillId: 'professionalProgressFill', 
            textId: 'professionalProgressText', 
            linkSelector: '.course-link:nth-child(3)', 
            lockSelector: '.progress .road:nth-child(3) img' 
        }
    ];

    const certBtn = document.getElementById('certificateBtn');

    fetch('/web-fall-project/courses/api/check_course_completion.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) return;

        courses.forEach((course, index) => {
            const courseData = data.progress[course.id];
            if (!courseData) return;

            // Update progress bar and text
            const fill = document.getElementById(course.fillId);
            const text = document.getElementById(course.textId);
            if (fill) fill.style.width = courseData.percentage + '%';
            if (text) text.textContent = `${courseData.percentage}% completed`;

            const prevCompleted = index === 0 ? true : data.progress[courses[index - 1].id]?.completed_all;

            // LOCK if previous course incomplete OR user not subscriber (except first course)
            const locked = (!prevCompleted || (IS_SUBSCRIBER === 0 && index !== 0));

            const link = document.querySelector(course.linkSelector);
            const lockImg = document.querySelector(course.lockSelector);

            if (locked) {
                if (link) link.style.pointerEvents = 'none';
                if (link) link.style.filter = 'brightness(0.4)'; // dark effect
                if (lockImg) lockImg.style.display = 'block';
            } else {
                if (link) link.style.pointerEvents = 'auto';
                if (link) link.style.filter = 'brightness(1)'; // normal
                if (lockImg) lockImg.style.display = 'none';
            }
        });

        // Certificate button: only active if subscriber AND third course completed
        if (certBtn) {
            const thirdCourseCompleted = data.progress[3]?.completed_all;
            const prevCoursesCompleted = data.progress[1]?.completed_all && data.progress[2]?.completed_all;

            if (IS_SUBSCRIBER === 1 && thirdCourseCompleted && prevCoursesCompleted) {
                certBtn.style.pointerEvents = 'auto';
                certBtn.style.opacity = 1;
                certBtn.style.filter = 'brightness(1)'; // normal
                certBtn.onclick = function(e){
                    e.preventDefault();
                    window.location.href = '../certificateTest/certificate.php';
                };
            } else {
                certBtn.style.pointerEvents = 'none';
                certBtn.style.opacity = 0.4;
                certBtn.style.filter = 'brightness(0.4)'; // dark effect like locked courses
                certBtn.onclick = null;
            }
        }
    })
    .catch(err => console.error('Error fetching course progress:', err));
});
</script>
</div>
</body>
</html>