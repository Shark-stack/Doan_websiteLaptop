// assets/js/sim-slider.js
document.addEventListener("DOMContentLoaded", () => {
  const slider = document.getElementById("simContainer");
  const prevBtn = document.querySelector(".sim-btn.prev");
  const nextBtn = document.querySelector(".sim-btn.next");

  let autoScrollInterval = null;
  let autoDelay = 2500; // ms giữa mỗi lần trượt tự động
  let isHovered = false;
  let isMouseDown = false;

  // Tính toán scrollAmount dựa trên kích thước thẻ đầu tiên + gap
  function getScrollAmount() {
    const firstCard = slider.querySelector(".sim-card");
    if (!firstCard) return 220;
    const style = window.getComputedStyle(slider);
    // browser support for gap value
    const gap = parseInt(style.gap) || parseInt(style.columnGap) || 12;
    return firstCard.offsetWidth + gap;
  }

  // Auto scroll 1 bước, nếu tới cuối -> về đầu
  function stepScroll() {
    const amount = getScrollAmount();
    // nếu đã tới cuối (hoặc gần cuối) -> về đầu
    if (slider.scrollLeft + slider.clientWidth >= slider.scrollWidth - 5) {
      // smooth scroll to start
      slider.scrollTo({ left: 0, behavior: "smooth" });
    } else {
      slider.scrollBy({ left: amount, behavior: "smooth" });
    }
  }

  function startAutoScroll() {
    stopAutoScroll();
    autoScrollInterval = setInterval(() => {
      if (!isHovered && !isMouseDown) stepScroll();
    }, autoDelay);
  }

  function stopAutoScroll() {
    if (autoScrollInterval) {
      clearInterval(autoScrollInterval);
      autoScrollInterval = null;
    }
  }

  // Buttons
  nextBtn.addEventListener("click", () => {
    slider.scrollBy({ left: getScrollAmount(), behavior: "smooth" });
  });

  prevBtn.addEventListener("click", () => {
    slider.scrollBy({ left: -getScrollAmount(), behavior: "smooth" });
  });

  // Pause on hover or when user interacts
  slider.addEventListener("mouseenter", () => {
    isHovered = true;
  });
  slider.addEventListener("mouseleave", () => {
    isHovered = false;
  });

  slider.addEventListener("mousedown", () => {
    isMouseDown = true;
    stopAutoScroll();
  });
  document.addEventListener("mouseup", () => {
    isMouseDown = false;
    startAutoScroll();
  });

  // Also pause when user scrolls manually (wheel / touch)
  let userScrolling = false;
  slider.addEventListener(
    "wheel",
    () => {
      userScrolling = true;
      stopAutoScroll();
      clearTimeout(slider._wheelTO);
      slider._wheelTO = setTimeout(() => {
        userScrolling = false;
        startAutoScroll();
      }, 1000);
    },
    { passive: true }
  );

  // Recalculate on resize (responsive)
  window.addEventListener("resize", () => {
    // small debounce
    clearTimeout(window._simResizeTO);
    window._simResizeTO = setTimeout(() => {
      // nothing to do other than ensure future getScrollAmount uses new sizes
    }, 150);
  });

  // Start
  startAutoScroll();
});
