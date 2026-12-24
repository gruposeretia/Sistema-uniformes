<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { TriangleAlert, Undo2, Users, Warehouse } from '@lucide/vue';
import { computed, reactive } from 'vue';
import AyudaTooltip from '@/components/sistema/AyudaTooltip.vue';
import type { DistribucionActivo } from '@/components/sistema/DistribucionActualActivo.vue';
import MenuAccionesExistencia from '@/components/sistema/MenuAccionesExistencia.vue';
import Iniciales from '@/components/sistema/visual/Iniciales.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Skeleton } from '@/components/ui/skeleton';
import { SIN_TALLA, columnasTalla, porRenglon } from '@/lib/dondeEstaActivo';
import { COLOR, nivelExistencia } from '@/lib/estilosPerfil';
import { varianteBadgeFinalidad } from '@/lib/finalidadCustodia';
import '../../../css/visual.css';

/**
 * Dónde está cada pieza de un activo por cantidad: un renglón por almacén,
 * por persona y por lo que ya no sirve, con una columna por talla. Las
 * cantidades las calcula el servidor; aquí sólo se acomodan.
 */
type Saldo = {
    almacen_id: number;
    talla_id: number | null;
    almacen: string | null;
    talla: string | null;
    cantidad: number;
    minimo: number;
};
type EstadoPerdido = 'danado' | 'baja' | 'robo_extravio';
type Desglose = {
    almacen_id: number;
    almacen: string;
    variantes: (Record<EstadoPerdido, number> & {
        talla_id: number | null;
        talla: string | null;
    })[];
};
type Danada = {
    almacen_id: number;
    almacen: string;
    talla_id: number | null;
    talla: string | null;
    cantidad: number;
};

const props = defineProps<{
    saldos: Saldo[];
    /** Tallas del activo, en su orden. */
    tallas: string[];
    resumen: Record<EstadoPerdido | 'disponible' | 'asignado', number>;
    desglose: Desglose[];
    /** Llega después de abrir la página. */
    distribucion?: DistribucionActivo;
    permisos: {
        ajustar_inventario: boolean;
        condicion_inventario: boolean;
        minimos: boolean;
    };
}>();

const emit = defineEmits<{
    'corregir-existencia': [indice: number];
    'cambiar-condicion': [indice: number];
    'configurar-minimo': [indice: number];
    restaurar: [danada: Danada];
}>();

const ESTADOS: { clave: EstadoPerdido; etiqueta: string }[] = [
    { clave: 'danado', etiqueta: 'Dañado' },
    { clave: 'baja', etiqueta: 'Baja' },
    { clave: 'robo_extravio', etiqueta: 'Robo / extravío' },
];

const puedeGestionar = computed(
    () =>
        props.permisos.ajustar_inventario ||
        props.permisos.condicion_inventario ||
        props.permisos.minimos,
);

/** El menú identifica cada existencia por su lugar en `saldos`. */
const existencias = computed(() => props.saldos.map((s, id) => ({ ...s, id })));

const almacenes = computed(() =>
    porRenglon(existencias.value, (s) => String(s.almacen_id))
        .map((r) => {
            const suyas = existencias.value
                .filter((s) => s.almacen_id === r.origen.almacen_id)
                .sort(
                    (a, b) =>
                        columnas.value.indexOf(a.talla ?? SIN_TALLA) -
                        columnas.value.indexOf(b.talla ?? SIN_TALLA),
                );

            return {
                ...r,
                variantes: suyas,
                celdas: Object.fromEntries(
                    suyas.map((s) => [s.talla ?? SIN_TALLA, s]),
                ),
            };
        })
        .sort((a, b) =>
            (a.origen.almacen ?? '').localeCompare(b.origen.almacen ?? ''),
        ),
);

const gente = computed(() =>
    porRenglon(
        (props.distribucion?.filas ?? []).filter((f) => f.custodio),
        (f) => `${f.grupo}|${f.custodio?.id}`,
    ),
);

const totalGente = computed(() =>
    props.distribucion
        ? gente.value.reduce((suma, r) => suma + r.total, 0)
        : props.resumen.asignado,
);

const perdidas = computed(() =>
    ESTADOS.flatMap(({ clave, etiqueta }) =>
        porRenglon(
            props.desglose.flatMap((a) =>
                a.variantes
                    .filter((v) => v[clave] > 0)
                    .map((v) => ({
                        almacen_id: a.almacen_id,
                        almacen: a.almacen,
                        talla_id: v.talla_id,
                        talla: v.talla,
                        cantidad: v[clave],
                    })),
            ),
            (f) => `${clave}|${f.almacen_id}`,
        ).map((r) => ({
            ...r,
            estado: clave,
            etiqueta,
            piezas: piezasDe(clave, r.origen.almacen_id),
        })),
    ),
);

const totalPerdido = computed(() =>
    ESTADOS.reduce((suma, e) => suma + props.resumen[e.clave], 0),
);

function piezasDe(estado: EstadoPerdido, almacenId: number): Danada[] {
    return props.desglose
        .filter((a) => a.almacen_id === almacenId)
        .flatMap((a) =>
            a.variantes
                .filter((v) => v[estado] > 0)
                .map((v) => ({
                    almacen_id: a.almacen_id,
                    almacen: a.almacen,
                    talla_id: v.talla_id,
                    talla: v.talla,
                    cantidad: v[estado],
                })),
        );
}

const columnas = computed(() => {
    const todas = columnasTalla(
        props.tallas,
        props.saldos,
        (props.distribucion?.filas ?? []).filter((f) => f.custodio),
        props.desglose.flatMap((a) =>
            a.variantes.filter((v) => ESTADOS.some((e) => v[e.clave] > 0)),
        ),
    );

    return todas.length ? todas : [SIN_TALLA];
});

/** Sin tallas basta una columna: el total sería el mismo número. */
const sinTallas = computed(
    () => columnas.value.length === 1 && columnas.value[0] === SIN_TALLA,
);
const anchoTotal = computed(
    () => columnas.value.length + (sinTallas.value ? 2 : 3),
);

function nombreColumna(talla: string): string {
    if (talla !== SIN_TALLA) return talla;

    return sinTallas.value ? 'Piezas' : 'Sin talla';
}

function colorDe(s: Saldo): string | undefined {
    return {
        agotado: COLOR.rojo,
        bajo: COLOR.ambar,
        normal: undefined,
    }[nivelExistencia(s.cantidad, s.minimo)];
}

function descripcion(s: Saldo): string {
    const nivel = nivelExistencia(s.cantidad, s.minimo);

    return [
        s.talla ? `Talla ${s.talla}` : null,
        `quedan ${s.cantidad}`,
        `mínimo ${s.minimo}`,
        { agotado: 'agotada', bajo: 'por agotarse', normal: null }[nivel],
    ]
        .filter(Boolean)
        .join(', ');
}

/** Con miles de personas, pintar todo de golpe congela la pantalla. */
const TANDA = 50;
const mostradas = reactive({ gente: TANDA });

const numero = (n: number): string => n.toLocaleString('es-MX');
</script>

<template>
    <section
        id="distribucion-actual"
        class="min-w-0 overflow-hidden rounded-xl border"
        aria-labelledby="titulo-donde-esta"
    >
        <div
            class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3"
        >
            <h2
                id="titulo-donde-esta"
                class="flex items-center gap-2 font-semibold"
            >
                Dónde está
                <AyudaTooltip
                    texto="Rojo: agotada. Amarillo: en su mínimo o por debajo. Toca una cantidad para corregirla, cambiar su condición o su mínimo. «Para redistribuir» lo trae alguien para entregarlo a otras personas; «Sin clasificar» se entregó antes de registrar para qué era."
                    etiqueta="Ayuda sobre dónde está el activo"
                />
            </h2>
            <div class="flex flex-wrap gap-2"><slot name="acciones" /></div>
        </div>

        <div class="donde-marco">
            <table class="donde">
                <thead>
                    <tr>
                        <th scope="col" class="text-left">
                            {{ sinTallas ? '' : 'Talla' }}
                        </th>
                        <th v-for="t in columnas" :key="t" scope="col">
                            {{ nombreColumna(t) }}
                        </th>
                        <th v-if="!sinTallas" scope="col">Total</th>
                        <th><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>

                <tbody>
                    <tr class="grupo">
                        <th :colspan="anchoTotal" scope="rowgroup">
                            <Warehouse aria-hidden="true" /> En almacén
                            <span>{{ numero(resumen.disponible) }}</span>
                        </th>
                    </tr>
                    <tr v-if="!saldos.length" class="nota">
                        <td :colspan="anchoTotal">
                            Aún no hay piezas. Agrégalas en Existencias
                            globales, Registrar ingreso de stock.
                        </td>
                    </tr>
                    <tr v-for="r in almacenes" :key="r.clave">
                        <th scope="row">{{ r.origen.almacen ?? '—' }}</th>
                        <td
                            v-for="t in columnas"
                            :key="t"
                            :class="r.celdas[t] ? 'celda' : 'vacia'"
                        >
                            <template v-if="r.celdas[t]">
                                <span
                                    v-if="!sinTallas"
                                    class="rotulo"
                                    aria-hidden="true"
                                    >{{ nombreColumna(t) }}</span
                                >
                                <MenuAccionesExistencia
                                    v-if="puedeGestionar"
                                    :puede-ajustar="permisos.ajustar_inventario"
                                    :puede-condicion="
                                        permisos.condicion_inventario
                                    "
                                    :puede-minimos="permisos.minimos"
                                    :variantes="[r.celdas[t]]"
                                    @corregir-existencia="
                                        emit(
                                            'corregir-existencia',
                                            r.celdas[t].id,
                                        )
                                    "
                                    @cambiar-condicion="
                                        emit(
                                            'cambiar-condicion',
                                            r.celdas[t].id,
                                        )
                                    "
                                    @configurar-minimo="
                                        emit(
                                            'configurar-minimo',
                                            r.celdas[t].id,
                                        )
                                    "
                                >
                                    <template #disparador>
                                        <button
                                            type="button"
                                            class="cantidad"
                                            :class="
                                                colorDe(r.celdas[t]) &&
                                                'vs-tono'
                                            "
                                            :style="{
                                                '--color': colorDe(r.celdas[t]),
                                            }"
                                            :title="descripcion(r.celdas[t])"
                                            :aria-label="
                                                descripcion(r.celdas[t])
                                            "
                                        >
                                            {{ numero(r.celdas[t].cantidad) }}
                                        </button>
                                    </template>
                                </MenuAccionesExistencia>
                                <span
                                    v-else
                                    class="cantidad"
                                    :class="colorDe(r.celdas[t]) && 'vs-tono'"
                                    :style="{
                                        '--color': colorDe(r.celdas[t]),
                                    }"
                                    :title="descripcion(r.celdas[t])"
                                    >{{ numero(r.celdas[t].cantidad) }}</span
                                >
                            </template>
                        </td>
                        <td v-if="!sinTallas" class="total">
                            {{ numero(r.total) }}
                        </td>
                        <td class="accion">
                            <MenuAccionesExistencia
                                :puede-ajustar="permisos.ajustar_inventario"
                                :puede-condicion="permisos.condicion_inventario"
                                :puede-minimos="permisos.minimos"
                                :variantes="r.variantes"
                                @corregir-existencia="
                                    (id) => emit('corregir-existencia', id!)
                                "
                                @cambiar-condicion="
                                    (id) => emit('cambiar-condicion', id!)
                                "
                                @configurar-minimo="
                                    (id) => emit('configurar-minimo', id!)
                                "
                            />
                        </td>
                    </tr>
                </tbody>

                <tbody>
                    <tr class="grupo">
                        <th :colspan="anchoTotal" scope="rowgroup">
                            <Users aria-hidden="true" /> Con la gente
                            <span>{{ numero(totalGente) }}</span>
                        </th>
                    </tr>
                    <tr v-if="!distribucion" class="nota">
                        <td :colspan="anchoTotal">
                            <div
                                class="grid gap-2"
                                role="status"
                                aria-label="Cargando quién trae cada pieza"
                            >
                                <Skeleton
                                    v-for="n in 3"
                                    :key="n"
                                    class="h-10"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-else-if="!gente.length" class="nota">
                        <td :colspan="anchoTotal">Nadie trae piezas.</td>
                    </tr>
                    <tr
                        v-for="r in gente.slice(0, mostradas.gente)"
                        :key="r.clave"
                    >
                        <th scope="row">
                            <span class="flex items-center gap-2.5">
                                <Iniciales
                                    :nombre="r.origen.custodio?.nombre_completo"
                                    :lado="2.1"
                                />
                                <span class="min-w-0">
                                    <Link
                                        :href="`/colaboradores/${r.origen.custodio?.id}`"
                                        class="block break-words hover:underline"
                                        >{{
                                            r.origen.custodio?.nombre_completo
                                        }}</Link
                                    >
                                    <span
                                        class="text-muted-foreground block text-xs"
                                        >{{
                                            [
                                                r.origen.custodio
                                                    ?.numero_empleado,
                                                r.origen.custodio?.otra_empresa
                                                    ? r.origen.custodio.empresa
                                                    : null,
                                                r.origen.custodio?.sucursal,
                                            ]
                                                .filter(Boolean)
                                                .join(', ')
                                        }}</span
                                    >
                                </span>
                            </span>
                        </th>
                        <td
                            v-for="t in columnas"
                            :key="t"
                            :class="r.porTalla[t] ? 'celda' : 'vacia'"
                        >
                            <template v-if="r.porTalla[t]">
                                <span v-if="!sinTallas" class="rotulo">{{
                                    nombreColumna(t)
                                }}</span>
                                <span class="cantidad">{{
                                    numero(r.porTalla[t])
                                }}</span>
                            </template>
                        </td>
                        <td v-if="!sinTallas" class="total">
                            {{ numero(r.total) }}
                        </td>
                        <td class="accion">
                            <Badge
                                :variant="
                                    varianteBadgeFinalidad(
                                        r.origen.grupo === 'sin_clasificar'
                                            ? null
                                            : r.origen.grupo,
                                    )
                                "
                                >{{ r.origen.grupo_etiqueta }}</Badge
                            >
                        </td>
                    </tr>
                    <tr v-if="gente.length > mostradas.gente" class="nota">
                        <td :colspan="anchoTotal">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="flex-1"
                                    >Se muestran {{ mostradas.gente }} de
                                    {{ gente.length }}</span
                                >
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="mostradas.gente += TANDA"
                                    >Ver más</Button
                                >
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    @click="mostradas.gente = gente.length"
                                    >Ver todos</Button
                                >
                            </div>
                        </td>
                    </tr>
                </tbody>

                <tbody>
                    <tr class="grupo">
                        <th :colspan="anchoTotal" scope="rowgroup">
                            <TriangleAlert aria-hidden="true" /> Ya no sirven o
                            se perdieron
                            <span>{{ numero(totalPerdido) }}</span>
                        </th>
                    </tr>
                    <tr v-for="r in perdidas" :key="r.clave">
                        <th scope="row">
                            {{ r.etiqueta }}
                            <span class="text-muted-foreground block text-xs">{{
                                r.origen.almacen
                            }}</span>
                        </th>
                        <td
                            v-for="t in columnas"
                            :key="t"
                            :class="r.porTalla[t] ? 'celda' : 'vacia'"
                        >
                            <template v-if="r.porTalla[t]">
                                <span v-if="!sinTallas" class="rotulo">{{
                                    nombreColumna(t)
                                }}</span>
                                <span class="cantidad">{{
                                    numero(r.porTalla[t])
                                }}</span>
                            </template>
                        </td>
                        <td v-if="!sinTallas" class="total">
                            {{ numero(r.total) }}
                        </td>
                        <td class="accion">
                            <template
                                v-if="
                                    r.estado === 'danado' &&
                                    permisos.condicion_inventario
                                "
                            >
                                <Button
                                    v-if="r.piezas.length === 1"
                                    variant="outline"
                                    size="sm"
                                    title="Restaurar a disponible"
                                    @click="emit('restaurar', r.piezas[0])"
                                >
                                    <Undo2 class="size-3.5" /> Restaurar
                                </Button>
                                <DropdownMenu v-else>
                                    <DropdownMenuTrigger as-child>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            title="Restaurar a disponible"
                                        >
                                            <Undo2 class="size-3.5" /> Restaurar
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuLabel
                                            >¿Cuál talla?</DropdownMenuLabel
                                        >
                                        <DropdownMenuItem
                                            v-for="p in r.piezas"
                                            :key="p.talla_id ?? SIN_TALLA"
                                            class="cursor-pointer justify-between gap-6"
                                            @select="emit('restaurar', p)"
                                        >
                                            {{ p.talla ?? 'Sin talla' }}
                                            <b>{{ numero(p.cantidad) }}</b>
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </template>
                        </td>
                    </tr>
                    <tr v-if="totalPerdido === 0" class="nota">
                        <td :colspan="anchoTotal">
                            Dañado 0, baja 0, robo o extravío 0
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>

<style scoped>
.donde-marco {
    container-type: inline-size;
    overflow-x: auto;
}
.donde {
    width: 100%;
    font-size: 0.875rem;
    border-collapse: collapse;
}
.donde th,
.donde td {
    padding: 0.35rem 0.2rem;
}
.donde thead th {
    padding-block: 0.65rem;
    font-weight: 500;
    color: var(--muted-foreground);
}
.donde th:first-child,
.nota td {
    padding-left: 1rem;
}
.donde tbody th {
    text-align: left;
    font-weight: 500;
}
.donde tbody {
    border-top: 1px solid var(--border);
}
.donde tbody tr:last-child > * {
    padding-bottom: 0.9rem;
}
.donde .grupo th {
    padding-block: 0.9rem 0.4rem;
    font-weight: 600;
}
.grupo svg {
    display: inline-block;
    width: 1.15rem;
    height: 1.15rem;
    margin: -0.2rem 0.35rem 0 0;
}
.grupo span {
    margin-left: 0.35rem;
    font-weight: 400;
    color: var(--muted-foreground);
}
.nota td {
    padding-right: 1rem;
    color: var(--muted-foreground);
}
.celda,
.total {
    min-width: 3rem;
    text-align: center;
}
.cantidad {
    display: block;
    width: 100%;
    min-width: 2.75rem;
    padding: 0.5rem 0.25rem;
    border-radius: 0.5rem;
    text-align: center;
    font-size: 1rem;
    line-height: 1.25;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}
button.cantidad {
    cursor: pointer;
}
button.cantidad:hover {
    box-shadow: 0 0 0 2px var(--border);
}
button.cantidad:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 1px;
}
.total {
    font-size: 1rem;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}
.donde .accion {
    padding-inline: 0.75rem 1rem;
    text-align: right;
    white-space: nowrap;
}
.rotulo {
    display: none;
}

/* Con muchas tallas la tabla se desliza y el nombre se queda a la vista. */
@container (min-width: 42rem) {
    .donde tbody th[scope='row'],
    .donde thead th:first-child {
        position: sticky;
        left: 0;
        z-index: 1;
        min-width: 11rem;
        background: var(--background);
    }
}

/* Sin ancho suficiente cada renglón se apila y la talla va sobre su número. */
@container (max-width: 41.99rem) {
    .donde,
    .donde tbody {
        display: block;
    }
    .donde thead {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
    }
    .donde tr {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem;
        padding: 0.4rem 1rem;
    }
    .donde .grupo {
        padding-top: 0.9rem;
    }
    .donde tr > *,
    .donde tr > :first-child,
    .donde .grupo > th,
    .donde tbody tr:last-child > * {
        padding: 0;
    }
    .donde tbody tr:last-child {
        padding-bottom: 1rem;
    }
    .donde tr > th,
    .nota td {
        flex: 1 0 100%;
    }
    .donde .grupo {
        padding-bottom: 0;
    }
    .donde .vacia,
    .donde .total,
    .donde .accion:empty {
        display: none;
    }
    .rotulo {
        display: block;
        font-size: 0.75rem;
        color: var(--muted-foreground);
    }
    .cantidad:not(.vs-tono) {
        background: var(--muted);
    }
    .donde .accion {
        margin-left: auto;
        padding: 0;
    }
}
</style>
