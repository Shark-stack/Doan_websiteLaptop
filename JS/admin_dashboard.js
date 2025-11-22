// JS/admin_dashboard.js
document.addEventListener("DOMContentLoaded", function () {
  // Auto-hide alerts after 5 seconds
  setTimeout(() => {
    document.querySelectorAll(".alert").forEach((alert) => {
      alert.style.display = "none";
    });
  }, 5000);

  // Add confirmation for logout
  const logoutLinks = document.querySelectorAll('a[href*="logout"]');
  logoutLinks.forEach((link) => {
    link.addEventListener("click", function (e) {
      if (!confirm("Bạn có chắc muốn đăng xuất?")) {
        e.preventDefault();
      }
    });
  });

  // Add loading state for buttons
  const buttons = document.querySelectorAll("button, .btn-action");
  buttons.forEach((button) => {
    button.addEventListener("click", function () {
      if (this.type === "submit" || this.classList.contains("btn-action")) {
        this.style.opacity = "0.7";
        this.style.pointerEvents = "none";
      }
    });
  });
});

// Thêm vào JS/admin_dashboard.js

// Xử lý chung cho tất cả trang admin
function initAdminCommon() {
  // Auto-hide alerts after 5 seconds
  setTimeout(() => {
    document.querySelectorAll(".alert").forEach((alert) => {
      alert.style.display = "none";
    });
  }, 5000);

  // Add confirmation for logout và các hành động xóa
  const logoutLinks = document.querySelectorAll('a[href*="logout"]');
  logoutLinks.forEach((link) => {
    link.addEventListener("click", function (e) {
      if (!confirm("Bạn có chắc muốn đăng xuất?")) {
        e.preventDefault();
      }
    });
  });

  // Add loading state for buttons
  const buttons = document.querySelectorAll("button, .btn-action");
  buttons.forEach((button) => {
    button.addEventListener("click", function () {
      if (this.type === "submit" || this.classList.contains("btn-action")) {
        this.style.opacity = "0.7";
        this.style.pointerEvents = "none";
      }
    });
  });

  // Keyboard shortcuts
  document.addEventListener("keydown", function (e) {
    // Escape để đóng modal hoặc clear filter
    if (e.key === "Escape") {
      const searchBoxes = document.querySelectorAll(".search-box");
      searchBoxes.forEach((box) => {
        if (box.value) {
          box.value = "";
          box.dispatchEvent(new Event("input"));
        }
      });
    }
  });
}

// Khởi tạo khi trang load
document.addEventListener("DOMContentLoaded", function () {
  initAdminCommon();
});
