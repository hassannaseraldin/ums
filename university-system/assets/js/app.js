document.querySelectorAll('[data-confirm]').forEach((el) => {
  el.addEventListener('click', (e) => {
    if (!confirm(el.getAttribute('data-confirm'))) {
      e.preventDefault();
    }
  });
});

document.querySelectorAll('[data-filter-target]').forEach((input) => {
  input.addEventListener('input', () => {
    const target = document.getElementById(input.dataset.filterTarget);
    if (!target) return;
    const q = input.value.trim().toLowerCase();
    target.querySelectorAll('tbody tr').forEach((row) => {
      row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
  });
});

const currentPath = window.location.pathname.replace(/\/+$/, '');
document.querySelectorAll('.sidebar nav a').forEach((link) => {
  const linkPath = new URL(link.href).pathname.replace(/\/+$/, '');
  if (linkPath === currentPath) {
    link.classList.add('active');
    link.setAttribute('aria-current', 'page');
  }
});

document.querySelectorAll('table tbody tr').forEach((row, index) => {
  row.style.transitionDelay = `${Math.min(index * 12, 180)}ms`;
});
