
document.addEventListener("DOMContentLoaded", function () {

    // =================================
    // 1. DARK MODE / LIGHT MODE
    // =================================

    const themeToggle = document.getElementById("themeToggle");

    let savedTheme = localStorage.getItem("homoeozen-theme") || "light";

    if (savedTheme === "dark") {
        document.body.classList.add("dark-mode");
    }

    function updateThemeButton() {
        if (!themeToggle) return;

        const isDark = document.body.classList.contains("dark-mode");
        themeToggle.textContent = isDark ? "☀️ Light" : "🌙 Dark";
        themeToggle.setAttribute("aria-pressed", isDark ? "true" : "false");
    }

    updateThemeButton();

    if (themeToggle) {
        themeToggle.addEventListener("click", function () {

            document.body.classList.toggle("dark-mode");

            localStorage.setItem(
                "homoeozen-theme",
                document.body.classList.contains("dark-mode")
                    ? "dark"
                    : "light"
            );

            updateThemeButton();
        });
    }


    // =================================
    // 2. FULL BANGLA / ENGLISH SYSTEM
    // =================================

    const languageToggle = document.getElementById("languageToggle");

    const savedLanguage =
        localStorage.getItem("homoeozen-language") || "en";

    function changeLanguage(language) {

        // Update HTML language
        document.documentElement.lang = language;

        // Translate all marked elements
        document.querySelectorAll("[data-en][data-bn]")
            .forEach(function (element) {

                const translatedText =
                    element.getAttribute("data-" + language);

                if (translatedText !== null) {
                    element.textContent = translatedText;
                }
            });

        // Translate placeholders
        document.querySelectorAll("[data-en-placeholder][data-bn-placeholder]")
            .forEach(function (element) {

                element.placeholder =
                    language === "bn"
                    ? element.getAttribute("data-bn-placeholder")
                    : element.getAttribute("data-en-placeholder");
            });

        // Update language button
        if (languageToggle) {
            languageToggle.textContent =
                language === "en" ? "বাংলা" : "English";
            languageToggle.setAttribute("aria-pressed", language === "bn" ? "true" : "false");
        }

        // Save language
        localStorage.setItem("homoeozen-language", language);
    }

    window.HomoeoZen = {
        getLang: function () {
            return localStorage.getItem("homoeozen-language") || "en";
        },
        applyLanguage: function () {
            changeLanguage(localStorage.getItem("homoeozen-language") || "en");
        }
    };

    if (languageToggle) {
        languageToggle.addEventListener("click", function () {

            const currentLanguage =
                localStorage.getItem("homoeozen-language") || "en";

            const newLanguage =
                currentLanguage === "en" ? "bn" : "en";

            changeLanguage(newLanguage);
        });
    }

    // Apply saved language on page load
    changeLanguage(savedLanguage);


    // =================================
    // 3. MEDICINE SEARCH
    // =================================

    const searchForm = document.getElementById("medicineSearchForm");
    const searchInput = document.getElementById("medicineSearch");

    if (searchForm && searchInput) {

        searchForm.addEventListener("submit", function (event) {

            event.preventDefault();

            const searchText =
                searchInput.value.trim().toLowerCase();

            if (window.location.pathname.endsWith("index.html") || window.location.pathname.endsWith("/")) {
                window.location.href = "pages/medicines.html?q=" + encodeURIComponent(searchText);
                return;
            }
            document.querySelectorAll(".medicine-item").forEach(function (card) {
                card.style.display = card.textContent.toLowerCase().includes(searchText) ? "" : "none";
            });
        });

        // Show all cards when search is cleared
        searchInput.addEventListener("input", function () {

            if (searchInput.value.trim() === "") {

                document.querySelectorAll(".medicine-item")
                    .forEach(function (card) {
                        card.style.display = "";
                    });
            }
        });
    }


    // =================================
    // 4. BACK TO TOP
    // =================================

    const backToTop = document.getElementById("backToTop");

    if (backToTop) {
        backToTop.addEventListener("click", function () {

            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });

        });
    }


    // =================================
    // 5. LIVE DATE AND TIME
    // =================================

    let dateTimeElement =
        document.getElementById("liveDateTime");

    if (!dateTimeElement) {

        dateTimeElement = document.createElement("span");
        dateTimeElement.id = "liveDateTime";

        const navbar = document.querySelector(".navbar");

        if (navbar) {
            navbar.appendChild(dateTimeElement);
        }
    }

    function updateDateTime() {

        if (!dateTimeElement) return;

        const now = new Date();

        dateTimeElement.textContent =
            now.toLocaleDateString() + " " +
            now.toLocaleTimeString();
    }

    updateDateTime();
    setInterval(updateDateTime, 1000);

});
