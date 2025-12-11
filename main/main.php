<?php
include 'db.php';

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
</head>
<body>
    <div id="bar"> 
        <ul class="barList">
            <li><img src="../img/logoWhite.png" width="50px" height="50px"></li>
            <li>Courses</li>
            <li>Problem solving</li>
            <li>Rooms</li>
            <li>Sandbox</li>
        </ul>
        <img id="profile" src="../img/user.png" height="35" width="35" style=" margin: 8px 24px 8px 0px;">
    </div>
    <div id="content">
        <!-- <div id="leftContent">

        </div> -->

        <div class="progress">
            <div class="road">
                <div class="dot">

                </div>
                
            </div>
            <div class="road">
                <div class="dot">
                    <img src="../img/lock.png" width="13px" height="16px">
                </div>
                
            </div>
            <div class="road">
                <div class="dot">
                    <img src="../img/lock.png" width="13px" height="16px">
                </div>
                
            </div>
        </div>

        <div id="courseContent">
            
            <div class="course">
                <div class="left">
                    <div style="font-size: 14px; margin: 13px 47px 0px 0px;">COURSE</div>
                    <div style="font-size: 20px; margin: 10px 0px 0px 6px;">Bigenner</div>
                    <img src="../img/arrow.png" height="60" width="40">
                </div>
                <div class="right">
                    <p style="padding-left: 10px;">
                        Learn the fundamentals of Python, Perfect for absolute beginners!
                    </p>
                    <div class="course-progress">
                    <div class="course-progress-fill" style="width: 40%;"></div>
                    </div>
                    <div class="course-progress-text">40% completed</div>
                </div>
            </div>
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
                    <div class="course-progress-fill" style="width: 0%;"></div>
                    </div>
                    <div class="course-progress-text">0% completed</div>
                </div>
            </div>
            <div class="course">
                <div class="left">
                    <div style="font-size: 14px; margin: 13px 47px 0px 0px;">COURSE</div>
                    <div style="font-size: 20px; margin-top: 10px;">Professional</div>
                    <img  src="../img/arrow.png" height="60" width="40">
                </div>
                <div class="right">
                    <p style="padding-left: 10px;">
                        Master advanced Python concepts to prepare for professional development!
                    </p>
                    <div class="course-progress">
                    <div class="course-progress-fill" style="width: 0%;"></div>
                    </div>
                    <div class="course-progress-text">0% completed</div>
                </div>
            </div>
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

<script>
    window.onload = function() {
        const skills = <?php echo $skills_js; ?>;

        const polygon = document.getElementById("dataHexPolygon");
        const centerX = 105;
        const centerY = 95;
        const radius = 80;
        const angles = [0, 60, 120, 180, 240, 300].map(a => a * Math.PI / 180);

        const points = skills.map((val, i) => {
            const r = radius * (val / 100);
            const x = centerX + r * Math.cos(angles[i]);
            const y = centerY + r * Math.sin(angles[i]);
            return `${x},${y}`;
        });

        polygon.setAttribute("points", points.join(" "));
    };
</script>

    </div>
</body>
</html>