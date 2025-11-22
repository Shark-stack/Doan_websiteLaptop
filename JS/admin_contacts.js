document.addEventListener("DOMContentLoaded", function () {
  // Auto refresh for new messages
  let refreshInterval = setInterval(() => {
    const unreadCount = document.querySelectorAll(".table-row.unread").length;
    if (unreadCount > 0) {
      // If there are unread messages, check for new ones more frequently
      location.reload();
    }
  }, 30000); // Check every 30 seconds

  // Quick status update
  const statusButtons = document.querySelectorAll(".btn-read, .btn-reply");
  statusButtons.forEach((button) => {
    button.addEventListener("click", function (e) {
      e.preventDefault();
      const url = this.href + "&ajax=1";

      // Show loading state
      const originalHTML = this.innerHTML;
      this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
      this.style.pointerEvents = "none";

      fetch(url)
        .then((response) => {
          if (!response.ok) {
            throw new Error("Network response was not ok");
          }
          return response.json();
        })
        .then((data) => {
          if (data.success) {
            // Reload the page to reflect changes
            location.reload();
          } else {
            alert("Có lỗi xảy ra: " + data.message);
            this.innerHTML = originalHTML;
            this.style.pointerEvents = "auto";
          }
        })
        .catch((error) => {
          console.error("Error:", error);
          alert("Có lỗi xảy ra khi kết nối đến server");
          this.innerHTML = originalHTML;
          this.style.pointerEvents = "auto";
        });
    });
  });

  // Expand message on click
  const messageElements = document.querySelectorAll(".contact-message");
  messageElements.forEach((message) => {
    message.addEventListener("click", function () {
      this.classList.toggle("expanded");
      if (this.classList.contains("expanded")) {
        this.style.maxHeight = "none";
        this.style.webkitLineClamp = "unset";
      } else {
        this.style.maxHeight = "60px";
        this.style.webkitLineClamp = "3";
      }
    });

    // Add cursor pointer to indicate clickability
    message.style.cursor = "pointer";
    message.title = "Click để xem toàn bộ nội dung";
  });

  // Date range validation
  const dateFrom = document.querySelector('input[name="date_from"]');
  const dateTo = document.querySelector('input[name="date_to"]');

  if (dateFrom && dateTo) {
    dateFrom.addEventListener("change", function () {
      if (dateTo.value && this.value > dateTo.value) {
        dateTo.value = this.value;
      }
    });

    dateTo.addEventListener("change", function () {
      if (dateFrom.value && this.value < dateFrom.value) {
        dateFrom.value = this.value;
      }
    });
  }

  // Search debounce
  let searchTimeout;
  const searchBox = document.querySelector(".search-box");
  if (searchBox) {
    searchBox.addEventListener("input", function () {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        this.form.submit();
      }, 500);
    });
  }

  // Export contacts (future feature)
  const exportBtn = document.createElement("button");
  exportBtn.className = "export-btn";
  exportBtn.innerHTML = '<i class="fas fa-download"></i> Xuất Excel';
  exportBtn.style.marginLeft = "auto";
  exportBtn.addEventListener("click", function () {
    alert("Tính năng xuất Excel sẽ được phát triển trong tương lai!");
  });

  const contentHeader = document.querySelector(".content-header > div");
  if (contentHeader) {
    contentHeader.appendChild(exportBtn);
  }
});
