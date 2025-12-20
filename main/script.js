
// Function to update the radar chart with skills data
function updateRadarChart(data) {
    try {
        const polygon = document.getElementById("dataHexPolygon");
        if (!polygon) {
            console.error('Radar chart element not found');
            return;
        }

        // Default values in case data is missing
        const skills = [
            data.syntax_fundamentals || 30,
            data.control_flow_logic || 30,
            data.data_structures || 30,
            data.oop_design || 30,
            data.algorithms_complexity || 30,
            data.debugging_problem_solving || 30
        ];

        const centerX = 105; // half of width
        const centerY = 91;  // half of height
        const radius = 80;   // max radius inside hex

        // Flat-top hex angles in degrees: 0° = right, clockwise
        const angles = [0, 60, 120, 180, 240, 300].map(a => (a-30) * Math.PI / 180);

        const points = skills.map((val, i) => {
            // Ensure value is between 1-100
            const normalizedVal = Math.max(1, Math.min(100, val));
            const r = radius * (normalizedVal / 100);
            const x = centerX + r * Math.cos(angles[i]);
            const y = centerY + r * Math.sin(angles[i]);
            return `${x},${y}`;
        });

        polygon.setAttribute("points", points.join(" "));
    } catch (error) {
        console.error('Error updating radar chart:', error);
    }
}

// Function to load skills data
async function loadSkillsData() {
    try {
        const response = await fetch('getSkills.php');
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        
        // Check if we got a valid response
        if (data.error) {
            throw new Error(data.error);
        }
        
        updateRadarChart(data);
    } catch (error) {
        console.error('Error loading skills data:', error);
        // Fallback to default values
        updateRadarChart({
            syntax_fundamentals: 30,
            control_flow_logic: 30,
            data_structures: 30,
            oop_design: 30,
            algorithms_complexity: 30,
            debugging_problem_solving: 30
        });
    }
}

// Initialize when the page loads
window.addEventListener('DOMContentLoaded', () => {
    // Load the radar chart data
    loadSkillsData();
    
    // Set up a periodic refresh (every 30 seconds)
    setInterval(loadSkillsData, 30000);
});

// Show certificate button only if all three courses are completed
courses.forEach((course, index) => {
    if (index === 2) { // Professional course
        const allCompleted = courses.every((c, i) => {
            if (i === 0) return true; // first course is always accessible
            const prev = data.progress[courses[i - 1].id];
            return prev && prev.completed_all;
        });

        const certBtn = document.getElementById('certificateBtn');
        if (certBtn) {
            if (allCompleted) {
                certBtn.style.display = 'inline-block';
            } else {
                certBtn.style.display = 'none';
            }
        }
    }
});
