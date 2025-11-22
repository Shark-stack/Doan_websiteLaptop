// JavaScript xử lý form liên hệ qua API
document.addEventListener("DOMContentLoaded", function () {
  const contactForm = document.getElementById("contactForm");
  const submitBtn = document.getElementById("submitBtn");
  const alertContainer = document.getElementById("alert-container");

  contactForm.addEventListener("submit", async function (e) {
    e.preventDefault();

    const originalText = submitBtn.innerHTML;

    // Hiển thị loading
    submitBtn.innerHTML =
      '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi...';
    submitBtn.disabled = true;

    try {
      const formData = {
        name: document.getElementById("name").value.trim(),
        email: document.getElementById("email").value.trim(),
        phone: document.getElementById("phone").value.trim(),
        subject: document.getElementById("subject").value.trim(),
        message: document.getElementById("message").value.trim(),
      };

      // Validation client-side
      if (
        !formData.name ||
        !formData.email ||
        !formData.phone ||
        !formData.subject ||
        !formData.message
      ) {
        throw new Error("Vui lòng điền đầy đủ tất cả thông tin bắt buộc!");
      }

      if (!/^[0-9]{10,11}$/.test(formData.phone)) {
        throw new Error("Số điện thoại phải có 10-11 chữ số!");
      }

      const response = await fetch("API/contact.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(formData),
      });

      const result = await response.json();

      // Hiển thị thông báo
      showAlert(result.message, result.success ? "success" : "error");

      if (result.success) {
        // Reset form nếu thành công
        contactForm.reset();
        // Giữ nguyên email (readonly field)
        document.getElementById("email").value =
          "<?php echo htmlspecialchars($user_email); ?>";
      }
    } catch (error) {
      console.error("Error:", error);
      showAlert(error.message || "Có lỗi xảy ra! Vui lòng thử lại.", "error");
    } finally {
      // Khôi phục button
      submitBtn.innerHTML = originalText;
      submitBtn.disabled = false;
    }
  });

  function showAlert(message, type) {
    const alertClass = type === "success" ? "alert-success" : "alert-error";
    const icon =
      type === "success" ? "fa-check-circle" : "fa-exclamation-circle";

    alertContainer.innerHTML = `
                <div class="alert ${alertClass}">
                    <i class="fa-solid ${icon}"></i> ${message}
                </div>
            `;

    // Tự động ẩn thông báo sau 5 giây
    setTimeout(() => {
      const alert = alertContainer.querySelector(".alert");
      if (alert) {
        alert.style.opacity = "0";
        alert.style.transition = "opacity 0.5s ease";
        setTimeout(() => {
          alertContainer.innerHTML = "";
        }, 500);
      }
    }, 5000);
  }

  // Phone number validation on input
  document.getElementById("phone").addEventListener("input", function (e) {
    this.value = this.value.replace(/[^0-9]/g, "");
  });
});
