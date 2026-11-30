import Alpine from 'alpinejs';
import flowChart from './charts/flow-chart';
import imageInput from './components/image-input';

window.Alpine = Alpine;
Alpine.data('flowChart', flowChart);
Alpine.data('imageInput', imageInput);
Alpine.start();

/*
 * ─── Confirmaciones ───────────────────────────────────────────────────────
 * <form data-confirm="¿Seguro?"> pide confirmación antes de enviar.
 * Reemplaza los onsubmit="return confirm(...)" en línea.
 */
document.addEventListener('submit', function (event) {
    const form = event.target;
    const message = form.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);

/*
 * ─── Idempotencia + doble clic ───────────────────────────────────────────
 * Cada formulario POST/PUT/PATCH/DELETE recibe un UUID (X-Idempotency-Key) que
 * App\Http\Middleware\IdempotencyMiddleware usa para no ejecutar dos veces la misma
 * operación. Además se deshabilita el botón de envío mientras la petición viaja.
 */
document.addEventListener('submit', function (event) {
    if (event.defaultPrevented) {
        return;
    }

    const form = event.target;
    const method = form.getAttribute('method')?.toLowerCase();

    if (method !== 'post') {
        return;
    }

    if (!form.querySelector('input[name="X-Idempotency-Key"]')) {
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'X-Idempotency-Key';
        hiddenInput.value = newIdempotencyKey();
        form.appendChild(hiddenInput);
    }

    const submitter = event.submitter ?? form.querySelector('[type="submit"]');

    if (submitter) {
        // setTimeout: deshabilitar después de que el navegador tome el valor del botón
        setTimeout(() => {
            submitter.disabled = true;
            submitter.setAttribute('aria-busy', 'true');
        }, 0);
    }
});

// crypto.randomUUID solo existe en contextos seguros (HTTPS o localhost);
// en la red interna por http se usa getRandomValues.
function newIdempotencyKey() {
    if (window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }

    const bytes = window.crypto.getRandomValues(new Uint8Array(16));
    return Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
}

// Si el usuario vuelve con "atrás" (bfcache), reactivar los botones
window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
        document.querySelectorAll('[aria-busy="true"]').forEach((button) => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        });
    }
});
