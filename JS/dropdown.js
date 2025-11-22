document.addEventListener("DOMContentLoaded", function () {
  const menuBtn = document.getElementById("menuBtn");
  const categoryDropdown = document.getElementById("categoryDropdown");
  const brandItems = document.querySelectorAll(".brand-item");
  const productLists = document.querySelectorAll(".product-list");
  const currentBrandTitle = document.getElementById("currentBrandTitle");
  const bannerBrandName = document.getElementById("bannerBrandName");

  let hideTimeout;
  let showTimeout;
  let isDropdownHovered = false;
  let isMenuBtnHovered = false;

  // Hàm hiển thị dropdown
  function showDropdown() {
    clearTimeout(hideTimeout);
    clearTimeout(showTimeout);

    showTimeout = setTimeout(() => {
      categoryDropdown.classList.add("show");
    }, 50);
  }

  // Hàm ẩn dropdown với độ trễ
  function hideDropdown() {
    clearTimeout(hideTimeout);
    clearTimeout(showTimeout);

    hideTimeout = setTimeout(() => {
      if (!isMenuBtnHovered && !isDropdownHovered) {
        categoryDropdown.classList.remove("show");
      }
    }, 150);
  }

  // Hàm kích hoạt brand đầu tiên
  function activateFirstBrand() {
    if (brandItems.length > 0) {
      const firstBrand = brandItems[0];
      const brandKey = firstBrand.getAttribute("data-brand");
      const brandName = firstBrand.querySelector(".brand-name").textContent;

      // Xóa active class cũ
      brandItems.forEach((brand) => brand.classList.remove("active"));
      productLists.forEach((list) => list.classList.remove("active"));

      // Thêm active class mới
      firstBrand.classList.add("active");

      const targetList = document.getElementById(brandKey + "-products");
      if (targetList) {
        targetList.classList.add("active");
      }

      // Cập nhật tiêu đề
      if (currentBrandTitle) {
        currentBrandTitle.textContent = "SẢN PHẨM " + brandName;
      }
      // ĐÃ XÓA PHẦN CẬP NHẬT BANNER BRAND NAME
    }
  }

  // === SỰ KIỆN CHO MENU BUTTON ===
  menuBtn.addEventListener("mouseenter", function () {
    isMenuBtnHovered = true;
    showDropdown();
  });

  menuBtn.addEventListener("mouseleave", function (e) {
    isMenuBtnHovered = false;

    // Kiểm tra nếu chuột di chuyển vào dropdown
    const relatedTarget = e.relatedTarget;
    if (relatedTarget && categoryDropdown.contains(relatedTarget)) {
      return; // Không ẩn dropdown nếu chuột vào dropdown
    }

    hideDropdown();
  });

  // === SỰ KIỆN CHO DROPDOWN ===
  categoryDropdown.addEventListener("mouseenter", function () {
    isDropdownHovered = true;
    clearTimeout(hideTimeout);
  });

  categoryDropdown.addEventListener("mouseleave", function (e) {
    isDropdownHovered = false;

    // Kiểm tra nếu chuột di chuyển vào menu button
    const relatedTarget = e.relatedTarget;
    if (relatedTarget && menuBtn.contains(relatedTarget)) {
      return; // Không ẩn dropdown nếu chuột vào menu button
    }

    hideDropdown();
  });

  // === CHUYỂN ĐỔI SẢN PHẨM THEO BRAND ===
  brandItems.forEach((item) => {
    item.addEventListener("mouseenter", function () {
      clearTimeout(hideTimeout);

      const brandKey = this.getAttribute("data-brand");
      const brandName = this.querySelector(".brand-name").textContent;

      // Xóa active class từ tất cả brand items
      brandItems.forEach((brandItem) => {
        brandItem.classList.remove("active");
      });

      // Thêm active class cho brand item hiện tại
      this.classList.add("active");

      // Ẩn tất cả product lists
      productLists.forEach((list) => {
        list.classList.remove("active");
      });

      // Hiển thị product list tương ứng
      const targetList = document.getElementById(brandKey + "-products");
      if (targetList) {
        targetList.classList.add("active");
      }

      // Cập nhật tiêu đề
      if (currentBrandTitle) {
        currentBrandTitle.textContent = "SẢN PHẨM " + brandName;
      }
      // ĐÃ XÓA PHẦN CẬP NHẬT BANNER BRAND NAME
    });
  });

  // Kích hoạt brand đầu tiên khi load trang
  activateFirstBrand();

  // Đóng dropdown khi click ra ngoài
  document.addEventListener("click", function (e) {
    if (!menuBtn.contains(e.target) && !categoryDropdown.contains(e.target)) {
      categoryDropdown.classList.remove("show");
      isMenuBtnHovered = false;
      isDropdownHovered = false;
    }
  });

  // Đóng dropdown khi scroll (tùy chọn)
  window.addEventListener("scroll", function () {
    if (categoryDropdown.classList.contains("show")) {
      categoryDropdown.classList.remove("show");
    }
  });
});
