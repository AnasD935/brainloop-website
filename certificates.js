document.addEventListener("DOMContentLoaded", () => {
    const button = document.getElementById("generateBtn");
    button.addEventListener("click", generateCertificate);
});

async function generateCertificate() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: "landscape", unit: "pt", format: "a4" });

    const name = document.getElementById("studentName").value.trim();
    if (!name) {
        alert("Please enter a student name!");
        return;
    }

    // === Load images ===
    const logo = await loadImageAsBase64("img/logo.png");
    const presSig = await loadImageAsBase64("img/president.png");
    const ceoSig = await loadImageAsBase64("img/ceo.png");

    const pageWidth = doc.internal.pageSize.getWidth();
    const centerX = pageWidth / 2;

    // === Background ===
    doc.setFillColor(14, 16, 26); // deeper black tone
    doc.rect(0, 0, pageWidth, doc.internal.pageSize.getHeight(), "F");

    // === Logo (center top) ===
    const logoWidth = 120;
    const logoHeight = 120;
    const logoX = (pageWidth - logoWidth) / 2;
    const logoY = 60;
    doc.addImage(logo, "PNG", logoX, logoY, logoWidth, logoHeight);

    // === Certificate Title ===
    doc.setFont("helvetica", "bold");
    doc.setFontSize(30);
    doc.setTextColor(255, 255, 255);
    doc.text("Certificate of Completion", centerX, 230, { align: "center" });

    // === Subtitle ===
    doc.setFontSize(22);
    doc.setTextColor(0, 255, 200);
    doc.text("Python Programming Course", centerX, 270, { align: "center" });

    // === Body ===
    doc.setFont("helvetica", "normal");
    doc.setFontSize(18);
    doc.setTextColor(255, 255, 255);
    doc.text("This is to certify that", centerX, 320, { align: "center" });

    doc.setFont("helvetica", "bold");
    doc.setFontSize(26);
    doc.setTextColor(255, 220, 0);
    doc.text(name, centerX, 360, { align: "center" });

    const lineWidth = 250;
    doc.setDrawColor(255, 220, 0);
    doc.setLineWidth(1.5);
    doc.line(centerX - lineWidth / 2, 370, centerX + lineWidth / 2, 370);

    doc.setFont("helvetica", "normal");
    doc.setFontSize(16);
    doc.setTextColor(255, 255, 255);
    doc.text("has successfully completed the Python Programming Course.", centerX, 410, { align: "center" });

    // === Signatures section (bottom area) ===
    const baseY = 480; // position for names

    // President name/title
    doc.setFont("helvetica", "bold");
    doc.setFontSize(14);
    doc.setTextColor(255, 255, 255);
    doc.text("Enab. Mohammed Saeed ", 150, baseY, { align: "center" });
    doc.setFont("helvetica", "italic");
    doc.setFontSize(12);
    doc.setTextColor(180, 180, 180);
    doc.text("President", 150, baseY + 18, { align: "center" });

    // CEO name/title
    doc.setFont("helvetica", "bold");
    doc.setFontSize(14);
    doc.setTextColor(255, 255, 255);
    doc.text("Anas ", pageWidth - 150, baseY, { align: "center" });
    doc.setFont("helvetica", "italic");
    doc.setFontSize(12);
    doc.setTextColor(180, 180, 180);
    doc.text("Chief Executive Officer", pageWidth - 150, baseY + 18, { align: "center" });

    // === Signatures (under names) ===
    const sigWidth = 120;
    const sigHeight = 60;
    const sigY = baseY + 25;

    doc.addImage(presSig, "PNG", 90, sigY, sigWidth, sigHeight);
    doc.addImage(ceoSig, "PNG", pageWidth - 210, sigY, sigWidth, sigHeight);

    // === Gold lines under signatures ===
    doc.setDrawColor(255, 220, 0);
    doc.setLineWidth(0.8);
    doc.line(70, sigY + 65, 230, sigY + 65); // under President
    doc.line(pageWidth - 230, sigY + 65, pageWidth - 70, sigY + 65); // under CEO

    // === Footer date ===
    const date = new Date().toLocaleDateString();
    doc.setFont("helvetica", "italic");
    doc.setFontSize(12);
    doc.setTextColor(180, 180, 180);
    doc.text(`Issued by BrainLoop Academy | Date: ${date}`, centerX, 560, { align: "center" });

    // === Save ===
    doc.save(`${name}_Python_Certificate.pdf`);
}

// Helper: load images as Base64
function loadImageAsBase64(url) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.onload = function () {
            const reader = new FileReader();
            reader.onloadend = () => resolve(reader.result);
            reader.readAsDataURL(xhr.response);
        };
        xhr.onerror = reject;
        xhr.responseType = "blob";
        xhr.open("GET", url, true);
        xhr.send();
    });
}
