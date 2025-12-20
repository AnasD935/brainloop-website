document.addEventListener("DOMContentLoaded", () => {
    const button = document.getElementById("generateBtn");
    if (button) button.addEventListener("click", generateCertificate);
});

async function generateCertificate() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: "landscape", unit: "pt", format: "a4" });

    const nameInput = document.getElementById("studentName");
    const name = nameInput ? nameInput.value.trim() : "";
    if (!name) {
        alert("Please enter a student name!");
        return;
    }

    // === Image paths ===
    const logoPath    = "../img/logo.png";
    const presSigPath = "../img/president.png";
    const ceoSigPath  = "../img/ceo.png";

    // === Load images with fallback ===
    const logo    = await safeLoadImage(logoPath);
    const presSig = await safeLoadImage(presSigPath);
    const ceoSig  = await safeLoadImage(ceoSigPath);

    const pageWidth = doc.internal.pageSize.getWidth();
    const pageHeight = doc.internal.pageSize.getHeight();
    const centerX = pageWidth / 2;

    // === Smooth gradient background ===
    const steps = 100;
    const topColor = { r: 28, g: 45, b: 60 };
    const bottomColor = { r: 36, g: 55, b: 70 };
    for (let i = 0; i <= steps; i++) {
        const t = i / steps;
        const r = Math.round(topColor.r * (1 - t) + bottomColor.r * t);
        const g = Math.round(topColor.g * (1 - t) + bottomColor.g * t);
        const b = Math.round(topColor.b * (1 - t) + bottomColor.b * t);
        doc.setFillColor(r, g, b);
        doc.rect(0, (pageHeight / steps) * i, pageWidth, pageHeight / steps, "F");
    }

    // === Rounded borders ===
    const borderMargin = 30;
    const borderRadius = 20;
    doc.setLineWidth(3);
    doc.setDrawColor(0, 224, 152);
    doc.roundedRect(borderMargin, borderMargin, pageWidth - 2 * borderMargin, pageHeight - 2 * borderMargin, borderRadius, borderRadius, "S");

    doc.setLineWidth(1.5);
    doc.setDrawColor(255, 210, 0);
    doc.roundedRect(borderMargin + 8, borderMargin + 8, pageWidth - 2 * (borderMargin + 8), pageHeight - 2 * (borderMargin + 8), borderRadius - 4, borderRadius - 4, "S");

    // === Logo ===
    if (logo) doc.addImage(logo, "PNG", centerX - 60, 50, 120, 120);

    // === Certificate title ===
    doc.setFont("helvetica", "bold");
    doc.setFontSize(36);
    doc.setTextColor(0, 224, 152);
    doc.text("Certificate of Completion", centerX, 230, { align: "center" });

    // === Course name ===
    doc.setFont("helvetica", "normal");
    doc.setFontSize(24);
    doc.setTextColor(245, 245, 245);
    doc.text("Python Programming Course", centerX, 270, { align: "center" });

    // === Body text ===
    doc.setFontSize(18);
    doc.setTextColor(220, 220, 220);
    doc.text("This certifies that", centerX, 320, { align: "center" });

    // === Student Name ===
    doc.setFont("helvetica", "bold");
    doc.setFontSize(36);
    doc.setTextColor(255, 210, 0);
    doc.text(name, centerX, 360, { align: "center" });

    // === Gold line ===
    doc.setDrawColor(255, 210, 0);
    doc.setLineWidth(2);
    doc.line(centerX - 140, 370, centerX + 140, 370);

    // === Completion sentence ===
    doc.setFont("helvetica", "normal");
    doc.setFontSize(16);
    doc.setTextColor(200, 200, 200);
    doc.text("has successfully completed the Python Programming Course.", centerX, 410, { align: "center" });

    // === Signatures ===
    const sigY = 470;
    const sigWidth = 120;
    const sigHeight = 60;

    if (presSig) doc.addImage(presSig, "PNG", 90, sigY + 25, sigWidth, sigHeight);
    doc.setFont("helvetica", "bold");
    doc.setFontSize(14);
    doc.setTextColor(255, 255, 255);
    doc.text("Enab. Mohammed Saeed", 150, sigY, { align: "center" });
    doc.setFont("helvetica", "italic");
    doc.setFontSize(12);
    doc.setTextColor(200, 200, 200);
    doc.text("President", 150, sigY + 18, { align: "center" });
    doc.setLineWidth(1);
    doc.setDrawColor(255, 210, 0);
    doc.line(70, sigY + 65, 230, sigY + 65);

    if (ceoSig) doc.addImage(ceoSig, "PNG", pageWidth - 210, sigY + 25, sigWidth, sigHeight);
    doc.setFont("helvetica", "bold");
    doc.setFontSize(14);
    doc.setTextColor(255, 255, 255);
    doc.text("Anas", pageWidth - 150, sigY, { align: "center" });
    doc.setFont("helvetica", "italic");
    doc.setFontSize(12);
    doc.setTextColor(200, 200, 200);
    doc.text("Chief Executive Officer", pageWidth - 150, sigY + 18, { align: "center" });
    doc.line(pageWidth - 230, sigY + 65, pageWidth - 70, sigY + 65);

    // === Footer ===
    const date = new Date().toLocaleDateString();
    doc.setFont("helvetica", "italic");
    doc.setFontSize(12);
    doc.setTextColor(180, 180, 180);
    doc.text(`Issued by BrainLoop Academy | Date: ${date}`, centerX, pageHeight - 40, { align: "center" });

    // === Save PDF ===
    doc.save(`${name}_Python_Certificate.pdf`);
}

// Safe loader: returns null if image fails
async function safeLoadImage(url) {
    try {
        return await loadImageAsBase64(url);
    } catch (e) {
        console.warn("Image failed to load:", url);
        return null;
    }
}

// Original loader
function loadImageAsBase64(url) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.onload = function () {
            if (xhr.status >= 200 && xhr.status < 300) {
                const reader = new FileReader();
                reader.onloadend = () => resolve(reader.result);
                reader.readAsDataURL(xhr.response);
            } else {
                reject(new Error("Image failed to load: " + url));
            }
        };
        xhr.onerror = reject;
        xhr.responseType = "blob";
        xhr.open("GET", url, true);
        xhr.send();
    });
}
