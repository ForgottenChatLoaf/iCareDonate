/**
 * iCareDonate — Navigation, Sticky Header & Mobile Drawer
 * frontend/js/nav.js
 */

(function() {
  'use strict';

  function initHeaderScroll() {
    const header = document.querySelector('.header-public');
    if (!header) return;

    function onScroll() {
      if (window.scrollY > 20) {
        header.classList.add('scrolled');
      } else {
        header.classList.remove('scrolled');
      }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  function initMobileMenu() {
    const hamburger = document.getElementById('nav-hamburger');
    const mobileMenu = document.getElementById('mobile-menu');
    if (!hamburger || !mobileMenu) return;

    function openMenu() {
      hamburger.setAttribute('aria-expanded', 'true');
      mobileMenu.classList.add('open');
      mobileMenu.removeAttribute('hidden');
    }

    function closeMenu() {
      hamburger.setAttribute('aria-expanded', 'false');
      mobileMenu.classList.remove('open');
      mobileMenu.setAttribute('hidden', '');
    }

    hamburger.addEventListener('click', function(e) {
      e.stopPropagation();
      const isOpen = hamburger.getAttribute('aria-expanded') === 'true';
      if (isOpen) {
        closeMenu();
      } else {
        openMenu();
      }
    });

    // Close when clicking outside header
    document.addEventListener('click', function(e) {
      const header = document.querySelector('.header-public');
      if (header && !header.contains(e.target)) {
        closeMenu();
      }
    });

    // Close when Esc key is pressed
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' || e.key === 'Esc') {
        closeMenu();
      }
    });

    // Close on window resize if expanded
    window.addEventListener('resize', function() {
      if (window.innerWidth > 900) {
        closeMenu();
      }
    }, { passive: true });
  }

  function highlightActiveLink() {
    const currentPath = window.location.pathname.toLowerCase();
    const pageFilename = currentPath.split('/').pop() || 'index.html';

    const links = document.querySelectorAll('.nav-link, .mobile-link');
    links.forEach(link => {
      const href = link.getAttribute('href');
      if (!href) return;
      const targetFilename = href.split('/').pop().split('?')[0].toLowerCase();

      // Check for match (including child/subpage mappings)
      const isMatch = (pageFilename === '' && (targetFilename === 'index.html' || targetFilename === '')) ||
                      (pageFilename === targetFilename) ||
                      (pageFilename === 'index.html' && targetFilename === 'index.html') ||
                      ((pageFilename === 'mission.html' || pageFilename === 'careers.html') && targetFilename === 'about.html') ||
                      ((pageFilename === 'donation-details.html') && targetFilename === 'donations.html') ||
                      ((pageFilename === 'contact-support.html') && targetFilename === 'contact.html') ||
                      ((pageFilename === 'help-center.html' || pageFilename === 'faqs.html' || pageFilename === 'guides.html') && targetFilename === 'how-it-works.html');

      if (isMatch) {
        link.classList.add('active');
        link.classList.add('nav-link--active');
        link.classList.add('mobile-link--active');
        link.setAttribute('aria-current', 'page');
      } else {
        link.classList.remove('active');
        link.classList.remove('nav-link--active');
        link.classList.remove('mobile-link--active');
        link.removeAttribute('aria-current');
      }
    });
  }

  function updateAuthNavigation() {
    let user = null;
    let token = null;
    try {
      token = localStorage.getItem('icd_token');
      user = JSON.parse(localStorage.getItem('icd_user') || 'null');
    } catch(e) {}

    const isSub = window.location.pathname.includes('/user') || window.location.pathname.includes('/admin');
    const logoutTarget = isSub ? '../logout.html' : 'logout.html';

    const authBtns = document.querySelectorAll('.btn-pub-auth, .mobile-link--accent');
    if (token && user && authBtns.length > 0) {
      const dashboardUrl = (user.role === 'admin' || user.role === 'superadmin') ? 'admin/index.html' : 'user/dashboard.html';
      const firstName = user.first_name || (user.name ? user.name.split(' ')[0] : 'My');
      const label = `${firstName} Dashboard`;
      authBtns.forEach(btn => {
        btn.href = isSub ? ('../' + dashboardUrl) : dashboardUrl;
        btn.textContent = label;
        btn.title = `Logged in as ${user.first_name || user.name || ''} ${user.last_name || ''}`.trim();
        btn.classList.add('btn-pub-auth--authed');
      });

      // Desktop public actions — append clean logout button if not already present
      const authActions = document.querySelector('.nav-public__actions');
      if (authActions && !document.getElementById('nav-pub-logout-btn')) {
        const logoutBtn = document.createElement('a');
        logoutBtn.id = 'nav-pub-logout-btn';
        logoutBtn.href = logoutTarget;
        logoutBtn.className = 'btn-pub-logout';
        logoutBtn.textContent = 'Log out';
        logoutBtn.setAttribute('aria-label', 'Log out of iCareDonate');
        logoutBtn.addEventListener('click', function(e) {
          e.preventDefault();
          window.location.href = logoutTarget;
        });
        authActions.appendChild(logoutBtn);
      }

      // Mobile drawer — append logout link if not present
      const mobileMenu = document.querySelector('.mobile-menu__links');
      if (mobileMenu && !document.getElementById('mobile-pub-logout-link')) {
        const mobLogout = document.createElement('a');
        mobLogout.id = 'mobile-pub-logout-link';
        mobLogout.href = logoutTarget;
        mobLogout.className = 'mobile-link mobile-link--logout';
        mobLogout.textContent = 'Log out';
        mobLogout.setAttribute('aria-label', 'Log out of iCareDonate');
        mobLogout.addEventListener('click', function(e) {
          e.preventDefault();
          window.location.href = logoutTarget;
        });
        mobileMenu.appendChild(mobLogout);
      }
    } else if (authBtns.length > 0) {
      const loginHref = isSub ? '../login.html' : 'login.html';
      authBtns.forEach(btn => {
        if (btn.classList.contains('btn-pub-auth--authed')) {
          btn.href = loginHref;
          btn.textContent = 'Log in';
          btn.removeAttribute('title');
          btn.classList.remove('btn-pub-auth--authed');
        }
      });
      const existingLogout = document.getElementById('nav-pub-logout-btn');
      if (existingLogout) existingLogout.remove();
      const existingMobLogout = document.getElementById('mobile-pub-logout-link');
      if (existingMobLogout) existingMobLogout.remove();
    }
  }

  window.addEventListener('pageshow', function (ev) {
    if (ev.persisted) updateAuthNavigation();
  });

  function initSlidingNavIndicator() {
    const navContainer = document.querySelector('.nav-public__links');
    if (!navContainer) return;
    const links = Array.from(navContainer.querySelectorAll('.nav-link'));
    if (links.length === 0) return;

    let indicator = navContainer.querySelector('.nav-active-indicator');
    if (!indicator) {
      indicator = document.createElement('span');
      indicator.className = 'nav-active-indicator';
      indicator.setAttribute('aria-hidden', 'true');
      navContainer.appendChild(indicator);
    }
    navContainer.classList.add('has-sliding-indicator');

    function moveToLink(target) {
      if (!target || navContainer.offsetParent === null) {
        indicator.style.opacity = '0';
        return;
      }
      const cRect = navContainer.getBoundingClientRect();
      const lRect = target.getBoundingClientRect();
      const left = lRect.left - cRect.left;
      indicator.style.width = `${Math.round(lRect.width)}px`;
      indicator.style.transform = `translateX(${Math.round(left)}px)`;
      indicator.style.opacity = '1';
    }

    function getActive() {
      return navContainer.querySelector('.nav-link.active') || links[0];
    }

    links.forEach(link => {
      link.addEventListener('mouseenter', () => moveToLink(link));
      link.addEventListener('focus', () => moveToLink(link));
    });
    navContainer.addEventListener('mouseleave', () => moveToLink(getActive()));
    window.addEventListener('resize', () => moveToLink(getActive()), { passive: true });

    requestAnimationFrame(() => moveToLink(getActive()));
  }

  function initSmoothSectionNav() {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const header = document.querySelector('.header-public');

    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      const hash = anchor.getAttribute('href');
      if (!hash || hash === '#') return;
      const target = document.querySelector(hash);
      if (!target) return;

      anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const headerH = header ? header.offsetHeight : 72;
        const top = target.getBoundingClientRect().top + window.scrollY - headerH - 12;
        window.scrollTo({
          top: Math.max(0, top),
          behavior: prefersReduced ? 'auto' : 'smooth'
        });
        if (history.pushState) {
          history.pushState(null, '', hash);
        }
      });
    });

    // Track in-page sections if anchor links match IDs on current page
    const sectionLinks = Array.from(document.querySelectorAll('.nav-public__links .nav-link[href*="#"]'));
    if (sectionLinks.length > 0 && 'IntersectionObserver' in window) {
      const observed = sectionLinks
        .map(link => {
          const id = link.getAttribute('href').split('#')[1];
          const el = id ? document.getElementById(id) : null;
          return el ? { link, el } : null;
        })
        .filter(Boolean);

      if (observed.length > 0) {
        const io = new IntersectionObserver(entries => {
          const visible = entries.filter(en => en.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio);
          if (visible.length > 0) {
            const topEl = visible[0].target;
            observed.forEach(item => {
              item.link.classList.toggle('active', item.el === topEl);
            });
            const activeItem = observed.find(item => item.el === topEl);
            if (activeItem) {
              activeItem.link.dispatchEvent(new Event('focus'));
            }
          }
        }, { rootMargin: '-25% 0px -55% 0px', threshold: [0.1, 0.4] });
        observed.forEach(item => io.observe(item.el));
      }
    }
  }

  function initBackToTop() {
    // Only mount on public pages with substantial scroll height
    if (!document.querySelector('.header-public')) return;
    if (document.getElementById('icdBackToTop')) return;

    const btn = document.createElement('button');
    btn.id = 'icdBackToTop';
    btn.type = 'button';
    btn.className = 'icd-back-to-top';
    btn.setAttribute('aria-label', 'Back to top');
    btn.title = 'Back to top';
    btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>';
    document.body.appendChild(btn);

    function toggleVisibility() {
      const isLongPage = document.documentElement.scrollHeight > window.innerHeight * 1.35;
      btn.classList.toggle('is-visible', isLongPage && window.scrollY > 300);
    }

    btn.addEventListener('click', function() {
      const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      window.scrollTo({ top: 0, behavior: prefersReduced ? 'auto' : 'smooth' });
    });

    window.addEventListener('scroll', toggleVisibility, { passive: true });
    window.addEventListener('resize', toggleVisibility, { passive: true });
    toggleVisibility();
  }

  document.addEventListener('DOMContentLoaded', function() {
    initHeaderScroll();
    initMobileMenu();
    highlightActiveLink();
    updateAuthNavigation();
    initSlidingNavIndicator();
    initSmoothSectionNav();
    initBackToTop();
  });
})();
