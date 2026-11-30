/*
 * Campo de foto con vista previa y compresión en el navegador.
 *
 * Antes de subir, la foto se reduce a máx. 1600 px y se convierte a WebP (o JPEG si el
 * navegador no sabe generar WebP). Una foto de celular de 4–8 MB queda en ~150–400 KB:
 * sube más rápido con datos móviles y el servidor trabaja menos. El servidor igual la
 * vuelve a optimizar (960 px) — esto solo ahorra transferencia.
 *
 * Uso: <div x-data="imageInput(@js($urlActual))"> <input type="file" x-ref="file" @change="pick"> …
 */
const MAX_SIDE = 1600;

async function compress(file) {
    if (!('createImageBitmap' in window)) return file;

    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' }).catch(() => null);
    if (!bitmap) return file;

    const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();

    const toBlob = (type, q) => new Promise((resolve) => canvas.toBlob(resolve, type, q));
    let blob = await toBlob('image/webp', 0.85);
    if (!blob || blob.type !== 'image/webp') blob = await toBlob('image/jpeg', 0.85);
    if (!blob || blob.size >= file.size) return file; // no empeorar una foto ya liviana

    const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
    return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.' + ext, { type: blob.type });
}

export default function imageInput(currentUrl = null) {
    return {
        preview: currentUrl,
        original: currentUrl,
        removed: false,
        busy: false,
        info: '',

        async pick(event) {
            const input = event.target;
            const file = input.files?.[0];
            if (!file) return;

            this.busy = true;
            try {
                const optimized = await compress(file);
                if (optimized !== file && 'DataTransfer' in window) {
                    const dt = new DataTransfer();
                    dt.items.add(optimized);
                    input.files = dt.files;
                }
                const kb = (n) => Math.round(n / 1024).toLocaleString('es-CO') + ' KB';
                this.info = optimized !== file ? `${kb(file.size)} → ${kb(optimized.size)}` : kb(file.size);
                if (this.preview && this.preview.startsWith('blob:')) URL.revokeObjectURL(this.preview);
                this.preview = URL.createObjectURL(optimized);
                this.removed = false;
            } finally {
                this.busy = false;
            }
        },

        clear() {
            this.$refs.file.value = '';
            if (this.preview && this.preview.startsWith('blob:')) URL.revokeObjectURL(this.preview);
            this.preview = null;
            this.info = '';
            this.removed = this.original !== null;
        },
    };
}
