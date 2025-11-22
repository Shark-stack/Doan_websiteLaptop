// Quantity controls
function increaseQuantity() {
  const quantityInput = document.getElementById("quantity");
  if (quantityInput.value < 10) {
    quantityInput.value = parseInt(quantityInput.value) + 1;
  }
}

function decreaseQuantity() {
  const quantityInput = document.getElementById("quantity");
  if (quantityInput.value > 1) {
    quantityInput.value = parseInt(quantityInput.value) - 1;
  }
}

// Tab functionality
document.addEventListener("DOMContentLoaded", function () {
  const tabBtns = document.querySelectorAll(".tab-btn");
  const tabPanes = document.querySelectorAll(".tab-pane");

  tabBtns.forEach((btn) => {
    btn.addEventListener("click", function () {
      const tabId = this.getAttribute("data-tab");

      // Remove active class from all buttons and panes
      tabBtns.forEach((b) => b.classList.remove("active"));
      tabPanes.forEach((p) => p.classList.remove("active"));

      // Add active class to current button and pane
      this.classList.add("active");
      document.getElementById(tabId).classList.add("active");
    });
  });

  // Color selection
  const colorDots = document.querySelectorAll(".color-dot");
  colorDots.forEach((dot) => {
    dot.addEventListener("click", function () {
      colorDots.forEach((d) => d.classList.remove("active"));
      this.classList.add("active");
    });
  });
});

function addToCart(productId, quantity = 1, buyNow = false) {
  const selectedColor =
    document.querySelector(".color-option.selected")?.dataset.color || "Black";
  const quantityInput = document.getElementById("quantity");
  const finalQuantity = quantityInput
    ? parseInt(quantityInput.value)
    : quantity;

  fetch("PHP/cart_actions.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({
      action: "add",
      product_id: productId,
      quantity: finalQuantity,
      selected_color: selectedColor,
    }),
  })
    .then((res) => res.json())
    .then((data) => {
      if (data.status === "success") {
        updateCartCount(data.cart_count);

        if (buyNow) {
          window.location.href = "cart.php";
        } else {
          alert("✅ " + (data.message || "Đã thêm sản phẩm vào giỏ hàng!"));
        }
      } else {
        alert("⚠️ " + (data.message || "Không thể thêm sản phẩm!"));
      }
    })
    .catch((err) => console.error("❌ Fetch lỗi:", err));
}

function updateCartCount(count) {
  const countEl = document.getElementById("cart-count");
  if (countEl) countEl.textContent = count;
}

// Thêm hàm chọn màu sắc
function selectColor(element) {
  document.querySelectorAll(".color-option").forEach((opt) => {
    opt.classList.remove("selected");
  });
  element.classList.add("selected");
}

// JavaScript cho phần đánh giá
function initReviewSystem() {
  const stars = document.querySelectorAll(".star-rating i");
  const ratingInput = document.getElementById("rating");
  const formAction = document.getElementById("formAction");
  const reviewId = document.getElementById("reviewId");
  const commentTextarea = document.getElementById("comment");

  // Khởi tạo sao nếu có đánh giá cũ
  function initializeStars() {
    const currentRating = parseInt(ratingInput.value) || 0;
    if (currentRating > 0) {
      stars.forEach((star) => {
        const starRating = parseInt(star.getAttribute("data-rating"));
        if (starRating <= currentRating) {
          star.classList.remove("far");
          star.classList.add("fas");
        } else {
          star.classList.remove("fas");
          star.classList.add("far");
        }
      });
    }
  }

  // Gọi hàm khởi tạo
  initializeStars();

  if (stars.length > 0 && ratingInput) {
    stars.forEach((star) => {
      // Click để chọn sao
      star.addEventListener("click", function () {
        const rating = parseInt(this.getAttribute("data-rating"));
        ratingInput.value = rating;

        // Cập nhật hiển thị sao
        stars.forEach((s) => {
          const starRating = parseInt(s.getAttribute("data-rating"));
          if (starRating <= rating) {
            s.classList.remove("far");
            s.classList.add("fas");
          } else {
            s.classList.remove("fas");
            s.classList.add("far");
          }
        });
      });

      // Hover preview
      star.addEventListener("mouseover", function () {
        const rating = parseInt(this.getAttribute("data-rating"));
        stars.forEach((s) => {
          const starRating = parseInt(s.getAttribute("data-rating"));
          if (starRating <= rating) {
            s.classList.add("fas");
            s.classList.remove("far");
          }
        });
      });

      // Mouse out - revert to selected rating
      star.addEventListener("mouseout", function () {
        const currentRating = parseInt(ratingInput.value) || 0;
        stars.forEach((s) => {
          const starRating = parseInt(s.getAttribute("data-rating"));
          if (starRating <= currentRating) {
            s.classList.remove("far");
            s.classList.add("fas");
          } else {
            s.classList.remove("fas");
            s.classList.add("far");
          }
        });
      });
    });
  }

  // Gửi đánh giá
  const reviewForm = document.getElementById("reviewForm");
  if (reviewForm) {
    reviewForm.addEventListener("submit", function (e) {
      e.preventDefault();

      const rating = parseInt(ratingInput.value);
      const comment = commentTextarea.value.trim();
      const action = formAction.value;

      console.log(
        "Submitting review - Action:",
        action,
        "Rating:",
        rating,
        "Comment:",
        comment
      );

      if (!rating || rating < 1 || rating > 5) {
        alert("Vui lòng chọn số sao đánh giá từ 1 đến 5!");
        return;
      }

      if (!comment) {
        alert("Vui lòng nhập nội dung đánh giá!");
        return;
      }

      if (comment.length < 5) {
        alert("Nội dung đánh giá phải có ít nhất 5 ký tự!");
        return;
      }

      const formData = new FormData(this);

      // Hiển thị loading
      const submitBtn = this.querySelector(".btn-submit-review");
      const originalText = submitBtn.innerHTML;
      submitBtn.innerHTML =
        '<i class="fas fa-spinner fa-spin"></i> ĐANG XỬ LÝ...';
      submitBtn.disabled = true;

      fetch("PHP/review.php", {
        method: "POST",
        body: formData,
      })
        .then((response) => {
          if (!response.ok) {
            throw new Error("Network response was not ok");
          }
          return response.json();
        })
        .then((data) => {
          console.log("Response:", data);

          if (data.status === "error" && data.review_id) {
            // User đã có đánh giá, chuyển sang chế độ chỉnh sửa
            if (
              confirm(
                "Bạn đã đánh giá sản phẩm này trước đó. Bạn có muốn chỉnh sửa đánh giá không?"
              )
            ) {
              reviewId.value = data.review_id;
              formAction.value = "update";
              submitBtn.innerHTML =
                '<i class="fas fa-paper-plane"></i> CẬP NHẬT ĐÁNH GIÁ';
              // Không reload, cho phép user chỉnh sửa
            }
            alert(data.message);
          } else if (data.status === "success") {
            alert(data.message);
            // Reload trang để hiển thị đánh giá mới/cập nhật
            setTimeout(() => {
              location.reload();
            }, 1500);
          } else {
            alert(data.message);
          }
        })
        .catch((error) => {
          console.error("Error:", error);
          alert("Có lỗi xảy ra khi gửi đánh giá! Vui lòng thử lại.");
        })
        .finally(() => {
          // Khôi phục button
          submitBtn.innerHTML = originalText;
          submitBtn.disabled = false;
        });
    });
  }
}

// Hủy chỉnh sửa - reload trang để hiển thị đánh giá gốc
function cancelEdit() {
  if (
    confirm("Bạn có chắc muốn hủy chỉnh sửa? Các thay đổi sẽ không được lưu.")
  ) {
    location.reload();
  }
}

// Khởi tạo khi trang load xong
document.addEventListener("DOMContentLoaded", function () {
  initReviewSystem();
});

// Cuộn đến form chỉnh sửa khi click "Chỉnh sửa đánh giá"
function editMyReview() {
  const reviewForm = document.querySelector(".review-form-container");
  if (reviewForm) {
    reviewForm.scrollIntoView({
      behavior: "smooth",
      block: "start",
    });

    // Thêm hiệu ứng focus
    reviewForm.style.animation = "pulse 2s infinite";
    setTimeout(() => {
      reviewForm.style.animation = "";
    }, 2000);
  }
}
