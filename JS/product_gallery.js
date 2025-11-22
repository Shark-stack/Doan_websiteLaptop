// Enhanced Product Gallery with Auto-slide
let currentImageIndex = 0;
let productImages = [];
let autoSlideInterval;
let isAutoSlideEnabled = true;
let autoSlideDuration = 3000; // 3 seconds

// Initialize gallery
function initGallery() {
  // Get all thumbnail images
  const thumbnails = document.querySelectorAll(".thumbnail-item img");
  productImages = Array.from(thumbnails).map((thumb) => thumb.src);

  // Set initial active state
  updateNavigationButtons();
  createSlideIndicators();

  // Start auto-slide
  if (isAutoSlideEnabled) {
    startAutoSlide();
  }

  // Add progress bar to main image
  addProgressBar();
}

// Add progress bar for auto-slide
function addProgressBar() {
  const mainImageContainer = document.querySelector(".product-image-main");
  const progressBar = document.createElement("div");
  progressBar.className = "slide-progress";
  progressBar.innerHTML = '<div class="slide-progress-bar"></div>';
  mainImageContainer.appendChild(progressBar);
}

// Create slide indicators
function createSlideIndicators() {
  const autoSlideControls = document.querySelector(".auto-slide-controls");
  const slideIndicator = autoSlideControls.querySelector(".slide-indicator");

  productImages.forEach((_, index) => {
    const dot = document.createElement("div");
    dot.className = `slide-dot ${index === currentImageIndex ? "active" : ""}`;
    dot.addEventListener("click", () => {
      goToSlide(index);
    });
    slideIndicator.appendChild(dot);
  });
}

// Update slide indicators
function updateSlideIndicators() {
  const dots = document.querySelectorAll(".slide-dot");
  dots.forEach((dot, index) => {
    dot.classList.toggle("active", index === currentImageIndex);
  });
}

// Auto-slide functionality
function startAutoSlide() {
  if (autoSlideInterval) {
    clearInterval(autoSlideInterval);
  }

  autoSlideInterval = setInterval(() => {
    if (isAutoSlideEnabled) {
      nextSlide();
    }
  }, autoSlideDuration);

  // Update progress bar animation
  updateProgressBar();
}

function stopAutoSlide() {
  if (autoSlideInterval) {
    clearInterval(autoSlideInterval);
    autoSlideInterval = null;
  }
}

function toggleAutoSlide() {
  isAutoSlideEnabled = !isAutoSlideEnabled;
  const toggleBtn = document.querySelector(".auto-slide-toggle");

  if (isAutoSlideEnabled) {
    toggleBtn.classList.add("active");
    toggleBtn.innerHTML = '<i class="fas fa-pause"></i>';
    startAutoSlide();
  } else {
    toggleBtn.classList.remove("active");
    toggleBtn.innerHTML = '<i class="fas fa-play"></i>';
    stopAutoSlide();
  }
}

function updateProgressBar() {
  const progressBar = document.querySelector(".slide-progress-bar");
  if (!progressBar) return;

  progressBar.style.width = "0%";

  if (isAutoSlideEnabled) {
    let width = 0;
    const interval = autoSlideDuration / 100;

    const progressInterval = setInterval(() => {
      if (width >= 100 || !isAutoSlideEnabled) {
        clearInterval(progressInterval);
      } else {
        width++;
        progressBar.style.width = width + "%";
      }
    }, interval);
  }
}

// Navigation functions
function nextSlide() {
  const thumbnails = document.querySelectorAll(".thumbnail-item");
  const newIndex = (currentImageIndex + 1) % thumbnails.length;
  goToSlide(newIndex);
}

function prevSlide() {
  const thumbnails = document.querySelectorAll(".thumbnail-item");
  const newIndex =
    (currentImageIndex - 1 + thumbnails.length) % thumbnails.length;
  goToSlide(newIndex);
}

function goToSlide(index) {
  const thumbnails = document.querySelectorAll(".thumbnail-item");
  if (index >= 0 && index < thumbnails.length) {
    thumbnails[index].click();
  }
}

// Enhanced change main image function
function changeMainImage(imageSrc, element) {
  const mainImage = document.getElementById("main-image");
  const lightboxImage = document.getElementById("lightbox-image");

  // Add slide animation
  mainImage.classList.remove("slide-in");
  void mainImage.offsetWidth;
  mainImage.classList.add("slide-in");

  // Change image source
  mainImage.src = imageSrc;
  lightboxImage.src = imageSrc;

  // Update active thumbnail
  document.querySelectorAll(".thumbnail-item").forEach((thumb) => {
    thumb.classList.remove("active");
  });
  element.classList.add("active");

  // Update current index
  currentImageIndex = Array.from(
    document.querySelectorAll(".thumbnail-item")
  ).indexOf(element);
  updateNavigationButtons();
  updateSlideIndicators();

  // Reset auto-slide timer
  if (isAutoSlideEnabled) {
    stopAutoSlide();
    startAutoSlide();
  }
}

// Enhanced navigate through images
function navigateImages(direction) {
  // Stop auto-slide temporarily when user manually navigates
  if (isAutoSlideEnabled) {
    stopAutoSlide();
    setTimeout(() => {
      if (isAutoSlideEnabled) {
        startAutoSlide();
      }
    }, 3000); // Restart after 3 seconds
  }

  const thumbnails = document.querySelectorAll(".thumbnail-item");
  const newIndex =
    (currentImageIndex + direction + thumbnails.length) % thumbnails.length;
  thumbnails[newIndex].click();
}

// Update navigation buttons state
function updateNavigationButtons() {
  const thumbnails = document.querySelectorAll(".thumbnail-item");
  const prevBtn = document.querySelector(".prev-btn");
  const nextBtn = document.querySelector(".next-btn");

  // Always enable buttons for circular navigation
  prevBtn.disabled = false;
  nextBtn.disabled = false;
}

// Enhanced lightbox functionality
function openLightbox() {
  const lightbox = document.getElementById("image-lightbox");
  lightbox.style.display = "block";
  document.body.style.overflow = "hidden";

  // Stop auto-slide when lightbox is open
  stopAutoSlide();

  // Update lightbox to match current image
  const lightboxThumbs = document.querySelectorAll(".lightbox-thumb");
  lightboxThumbs.forEach((thumb, index) => {
    thumb.classList.remove("active");
    if (index === currentImageIndex) {
      thumb.classList.add("active");
    }
  });
}

function closeLightbox() {
  const lightbox = document.getElementById("image-lightbox");
  lightbox.style.display = "none";
  document.body.style.overflow = "auto";

  // Restart auto-slide when lightbox is closed
  if (isAutoSlideEnabled) {
    startAutoSlide();
  }
}

function changeLightboxImage(imageSrc, element) {
  const lightboxImage = document.getElementById("lightbox-image");

  // Add slide animation
  lightboxImage.classList.remove("slide-in");
  void lightboxImage.offsetWidth;
  lightboxImage.classList.add("slide-in");

  // Change image
  lightboxImage.src = imageSrc;

  // Update active thumbnail
  document.querySelectorAll(".lightbox-thumb").forEach((thumb) => {
    thumb.classList.remove("active");
  });
  element.classList.add("active");

  // Update current index
  currentImageIndex = Array.from(
    document.querySelectorAll(".lightbox-thumb")
  ).indexOf(element);
  updateSlideIndicators();
}

function navigateLightbox(direction) {
  const lightboxThumbs = document.querySelectorAll(".lightbox-thumb");
  const newIndex =
    (currentImageIndex + direction + lightboxThumbs.length) %
    lightboxThumbs.length;
  lightboxThumbs[newIndex].click();
}

// Pause auto-slide when hovering over gallery
document
  .querySelector(".product-gallery")
  .addEventListener("mouseenter", () => {
    if (isAutoSlideEnabled) {
      stopAutoSlide();
    }
  });

document
  .querySelector(".product-gallery")
  .addEventListener("mouseleave", () => {
    if (isAutoSlideEnabled) {
      startAutoSlide();
    }
  });

// Enhanced keyboard navigation
document.addEventListener("keydown", function (e) {
  const lightbox = document.getElementById("image-lightbox");
  if (lightbox.style.display === "block") {
    switch (e.key) {
      case "Escape":
        closeLightbox();
        break;
      case "ArrowLeft":
        navigateLightbox(-1);
        break;
      case "ArrowRight":
        navigateLightbox(1);
        break;
      case " ":
        e.preventDefault();
        toggleAutoSlide();
        break;
    }
  } else {
    switch (e.key) {
      case "ArrowLeft":
        prevSlide();
        break;
      case "ArrowRight":
        nextSlide();
        break;
    }
  }
});

// Close lightbox when clicking outside
document
  .getElementById("image-lightbox")
  .addEventListener("click", function (e) {
    if (e.target === this) {
      closeLightbox();
    }
  });

// Initialize gallery when page loads
document.addEventListener("DOMContentLoaded", function () {
  initGallery();
});
