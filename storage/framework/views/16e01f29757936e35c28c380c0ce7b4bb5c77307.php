
<link rel="manifest" href="<?php echo e(route('pwa-manifest')); ?>">
<meta name="theme-color" content="#1e7a4c">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Oppah">
<link rel="apple-touch-icon" href="<?php echo e(route('pwa-icon', 'apple-touch-icon.png')); ?>">
<script>
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('<?php echo e(route('pwa-sw', [], false)); ?>', { scope: '/' }).catch(function () {});
    });
  }
  // Keep the browser's install prompt so our "Install app" button can show it.
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    window.oppahInstallPrompt = e;
    document.querySelectorAll('.pwa-install').forEach(function (el) { el.classList.remove('d-none'); });
  });
  window.addEventListener('appinstalled', function () {
    window.oppahInstallPrompt = null;
    document.querySelectorAll('.pwa-install').forEach(function (el) { el.classList.add('d-none'); });
  });
  window.oppahInstall = function () {
    var p = window.oppahInstallPrompt;
    if (p) { p.prompt(); p.userChoice.finally(function () { window.oppahInstallPrompt = null; }); return; }
    alert('To install: open the browser menu (⋮ or Share) and choose "Add to Home screen".\nKusakinisha: fungua menyu ya kivinjari (⋮ au Share) kisha chagua "Add to Home screen".');
  };
  // iPhone/iPad never fire beforeinstallprompt: show the button with instructions instead.
  document.addEventListener('DOMContentLoaded', function () {
    var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
    var ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
    if (ios && !standalone) document.querySelectorAll('.pwa-install').forEach(function (el) { el.classList.remove('d-none'); });
  });
</script>
<?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/layouts/pwa-head.blade.php ENDPATH**/ ?>