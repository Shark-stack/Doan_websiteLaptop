// Xử lý click vào danh mục hãng điện thoại
document.addEventListener("DOMContentLoaded", function () {
  const brandItems = document.querySelectorAll(".brand-list .brand-item");

  brandItems.forEach((item) => {
    item.addEventListener("click", function () {
      const brand = this.getAttribute("data-brand");
      if (brand) {
        window.location.href = "products.php?brand=" + brand;
      }
    });
  });
});
