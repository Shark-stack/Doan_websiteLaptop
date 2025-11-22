document.addEventListener("DOMContentLoaded", () => {
  const slider = document.querySelector(".promo-wrapper");
  const slides = document.querySelectorAll(".promo-slide");
  const prevBtn = document.querySelector(".prev-btn");
  const nextBtn = document.querySelector(".next-btn");
  const container = document.querySelector(".slider-container");

  let currentIndex = 0;
  let autoSlideInterval;
  const slidesToShow = window.innerWidth <= 768 ? 1 : 2;
  const totalPages = Math.ceil(slides.length / slidesToShow);

  function updateSlider() {
    const slideWidth = container.clientWidth / slidesToShow;
    slider.style.transform = `translateX(-${
      currentIndex * slideWidth * slidesToShow
    }px)`;
  }

  function nextSlide() {
    currentIndex = (currentIndex + 1) % totalPages;
    updateSlider();
  }

  function prevSlide() {
    currentIndex = (currentIndex - 1 + totalPages) % totalPages;
    updateSlider();
  }

  function startAutoSlide() {
    autoSlideInterval = setInterval(nextSlide, 5000);
  }

  function stopAutoSlide() {
    clearInterval(autoSlideInterval);
  }

  nextBtn.addEventListener("click", () => {
    stopAutoSlide();
    nextSlide();
    startAutoSlide();
  });

  prevBtn.addEventListener("click", () => {
    stopAutoSlide();
    prevSlide();
    startAutoSlide();
  });

  // Dừng auto slide khi hover
  container.addEventListener("mouseenter", stopAutoSlide);
  container.addEventListener("mouseleave", startAutoSlide);

  // Khởi động
  startAutoSlide();
  window.addEventListener("resize", updateSlider);
  updateSlider();
});
