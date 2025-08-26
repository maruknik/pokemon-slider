document.addEventListener('DOMContentLoaded', function() {
    var carousels = document.querySelectorAll('.carousel');
  
    carousels.forEach(function(el){
      if (typeof bootstrap !== 'undefined' && bootstrap.Carousel) {
        var existing = bootstrap.Carousel.getInstance(el);
        if (existing && existing.dispose) existing.dispose();
      }
      initManualCarousel(el);
    });
  });
  
  function initManualCarousel(carousel) {
    var slides = carousel.querySelectorAll('.carousel-item');
    var indicators = carousel.querySelectorAll('.carousel-indicators button');
    var prevBtn = carousel.querySelector('.carousel-control-prev');
    var nextBtn = carousel.querySelector('.carousel-control-next');
    var currentSlide = 0;
  
    function showSlide(index) {
      var target = slides[index];
      if (target) {
        var targetImg = target.querySelector('img');
        if (targetImg && !targetImg.complete) {
          target.classList.add('loading');
          targetImg.addEventListener('load', function() {
            targetImg.classList.add('loaded');
            target.classList.remove('loading');
            finalizeSwitch(index);
          }, { once: true });
          targetImg.addEventListener('error', function() {
            target.classList.remove('loading');
            finalizeSwitch(index);
          }, { once: true });
          return;
        }
      }
      finalizeSwitch(index);
    }
  
    function finalizeSwitch(index) {
      slides.forEach(s => s.classList.remove('active'));
      indicators.forEach(i => {
        i.classList.remove('active');
        i.setAttribute('aria-current', 'false');
      });
  
      if (slides[index]) slides[index].classList.add('active');
      if (indicators[index]) {
        indicators[index].classList.add('active');
        indicators[index].setAttribute('aria-current', 'true');
      }
      currentSlide = index;
    }
  
    function nextSlide() { showSlide((currentSlide + 1) % slides.length); }
    function prevSlide() { showSlide((currentSlide - 1 + slides.length) % slides.length); }
  
    if (nextBtn) nextBtn.addEventListener('click', nextSlide);
    if (prevBtn) prevBtn.addEventListener('click', prevSlide);
    indicators.forEach((ind, i) => ind.addEventListener('click', () => showSlide(i)));
  
    showSlide(0);
  }
  