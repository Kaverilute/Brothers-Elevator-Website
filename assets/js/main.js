document.addEventListener('DOMContentLoaded', function () {
  // Gallery category filter
  const filterBtns = document.querySelectorAll('[data-gallery-filter]');
  const galleryItems = document.querySelectorAll('[data-gallery-category]');

  if (filterBtns.length && galleryItems.length) {
    filterBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const target = btn.getAttribute('data-gallery-filter');
        filterBtns.forEach(b => b.classList.remove('active', 'btn-be-primary'));
        filterBtns.forEach(b => b.classList.add('btn-be-outline'));
        btn.classList.remove('btn-be-outline');
        btn.classList.add('active', 'btn-be-primary');

        galleryItems.forEach(function (item) {
          const cat = item.getAttribute('data-gallery-category');
          item.style.display = (target === 'all' || cat === target) ? '' : 'none';
        });
      });
    });
  }

  // Lightbox modal for Gallery & Product Images
  const lightboxEl = document.getElementById('beLightboxModal');
  if (lightboxEl && typeof bootstrap !== 'undefined') {
    const lightboxModal = new bootstrap.Modal(lightboxEl);
    const lightboxImg = document.getElementById('beLightboxImage');
    const lightboxTitle = document.getElementById('beLightboxTitle');
    const lightboxDesc = document.getElementById('beLightboxDesc');

    document.querySelectorAll('[data-lightbox-src]').forEach(function (trigger) {
      trigger.addEventListener('click', function (e) {
        e.preventDefault();
        if (lightboxImg) {
          lightboxImg.src = trigger.getAttribute('data-lightbox-src') || '';
          lightboxImg.alt = trigger.getAttribute('data-lightbox-title') || 'Image Preview';
        }
        if (lightboxTitle) {
          lightboxTitle.textContent = trigger.getAttribute('data-lightbox-title') || 'Preview';
        }
        if (lightboxDesc) {
          lightboxDesc.textContent = trigger.getAttribute('data-lightbox-desc') || '';
        }
        lightboxModal.show();
      });
    });
  }

  // AJAX submission support for forms marked with data-ajax-enquiry
  document.querySelectorAll('form[data-ajax-enquiry]').forEach(function (form) {
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      const alertBox = form.querySelector('.be-form-alert');
      const submitBtn = form.querySelector('[type="submit"]');
      if (!submitBtn) return;

      const origText = submitBtn.innerHTML;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting...';

      try {
        const formData = new FormData(form);
        const res = await fetch(form.action, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: formData
        });
        const data = await res.json();

        if (alertBox) {
          alertBox.className = 'be-form-alert alert ' + (data.success ? 'alert-success' : 'alert-danger');
          alertBox.textContent = data.message || (data.success ? 'Enquiry submitted successfully.' : 'Please check your input.');
          alertBox.classList.remove('d-none');
          alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        if (data.success) {
          form.reset();
        }
      } catch (err) {
        // Fallback to normal form submit on unexpected network/JSON error
        form.removeAttribute('data-ajax-enquiry');
        form.submit();
      } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = origText;
      }
    });
  });
});
