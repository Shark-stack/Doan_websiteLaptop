// Hiển thị/nấu nút khi scroll
window.addEventListener("scroll", function () {
  const backToTop = document.getElementById("backToTop");
  if (window.pageYOffset > 300) {
    backToTop.classList.add("show");
  } else {
    backToTop.classList.remove("show");
  }
});

// Scroll lên đầu trang khi click
document.getElementById("backToTop").addEventListener("click", function () {
  window.scrollTo({
    top: 0,
    behavior: "smooth",
  });
});
