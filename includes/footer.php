<!-- Toast Notification -->
<div id="toast" class="hidden fixed bottom-6 right-6 z-50 max-w-sm rounded-md px-gutter-md py-gutter-sm shadow-lg border font-body text-body-md flex items-center gap-gutter-sm" role="status" aria-live="polite">
  <span id="toastIcon" class="material-symbols-outlined text-[20px]" aria-hidden="true">info</span>
  <span id="toastText"></span>
</div>

<script>
  function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    const text = document.getElementById('toastText');
    const icon = document.getElementById('toastIcon');
    text.textContent = message;

    if (type === 'error') {
      toast.className = 'fixed bottom-6 right-6 z-50 max-w-sm rounded-md px-gutter-md py-gutter-sm shadow-lg border font-body text-body-md flex items-center gap-gutter-sm bg-light-error-container text-light-on-error-container border-light-error';
      icon.textContent = 'error';
    } else {
      toast.className = 'fixed bottom-6 right-6 z-50 max-w-sm rounded-md px-gutter-md py-gutter-sm shadow-lg border font-body text-body-md flex items-center gap-gutter-sm bg-light-secondary-container text-light-on-secondary-container border-light-secondary';
      icon.textContent = 'check_circle';
    }

    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => {
      toast.classList.add('hidden');
    }, 3500);
  }
</script>
</body>
</html>
