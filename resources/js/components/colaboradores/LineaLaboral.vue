<script lang="ts">
type ServicioPeriodo = {
    servicio: string;
    contrato: string | null;
    ocurrido_en: string;
};

type ReferenciaPeriodo = { id: number; folio: string; fecha: string };

type MovimientoInterno = {
    sucursal_anterior: string | null;
    sucursal_nueva: string | null;
    area_anterior: string | null;
    area_nueva: string | null;
    usuario: string | null;
    ocurrido_en: string | null;
};

export type Periodo = {
    origen: 'inicial' | 'bitacora' | 'estructurado';
    actual: boolean;
    empresa_id: number | null;
    empresa: string;
    sucursal: string | null;
    area: string | null;
    numero_empleado: string | null;
    fecha_inicio: string | null;
    fecha_inicio_es_alta_registro: boolean;
    fecha_fin: string | null;
    servicios: ServicioPeriodo[];
    entregas: ReferenciaPeriodo[];
    devoluciones: ReferenciaPeriodo[];
    movimientosInternos: MovimientoInterno[];
};
</script>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    Building2,
    MapPin,
    PackageCheck,
    Shuffle,
    Undo2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import type { Component } from 'vue';
import FichaIcono from '@/components/colaboradores/FichaIcono.vue';
import { COLOR } from '@/lib/estilosPerfil';
import { fechaHora, fechaNegocio, soloFecha } from '@/lib/fecha';

/** Paso de la persona por cada empresa, de lo más reciente a lo más antiguo. */
const props = defineProps<{ periodos: Periodo[] }>();

type Suceso = {
    clave: string;
    /** Sólo para ordenar (ISO). */
    cuando: string;
    fecha: string;
    titulo: string;
    detalle: string | null;
    icono: Component;
    color: string;
    ruta?: string;
};

function fecha(iso: string | null): string {
    return fechaHora(iso, { dateStyle: 'medium', timeStyle: undefined });
}

function lapso(p: Periodo): string {
    const inicio = p.fecha_inicio_es_alta_registro
        ? 'Desde el alta del registro'
        : `Desde ${fecha(p.fecha_inicio)}`;

    return p.actual ? inicio : `${inicio} hasta ${fecha(p.fecha_fin)}`;
}

function lugar(p: Periodo): string {
    return [p.numero_empleado, p.sucursal, p.area].filter(Boolean).join(', ');
}

function cambio(anterior: string | null, nuevo: string | null): string {
    return `de ${anterior ?? 'sin asignar'} a ${nuevo ?? 'sin asignar'}`;
}

/** Todo lo que pasó en la empresa, en una sola secuencia. */
function sucesos(p: Periodo): Suceso[] {
    return [
        ...p.entregas.map((e) => ({
            clave: `e-${e.id}`,
            cuando: e.fecha,
            fecha: fechaNegocio(e.fecha),
            titulo: 'Recibió una entrega',
            detalle: e.folio,
            icono: PackageCheck,
            color: COLOR.azul,
            ruta: `/entregas/${e.id}`,
        })),
        ...p.devoluciones.map((d) => ({
            clave: `d-${d.id}`,
            cuando: d.fecha,
            fecha: fechaNegocio(d.fecha),
            titulo: 'Hizo una devolución',
            detalle: d.folio,
            icono: Undo2,
            color: COLOR.verde,
            ruta: `/devoluciones/${d.id}`,
        })),
        ...p.servicios.map((s, i) => ({
            clave: `s-${i}`,
            cuando: s.ocurrido_en,
            fecha: soloFecha(s.ocurrido_en),
            titulo: `Pasó al servicio ${s.servicio}`,
            detalle: s.contrato,
            icono: MapPin,
            color: COLOR.ambar,
        })),
        ...p.movimientosInternos.map((m, i) => ({
            clave: `m-${i}`,
            cuando: m.ocurrido_en ?? '',
            fecha: soloFecha(m.ocurrido_en),
            titulo: [
                m.sucursal_anterior !== m.sucursal_nueva &&
                    `Cambió de sucursal, ${cambio(m.sucursal_anterior, m.sucursal_nueva)}`,
                m.area_anterior !== m.area_nueva &&
                    `Cambió de área, ${cambio(m.area_anterior, m.area_nueva)}`,
            ]
                .filter(Boolean)
                .join('. '),
            detalle: `Por ${m.usuario ?? 'Sistema'}`,
            icono: Shuffle,
            color: COLOR.morado,
        })),
    ].sort((a, b) => b.cuando.localeCompare(a.cuando));
}

const tramos = computed(() =>
    [...props.periodos]
        .reverse()
        .map((periodo) => ({ periodo, sucesos: sucesos(periodo) })),
);

const INICIALES = 8;
const abiertos = ref(new Set<number>());
</script>

<template>
    <ol v-if="tramos.length" class="grid gap-10">
        <li v-for="({ periodo: p, sucesos: lista }, i) in tramos" :key="i">
            <div
                class="pf-pieza group flex items-start gap-4"
                :style="{ '--i': i }"
            >
                <FichaIcono
                    class="[--lado:3.25rem]"
                    :icono="Building2"
                    :color="p.actual ? COLOR.azul : COLOR.neutro"
                />
                <div class="min-w-0 pt-0.5">
                    <h3 class="text-base font-semibold">
                        {{ p.empresa }}
                        <span
                            v-if="p.actual"
                            class="ml-1 inline-flex items-center gap-1.5 align-middle text-xs font-medium text-green-700 dark:text-green-500"
                            ><span
                                class="size-2 rounded-full bg-current"
                            />Empresa actual</span
                        >
                    </h3>
                    <p class="text-muted-foreground text-sm">
                        {{ lapso(p) }}
                    </p>
                    <p v-if="lugar(p)" class="text-sm">{{ lugar(p) }}</p>
                    <p
                        v-if="p.origen === 'bitacora'"
                        class="text-muted-foreground mt-1 text-xs"
                    >
                        Reconstruido a partir de la bitácora de auditoría.
                    </p>
                    <p
                        v-if="p.empresa_id === null"
                        class="text-muted-foreground mt-1 text-xs"
                    >
                        No se pudo asociar a una empresa actual: sus servicios,
                        entregas y devoluciones no están disponibles.
                    </p>
                </div>
            </div>

            <div v-if="lista.length" class="relative mt-3 pl-1.5">
                <span
                    class="pf-linea bg-border absolute top-0 bottom-6 left-[1.5625rem] w-0.5 rounded-full"
                    aria-hidden="true"
                />
                <ul>
                    <li
                        v-for="(s, j) in abiertos.has(i)
                            ? lista
                            : lista.slice(0, INICIALES)"
                        :key="s.clave"
                        class="pf-pieza relative"
                        :style="{ '--i': (j % INICIALES) + i + 1 }"
                    >
                        <component
                            :is="s.ruta ? Link : 'div'"
                            :href="s.ruta"
                            :class="[
                                'group flex items-center gap-4 rounded-xl py-1.5 pr-3',
                                s.ruta &&
                                    'hover:bg-accent/60 focus-visible:ring-ring transition-colors focus-visible:ring-2 focus-visible:outline-none',
                            ]"
                        >
                            <!-- El fondo tapa la línea detrás de la ficha translúcida. -->
                            <FichaIcono
                                class="ring-background bg-clip-padding ring-4"
                                :icono="s.icono"
                                :color="s.color"
                            />
                            <span class="min-w-0 flex-1 text-sm">
                                <span class="block font-medium break-words">{{
                                    s.titulo
                                }}</span>
                                <span
                                    v-if="s.detalle"
                                    class="text-muted-foreground block break-words"
                                    >{{ s.detalle }}</span
                                >
                            </span>
                            <span
                                class="text-muted-foreground text-xs tabular-nums"
                                >{{ s.fecha }}</span
                            >
                            <ArrowUpRight
                                v-if="s.ruta"
                                class="text-muted-foreground size-4 shrink-0 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                            />
                        </component>
                    </li>
                </ul>
                <button
                    v-if="lista.length > INICIALES && !abiertos.has(i)"
                    type="button"
                    class="hover:bg-accent focus-visible:ring-ring relative mt-2 ml-14 h-10 rounded-full border px-4 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:outline-none"
                    @click="abiertos.add(i)"
                >
                    Ver {{ lista.length - INICIALES }} más
                </button>
            </div>
            <p v-else class="text-muted-foreground mt-3 pl-17 text-sm">
                Sin movimientos en esta empresa.
            </p>
        </li>
    </ol>
    <p v-else class="text-muted-foreground text-sm">
        Todavía no hay movimientos registrados.
    </p>
</template>
