document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.querySelector('.sidebar-wrapper');
    const toggleButton = document.querySelector('.sidebar-toggle-btn');
    const overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    if (toggleButton && sidebar) {
        toggleButton.addEventListener('click', function (event) {
            event.stopPropagation();
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show', sidebar.classList.contains('show'));
        });

        overlay.addEventListener('click', function () {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }

    const desktopToggleButton = document.querySelector('#desktop-sidebar-toggle');

    if (desktopToggleButton) {
        desktopToggleButton.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-minimized');

            const icon = desktopToggleButton.querySelector('i');

            if (icon) {
                icon.className = document.body.classList.contains('sidebar-minimized')
                    ? 'bi bi-chevron-bar-right'
                    : 'bi bi-chevron-bar-left';
            }

            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 300);
        });
    }

    const fullscreenButton = document.querySelector('#btn-fullscreen');

    if (fullscreenButton) {
        const updateFullscreenIcon = (isFullscreen) => {
            const icon = fullscreenButton.querySelector('i');

            if (icon) {
                icon.className = isFullscreen
                    ? 'bi bi-fullscreen-exit'
                    : 'bi bi-arrows-fullscreen';
            }
        };

        fullscreenButton.addEventListener('click', function () {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().then(() => {
                    updateFullscreenIcon(true);
                }).catch((error) => {
                    console.error(`Error attempting to enable fullscreen mode: ${error.message}`);
                });
            } else {
                document.exitFullscreen().then(() => {
                    updateFullscreenIcon(false);
                }).catch((error) => {
                    console.error(`Error attempting to exit fullscreen mode: ${error.message}`);
                });
            }
        });

        document.addEventListener('fullscreenchange', function () {
            updateFullscreenIcon(Boolean(document.fullscreenElement));
        });
    }
});
