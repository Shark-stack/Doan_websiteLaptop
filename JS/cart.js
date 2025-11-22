function updateQuantity(cartItemId, change) {
  const currentQuantity = parseInt(
    document.querySelector(`[data-cart-item-id="${cartItemId}"] .quantity`)
      .textContent
  );
  const newQuantity = currentQuantity + change;

  if (newQuantity <= 0) return;

  // - fetch: gửi request không reload trang
  fetch("PHP/cart_actions.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" }, // - application/x-www-form-urlencoded: format dữ liệu form
    body: new URLSearchParams({
      // - URLSearchParams: tự động encode dữ liệu
      action: "update",
      cart_item_id: cartItemId,
      quantity: newQuantity,
    }),
  })
    // Parse response từ server thành JSON object
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "success") {
        location.reload(); // Reload trang để hiển thị dữ liệu mới nhất
      } else {
        alert(data.message);
      }
    });
}

function removeFromCart(cartItemId) {
  if (confirm("Bạn có chắc muốn xóa sản phẩm này khỏi giỏ hàng?")) {
    fetch("PHP/cart_actions.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams({
        action: "remove",
        cart_item_id: cartItemId,
      }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.status === "success") {
          location.reload();
        } else {
          alert(data.message);
        }
      });
  }
}
