// Xử lý chọn phương thức thanh toán
document.querySelectorAll(".payment-option").forEach((option) => {
  option.addEventListener("click", function () {
    document.querySelectorAll(".payment-option").forEach((opt) => {
      opt.classList.remove("selected");
    });
    this.classList.add("selected");
  });
});
