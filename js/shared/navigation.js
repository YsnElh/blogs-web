(() => {
  const header = document.getElementById("tm-header");
  const toggle = header?.querySelector(".navbar-toggler");
  const navigation = document.getElementById("tm-nav");

  if (!header || !toggle || !navigation) return;

  const setMenuOpen = (isOpen) => {
    header.classList.toggle("show", isOpen);
    toggle.setAttribute("aria-expanded", String(isOpen));
  };

  toggle.addEventListener("click", () => {
    setMenuOpen(!header.classList.contains("show"));
  });

  document.addEventListener("click", (event) => {
    if (!header.contains(event.target)) setMenuOpen(false);
  });

  navigation.addEventListener("click", (event) => {
    if (event.target.closest("a")) setMenuOpen(false);
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") setMenuOpen(false);
  });

  window.addEventListener("resize", () => {
    if (window.innerWidth > 991) setMenuOpen(false);
  });
})();
