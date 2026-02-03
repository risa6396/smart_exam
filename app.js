document.addEventListener("DOMContentLoaded", () => {
  const btn = document.getElementById("themeToggle");

  if (!btn) return; // safety

  // apply saved theme
  if (localStorage.getItem("theme") === "dark") {
    document.body.classList.add("dark");
  }

  btn.addEventListener("click", () => {
    document.body.classList.toggle("dark");
    localStorage.setItem(
      "theme",
      document.body.classList.contains("dark") ? "dark" : "light"
    );
  });
});
