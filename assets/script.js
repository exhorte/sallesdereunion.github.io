(function () {
  const sidebar = document.getElementById("sidebar");
  const burgerBtn = document.getElementById("burgerBtn");
  const overlay = document.getElementById("overlay");
  const navItems = document.querySelectorAll(".nav-item");
  const MOBILE_BREAK = 900; // should match CSS

  // Initialize sidebar state based on screen width
  function setInitialSidebar() {
    if (window.innerWidth <= MOBILE_BREAK) {
      sidebar.classList.add("collapsed");
      overlay.classList.remove("visible");
    } else {
      sidebar.classList.remove("collapsed");
      overlay.classList.remove("visible");
    }
  }

  // Toggle function
  function toggleSidebar() {
    const isCollapsed = sidebar.classList.toggle("collapsed");
    // show overlay when sidebar is open on mobile
    if (window.innerWidth <= MOBILE_BREAK && !isCollapsed) {
      overlay.classList.add("visible");
    } else {
      overlay.classList.remove("visible");
    }
  }

  // Close sidebar (mobile)
  function closeSidebar() {
    if (window.innerWidth <= MOBILE_BREAK) {
      sidebar.classList.add("collapsed");
      overlay.classList.remove("visible");
    }
  }

  // Event listeners
  burgerBtn.addEventListener("click", (e) => {
    e.stopPropagation();
    toggleSidebar();
  });
  overlay.addEventListener("click", closeSidebar);

  // Close sidebar when a nav item is clicked (mobile UX)
  navItems.forEach((item) => {
    item.addEventListener("click", () => {
      navItems.forEach((i) => i.classList.remove("active"));
      item.classList.add("active");
      closeSidebar();
    });
  });

  // Ensure correct behavior on resize
  let resizeTimer = null;
  window.addEventListener("resize", () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
      setInitialSidebar();
    }, 120);
  });

  // keyboard shortcut: focus search with '/'
  window.addEventListener("keydown", (e) => {
    if (e.key === "/") {
      const input = document.querySelector(".search-box input");
      if (input) {
        e.preventDefault();
        input.focus();
      }
    }
  });

  // initial
  setInitialSidebar();
})();
