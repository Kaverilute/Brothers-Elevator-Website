document.addEventListener('DOMContentLoaded', function () {
  const sidebarToggle = document.getElementById('beSidebarToggle');
  const sidebarClose = document.getElementById('beSidebarClose');
  const sidebarBackdrop = document.getElementById('beSidebarBackdrop');
  const sidebar = document.getElementById('beAdminSidebar');
  const closeSidebar = function () {
    if (sidebar) sidebar.classList.remove('show');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('show');
  };
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', function () {
      sidebar.classList.toggle('show');
      if (sidebarBackdrop) sidebarBackdrop.classList.toggle('show');
    });
  }
  if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
  if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeSidebar);

  // Auto-generate slug from title/name if slug field is empty or untouched
  const titleInput = document.querySelector('[data-slug-source]');
  const slugInput = document.querySelector('[data-slug-target]');
  if (titleInput && slugInput) {
    let manualEdit = slugInput.value.trim() !== '';
    slugInput.addEventListener('input', function () {
      manualEdit = slugInput.value.trim() !== '';
    });
    titleInput.addEventListener('input', function () {
      if (!manualEdit) {
        slugInput.value = titleInput.value
          .toLowerCase()
          .trim()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-+|-+$/g, '');
      }
    });
  }

  // Confirm delete actions
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!confirm(el.getAttribute('data-confirm') || 'Are you sure?')) {
        e.preventDefault();
      }
    });
  });
});
