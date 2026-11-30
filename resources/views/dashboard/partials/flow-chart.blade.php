{{--
    Gráfica de entradas y salidas de inventario de los últimos 30 días.
    Variable: $monthlyFlow (DashboardService::getMonthlyFlow)
    Lógica de dibujo: resources/js/charts/flow-chart.js
--}}
<section class="panel" aria-labelledby="flow-title" x-data="flowChart(@js($monthlyFlow))">
    <div class="panel-header flex-wrap">
        <div>
            <h2 id="flow-title" class="panel-title">Movimiento de inventario · últimos 30 días</h2>
            <p class="text-xs text-slate-500" x-text="rangeLabel"></p>
        </div>

        <div class="flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-sm" role="tablist" aria-label="Tipo de inventario">
            <button type="button" role="tab" @click="tab = 'mp'; hover = null" :aria-selected="(tab === 'mp').toString()"
                :class="tab === 'mp' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                class="rounded-md px-3 py-1.5 font-medium transition-colors">Materia prima</button>
            <button type="button" role="tab" @click="tab = 'pt'; hover = null" :aria-selected="(tab === 'pt').toString()"
                :class="tab === 'pt' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                class="rounded-md px-3 py-1.5 font-medium transition-colors">Producto terminado</button>
        </div>
    </div>

    <div class="px-5 pt-4 pb-5 sm:px-6">
        {{-- Totales del periodo + leyenda (identidad nunca solo por color) --}}
        <dl class="mb-4 flex flex-wrap gap-x-8 gap-y-2 text-sm">
            <div class="flex items-center gap-2">
                <span class="size-3 rounded-sm bg-chart-in" aria-hidden="true"></span>
                <dt class="text-slate-600">Entradas</dt>
                <dd class="font-semibold text-slate-900 tabular"><span x-text="fmt(totalIn)"></span> <span class="font-normal text-slate-600" x-text="unit"></span></dd>
            </div>
            <div class="flex items-center gap-2">
                <span class="size-3 rounded-sm bg-chart-out" aria-hidden="true"></span>
                <dt class="text-slate-600">Salidas</dt>
                <dd class="font-semibold text-slate-900 tabular"><span x-text="fmt(totalOut)"></span> <span class="font-normal text-slate-600" x-text="unit"></span></dd>
            </div>
            <div class="flex items-center gap-2">
                <dt class="text-slate-600">Balance</dt>
                <dd class="font-semibold text-slate-900 tabular" x-text="(totalIn - totalOut > 0 ? '+' : totalIn - totalOut < 0 ? '−' : '') + fmt(Math.abs(totalIn - totalOut)) + ' ' + unit"></dd>
            </div>
        </dl>

        {{-- Área de la gráfica --}}
        <div x-ref="plot" class="relative" :style="`height:${height}px`">
            <div x-cloak x-show="isEmpty" class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-1 rounded-lg bg-white/80 text-center">
                <p class="text-sm font-medium text-slate-700">Sin movimientos en los últimos 30 días</p>
                <p class="text-xs text-slate-500">Los ingresos, consumos, producción y despachos aparecerán aquí.</p>
            </div>

            <svg :width="width" :height="height" class="block overflow-visible" role="img"
                :aria-label="`Entradas y salidas diarias de ${tab === 'mp' ? 'materia prima' : 'producto terminado'}: ${fmt(totalIn)} ${unit} entraron y ${fmt(totalOut)} salieron en el periodo. Usa la tabla para ver el detalle.`"
                tabindex="0" @keydown="onKey($event)" @mousemove="onMove($event)" @mouseleave="hover = null" @blur="hover = null"
                @touchstart.passive="onMove($event.touches[0])" @touchmove.passive="onMove($event.touches[0])">
                {{-- Columna resaltada al pasar el cursor --}}
                <rect x-show="hover !== null" :x="hoverX" :y="pad.top" :width="slot" :height="plotH" class="fill-slate-100"></rect>
                {{-- Rejilla recesiva --}}
                <path :d="gridPath" class="stroke-slate-100" stroke-width="1" fill="none"></path>
                {{-- Barras --}}
                <g :key="tab" class="chart-grow" :style="`transform-origin: 0 ${zeroY}px`">
                    <path :d="inPath" class="fill-chart-in"></path>
                    <path :d="outPath" class="fill-chart-out"></path>
                </g>
                {{-- Línea cero --}}
                <line :x1="pad.left" :x2="width - pad.right" :y1="zeroY" :y2="zeroY" class="stroke-slate-400" stroke-width="1"></line>
            </svg>

            {{-- Etiquetas de los ejes (HTML sobre el SVG) --}}
            <template x-for="t in ticks" :key="t.v">
                <span class="pointer-events-none absolute left-0 w-10 -translate-y-1/2 pr-1.5 text-right text-xs text-slate-500 tabular"
                    :style="`top:${t.y}px`" x-text="t.label" aria-hidden="true"></span>
            </template>
            <span x-cloak class="pointer-events-none absolute text-xs font-medium text-slate-500" :style="`left:${pad.left + 4}px; top:${pad.top - 14}px`" aria-hidden="true">▲ entradas</span>
            <span x-cloak class="pointer-events-none absolute text-xs font-medium text-slate-500" :style="`left:${pad.left + 4}px; top:${height - pad.bottom - 20}px`" aria-hidden="true">▼ salidas</span>
            <template x-for="l in xLabels" :key="l.x">
                <span class="pointer-events-none absolute -translate-x-1/2 text-xs whitespace-nowrap text-slate-500 tabular"
                    :style="`left:${l.x}px; top:${height - pad.bottom + 8}px`" x-text="l.label" aria-hidden="true"></span>
            </template>

            {{-- Tooltip --}}
            <div x-cloak x-show="hoverDay" role="status" aria-live="polite"
                class="pointer-events-none absolute top-2 z-20 w-44 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-[0_4px_16px_rgb(15_23_42/0.12)]"
                :style="tooltipStyle">
                <template x-if="hoverDay">
                    <div>
                        <p class="mb-1.5 font-semibold text-slate-900" x-text="longDate(hoverDay.date)"></p>
                        <p class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5 text-slate-600"><span class="size-2.5 rounded-sm bg-chart-in"></span>Entradas</span>
                            <span class="font-medium text-slate-900 tabular" x-text="fmt(hoverDay[inKey])"></span>
                        </p>
                        <p class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5 text-slate-600"><span class="size-2.5 rounded-sm bg-chart-out"></span>Salidas</span>
                            <span class="font-medium text-slate-900 tabular" x-text="fmt(hoverDay[outKey])"></span>
                        </p>
                        <p class="mt-1 flex items-center justify-between gap-2 border-t border-slate-100 pt-1">
                            <span class="text-slate-600">Balance</span>
                            <span class="font-medium text-slate-900 tabular" x-text="net(hoverDay)"></span>
                        </p>
                    </div>
                </template>
            </div>
        </div>

        <p class="mt-3 text-xs text-slate-500">
            Materia prima en unidades físicas (bultos, canecas, envases); producto terminado en bultos. Las salidas incluyen consumos, mantenimientos y desechos. No incluye movimientos anulados.
        </p>

        {{-- Vista de tabla (accesibilidad y lectura exacta) --}}
        <div class="mt-3">
            <button type="button" @click="showTable = !showTable" :aria-expanded="showTable.toString()" aria-controls="flow-table"
                class="text-sm font-medium text-brand-700 hover:underline"
                x-text="showTable ? 'Ocultar tabla' : 'Ver datos en tabla'">Ver datos en tabla</button>

            <div id="flow-table" x-cloak x-show="showTable" class="mt-3 max-h-80 overflow-auto rounded-lg border border-slate-200">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Entradas y salidas por día</caption>
                    <thead class="sticky top-0 bg-slate-50 text-xs text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-medium">Día</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Entradas</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Salidas</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="d in [...days].reverse()" :key="d.date">
                            <tr>
                                <td class="px-4 py-1.5 text-slate-700" x-text="longDate(d.date)"></td>
                                <td class="px-4 py-1.5 text-right text-slate-900 tabular" x-text="fmt(d[inKey])"></td>
                                <td class="px-4 py-1.5 text-right text-slate-900 tabular" x-text="fmt(d[outKey])"></td>
                                <td class="px-4 py-1.5 text-right text-slate-900 tabular" x-text="net(d)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
