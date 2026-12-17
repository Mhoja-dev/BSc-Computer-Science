document.addEventListener("DOMContentLoaded", function () {
    console.log("Shop Sales Management System is running!");
    // Get today's date
    const today = new Date();
    const options = {
        year: "numeric",
        month: "long",
        day: "numeric"
    };
    const formattedDate = today.toLocaleDateString(
        "en-US",
        options
    );
    // Display date on the page
    const dateElement = document.getElementById("currentDate");
    if (dateElement) {
        dateElement.textContent = "Today: " + formattedDate;
    }
});

/* =========================
   VERSION 10
   HAMBURGER MENU
========================= */
function toggleMenu() {
    const navMenu = document.getElementById("navMenu");
    navMenu.classList.toggle("active");
}