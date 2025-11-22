// JS/admin_products.js
document.addEventListener("DOMContentLoaded", function () {
  // Auto-hide alerts after 5 seconds
  setTimeout(() => {
    document.querySelectorAll(".alert").forEach((alert) => {
      alert.style.display = "none";
    });
  }, 5000);

  // Xử lý tìm kiếm và bộ lọc
  const searchInput = document.querySelector('.search-box[type="text"]');
  const brandFilter = document.querySelector(".search-box:nth-of-type(2)");
  const statusFilter = document.querySelector(".search-box:nth-of-type(3)");

  function filterProducts() {
    const searchTerm = searchInput.value.toLowerCase();
    const brandValue = brandFilter.value;
    const statusValue = statusFilter.value;

    const tableRows = document.querySelectorAll(".table-row");

    tableRows.forEach((row) => {
      const productName = row
        .querySelector(".product-name")
        .textContent.toLowerCase();
      const productBrand = row.querySelector("td:nth-child(6)").textContent;
      const statusBadge = row.querySelector(".status-badge");
      const isActive = statusBadge.classList.contains("status-active");

      let showRow = true;

      // Lọc theo từ khóa tìm kiếm
      if (searchTerm && !productName.includes(searchTerm)) {
        showRow = false;
      }

      // Lọc theo thương hiệu
      if (brandValue && productBrand !== brandValue) {
        showRow = false;
      }

      // Lọc theo trạng thái
      if (statusValue === "active" && !isActive) {
        showRow = false;
      } else if (statusValue === "inactive" && isActive) {
        showRow = false;
      }

      row.style.display = showRow ? "grid" : "none";
    });
  }

  // Thêm sự kiện cho các input filter
  if (searchInput) searchInput.addEventListener("input", filterProducts);
  if (brandFilter) brandFilter.addEventListener("change", filterProducts);
  if (statusFilter) statusFilter.addEventListener("change", filterProducts);

  // Xác nhận xóa sản phẩm
  const deleteButtons = document.querySelectorAll(".btn-delete");
  deleteButtons.forEach((button) => {
    button.addEventListener("click", function (e) {
      if (
        !confirm(
          "Bạn có chắc muốn xóa sản phẩm này? Hành động này không thể hoàn tác!"
        )
      ) {
        e.preventDefault();
      }
    });
  });

  // Hiệu ứng loading khi click các nút action
  const actionButtons = document.querySelectorAll(".btn-action");
  actionButtons.forEach((button) => {
    button.addEventListener("click", function () {
      this.style.opacity = "0.7";
      this.style.pointerEvents = "none";

      // Khôi phục sau 2 giây nếu không chuyển trang
      setTimeout(() => {
        this.style.opacity = "1";
        this.style.pointerEvents = "auto";
      }, 2000);
    });
  });

  // Quick actions với keyboard
  document.addEventListener("keydown", function (e) {
    // Ctrl + N để thêm sản phẩm mới
    if (e.ctrlKey && e.key === "n") {
      e.preventDefault();
      const addButton = document.querySelector(".add-product-btn");
      if (addButton) addButton.click();
    }

    // Escape để xóa bộ lọc
    if (e.key === "Escape") {
      searchInput.value = "";
      brandFilter.value = "";
      statusFilter.value = "";
      filterProducts();
    }
  });

  // Thông báo số lượng sản phẩm đang hiển thị
  function updateProductCount() {
    const visibleRows =
      document.querySelectorAll('.table-row[style=""]').length +
      document.querySelectorAll(".table-row:not([style])").length;
    const totalRows = document.querySelectorAll(".table-row").length;

    // Có thể thêm hiển thị số lượng ở đây nếu cần
    console.log(`Đang hiển thị ${visibleRows}/${totalRows} sản phẩm`);
  }

  // Gọi hàm đếm sau mỗi lần filter
  if (searchInput) searchInput.addEventListener("input", updateProductCount);
  if (brandFilter) brandFilter.addEventListener("change", updateProductCount);
  if (statusFilter) statusFilter.addEventListener("change", updateProductCount);
});
