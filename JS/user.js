document.addEventListener("DOMContentLoaded", () => {
  const loginForm = document.getElementById("loginForm");
  const registerForm = document.getElementById("registerForm");
  const showRegister = document.getElementById("showRegister");
  const showLogin = document.getElementById("showLogin");

  showRegister.addEventListener("click", () => {
    loginForm.classList.remove("active");
    registerForm.classList.add("active");
  });

  showLogin.addEventListener("click", () => {
    registerForm.classList.remove("active");
    loginForm.classList.add("active");
  });

  // === Đăng nhập ===
  loginForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const formData = new FormData(loginForm);

    const response = await fetch("BackEnd/login.php", {
      method: "POST",
      body: formData,
    });

    const result = await response.json().catch(() => ({
      status: "error",
      message: "Lỗi máy chủ hoặc JSON không hợp lệ!",
    }));

    const messageBox = document.getElementById("loginMessage");
    messageBox.textContent = result.message;
    messageBox.style.color = result.status === "success" ? "green" : "red";

    if (result.status === "success") {
      setTimeout(() => (window.location.href = "index.php"), 1000);
    }
  });

  // === Đăng ký ===
  registerForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const formData = new FormData(registerForm);

    try {
      const response = await fetch("BackEnd/register.php", {
        method: "POST",
        body: formData,
      });
      const result = await response.json();
      const messageBox = document.getElementById("registerMessage");
      messageBox.textContent = result.message;
      messageBox.style.color = result.status === "success" ? "green" : "red";

      if (result.status === "success") {
        setTimeout(() => {
          registerForm.classList.remove("active");
          loginForm.classList.add("active");
        }, 1500);
      }
    } catch (err) {
      alert("Lỗi kết nối máy chủ!");
    }
  });
});
