document.addEventListener("DOMContentLoaded", function () {
    const navbar = document.getElementById("navbar");
    const menuBtn = document.getElementById("menu-btn");
    const mobileMenu = document.getElementById("mobile-menu");

    // Sticky Navbar Effect on Scroll
    window.addEventListener("scroll", function () {
        if (window.scrollY > 50) {
            navbar.classList.add("bg-gray-800", "shadow-lg");
        } else {
            navbar.classList.remove("bg-gray-800", "shadow-lg");
        }
    });

    // Toggle Mobile Menu
    menuBtn.addEventListener("click", function () {
        mobileMenu.classList.toggle("hidden");
    });
});
