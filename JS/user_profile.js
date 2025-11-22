// JS/user_profile.js
function showSection(sectionId) {
  // Ẩn tất cả sections
  document.querySelectorAll(".content-section").forEach((section) => {
    section.classList.remove("active");
  });

  // Hiển thị section được chọn
  document.getElementById(sectionId).classList.add("active");

  // Cập nhật active nav item
  document.querySelectorAll(".nav-item").forEach((nav) => {
    nav.classList.remove("active");
  });

  document
    .querySelector(`[onclick="showSection('${sectionId}')"]`)
    .classList.add("active");

  // Cuộn lên đầu
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// Reset form mật khẩu khi chuyển section
function resetPasswordForm() {
  const passwordForm = document.getElementById("password-form");
  if (passwordForm) {
    passwordForm.reset();
    const strengthFill = document.getElementById("strength-fill");
    const strengthText = document.getElementById("strength-text");
    if (strengthFill && strengthText) {
      strengthFill.style.width = "0%";
      strengthText.textContent = "Độ mạnh mật khẩu";
      strengthText.style.color = "#7f8c8d";
    }
  }
}

// Gọi hàm reset khi chuyển section khác

function cancelOrder(orderId) {
  if (confirm("Bạn có chắc chắn muốn hủy đơn hàng này?")) {
    fetch("BackEnd/cancel_order.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ order_id: orderId }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          alert("Đã hủy đơn hàng thành công!");
          location.reload();
        } else {
          alert("Có lỗi xảy ra khi hủy đơn hàng: " + data.message);
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        alert("Có lỗi xảy ra khi hủy đơn hàng!");
      });
  }
}

// Xử lý form edit
document.addEventListener("DOMContentLoaded", function () {
  const editForm = document.querySelector(".edit-form");
  if (editForm) {
    editForm.addEventListener("submit", function (e) {
      const phone = document.getElementById("phone").value;
      const phoneRegex = /(03|05|07|08|09|01[2|6|8|9])+([0-9]{8})\b/;

      if (phone && !phoneRegex.test(phone)) {
        e.preventDefault();
        alert(
          "Số điện thoại không hợp lệ! Vui lòng nhập đầu số 03, 05, 07, 08, 09 hoặc bỏ trống!"
        );
        return false;
      }
    });
  }

  // Auto-hide alerts after 5 seconds
  setTimeout(() => {
    document.querySelectorAll(".alert").forEach((alert) => {
      alert.style.display = "none";
    });
  }, 5000);
});
