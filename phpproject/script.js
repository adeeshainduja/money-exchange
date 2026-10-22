/* 
========================================================================
   BGL CAPITAL - INTERACTIVE LOGIC
   Features: Sticky Navbar, Scroll Counter, Video Modals, Timeline Stepper
========================================================================
*/

document.addEventListener('DOMContentLoaded', () => {
  setupNavbarScroll();
  setupScrollspy();
  setupMobileNavDrawer();
  setupStatsCounters();
  setupVideoModal();
  setupOnboardingTimeline();
  setupScrollAnimations();
  setupFaqAccordion();
  setupPasswordVisibilityToggles();
});

/* 1. Sticky Navbar Transition */
function setupNavbarScroll() {
  const navbar = document.querySelector('.navbar-custom');
  if (!navbar) return;

  const checkScroll = () => {
    if (window.scrollY > 50) {
      navbar.classList.add('scrolled');
    } else {
      navbar.classList.remove('scrolled');
    }
  };

  window.addEventListener('scroll', checkScroll);
  checkScroll(); // Run once on startup
}

/* 1b. Custom Scrollspy */
function setupScrollspy() {
  const sections = [
    { id: '#', selector: '.hero-section' },
    { id: '#why-choose-us', selector: '#why-choose-us' },
    { id: '#who-we-are', selector: '#who-we-are' },
    { id: '#footer-contact', selector: '#footer-contact' },
    { id: '#footer-help', selector: '#footer-help' }
  ];

  const navLinks = document.querySelectorAll('.navbar-custom .nav-link');
  if (navLinks.length === 0) return;

  const onScroll = () => {
    let currentId = '#';
    
    // Find the section currently in view
    sections.forEach(sec => {
      const el = document.querySelector(sec.selector);
      if (el) {
        const top = el.offsetTop;
        const height = el.offsetHeight;
        if (window.scrollY >= top - 200 && window.scrollY < top + height - 200) {
          currentId = sec.id;
        }
      }
    });

    // Special logic for bottom of page (reach footer)
    if ((window.innerHeight + window.scrollY) >= document.documentElement.scrollHeight - 60) {
      currentId = '#footer-help';
    }

    navLinks.forEach(link => {
      const href = link.getAttribute('href');
      if (href === currentId) {
        link.classList.add('active');
      } else {
        link.classList.remove('active');
      }
    });
  };

  window.addEventListener('scroll', onScroll);
  window.addEventListener('resize', onScroll);
  onScroll();
}

/* 1c. Custom Mobile Navigation Drawer Toggling */
function setupMobileNavDrawer() {
  const toggler = document.getElementById('mobileMenuToggler');
  const overlay = document.getElementById('mobileNavOverlay');
  const closeBtn = document.getElementById('mobileNavCloseBtn');
  const links = document.querySelectorAll('.mobile-nav-overlay .mobile-link');

  if (!toggler || !overlay || !closeBtn) return;

  // Open overlay
  toggler.addEventListener('click', () => {
    overlay.classList.add('active');
    document.body.style.overflow = 'hidden'; // Prevent scroll when menu is open
  });

  // Close overlay function
  const closeMenu = () => {
    overlay.classList.remove('active');
    document.body.style.overflow = ''; // Restore scroll
  };

  closeBtn.addEventListener('click', closeMenu);

  // Close overlay on link click (for smooth scrolling to work)
  links.forEach(link => {
    link.addEventListener('click', () => {
      closeMenu();
    });
  });

  // Also close menu if user resizes window to desktop size
  window.addEventListener('resize', () => {
    if (window.innerWidth >= 992) {
      closeMenu();
    }
  });

  // Track active state inside mobile drawer as well
  const sections = [
    { id: '#', selector: '.hero-section' },
    { id: '#why-choose-us', selector: '#why-choose-us' },
    { id: '#who-we-are', selector: '#who-we-are' },
    { id: '#footer-contact', selector: '#footer-contact' },
    { id: '#footer-help', selector: '#footer-help' }
  ];

  const onScroll = () => {
    let currentId = '#';
    sections.forEach(sec => {
      const el = document.querySelector(sec.selector);
      if (el) {
        const top = el.offsetTop;
        const height = el.offsetHeight;
        if (window.scrollY >= top - 200 && window.scrollY < top + height - 200) {
          currentId = sec.id;
        }
      }
    });

    if ((window.innerHeight + window.scrollY) >= document.documentElement.scrollHeight - 60) {
      currentId = '#footer-help';
    }

    links.forEach(link => {
      const href = link.getAttribute('href');
      if (href === currentId) {
        link.classList.add('active');
      } else {
        link.classList.remove('active');
      }
    });
  };

  window.addEventListener('scroll', onScroll);
  window.addEventListener('resize', onScroll);
  onScroll();
}

/* 2. Scroll-Triggered Stats Counters */
function setupStatsCounters() {
  const statsElements = document.querySelectorAll('.stats-number[data-target]');
  if (statsElements.length === 0) return;

  const formatNumber = (num) => {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  };

  const startCounting = (el) => {
    const target = parseInt(el.getAttribute('data-target'), 10);
    const duration = 2000; // 2 seconds
    const startTime = performance.now();

    const animate = (currentTime) => {
      const elapsedTime = currentTime - startTime;
      const progress = Math.min(elapsedTime / duration, 1);
      
      // Easing function outQuad
      const easeProgress = progress * (2 - progress);
      const currentValue = Math.floor(easeProgress * target);
      
      el.textContent = formatNumber(currentValue) + '+';

      if (progress < 1) {
        requestAnimationFrame(animate);
      } else {
        el.textContent = formatNumber(target) + '+';
      }
    };

    requestAnimationFrame(animate);
  };

  const observerOptions = {
    root: null,
    threshold: 0.1, // Trigger when 10% visible
  };

  const observer = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        startCounting(entry.target);
        observer.unobserve(entry.target); // Count once
      }
    });
  }, observerOptions);

  statsElements.forEach(el => observer.observe(el));
}

/* 3. Dynamic Video Popup Modal */
function setupVideoModal() {
  const videoCards = document.querySelectorAll('.video-card');
  const modalElement = document.getElementById('videoModal');
  if (!modalElement || videoCards.length === 0) return;

  const modalIframe = modalElement.querySelector('#videoModalIframe');
  const bootstrapModal = new bootstrap.Modal(modalElement);

  // Video map for different guide cards
  const videoUrls = {
    'video1': 'https://www.youtube.com/embed/Z8yW5cyXX9g', // Intro to Trading
    'video2': 'https://www.youtube.com/embed/tVzDh9c7gAo', // Cryptocurrency Explained
    'video3': 'https://www.youtube.com/embed/8tVw3J9wOq4', // How to deposit safely
    'video4': 'https://www.youtube.com/embed/HdqVR_F6sK4', // Technical Analysis basics
    'video5': 'https://www.youtube.com/embed/1m-XgP_CgR4', // Verification Tutorial
    'video6': 'https://www.youtube.com/embed/sZ5J9B_wX1c'  // Affiliate and Partner Program
  };

  videoCards.forEach(card => {
    card.addEventListener('click', () => {
      const videoId = card.getAttribute('data-video-id');
      const embedUrl = videoUrls[videoId] || videoUrls['video1'];
      
      if (modalIframe) {
        // Autoplay and styling parameters
        modalIframe.src = `${embedUrl}?autoplay=1&rel=0&modestbranding=1`;
      }
      bootstrapModal.show();
    });
  });

  // Clear src when modal closes to stop video playback
  modalElement.addEventListener('hidden.bs.modal', () => {
    if (modalIframe) {
      modalIframe.src = '';
    }
  });
}

/* 4. Interactive Onboarding Timeline */
function setupOnboardingTimeline() {
  const steps = document.querySelectorAll('.timeline-step');
  const lineProgress = document.querySelector('.timeline-line-progress');
  if (steps.length === 0) return;

  const updateProgressBar = (stepIndex) => {
    // Only apply horizontal bar calculations on desktop layout
    if (window.innerWidth >= 992) {
      const percentage = (stepIndex / (steps.length - 1)) * 100;
      if (lineProgress) {
        lineProgress.style.width = `${percentage}%`;
      }
    }
  };

  steps.forEach((step, index) => {
    step.addEventListener('mouseenter', () => {
      // Set all steps up to hovered step as active
      steps.forEach((s, idx) => {
        if (idx <= index) {
          s.classList.add('active');
        } else {
          s.classList.remove('active');
        }
      });
      updateProgressBar(index);
    });
  });

  // Initialize with step 0 active
  steps[0].classList.add('active');
  updateProgressBar(0);

  // Re-adjust timeline on window resize
  window.addEventListener('resize', () => {
    const activeStep = document.querySelectorAll('.timeline-step.active');
    const lastActiveIdx = activeStep.length > 0 ? activeStep.length - 1 : 0;
    updateProgressBar(lastActiveIdx);
  });
}

/* 5. Smooth Entrance Animations on Scroll */
function setupScrollAnimations() {
  const animatedElements = document.querySelectorAll('.why-card, .who-info-card, .update-card, .trading-track-card, .video-card, .fade-up');
  if (animatedElements.length === 0) return;

  // Add initial opacity styling programmatically
  animatedElements.forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 0.6s ease-out, transform 0.6s ease-out';
  });

  const observerOptions = {
    root: null,
    threshold: 0.05,
    rootMargin: '0px 0px -50px 0px' // Trigger slightly before element enters view
  };

  const observer = new IntersectionObserver((entries, observer) => {
    entries.forEach((entry, index) => {
      if (entry.isIntersecting) {
        // Add a slight delay for staggered entry feel
        setTimeout(() => {
          entry.target.style.opacity = '1';
          entry.target.style.transform = 'translateY(0)';
        }, index * 80);
        observer.unobserve(entry.target);
      }
    });
  }, observerOptions);

  animatedElements.forEach(el => observer.observe(el));
}

/* 6. Frequently Asked Questions Accordion Toggle */
function setupFaqAccordion() {
  const accordionHeaders = document.querySelectorAll('.faq-accordion-header');
  if (accordionHeaders.length === 0) return;

  accordionHeaders.forEach(header => {
    header.addEventListener('click', () => {
      const item = header.parentElement;
      const body = item.querySelector('.faq-accordion-body');
      const isActive = item.classList.contains('active');

      // Close all other items first (accordion behavior)
      document.querySelectorAll('.faq-accordion-item').forEach(otherItem => {
        if (otherItem !== item) {
          otherItem.classList.remove('active');
          otherItem.querySelector('.faq-accordion-body').style.maxHeight = '0';
        }
      });

      // Toggle current item
      if (isActive) {
        item.classList.remove('active');
        body.style.maxHeight = '0';
      } else {
        item.classList.add('active');
        body.style.maxHeight = body.scrollHeight + 'px';
      }
    });
  });
}

/* 7. Password Visibility Toggle */
function setupPasswordVisibilityToggles() {
  const toggleButtons = document.querySelectorAll('.password-toggle-btn');
  if (toggleButtons.length === 0) return;

  toggleButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.previousElementSibling;
      if (!input) return;

      const icon = btn.querySelector('i');
      if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
          icon.classList.remove('bi-eye-slash');
          icon.classList.add('bi-eye');
        }
      } else {
        input.type = 'password';
        if (icon) {
          icon.classList.remove('bi-eye');
          icon.classList.add('bi-eye-slash');
        }
      }
    });
  });
}
