{{--
    Phone-only PWA install prompt for the Ortho register. Included by the ortho
    views; the $active / $showNew params passed by callers are no longer used
    (the bottom tab bar was removed), and are harmless if still supplied.
--}}

{{-- One-tap install chip — appears only when the browser offers installation. --}}
<button type="button" id="ortho-install-btn" class="ortho-install d-md-none d-none">
    <i class="bi bi-download me-2"></i>Install this app
</button>

@push('scripts')
<script>
(function () {
    // Home-screen install: stash the browser's prompt, surface our own chip.
    var installBtn = document.getElementById('ortho-install-btn');
    var deferred = null;

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferred = e;
        if (installBtn) installBtn.classList.remove('d-none');
    });

    if (installBtn) {
        installBtn.addEventListener('click', function () {
            if (!deferred) return;
            deferred.prompt();
            deferred.userChoice.finally(function () {
                deferred = null;
                installBtn.classList.add('d-none');
            });
        });
    }

    window.addEventListener('appinstalled', function () {
        if (installBtn) installBtn.classList.add('d-none');
    });
})();
</script>
@endpush
