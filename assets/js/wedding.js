(function () {
    var opening = document.getElementById('opening');
    var openButton = document.getElementById('open-invitation');
    var audio = document.getElementById('wedding-audio');
    var musicButton = document.getElementById('music-toggle');

    if (opening && typeof opening.showModal === 'function' && !window.location.hash) {
        opening.showModal();
        document.body.classList.add('invitation-locked');

        opening.addEventListener('close', function () {
            document.body.classList.remove('invitation-locked');
            document.getElementById('home').focus({ preventScroll: true });
        });

        openButton.addEventListener('click', function () {
            opening.close();
            if (audio) { playMusic(); }
        });
    }

    function playMusic() {
        var playback = audio.play();
        if (playback) { playback.catch(function () {}); }
    }

    if (audio && musicButton) {
        var musicLabel = document.getElementById('music-label');
        musicButton.hidden = false;
        audio.addEventListener('play', function () { musicLabel.textContent = 'Jeda musik'; });
        audio.addEventListener('pause', function () { musicLabel.textContent = 'Putar musik'; });
        musicButton.addEventListener('click', function () {
            if (audio.paused) { playMusic(); }
            else { audio.pause(); }
        });
    }

    var countdown = document.getElementById('countdown');
    if (countdown) {
        var target = Date.parse(countdown.getAttribute('data-target'));
        if (target > Date.now()) {
            var units = [
                ['days', 86400],
                ['hours', 3600],
                ['minutes', 60],
                ['seconds', 1]
            ].map(function (unit) {
                return { element: countdown.querySelector('[data-unit="' + unit[0] + '"]'), seconds: unit[1] };
            });

            function updateCountdown() {
                var remaining = Math.max(0, Math.ceil((target - Date.now()) / 1000));
                units.forEach(function (unit) {
                    var value = Math.floor(remaining / unit.seconds);
                    remaining %= unit.seconds;
                    unit.element.textContent = value < 10 ? '0' + value : String(value);
                });
            }

            updateCountdown();
            countdown.hidden = false;
            var countdownTimer = window.setInterval(function () {
                updateCountdown();
                if (Date.now() >= target) { window.clearInterval(countdownTimer); }
            }, 1000);
        }
    }

    var rsvpForm = document.getElementById('rsvp-form');
    if (rsvpForm && window.fetch) {
        rsvpForm.addEventListener('submit', function (event) {
            event.preventDefault();

            var status = document.getElementById('form-status');
            var submit = rsvpForm.querySelector('button[type="submit"]');
            status.textContent = 'Mengirim konfirmasi...';
            submit.disabled = true;

            fetch(rsvpForm.action, {
                method: 'POST',
                body: new FormData(rsvpForm),
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) {
                return response.json().then(function (body) {
                    status.textContent = body.message || (response.ok ? 'Konfirmasi diterima.' : 'Data belum valid.');
                    if (response.ok) { rsvpForm.reset(); }
                });
            }).catch(function () {
                status.textContent = 'Konfirmasi gagal dikirim. Silakan coba lagi.';
            }).then(function () {
                submit.disabled = false;
            });
        });
    }

    function copyNumber(value, button, status) {
        var field = document.createElement('textarea');
        field.className = 'sr-only';
        field.setAttribute('readonly', '');
        field.value = value;
        button.parentNode.appendChild(field);
        field.select();

        var copied = false;
        try { copied = document.execCommand('copy'); }
        catch (error) { copied = false; }
        finally {
            field.remove();
            button.focus();
        }

        status.textContent = copied ? 'Nomor berhasil disalin.' : 'Nomor belum tersalin. Silakan salin secara manual.';
    }

    var copyStatus = document.getElementById('copy-status');
    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.hidden = false;
        button.addEventListener('click', function () {
            var value = button.getAttribute('data-copy');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(function () {
                    copyStatus.textContent = 'Nomor berhasil disalin.';
                }).catch(function () {
                    copyNumber(value, button, copyStatus);
                });
            } else {
                copyNumber(value, button, copyStatus);
            }
        });
    });
}());
