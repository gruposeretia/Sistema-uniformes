<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { MapPinned } from '@lucide/vue';
import { computed } from 'vue';
import AyudaTooltip from '@/components/sistema/AyudaTooltip.vue';
import { Badge } from '@/components/ui/badge';
import { varianteBadgeFinalidad } from '@/lib/finalidadCustodia';

type Grupo = 'almacen' | 'uso_personal' | 'redistribucion' | 'sin_clasificar';

type Custodio = {
    id: number;
    nombre_completo: string;
    numero_empleado: string | null;
    empresa: string | null;
    sucursal: string | null;
    /** Custodio de otra empresa (redistribución): la propiedad no cambia. */
    otra_empresa: boolean;
};

export type DistribucionActivo = {
    totales: Record<Grupo, number>;
    filas: {
        grupo: Grupo;
        grupo_etiqueta: string;
        almacen: string | null;
        custodio: Custodio | null;
        talla: string | null;
        cantidad: number;
    }[];
    unidades: {
        codigo: string;
        public_token: string;
        grupo: Grupo;
        grupo_etiqueta: string;
        custodio: Custodio | null;
        almacen: string | null;
        condicion: string;
        finalidad_etiqueta: string | null;
    }[];
    unidades_total: number;
};

/**
 * Dónde está hoy cada unidad de un activo con seguimiento individual (lo que
 * va por cantidad se ve en `DondeEstaActivo.vue`) — en almacén o
 * bajo la custodia de alguien, con su finalidad. Todo lo calcula el backend
 * (`App\Servicios\ServicioDistribucionActivo`); aquí sólo se presenta, sin
 * volver a agrupar ni mezclar finalidades o custodios.
 */
const props = defineProps<{
    distribucion: DistribucionActivo;
}>();

const GRUPOS: { clave: Grupo; etiqueta: string }[] = [
    { clave: 'almacen', etiqueta: 'En almacén' },
    { clave: 'uso_personal', etiqueta: 'Uso personal' },
    { clave: 'redistribucion', etiqueta: 'Para redistribuir' },
    { clave: 'sin_clasificar', etiqueta: 'Sin clasificar' },
];

function varianteGrupo(grupo: Grupo) {
    return grupo === 'almacen'
        ? 'success'
        : varianteBadgeFinalidad(grupo === 'sin_clasificar' ? null : grupo);
}

/** "Empresa · Sucursal" del custodio, sólo si no es la dueña del activo. */
function ubicacionCustodio(c: Custodio): string | null {
    if (!c.otra_empresa) return null;
    return [c.empresa, c.sucursal].filter(Boolean).join(' · ') || null;
}

function nombreCustodio(c: Custodio): string {
    return c.numero_empleado
        ? `${c.nombre_completo} (${c.numero_empleado})`
        : c.nombre_completo;
}

const sinPiezas = computed(
    () =>
        props.distribucion.filas.length === 0 &&
        props.distribucion.unidades.length === 0,
);
</script>

<template>
    <section
        id="distribucion-actual"
        class="min-w-0 rounded-xl border p-4"
        aria-labelledby="titulo-distribucion"
    >
        <h2
            id="titulo-distribucion"
            class="mb-3 flex items-center gap-2 text-sm font-semibold"
        >
            <MapPinned class="text-muted-foreground size-4" />
            Distribución actual del activo
            <AyudaTooltip
                texto="En almacén: existencia lista en cada almacén. Uso personal: asignado para uso directo de la persona. Para redistribuir: lo tiene alguien para entregarlo a otras personas. Sin clasificar: entregado antes de registrar la finalidad (no se ofrece para redistribuir)."
                etiqueta="Ayuda sobre la distribución actual"
            />
        </h2>

        <dl class="mb-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
            <div
                v-for="g in GRUPOS"
                :key="g.clave"
                class="bg-muted/40 rounded-lg p-3 text-center"
            >
                <dd class="text-2xl font-semibold">
                    {{ distribucion.totales[g.clave] }}
                </dd>
                <dt class="text-muted-foreground text-xs">{{ g.etiqueta }}</dt>
            </div>
        </dl>

        <p v-if="sinPiezas" class="text-muted-foreground text-sm">
            Este activo no tiene piezas en almacén ni bajo custodia.
        </p>

        <!-- Seguimiento individual: una fila por unidad. -->
        <template v-if="distribucion.unidades.length">
            <ul class="grid gap-2 sm:hidden">
                <li
                    v-for="u in distribucion.unidades"
                    :key="u.public_token"
                    class="rounded-lg border p-3 text-sm"
                >
                    <div class="flex items-center justify-between gap-2">
                        <Link
                            :href="`/activos/unidades/${u.public_token}`"
                            class="font-mono text-xs hover:underline"
                            >{{ u.codigo }}</Link
                        >
                        <Badge
                            :variant="varianteGrupo(u.grupo)"
                            class="text-xs"
                            >{{ u.grupo_etiqueta }}</Badge
                        >
                    </div>
                    <p class="text-muted-foreground mt-1 text-xs">
                        <template v-if="u.custodio"
                            >{{ nombreCustodio(u.custodio) }} ·
                        </template>
                        <template
                            v-if="u.custodio && ubicacionCustodio(u.custodio)"
                            >{{ ubicacionCustodio(u.custodio) }} ·
                        </template>
                        <template v-if="u.almacen">{{ u.almacen }} · </template>
                        {{ u.condicion }}
                    </p>
                </li>
            </ul>
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-sm">
                    <thead class="text-muted-foreground text-left">
                        <tr>
                            <th class="py-1.5">Código</th>
                            <th class="py-1.5">Estado</th>
                            <th class="py-1.5">Custodio</th>
                            <th class="py-1.5">Almacén</th>
                            <th class="py-1.5">Condición</th>
                            <th class="py-1.5">Finalidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="u in distribucion.unidades"
                            :key="u.public_token"
                            class="border-t"
                        >
                            <td class="py-1.5">
                                <Link
                                    :href="`/activos/unidades/${u.public_token}`"
                                    class="font-mono text-xs hover:underline"
                                    >{{ u.codigo }}</Link
                                >
                            </td>
                            <td class="py-1.5">
                                <Badge
                                    :variant="varianteGrupo(u.grupo)"
                                    class="text-xs"
                                    >{{ u.grupo_etiqueta }}</Badge
                                >
                            </td>
                            <td class="py-1.5">
                                <Link
                                    v-if="u.custodio"
                                    :href="`/colaboradores/${u.custodio.id}`"
                                    class="hover:underline"
                                    >{{ nombreCustodio(u.custodio) }}</Link
                                >
                                <span v-else class="text-muted-foreground"
                                    >No asignada</span
                                >
                                <span
                                    v-if="
                                        u.custodio &&
                                        ubicacionCustodio(u.custodio)
                                    "
                                    class="text-muted-foreground block text-xs"
                                    >{{ ubicacionCustodio(u.custodio) }}</span
                                >
                            </td>
                            <td class="py-1.5">{{ u.almacen ?? '—' }}</td>
                            <td class="py-1.5">{{ u.condicion }}</td>
                            <td class="py-1.5">
                                {{ u.finalidad_etiqueta ?? 'No aplica' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p
                v-if="
                    distribucion.unidades_total > distribucion.unidades.length
                "
                class="text-muted-foreground mt-2 text-xs"
            >
                Se muestran {{ distribucion.unidades.length }} de
                {{ distribucion.unidades_total }} unidades. Consulta el listado
                completo en Unidades identificadas.
            </p>
        </template>
    </section>
</template>
