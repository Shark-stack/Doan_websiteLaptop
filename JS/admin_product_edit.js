// JS/admin_product_edit.js - VERSION TỐI ƯU
class ProductEditManager {
  constructor() {
    this.colorCount = 0;
    this.init();
  }

  init() {
    this.setupEventListeners();
    this.setupDragAndDrop();
    this.setupAutoHideAlerts();
  }

  // Kiểm tra element tồn tại trước khi sử dụng
  getElement(selector) {
    const element = document.querySelector(selector);
    if (!element) {
      console.warn(`Element not found: ${selector}`);
    }
    return element;
  }

  setupEventListeners() {
    // Color management
    this.setupColorManagement();

    // Price auto-calculation
    this.setupPriceCalculation();

    // Form validation
    this.setupFormValidation();

    // Image preview
    this.setupImagePreview();

    // Keyboard shortcuts
    this.setupKeyboardShortcuts();
  }

  setupColorManagement() {
    this.colorCount = document.querySelectorAll(".color-row").length;

    // Add color button
    const addColorBtn = this.getElement(".btn-add-color");
    if (addColorBtn) {
      addColorBtn.addEventListener("click", () => this.addColor());
    }
  }

  addColor() {
    this.colorCount++;
    const colorsContainer = this.getElement("#colors-container");
    if (!colorsContainer) return;

    const newColorRow = document.createElement("div");
    newColorRow.className = "color-row";
    newColorRow.innerHTML = this.getColorRowHTML(this.colorCount);
    colorsContainer.appendChild(newColorRow);
  }

  removeColor(button) {
    if (!button) return;

    const colorRow = button.closest(".color-row");
    if (!colorRow) return;

    const allColorRows = document.querySelectorAll(".color-row");
    if (allColorRows.length > 1) {
      colorRow.remove();
    } else {
      alert("Sản phẩm phải có ít nhất một màu!");
    }
  }

  getColorRowHTML(index) {
    return `
            <div class="form-row">
                <div class="form-group">
                    <label>Tên màu</label>
                    <input type="text" name="colors[${index}][name]" placeholder="Ví dụ: Black">
                </div>
                <div class="form-group">
                    <label>Mã màu (HEX)</label>
                    <input type="color" name="colors[${index}][code]" value="#000000">
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="button" class="btn-remove-color" onclick="productManager.removeColor(this)">
                        <i class="fas fa-times"></i> Xóa
                    </button>
                </div>
            </div>
        `;
  }

  setupPriceCalculation() {
    const priceVndInput = this.getElement("#price_vnd");
    const priceDiscountInput = this.getElement("#price_discount");

    if (priceVndInput && priceDiscountInput) {
      priceVndInput.addEventListener("change", () => {
        const priceVnd = parseFloat(priceVndInput.value) || 0;
        const currentDiscount = parseFloat(priceDiscountInput.value) || 0;

        if (currentDiscount === 0 && priceVnd > 0) {
          priceDiscountInput.value = priceVnd;
        }
      });
    }
  }

  setupFormValidation() {
    const form = this.getElement(".product-form");
    if (!form) return;

    form.addEventListener("submit", (e) => this.handleFormSubmit(e));
  }

  handleFormSubmit(e) {
    let isValid = true;
    const requiredFields = document.querySelectorAll("[required]");

    // Validate required fields
    requiredFields.forEach((field) => {
      if (!field.value.trim()) {
        isValid = false;
        field.style.borderColor = "#dc3545";
      } else {
        field.style.borderColor = "";
      }
    });

    // Validate price
    const priceDiscountInput = this.getElement("#price_discount");
    if (priceDiscountInput) {
      const priceDiscount = parseFloat(priceDiscountInput.value) || 0;
      if (priceDiscount <= 0) {
        isValid = false;
        priceDiscountInput.style.borderColor = "#dc3545";
        alert("Giá khuyến mãi phải lớn hơn 0!");
      }
    }

    // Validate image for new products
    const imageUpload = this.getElement("#image_upload");
    if (imageUpload && this.isAddAction()) {
      if (!imageUpload.files || imageUpload.files.length === 0) {
        isValid = false;
        alert("Vui lòng chọn hình ảnh sản phẩm!");
      } else {
        const file = imageUpload.files[0];
        if (!this.validateImageFile(file)) {
          isValid = false;
        }
      }
    }

    if (!isValid) {
      e.preventDefault();
      alert("Vui lòng điền đầy đủ thông tin bắt buộc!");
    } else {
      this.showLoading();
    }
  }

  isAddAction() {
    // Kiểm tra action từ PHP hoặc từ URL
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get("action") === "add";
  }

  validateImageFile(file) {
    // Validate kích thước file (max 2MB)
    if (file.size > 2 * 1024 * 1024) {
      alert("Kích thước file quá lớn! Vui lòng chọn file nhỏ hơn 2MB.");
      return false;
    }

    // Validate định dạng file
    const allowedTypes = ["image/jpeg", "image/png", "image/gif", "image/webp"];
    if (!allowedTypes.includes(file.type)) {
      alert("Chỉ chấp nhận file ảnh: JPG, PNG, GIF, WEBP");
      return false;
    }

    return true;
  }

  showLoading() {
    const submitBtn = this.getElement(".btn-submit");
    if (submitBtn) {
      submitBtn.innerHTML =
        '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
      submitBtn.disabled = true;
    }
  }

  setupImagePreview() {
    const imageUpload = this.getElement("#image_upload");
    if (imageUpload) {
      imageUpload.addEventListener("change", (e) =>
        this.previewImage(e.target)
      );
    }
  }

  previewImage(input) {
    if (!input || !input.files || !input.files[0]) return;

    const preview = this.getElement("#imagePreview");
    if (!preview) return;

    const file = input.files[0];

    // Validate file
    if (!this.validateImageFile(file)) {
      input.value = "";
      return;
    }

    const reader = new FileReader();
    reader.onload = (e) => {
      this.updateImagePreview(preview, e.target.result);
    };
    reader.readAsDataURL(file);
  }

  updateImagePreview(previewContainer, imageSrc) {
    const placeholder = previewContainer.querySelector(".image-placeholder");
    const existingImg = previewContainer.querySelector("img");

    // Ẩn placeholder
    if (placeholder) {
      placeholder.style.display = "none";
    }

    // Tạo hoặc cập nhật ảnh preview
    if (!existingImg) {
      const img = document.createElement("img");
      img.id = "previewImage";
      img.src = imageSrc;
      img.alt = "Preview";
      img.style.maxWidth = "100%";
      img.style.maxHeight = "200px";
      img.style.borderRadius = "5px";
      previewContainer.appendChild(img);
    } else {
      existingImg.src = imageSrc;
    }
  }

  setupDragAndDrop() {
    const imageUpload = this.getElement("#image_upload");
    const imagePreview = this.getElement("#imagePreview");

    if (!imageUpload || !imagePreview) return;

    const events = ["dragenter", "dragover", "dragleave", "drop"];

    events.forEach((eventName) => {
      imagePreview.addEventListener(eventName, this.preventDefaults, false);
      document.body.addEventListener(eventName, this.preventDefaults, false);
    });

    ["dragenter", "dragover"].forEach((eventName) => {
      imagePreview.addEventListener(eventName, this.highlight, false);
    });

    ["dragleave", "drop"].forEach((eventName) => {
      imagePreview.addEventListener(eventName, this.unhighlight, false);
    });

    imagePreview.addEventListener("drop", (e) =>
      this.handleDrop(e, imageUpload)
    );
  }

  preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
  }

  highlight(e) {
    e.currentTarget.classList.add("highlight");
  }

  unhighlight(e) {
    e.currentTarget.classList.remove("highlight");
  }

  handleDrop(e, imageUpload) {
    const dt = e.dataTransfer;
    const files = dt.files;

    if (files.length > 0) {
      imageUpload.files = files;
      this.previewImage(imageUpload);
    }
  }

  setupKeyboardShortcuts() {
    document.addEventListener("keydown", (e) => {
      // Ctrl + S để save
      if (e.ctrlKey && e.key === "s") {
        e.preventDefault();
        const form = this.getElement(".product-form");
        if (form) {
          form.dispatchEvent(new Event("submit"));
        }
      }

      // Escape để cancel
      if (e.key === "Escape") {
        if (confirm("Bạn có muốn hủy thao tác?")) {
          window.location.href = "admin_products.php";
        }
      }
    });
  }

  setupAutoHideAlerts() {
    setTimeout(() => {
      const alerts = document.querySelectorAll(".alert");
      alerts.forEach((alert) => {
        if (alert.style.display !== "none") {
          alert.style.display = "none";
        }
      });
    }, 5000);
  }
}

// Khởi tạo ứng dụng
let productManager;

document.addEventListener("DOMContentLoaded", function () {
  productManager = new ProductEditManager();
});

// Global functions để gọi từ HTML
window.addColor = function () {
  if (productManager) productManager.addColor();
};

window.removeColor = function (button) {
  if (productManager) productManager.removeColor(button);
};

window.previewImage = function (input) {
  if (productManager) productManager.previewImage(input);
};
