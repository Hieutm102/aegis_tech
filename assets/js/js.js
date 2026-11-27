
document.addEventListener("DOMContentLoaded", () => {

    /* =========================================
       ELEMENTS
    ========================================= */

    const productGrid = document.getElementById("productGrid");

    if (!productGrid) return;

    const productCards = Array.from(
        productGrid.querySelectorAll(".product-card")
    );

    const searchForm = document.getElementById("searchForm");
    const searchInput = document.getElementById("searchInput");
    const sortSelect = document.getElementById("sortSelect");
    const productCount = document.getElementById("productCount");
    const emptyState = document.getElementById("emptyState");
    const clearFiltersButton = document.getElementById("clearFilters");
    const resetSearchButton = document.getElementById("resetSearch");
    const activeFilters = document.getElementById("activeFilters");
    const toast = document.getElementById("toast");
    const toolbarTitle = document.querySelector(".catalog-toolbar h2");

    /* =========================================
       CATEGORY GROUPS
    ========================================= */

    const categoryGroups = {
        desktop: [
            "Gaming PC",
            "Office PC",
            "Mini PC",
            "All-in-One"
        ],

        laptops: [
            "Creator Laptop",
            "Work Laptop"
        ],

        components: [
            "CPU",
            "GPU",
            "RAM",
            "Motherboard",
            "Storage",
            "Power Supply"
        ],

        accessories: [
            "Monitor",
            "Keyboard",
            "Mouse",
            "Headset",
            "Webcam"
        ]
    };

    const groupTitles = {
        desktop: "Explore our Desktop PCs",
        laptops: "Explore our Laptops",
        components: "Explore Computer Components",
        accessories: "Explore Computer Accessories"
    };

    let activeNavGroup = null;
    let quickCategory = null;
    let toastTimeout;

    /* =========================================
       TOAST NOTIFICATION
    ========================================= */

    function showToast(message) {

        if (!toast) return;

        toast.textContent = message;
        toast.classList.add("show");

        clearTimeout(toastTimeout);

        toastTimeout = setTimeout(() => {
            toast.classList.remove("show");
        }, 2500);
    }

    /* =========================================
       FILTER HELPERS
    ========================================= */

    function getCheckedValues(name) {

        return Array.from(
            document.querySelectorAll(
                `input[name="${name}"]:checked`
            )
        ).map(input => input.value);

    }

    function getPriceRange() {

        const selected = document.querySelector(
            'input[name="priceRange"]:checked'
        );

        if (!selected) return null;

        const [min, max] = selected.value.split("-").map(Number);

        return { min, max };
    }

    function updateToolbarTitle() {

        if (!toolbarTitle) return;

        toolbarTitle.textContent =
            quickCategory ||
            (activeNavGroup
                ? groupTitles[activeNavGroup]
                : "Explore our PCs");
    }

    /* =========================================
       APPLY FILTERS
    ========================================= */

    function applyFilters() {

        const query = searchInput.value.trim().toLowerCase();

        const selectedBrands = getCheckedValues("brand");
        const selectedCategories = getCheckedValues("category");

        const priceRange = getPriceRange();

        let visibleCount = 0;

        productCards.forEach(card => {

            const name = card.dataset.name.toLowerCase();
            const brand = card.dataset.brand.toLowerCase();
            const category = card.dataset.category;
            const price = Number(card.dataset.price);

            // Search
            const matchesSearch =
                !query ||
                name.includes(query) ||
                brand.includes(query) ||
                category.toLowerCase().includes(query);

            // Brand
            const matchesBrand =
                selectedBrands.length === 0 ||
                selectedBrands.includes(card.dataset.brand);

            // Category group navigation
            const matchesGroup =
                !activeNavGroup ||
                categoryGroups[activeNavGroup].includes(category);

            // Individual category selection
            const matchesCategory =
                selectedCategories.length === 0 ||
                selectedCategories.includes(category);

            // Specific dropdown category
            const matchesQuickCategory =
                !quickCategory ||
                category === quickCategory;

            // Price
            const matchesPrice =
                !priceRange ||
                (price >= priceRange.min && price <= priceRange.max);

            const matches =
                matchesSearch &&
                matchesBrand &&
                matchesGroup &&
                matchesCategory &&
                matchesQuickCategory &&
                matchesPrice;

            card.hidden = !matches;

            if (matches) {
                visibleCount++;
            }

        });

        productCount.textContent = visibleCount;

        emptyState.hidden = visibleCount !== 0;
        productGrid.hidden = visibleCount === 0;

        updateToolbarTitle();
        renderActiveFilters();
        sortVisibleProducts();
    }

    /* =========================================
       ACTIVE FILTER DISPLAY
    ========================================= */

    function renderActiveFilters() {

        activeFilters.replaceChildren();

        function addChip(label) {

            const chip = document.createElement("span");

            chip.className = "filter-chip";
            chip.textContent = `✓ ${label}`;

            activeFilters.appendChild(chip);
        }

        if (activeNavGroup) {
            addChip(groupTitles[activeNavGroup]);
        }

        if (quickCategory) {
            addChip(quickCategory);
        }

        const selected = [
            ...document.querySelectorAll(
                'input[name="brand"]:checked, input[name="category"]:checked, input[name="priceRange"]:checked'
            )
        ];

        selected.forEach(input => {

            let label = input.value;

            if (input.name === "priceRange") {

                const [min, max] = input.value.split("-").map(Number);

                label =
                    `${min.toLocaleString("vi-VN")}₫ – ${max.toLocaleString("vi-VN")}₫`;
            }

            addChip(label);

        });

        if (searchInput.value.trim()) {
            addChip(`Search: ${searchInput.value.trim()}`);
        }
    }

    /* =========================================
       SORT PRODUCTS
    ========================================= */

    function sortVisibleProducts() {

        const mode = sortSelect.value;

        const visibleCards = productCards
            .filter(card => !card.hidden)
            .sort((a, b) => {

                const priceA = Number(a.dataset.price);
                const priceB = Number(b.dataset.price);

                const nameA = a.dataset.name;
                const nameB = b.dataset.name;

                if (mode === "price-low") {
                    return priceA - priceB;
                }

                if (mode === "price-high") {
                    return priceB - priceA;
                }

                if (mode === "name") {
                    return nameA.localeCompare(nameB);
                }

                return Number(a.dataset.index) -
                    Number(b.dataset.index);

            });

        visibleCards.forEach(card => {
            productGrid.appendChild(card);
        });
    }

    /* =========================================
       CLEAR FILTERS
    ========================================= */

    function clearAllFilters() {

        searchInput.value = "";

        document.querySelectorAll(
            'input[name="brand"], input[name="category"], input[name="priceRange"]'
        ).forEach(input => {
            input.checked = false;
        });

        sortSelect.value = "featured";

        activeNavGroup = null;
        quickCategory = null;

        productCards.forEach(card => {
            card.hidden = false;
        });

        applyFilters();
    }

    /* =========================================
       NAVIGATION GROUP FILTERS
    ========================================= */

    document.querySelectorAll("[data-nav-group]").forEach(link => {

        link.addEventListener("click", () => {

            const group = link.dataset.navGroup;

            if (!categoryGroups[group]) return;

            // Reset other filters
            searchInput.value = "";

            document.querySelectorAll(
                'input[name="brand"], input[name="category"], input[name="priceRange"]'
            ).forEach(input => {
                input.checked = false;
            });

            activeNavGroup = group;
            quickCategory = null;

            applyFilters();

        });

    });

    /* =========================================
       DESKTOP PC DROPDOWN CATEGORY FILTERS
    ========================================= */

    document.querySelectorAll("[data-nav-category]").forEach(link => {

        link.addEventListener("click", () => {

            const category = link.dataset.navCategory;

            searchInput.value = "";

            document.querySelectorAll(
                'input[name="brand"], input[name="category"], input[name="priceRange"]'
            ).forEach(input => {
                input.checked = false;
            });

            activeNavGroup = "desktop";
            quickCategory = category;

            applyFilters();

        });

    });

    /* =========================================
       SEARCH
    ========================================= */

    searchForm.addEventListener("submit", event => {

        event.preventDefault();

        applyFilters();

    });

    searchInput.addEventListener("input", applyFilters);

    /* =========================================
       SIDEBAR FILTERS
    ========================================= */

    document.querySelectorAll(
        'input[name="brand"], input[name="category"], input[name="priceRange"]'
    ).forEach(input => {

        input.addEventListener("change", applyFilters);

    });

    /* =========================================
       SORT SELECT
    ========================================= */

    sortSelect.addEventListener("change", sortVisibleProducts);

    /* =========================================
       CLEAR FILTER BUTTONS
    ========================================= */

    clearFiltersButton.addEventListener("click", clearAllFilters);

    resetSearchButton.addEventListener("click", clearAllFilters);

    /* =========================================
       DEMO WISHLIST
    ========================================= */

    document.querySelectorAll(".wishlist-button").forEach(button => {

        button.addEventListener("click", () => {

            const isFavorite = button.classList.toggle("is-favorite");

            button.textContent = isFavorite ? "♥" : "♡";

            button.setAttribute(
                "aria-pressed",
                String(isFavorite)
            );

            showToast(
                isFavorite
                    ? "Added to your demo wishlist."
                    : "Removed from your demo wishlist."
            );

        });

    });

    /* =========================================
       MOBILE NAVIGATION
    ========================================= */

    const menuButton = document.getElementById("mobileMenuButton");
    const navLinks = document.getElementById("navLinks");

    if (menuButton && navLinks) {

        menuButton.addEventListener("click", () => {

            const isOpen =
                menuButton.getAttribute("aria-expanded") === "true";

            menuButton.setAttribute(
                "aria-expanded",
                String(!isOpen)
            );

            navLinks.classList.toggle("is-open", !isOpen);

        });

        navLinks.querySelectorAll("a").forEach(link => {

            link.addEventListener("click", () => {

                menuButton.setAttribute("aria-expanded", "false");

                navLinks.classList.remove("is-open");

            });

        });

        document.addEventListener("click", event => {

            if (
                !menuButton.contains(event.target) &&
                !navLinks.contains(event.target)
            ) {

                menuButton.setAttribute("aria-expanded", "false");

                navLinks.classList.remove("is-open");

            }

        });

    }

    /* =========================================
       DESKTOP PC DROPDOWN TOGGLE
    ========================================= */

    const dropdown = document.querySelector(".nav-dropdown");
    const dropdownToggle = document.querySelector(".dropdown-toggle");

    if (dropdown && dropdownToggle) {

        dropdownToggle.addEventListener("click", event => {

            event.preventDefault();
            event.stopPropagation();

            const isOpen = dropdown.classList.toggle("is-open");

            dropdownToggle.setAttribute(
                "aria-expanded",
                String(isOpen)
            );

        });

        document.addEventListener("click", event => {

            if (!dropdown.contains(event.target)) {

                dropdown.classList.remove("is-open");

                dropdownToggle.setAttribute(
                    "aria-expanded",
                    "false"
                );

            }

        });

        document.addEventListener("keydown", event => {

            if (event.key === "Escape") {

                dropdown.classList.remove("is-open");

                dropdownToggle.setAttribute(
                    "aria-expanded",
                    "false"
                );

                dropdownToggle.focus();

            }

        });

    }

    /* =========================================
       INITIALIZE STOREFRONT
    ========================================= */

    applyFilters();

});
