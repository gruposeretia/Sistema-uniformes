<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeftRight,
    Calendar,
    PackageMinus,
    PackagePlus,
    Trash2,
    Undo2,
    User,
    Users,
    Warehouse,
    type LucideIcon,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import BotonesExportar from '@/components/sistema/BotonesExportar.vue';
import BotonVer from '@/components/sistema/BotonVer.vue';
import BuscadorAsync from '@/components/sistema/BuscadorAsync.vue';
import { Button } from '@/components/ui/button';
import FichaIcono from '@/components/colaboradores/FichaIcono.vue';
import { COLOR, estiloActivo } from '@/lib/estilosPerfil';
import { fechaHora } from '@/lib/fecha';
import { claseCambio, textoCambio } from '@/lib/movimientoInventario';
import type { CustodiaMovimiento } from '@/lib/movimientoInventario';
import DatePicker from '@/components/sistema/DatePicker.vue';
import EncabezadoPagina from '@/components/sistema/EncabezadoPagina.vue';
import EstadoVacio from '@/components/sistema/EstadoVacio.vue';
import Paginacion from '@/components/sistema/Paginacion.vue';
import SelectorVista from '@/components/sistema/SelectorVista.vue';
import SelectSimple from '@/components/sistema/SelectSimple.vue';
import FilaVisual from '@/components/sistema/visual/FilaVisual.vue';
import Iniciales from '@/components/sistema/visual/Iniciales.vue';
import ListaFilas from '@/components/sistema/visual/ListaFilas.vue';
import { useVistaPreferida } from '@/composables/useVistaPreferida';
import type { EmpresaAutorizada, Paginado } from '@/types/sistema';

type Movimiento = {
    id: number;
    tipo: string;
    tipo_etiqueta: string;
    direccion: string;
    /** false = evento de custodia: no cambia el stock de ningún almacén. */
    afecta_stock: boolean;
    custodia: CustodiaMovimiento | null;
    cantidad: number;
    existencia_anterior: number;
    existencia_resultante: number;
    empresa: string | null;
    almacen: string;
    sucursal: string | null;
    activo: string;
    talla: string;
    unidad_codigo: string | null;
    motivo: string | null;
    referencia: string | null;
    realizado_por: string | null;
    ocurrido_en: string;
};

/** Icono por tipo de movimiento — con significado, no sólo decorativo. */
const ICONOS_TIPO: Record<string, LucideIcon> = {
    inicial: PackagePlus,
    entrada: PackagePlus,
    ajuste_entrada: PackagePlus,
    correccion: PackagePlus,
    migracion_legacy: PackagePlus,
    devolucion: Undo2,
    recuperacion: Undo2,
    entrega: PackageMinus,
    ajuste_salida: PackageMinus,
    baja: Trash2,
    incidencia: AlertTriangle,
    traspaso_entrada: ArrowLeftRight,
    traspaso_salida: ArrowLeftRight,
    redistribucion_custodia: Users,
};

function iconoTipo(tipo: string): LucideIcon {
    return ICONOS_TIPO[tipo] ?? PackagePlus;
}

const props = defineProps<{
    movimientos: Paginado<Movimiento>;
    filtros: Record<string, string | number | undefined>;
    empresasAutorizadas: EmpresaAutorizada[];
    almacenes: { id: number; nombre: string }[];
    tipos: { valor: string; etiqueta: string }[];
    puedeTransferir: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Inventario', href: '/inventario' },
            { title: 'Movimientos', href: '/inventario/movimientos' },
        ],
    },
});

const f = ref({
    empresa_id: props.filtros.empresa_id ?? '',
    almacen_id: props.filtros.almacen_id ?? '',
    tipo: props.filtros.tipo ?? '',
    desde: String(props.filtros.desde ?? ''),
    hasta: String(props.filtros.hasta ?? ''),
});

const empresaSeleccionada = ref<EmpresaAutorizada | null>(
    props.empresasAutorizadas.find((e) => e.id === f.value.empresa_id) ?? null,
);
const almacenSeleccionado = ref<{ id: number; nombre: string } | null>(
    props.almacenes.find((a) => a.id === f.value.almacen_id) ?? null,
);

async function buscarEmpresas(termino: string) {
    const t = termino.trim().toLowerCase();

    return props.empresasAutorizadas.filter((e) =>
        e.nombre_comercial.toLowerCase().includes(t),
    );
}

async function buscarAlmacenes(termino: string) {
    const t = termino.trim().toLowerCase();

    return props.almacenes.filter((a) => a.nombre.toLowerCase().includes(t));
}

watch(empresaSeleccionada, (e) => {
    f.value.empresa_id = e?.id ?? '';
    almacenSeleccionado.value = null;
});
watch(almacenSeleccionado, (a) => {
    f.value.almacen_id = a?.id ?? '';
});

watch(
    f,
    () => {
        router.get(
            '/inventario/movimientos',
            { ...f.value },
            {
                preserveState: true,
                replace: true,
                preserveScroll: true,
            },
        );
    },
    { deep: true },
);

function fecha(iso: string) {
    return fechaHora(iso);
}

// Tabla ↔ Cards: misma query, paginación y filtros; sólo cambia la
// representación. Preferencia recordada por dispositivo.
const vista = useVistaPreferida('movimientos', 'tabla');

/** El número lleva signo sólo si de verdad cambió el stock. */
function signo(m: Movimiento): string {
    if (m.direccion !== 'entrada' && m.direccion !== 'salida') {
        return String(m.cantidad);
    }

    return textoCambio(m.direccion, m.cantidad);
}

function detalleDe(m: Movimiento): string {
    return [
        m.tipo_etiqueta,
        m.unidad_codigo,
        m.custodia
            ? `de ${m.custodia.origen ?? '—'} a ${m.custodia.destino ?? '—'}`
            : null,
    ]
        .filter(Boolean)
        .join(', ');
}

/** Eventos por día, en la zona del sistema y en el orden en que llegan. */
const porDia = computed(() => {
    const dias = new Map<string, Movimiento[]>();
    for (const x of props.movimientos.data) {
        const dia = fechaHora(x.ocurrido_en, {
            dateStyle: 'full',
            timeStyle: undefined,
        });
        dias.set(dia, [...(dias.get(dia) ?? []), x]);
    }

    return [...dias].map(([dia, filas]) => ({ dia, filas }));
});

function hora(iso: string): string {
    return fechaHora(iso, { dateStyle: undefined, timeStyle: 'short' });
}
</script>

<template>
    <Head title="Movimientos de inventario" />

    <div class="flex flex-col gap-4 p-4">
        <EncabezadoPagina titulo="Movimientos de inventario">
            <template #acciones>
                <div class="flex flex-wrap items-center gap-2">
                    <Button variant="outline" as-child size="sm">
                        <Link href="/inventario/traspasos">
                            <ArrowLeftRight class="size-4" /> Traspasos de
                            inventario
                        </Link>
                    </Button>
                    <BotonesExportar
                        endpoint="/inventario/movimientos/exportar"
                        :filtros="filtros"
                    />
                </div>
            </template>
        </EncabezadoPagina>

        <div class="flex flex-wrap gap-2">
            <BuscadorAsync
                v-if="empresasAutorizadas.length > 1"
                v-model="empresaSeleccionada"
                :buscar="buscarEmpresas"
                :etiqueta="(e) => String(e.nombre_comercial)"
                placeholder="Todas las empresas"
                placeholder-busqueda="Buscar empresa…"
                class="w-56"
            />
            <BuscadorAsync
                v-model="almacenSeleccionado"
                :buscar="buscarAlmacenes"
                :etiqueta="(a) => String(a.nombre)"
                placeholder="Todos los almacenes"
                placeholder-busqueda="Buscar almacén…"
                class="w-56"
            />
            <div class="w-56">
                <SelectSimple
                    v-model="f.tipo"
                    :opciones="[
                        { valor: '', etiqueta: 'Todos los tipos' },
                        ...tipos.map((t) => ({
                            valor: t.valor,
                            etiqueta: t.etiqueta,
                        })),
                    ]"
                />
            </div>
            <div class="w-40">
                <DatePicker v-model="f.desde" placeholder="Desde" />
            </div>
            <div class="w-40">
                <DatePicker v-model="f.hasta" placeholder="Hasta" />
            </div>
            <SelectorVista v-model="vista" class="ml-auto" />
        </div>

        <EstadoVacio
            v-if="!movimientos.data.length"
            titulo="Sin movimientos"
            :icono="ArrowLeftRight"
            :color="COLOR.azul"
        />

        <div
            v-else-if="vista === 'cards'"
            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
        >
            <Link
                v-for="m in movimientos.data"
                :key="m.id"
                :href="`/inventario/movimientos/${m.id}`"
                class="hover:bg-muted/40 focus-visible:ring-ring flex flex-col gap-2 rounded-xl border p-4 text-sm transition-colors focus-visible:ring-2 focus-visible:outline-none"
            >
                <div class="flex items-start justify-between gap-2">
                    <span class="flex items-center gap-1.5 font-medium">
                        <component
                            :is="iconoTipo(m.tipo)"
                            class="text-muted-foreground size-4 shrink-0"
                        />
                        {{ m.tipo_etiqueta }}
                    </span>
                    <span
                        class="font-semibold whitespace-nowrap"
                        :class="claseCambio(m.direccion)"
                    >
                        {{ textoCambio(m.direccion, m.cantidad) }}
                    </span>
                </div>
                <p>
                    {{ m.activo }}
                    <span v-if="m.talla" class="text-muted-foreground"
                        >· {{ m.talla }}</span
                    >
                    <span
                        v-if="m.unidad_codigo"
                        class="text-muted-foreground font-mono text-xs"
                    >
                        · {{ m.unidad_codigo }}</span
                    >
                </p>
                <div
                    v-if="m.custodia"
                    class="bg-muted/40 grid gap-0.5 rounded-lg px-2 py-1.5 text-xs"
                >
                    <p>
                        <span class="text-muted-foreground">De:</span>
                        {{ m.custodia.origen ?? '—' }}
                        <span class="text-muted-foreground"
                            >({{ m.custodia.finalidad_origen }})</span
                        >
                    </p>
                    <p>
                        <span class="text-muted-foreground">A:</span>
                        {{ m.custodia.destino ?? '—' }}
                        <span class="text-muted-foreground"
                            >({{ m.custodia.finalidad_destino }})</span
                        >
                    </p>
                    <p class="text-muted-foreground">
                        No afecta las existencias del almacén.
                    </p>
                </div>
                <div
                    v-else
                    class="bg-muted/40 grid grid-cols-2 divide-x rounded-lg text-center"
                >
                    <div class="px-2 py-1.5">
                        <p class="text-muted-foreground text-[11px]">Antes</p>
                        <p class="font-semibold tabular-nums">
                            {{ m.existencia_anterior }}
                        </p>
                    </div>
                    <div class="px-2 py-1.5">
                        <p class="text-muted-foreground text-[11px]">Después</p>
                        <p class="font-semibold tabular-nums">
                            {{ m.existencia_resultante }}
                        </p>
                    </div>
                </div>
                <p v-if="m.referencia" class="text-muted-foreground text-xs">
                    {{ m.referencia }}
                </p>
                <div
                    class="text-muted-foreground mt-auto flex items-center justify-between gap-2 pt-1 text-xs"
                >
                    <span class="flex min-w-0 items-center gap-1 truncate">
                        <Warehouse class="size-3.5 shrink-0" />
                        {{ m.almacen ?? '—' }}
                    </span>
                    <span class="flex shrink-0 items-center gap-1">
                        <Calendar class="size-3.5" />
                        {{ fecha(m.ocurrido_en) }}
                    </span>
                </div>
                <p
                    v-if="m.realizado_por"
                    class="text-muted-foreground flex items-center gap-1 text-xs"
                >
                    <User class="size-3.5 shrink-0" /> {{ m.realizado_por }}
                </p>
            </Link>
        </div>

        <template v-else>
            <div v-for="d in porDia" :key="d.dia" class="flex flex-col gap-2">
                <h2 class="text-sm font-semibold first-letter:uppercase">
                    {{ d.dia }}
                </h2>
                <ListaFilas>
                    <FilaVisual
                        v-for="m in d.filas"
                        :key="m.id"
                        :titulo="
                            [m.activo, m.talla].filter(Boolean).join(' ') ||
                            'Sin activo'
                        "
                        :detalle="detalleDe(m)"
                    >
                        <template #inicio>
                            <span
                                class="w-12 shrink-0 text-center text-lg font-bold tabular-nums"
                                :class="claseCambio(m.direccion)"
                                >{{ signo(m) }}</span
                            >
                            <FichaIcono
                                :icono="estiloActivo(m.activo ?? '').icono"
                                :color="estiloActivo(m.activo ?? '').color"
                            />
                        </template>
                        <template #datos>
                            <span class="text-xs break-words lg:w-40">
                                {{ m.almacen ?? 'Sin almacén' }}
                                <template v-if="m.sucursal"
                                    >, {{ m.sucursal }}</template
                                >
                            </span>
                            <span class="lg:w-36">
                                <template v-if="m.afecta_stock">
                                    Había {{ m.existencia_anterior }}, quedan
                                    <b class="text-foreground">{{
                                        m.existencia_resultante
                                    }}</b>
                                </template>
                                <template v-else>Sin cambio de stock</template>
                            </span>
                            <span class="flex items-center gap-2 lg:w-44">
                                <Iniciales
                                    :nombre="m.realizado_por ?? 'Sistema'"
                                    :lado="1.6"
                                />
                                <span class="min-w-0 text-xs break-words">
                                    {{ m.realizado_por ?? 'Sistema' }}
                                    <span class="block whitespace-nowrap">{{
                                        hora(m.ocurrido_en)
                                    }}</span>
                                </span>
                            </span>
                        </template>
                        <template #acciones>
                            <BotonVer
                                :href="`/inventario/movimientos/${m.id}`"
                            />
                        </template>
                    </FilaVisual>
                </ListaFilas>
            </div>
        </template>

        <Paginacion :links="movimientos.links" :total="movimientos.total" />
    </div>
</template>
