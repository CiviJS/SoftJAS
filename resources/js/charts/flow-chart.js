/*
 * Gráfica de flujo de inventario (últimos 30 días) — dashboard.
 *
 * Barras divergentes por día: entradas hacia arriba, salidas hacia abajo de la línea cero.
 * Un solo eje Y (misma unidad). Dos pestañas: materia prima (unidades físicas) y
 * producto terminado (bultos). SVG dibujado a mano: sin librerías ni CDNs.
 *
 * Uso: <div x-data="flowChart(@js($monthlyFlow))"> … </div>
 */
const MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const WEEKDAYS = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
const nf = new Intl.NumberFormat('es-CO');

function parseDate(iso) {
    const [y, m, d] = iso.split('-').map(Number);
    return new Date(y, m - 1, d);
}

// Escala "bonita": 1, 2, 2.5, 5 × 10^n
function niceMax(value) {
    if (value <= 0) return 1;
    const exp = Math.pow(10, Math.floor(Math.log10(value)));
    const f = value / exp;
    const nice = f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10;
    return nice * exp;
}

// Barra con esquinas redondeadas solo en el extremo de datos (anclada a la línea base)
function barPath(x, w, yBase, yEnd) {
    const h = Math.abs(yEnd - yBase);
    if (h < 0.5) return '';
    const r = Math.min(4, w / 2, h);
    if (yEnd < yBase) {
        // hacia arriba
        return `M${x},${yBase} V${yEnd + r} Q${x},${yEnd} ${x + r},${yEnd} H${x + w - r} Q${x + w},${yEnd} ${x + w},${yEnd + r} V${yBase} Z`;
    }
    // hacia abajo
    return `M${x},${yBase} V${yEnd - r} Q${x},${yEnd} ${x + r},${yEnd} H${x + w - r} Q${x + w},${yEnd} ${x + w},${yEnd - r} V${yBase} Z`;
}

export default function flowChart(flow) {
    return {
        days: flow.days,
        totals: flow.totals,
        tab: 'mp',
        width: 640,
        height: 260,
        pad: { top: 16, right: 12, bottom: 28, left: 44 },
        hover: null,
        showTable: false,

        init() {
            const resize = () => {
                this.width = Math.max(280, this.$refs.plot.clientWidth);
            };
            resize();
            new ResizeObserver(resize).observe(this.$refs.plot);
        },

        get unit() {
            return this.tab === 'mp' ? 'unidades' : 'bultos';
        },
        get inKey() {
            return this.tab === 'mp' ? 'mp_in' : 'pt_in';
        },
        get outKey() {
            return this.tab === 'mp' ? 'mp_out' : 'pt_out';
        },
        get totalIn() {
            return this.totals[this.inKey];
        },
        get totalOut() {
            return this.totals[this.outKey];
        },
        get isEmpty() {
            return this.totalIn === 0 && this.totalOut === 0;
        },
        get rangeLabel() {
            const a = parseDate(this.days[0].date);
            const b = parseDate(this.days[this.days.length - 1].date);
            return `${a.getDate()} ${MONTHS[a.getMonth()]} – ${b.getDate()} ${MONTHS[b.getMonth()]}`;
        },

        // Un solo eje simétrico para que arriba y abajo se comparen a la misma escala
        get scaleMax() {
            let max = 0;
            for (const d of this.days) {
                max = Math.max(max, d[this.inKey], d[this.outKey]);
            }
            return niceMax(max);
        },
        get plotW() {
            return this.width - this.pad.left - this.pad.right;
        },
        get plotH() {
            return this.height - this.pad.top - this.pad.bottom;
        },
        get zeroY() {
            return this.pad.top + this.plotH / 2;
        },
        get slot() {
            return this.plotW / this.days.length;
        },
        y(value) {
            return this.zeroY - (value / this.scaleMax) * (this.plotH / 2);
        },
        get ticks() {
            const m = this.scaleMax;
            return [m, m / 2, 0, -m / 2, -m].map((v) => ({ v, y: this.y(v), label: nf.format(Math.abs(v)) }));
        },
        get bars() {
            // 2px de separación entre barras vecinas; ancho mínimo legible
            const w = Math.max(2, Math.min(18, this.slot - 2));
            return this.days.map((d, i) => {
                const x = this.pad.left + i * this.slot + (this.slot - w) / 2;
                return {
                    i,
                    x,
                    w,
                    inPath: barPath(x, w, this.zeroY - 1, this.y(d[this.inKey]) - 1),
                    outPath: barPath(x, w, this.zeroY + 1, this.y(-d[this.outKey]) + 1),
                };
            });
        },
        // Todas las barras en un solo path por serie (x-for dentro de <svg> no es fiable)
        get inPath() {
            return this.bars.map((b) => b.inPath).join(' ');
        },
        get outPath() {
            return this.bars.map((b) => b.outPath).join(' ');
        },
        get gridPath() {
            return this.ticks
                .filter((t) => t.v !== 0)
                .map((t) => `M${this.pad.left},${t.y} H${this.width - this.pad.right}`)
                .join(' ');
        },
        get hoverX() {
            return this.hover === null ? 0 : this.pad.left + this.hover * this.slot;
        },
        onMove(e) {
            const rect = this.$refs.plot.getBoundingClientRect();
            const x = e.clientX - rect.left - this.pad.left;
            const i = Math.floor(x / this.slot);
            this.hover = i >= 0 && i < this.days.length ? i : null;
        },

        // Etiquetas del eje X: menos marcas cuando el ancho es pequeño
        get xLabels() {
            const step = this.width < 480 ? 7 : this.width < 760 ? 5 : 3;
            const last = this.days.length - 1;
            return this.days
                .map((d, i) => ({ i, d }))
                .filter(({ i }) => (last - i) % step === 0)
                .map(({ i, d }) => {
                    const date = parseDate(d.date);
                    return { x: this.pad.left + (i + 0.5) * this.slot, label: `${date.getDate()} ${MONTHS[date.getMonth()]}` };
                });
        },

        // Tooltip
        get hoverDay() {
            return this.hover === null ? null : this.days[this.hover];
        },
        get tooltipStyle() {
            if (this.hover === null) return '';
            const x = this.pad.left + (this.hover + 0.5) * this.slot;
            const flip = x > this.width - 180;
            return `left:${x}px; transform: translateX(${flip ? 'calc(-100% - 12px)' : '12px'});`;
        },
        longDate(iso) {
            const d = parseDate(iso);
            return `${WEEKDAYS[d.getDay()]} ${d.getDate()} ${MONTHS[d.getMonth()]}`;
        },
        fmt(n) {
            return nf.format(n);
        },
        net(d) {
            const n = d[this.inKey] - d[this.outKey];
            return (n > 0 ? '+' : n < 0 ? '−' : '') + nf.format(Math.abs(n));
        },

        // Navegación con teclado sobre la gráfica (← →)
        onKey(e) {
            if (e.key === 'ArrowRight') {
                this.hover = this.hover === null ? this.days.length - 1 : Math.min(this.days.length - 1, this.hover + 1);
                e.preventDefault();
            } else if (e.key === 'ArrowLeft') {
                this.hover = this.hover === null ? this.days.length - 1 : Math.max(0, this.hover - 1);
                e.preventDefault();
            } else if (e.key === 'Escape') {
                this.hover = null;
            }
        },
    };
}
