<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Plus, Search, X, FileText } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import type { ContratoEditable } from '@/components/contratos/FormularioContrato.vue';
import FormularioContrato from '@/components/contratos/FormularioContrato.vue';
import BotonEditar from '@/components/sistema/BotonEditar.vue';
import BotonEliminar from '@/components/sistema/BotonEliminar.vue';
import BotonesExportar from '@/components/sistema/BotonesExportar.vue';
import BotonVer from '@/components/sistema/BotonVer.vue';
import BuscadorAsync from '@/components/sistema/BuscadorAsync.vue';
import EncabezadoPagina from '@/components/sistema/EncabezadoPagina.vue';
import EstadoVacio from '@/components/sistema/EstadoVacio.vue';
import Paginacion from '@/components/sistema/Paginacion.vue';
import SelectorVista from '@/components/sistema/SelectorVista.vue';
import SelectSimple from '@/components/sistema/SelectSimple.vue';
import FranjaColor from '@/components/sistema/visual/FranjaColor.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useVistaPreferida } from '@/composables/useVistaPreferida';
import { COLOR, colorDe } from '@/lib/estilosPerfil';
import type { EmpresaAutorizada, Paginado } from '@/types/sistema';

type ContratoFila = ContratoEditable & {
    activo: boolean;
    empresa: { id: number; nombre_comercial: string };
    servicios_total: number;
    servicios_activos: number;
};

const props = defineProps<{
    contratos: Paginado<ContratoFila>;
    empresasAutorizadas: EmpresaAutorizada[];
    filtros: {
        buscar: string;
        estado: '' | 'activos' | 'inactivos';
        orden: 'az' | 'za';
        empresa_id: number | null;
    };
    permisos: {
        crear: boolean;
        editar: boolean;
        administrar: boolean;
        verEliminados: boolean;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Contratos', href: '/contratos' }],
    },
});

const buscar = ref(props.filtros.buscar);
const estado = ref<'' | 'activos' | 'inactivos'>(props.filtros.estado);
const orden = ref<'az' | 'za'>(props.filtros.orden);
const empresaSeleccionada = ref<EmpresaAutorizada | null>(
    props.empresasAutorizadas.find((e) => e.id === props.filtros.empresa_id) ??
        null,
);
const empresaId = computed(() => empresaSeleccionada.value?.id ?? '');
watch(
    () => props.filtros.empresa_id,
    (nuevoId) => {
        if (nuevoId !== (empresaSeleccionada.value?.id ?? null)) {
            empresaSeleccionada.value =
                props.empresasAutorizadas.find((e) => e.id === nuevoId) ?? null;
        }
    },
);

async function buscarEmpresas(termino: string) {
    const t = termino.trim().toLowerCase();

    return props.empresasAutorizadas.filter((e) =>
        e.nombre_comercial.toLowerCase().includes(t),
    );
}

const hayFiltrosActivos = computed(
    () =>
        buscar.value !== '' ||
        estado.value !== '' ||
        orden.value !== 'az' ||
        empresaId.value !== '',
);

let temporizador: ReturnType<typeof setTimeout> | undefined;
watch([buscar, estado, orden, empresaId], () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => {
        router.get(
            '/contratos',
            {
                buscar: buscar.value || undefined,
                estado: estado.value || undefined,
                orden: orden.value === 'az' ? undefined : orden.value,
                empresa_id: empresaId.value || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['contratos', 'filtros'],
            },
        );
    }, 300);
});

function limpiarFiltros(): void {
    buscar.value = '';
    estado.value = '';
    orden.value = 'az';
    empresaSeleccionada.value = null;
}

const filtrosEstado = computed<
    { valor: '' | 'activos' | 'inactivos'; texto: string }[]
>(() => [
    { valor: '', texto: 'Todos' },
    { valor: 'activos', texto: 'Activos' },
    ...(props.permisos.verEliminados
        ? ([{ valor: 'inactivos', texto: 'Eliminados' }] as const)
        : []),
]);

const modalAbierto = ref(false);
const enEdicion = ref<ContratoEditable | null>(null);
const claveFormulario = ref(0);

function nuevo(): void {
    enEdicion.value = null;
    claveFormulario.value++;
    modalAbierto.value = true;
}

function editar(c: ContratoFila): void {
    enEdicion.value = {
        id: c.id,
        nombre: c.nombre,
        codigo: c.codigo,
        descripcion: c.descripcion,
        fecha_inicio: c.fecha_inicio,
        fecha_fin: c.fecha_fin,
        empresa_id: c.empresa.id,
    };
    claveFormulario.value++;
    modalAbierto.value = true;
}

function alGuardar(): void {
    modalAbierto.value = false;
}

function verDetalle(c: ContratoFila): void {
    router.visit(`/contratos/${c.id}`);
}

const vista = useVistaPreferida('contratos');

function irAServicios(c: ContratoFila): void {
    router.visit(`/servicios?contrato_id=${c.id}`);
}

const confirmando = ref<ContratoFila | null>(null);
const procesandoEstado = ref(false);

function confirmarEstado(): void {
    if (!confirmando.value) return;
    procesandoEstado.value = true;
    router.post(
        `/contratos/${confirmando.value.id}/estado`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                procesandoEstado.value = false;
                confirmando.value = null;
            },
        },
    );
}

function alternarEstado(c: ContratoFila): void {
    if (c.activo) {
        confirmando.value = c;
    } else {
        router.post(`/contratos/${c.id}/estado`, {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Contratos" />

    <div class="flex flex-col gap-4 p-4">
        <EncabezadoPagina titulo="Contratos">
            <template #acciones>
                <BotonesExportar
                    endpoint="/contratos/exportar"
                    :filtros="filtros"
                />
                <Button v-if="permisos.crear" @click="nuevo">
                    <Plus class="size-4" /> Nuevo contrato
                </Button>
            </template>
        </EncabezadoPagina>

        <div class="flex flex-col gap-3">
            <div class="relative w-full sm:w-[420px]">
                <Search
                    class="text-muted-foreground pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2"
                />
                <Input
                    v-model="buscar"
                    class="pl-8"
                    placeholder="Buscar por nombre o código"
                    aria-label="Buscar por nombre o código"
                />
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <label
                    v-if="empresasAutorizadas.length > 1"
                    class="flex items-center gap-1.5 text-sm"
                >
                    <span class="text-muted-foreground">Empresa</span>
                    <BuscadorAsync
                        v-model="empresaSeleccionada"
                        :buscar="buscarEmpresas"
                        :etiqueta="(e) => String(e.nombre_comercial)"
                        placeholder="Todas"
                        placeholder-busqueda="Buscar empresa…"
                        class="w-56"
                    />
                </label>

                <div
                    class="flex gap-1"
                    role="group"
                    aria-label="Filtrar por estado"
                >
                    <Button
                        v-for="f in filtrosEstado"
                        :key="f.valor"
                        type="button"
                        size="sm"
                        :variant="estado === f.valor ? 'default' : 'outline'"
                        @click="estado = f.valor"
                    >
                        {{ f.texto }}
                    </Button>
                </div>

                <label class="flex items-center gap-1.5 text-sm">
                    <span class="text-muted-foreground">Orden</span>
                    <div class="w-36">
                        <SelectSimple
                            v-model="orden"
                            :opciones="[
                                { valor: 'az', etiqueta: 'Nombre A–Z' },
                                { valor: 'za', etiqueta: 'Nombre Z–A' },
                            ]"
                        />
                    </div>
                </label>

                <Button
                    v-if="hayFiltrosActivos"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="limpiarFiltros"
                >
                    <X class="size-3.5" /> Limpiar filtros
                </Button>

                <SelectorVista v-model="vista" class="ml-auto" />
            </div>
        </div>

        <EstadoVacio
            v-if="!contratos.data.length"
            :icono="FileText"
            :color="COLOR.azul"
            :titulo="
                hayFiltrosActivos
                    ? 'No hay contratos para mostrar'
                    : 'Aún no hay contratos'
            "
            :descripcion="
                hayFiltrosActivos
                    ? 'Ningún contrato coincide con la búsqueda o los filtros aplicados.'
                    : undefined
            "
        >
            <template v-if="hayFiltrosActivos" #acciones>
                <Button variant="outline" @click="limpiarFiltros">
                    <X class="size-4" /> Limpiar filtros
                </Button>
            </template>
            <template v-else-if="permisos.crear" #acciones>
                <Button @click="nuevo">
                    <Plus class="size-4" /> Registrar primer contrato
                </Button>
            </template>
        </EstadoVacio>

        <div
            v-else-if="vista === 'cards'"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <div
                v-for="c in contratos.data"
                :key="c.id"
                role="button"
                tabindex="0"
                :aria-label="`Ver detalles de ${c.nombre}`"
                class="focus-visible:ring-ring hover:border-primary/40 flex min-w-0 cursor-pointer flex-col overflow-hidden rounded-xl border transition-colors focus-visible:ring-2 focus-visible:outline-none"
                @click="verDetalle(c)"
                @keydown.enter="verDetalle(c)"
                @keydown.space.prevent="verDetalle(c)"
            >
                <FranjaColor
                    :color="colorDe(c.empresa.nombre_comercial)"
                    :icono="FileText"
                >
                    <template v-if="!c.activo" #insignia>
                        <Badge variant="secondary">Eliminado</Badge>
                    </template>
                </FranjaColor>

                <div class="px-4 pt-3 pb-3 text-sm">
                    <p
                        class="text-base leading-tight font-semibold break-words"
                    >
                        {{ c.nombre }}
                    </p>
                    <p class="text-muted-foreground mt-0.5 text-xs break-words">
                        {{ c.empresa.nombre_comercial }}
                    </p>
                    <button
                        type="button"
                        :aria-label="`Ver servicios del contrato ${c.nombre}`"
                        class="focus-visible:ring-ring mt-1.5 flex min-h-8 cursor-pointer flex-wrap items-baseline gap-x-1.5 rounded text-left underline-offset-2 hover:underline focus-visible:ring-2 focus-visible:outline-none"
                        @click.stop="irAServicios(c)"
                        @keydown.enter.stop
                        @keydown.space.stop
                    >
                        <b class="text-lg">{{ c.servicios_activos }}</b>
                        {{
                            c.servicios_activos === 1 ? 'servicio' : 'servicios'
                        }}
                        <span
                            v-if="c.servicios_total > c.servicios_activos"
                            class="text-muted-foreground text-xs"
                        >
                            y {{ c.servicios_total - c.servicios_activos }}
                            {{
                                c.servicios_total - c.servicios_activos === 1
                                    ? 'inactivo'
                                    : 'inactivos'
                            }}
                        </span>
                    </button>
                </div>

                <div class="mt-auto flex flex-wrap gap-2 px-4 pb-4">
                    <BotonVer @click.stop="verDetalle(c)" />
                    <BotonEditar
                        v-if="permisos.editar"
                        @click.stop="editar(c)"
                    />
                    <BotonEliminar
                        v-if="permisos.administrar && c.activo"
                        @click.stop="alternarEstado(c)"
                    />
                    <Button
                        v-else-if="permisos.administrar"
                        variant="outline"
                        size="sm"
                        @click.stop="alternarEstado(c)"
                    >
                        Restaurar
                    </Button>
                </div>
            </div>
        </div>

        <div v-else class="overflow-x-auto rounded-xl border">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-muted/50 text-muted-foreground text-left">
                    <tr>
                        <th class="px-3 py-2 font-medium">Contrato</th>
                        <th class="px-3 py-2 font-medium">Empresa</th>
                        <th class="px-3 py-2 font-medium">Servicios activos</th>
                        <th class="px-3 py-2 font-medium">Estado</th>
                        <th class="px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="c in contratos.data"
                        :key="c.id"
                        class="hover:bg-muted/40 border-t transition-colors"
                    >
                        <td class="px-3 py-2">
                            <p class="font-medium">{{ c.nombre }}</p>
                            <p class="text-muted-foreground font-mono text-xs">
                                {{ c.codigo ?? '—' }}
                            </p>
                        </td>
                        <td class="text-muted-foreground px-3 py-2">
                            {{ c.empresa.nombre_comercial }}
                        </td>
                        <td class="px-3 py-2">
                            <button
                                type="button"
                                class="text-primary hover:underline"
                                @click="irAServicios(c)"
                            >
                                {{ c.servicios_activos }} /
                                {{ c.servicios_total }}
                            </button>
                        </td>
                        <td class="px-3 py-2">
                            <Badge
                                :variant="c.activo ? 'success' : 'secondary'"
                            >
                                {{ c.activo ? 'Activo' : 'Eliminado' }}
                            </Badge>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <div class="flex flex-wrap justify-end gap-2">
                                <BotonVer @click="verDetalle(c)" />
                                <BotonEditar
                                    v-if="permisos.editar"
                                    @click="editar(c)"
                                />
                                <BotonEliminar
                                    v-if="permisos.administrar && c.activo"
                                    @click="alternarEstado(c)"
                                />
                                <Button
                                    v-else-if="permisos.administrar"
                                    variant="outline"
                                    size="sm"
                                    @click="alternarEstado(c)"
                                >
                                    Restaurar
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Paginacion :links="contratos.links" :total="contratos.total" />

        <Dialog v-model:open="modalAbierto">
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{ enEdicion ? 'Editar contrato' : 'Nuevo contrato' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            enEdicion
                                ? 'Actualiza los datos del contrato.'
                                : 'Elige la empresa y captura los datos del contrato.'
                        }}
                    </DialogDescription>
                </DialogHeader>
                <FormularioContrato
                    :key="claveFormulario"
                    :contrato="enEdicion"
                    :empresas-autorizadas="empresasAutorizadas"
                    @guardado="alGuardar"
                    @cancelar="modalAbierto = false"
                />
            </DialogContent>
        </Dialog>

        <Dialog
            :open="confirmando !== null"
            @update:open="
                (v) => {
                    if (!v) confirmando = null;
                }
            "
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle
                        >¿Eliminar el contrato
                        <span v-if="confirmando">{{ confirmando.nombre }}</span
                        >?</DialogTitle
                    >
                    <DialogDescription>
                        Esta acción lo retirará de los listados y de nuevas
                        asignaciones de servicio y entregas. Sus servicios y
                        registros históricos no se modifican, y podrás
                        restaurarlo cuando quieras.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        variant="ghost"
                        :disabled="procesandoEstado"
                        @click="confirmando = null"
                    >
                        Cancelar
                    </Button>
                    <Button
                        variant="destructive"
                        :disabled="procesandoEstado"
                        @click="confirmarEstado"
                    >
                        Eliminar
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
