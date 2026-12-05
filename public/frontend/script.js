// AOS Animations
AOS.init({ once: true, duration: 800, easing: 'ease-out-cubic' });

// Dynamic year in footer
document.getElementById('year').textContent = new Date().getFullYear();

// Scroll to top button show/hide
const topBtn = document.getElementById("topBtn");
window.addEventListener("scroll", () => {
  topBtn.style.display = window.scrollY > 300 ? "inline-flex" : "none";
});
topBtn.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));

/* -------- Section-aware active menu + moving indicator (desktop) -------- */
const sections = Array.from(document.querySelectorAll('section[id]'));
const nav = document.getElementById('mainNav');
const indicator = document.getElementById('navIndicator');

function moveIndicator(){
  if (window.innerWidth < 992) return; // desktop only
  const active = nav?.querySelector('.nav-link.active');
  const wrap = nav?.closest('.nav-wrap');
  if (!active || !wrap || !indicator) return;
  const wrapRect = wrap.getBoundingClientRect();
  const linkRect = active.getBoundingClientRect();
  const left = linkRect.left - wrapRect.left;
  indicator.style.width = `${linkRect.width}px`;
  indicator.style.transform = `translateX(${left}px)`;
}
function setActiveById(id){
  if (!nav) return;
  const links = nav.querySelectorAll('.nav-link');
  links.forEach(l => l.classList.toggle('active', l.getAttribute('href') === `#${id}`));
  moveIndicator();
}

// Observe sections to update active nav (desktop + mobile)
const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) setActiveById(entry.target.id);
  });
}, { root: null, threshold: 0.55 });
sections.forEach(sec => observer.observe(sec));

// Smooth scroll for nav links
document.querySelectorAll('.nav-link').forEach(link => {
  link.addEventListener('click', function(e) {
    const hash = this.getAttribute('href');
    if (hash && hash.startsWith('#')) {
      e.preventDefault();
      document.querySelector(hash)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      // Close mobile menu after click
      const navbarCollapse = document.getElementById('navmenu');
      if (navbarCollapse.classList.contains('show')) {
        const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
        bsCollapse?.hide();
      }
    }
  });
});

window.addEventListener('load', () => setTimeout(moveIndicator, 150));
window.addEventListener('resize', moveIndicator);

/* -------- Mobile polish: remove focus outline on toggler (safety) -------- */
const toggler = document.querySelector('.navbar-toggler');
if (toggler){
  toggler.addEventListener('mousedown', () => toggler.blur());
}
