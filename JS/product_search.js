document.addEventListener("DOMContentLoaded", function () {
  const searchForm = document.getElementById("global-search-form");
  const searchInput = document.getElementById("global-search-input");

  // Luôn submit form, để PHP xử lý chuyển hướng thông minh
  searchForm.addEventListener("submit", function (e) {
    e.preventDefault();
    const searchTerm = searchInput.value.trim();

    if (!searchTerm) return;

    console.log("Submitting search:", searchTerm);

    // Đơn giản submit form - PHP sẽ xử lý tất cả logic chuyển hướng
    this.submit();
  });
});
