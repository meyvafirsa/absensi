document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-consent-form]');
    const checkbox = document.querySelector('[data-consent-checkbox]');
    const button = document.querySelector('[data-consent-button]');

    if (!form || !checkbox || !button) {
        return;
    }

    const box = checkbox.closest('[data-consent-box]');
    const signaturePad = form.querySelector('[data-signature-pad]');
    let hasSignature = false;

    const syncButton = () => {
        button.disabled = !checkbox.checked || !hasSignature;
        box?.classList.toggle('is-checked', checkbox.checked);
    };

    const setupSignaturePad = (pad) => {
        const canvas = pad.querySelector('[data-signature-canvas]');
        const input = pad.querySelector('[data-signature-input]');
        const clearButton = pad.querySelector('[data-signature-clear]');
        const status = pad.querySelector('[data-signature-status]');

        if (!canvas || !input || !canvas.getContext) {
            return;
        }

        const context = canvas.getContext('2d');

        if (!context) {
            return;
        }

        let drawing = false;
        let hasInk = false;
        let lastX = 0;
        let lastY = 0;

        const updateStatus = () => {
            if (!status) {
                return;
            }

            status.textContent = hasInk
                ? 'Tanda tangan siap disimpan.'
                : 'Tanda tangan belum diisi.';
            pad.classList.toggle('has-signature', hasInk);
        };

        const updateInput = () => {
            input.value = hasInk ? canvas.toDataURL('image/png') : '';
            updateStatus();
            syncButton();
        };

        const markInk = () => {
            if (hasInk) {
                return;
            }

            hasInk = true;
            hasSignature = true;
            updateStatus();
            syncButton();
        };

        const configureContext = () => {
            context.lineWidth = 2.4;
            context.lineCap = 'round';
            context.lineJoin = 'round';
            context.strokeStyle = '#122a52';
        };

        const resizeCanvas = () => {
            const rectangle = canvas.getBoundingClientRect();

            if (rectangle.width < 1 || rectangle.height < 1) {
                return;
            }

            const ratio = Math.min(
                window.devicePixelRatio || 1,
                3,
                1800 / rectangle.width
            );
            const width = Math.round(rectangle.width * ratio);
            const height = Math.round(rectangle.height * ratio);

            if (canvas.width === width && canvas.height === height) {
                return;
            }

            const snapshot = document.createElement('canvas');
            const hadInk = hasInk;

            if (hadInk) {
                snapshot.width = canvas.width;
                snapshot.height = canvas.height;
                snapshot.getContext('2d')?.drawImage(canvas, 0, 0);
            }

            canvas.width = width;
            canvas.height = height;

            context.setTransform(ratio, 0, 0, ratio, 0, 0);
            configureContext();

            if (hadInk) {
                context.drawImage(
                    snapshot,
                    0,
                    0,
                    snapshot.width,
                    snapshot.height,
                    0,
                    0,
                    rectangle.width,
                    rectangle.height
                );

                hasInk = true;
            }

            updateInput();
        };

        const pointFromEvent = (event) => {
            const rectangle = canvas.getBoundingClientRect();

            return {
                x: event.clientX - rectangle.left,
                y: event.clientY - rectangle.top,
            };
        };

        const startStroke = (event) => {
            if (event.button !== undefined && event.button !== 0) {
                return;
            }

            event.preventDefault();

            try {
                canvas.setPointerCapture?.(event.pointerId);
            } catch {
                // Pointer capture tidak tersedia pada beberapa browser lama.
            }

            const point = pointFromEvent(event);
            drawing = true;
            lastX = point.x;
            lastY = point.y;

            context.beginPath();
            context.moveTo(lastX, lastY);
        };

        const continueStroke = (event) => {
            if (!drawing) {
                return;
            }

            event.preventDefault();

            const point = pointFromEvent(event);
            const distance = Math.hypot(point.x - lastX, point.y - lastY);

            if (distance < 0.4) {
                return;
            }

            context.lineTo(point.x, point.y);
            context.stroke();

            lastX = point.x;
            lastY = point.y;
            markInk();
        };

        const endStroke = (event) => {
            if (!drawing) {
                return;
            }

            event.preventDefault();
            drawing = false;

            try {
                if (canvas.hasPointerCapture?.(event.pointerId)) {
                    canvas.releasePointerCapture(event.pointerId);
                }
            } catch {
                // Abaikan bila pointer sudah tidak aktif.
            }

            updateInput();
        };

        const clear = () => {
            drawing = false;
            hasInk = false;
            hasSignature = false;

            context.save();
            context.setTransform(1, 0, 0, 1, 0, 0);
            context.clearRect(0, 0, canvas.width, canvas.height);
            context.restore();

            updateInput();
        };

        canvas.addEventListener('pointerdown', startStroke);
        canvas.addEventListener('pointermove', continueStroke);
        canvas.addEventListener('pointerup', endStroke);
        canvas.addEventListener('pointercancel', endStroke);
        clearButton?.addEventListener('click', clear);

        if ('ResizeObserver' in window) {
            new ResizeObserver(resizeCanvas).observe(canvas);
        } else {
            window.addEventListener('resize', resizeCanvas);
        }

        window.addEventListener('load', resizeCanvas);
        resizeCanvas();
    };

    if (signaturePad) {
        setupSignaturePad(signaturePad);
    }

    syncButton();
    checkbox.addEventListener('change', syncButton);

    form.addEventListener('submit', (event) => {
        if (!checkbox.checked || !hasSignature) {
            event.preventDefault();
            syncButton();

            return;
        }

        const input = signaturePad?.querySelector('[data-signature-input]');
        const canvas = signaturePad?.querySelector('[data-signature-canvas]');

        if (input && canvas) {
            input.value = canvas.toDataURL('image/png');
        }

        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Menyimpan...';
    });
});