<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Building2, Plus, Search, Store, Users, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import type { EmpresaEditable } from '@/components/empresas/FormularioEmpresa.vue';
import FormularioEmpresa from '@/components/empresas/FormularioEmpresa.vue';
import BotonEditar from '@/components/sistema/BotonEditar.vue';
import BotonEliminar from '@/components/sistema/BotonEliminar.vue';
import BotonesExportar from '@/components/sistema/BotonesExportar.vue';
import BotonVer from '@/components/sistema/BotonVer.vue';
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
import { getInitials } from '@/composables/useInitials';
import { usePermisos } from '@/composables/usePermisos';
import { useVistaPreferida } from '@/composables/useVistaPreferida';
import { COLOR, colorDe } from '@/lib/estilosPerfil';
import type { Paginado } from '@/types/sistema';

type EmpresaTarjeta = EmpresaEditable & {
    sucursales_activas: number;
    colaboradores_activos: number;
    logo_url: string | null;
};

type FiltroTri = '' | 'con' | 'sin';

const props = defineProps<{
    empresas: Paginado<EmpresaTarjeta>;
    filtros: {
        buscar: string;
        estado: '' | 'activas' | 'inactivas';
        sucursales: FiltroTri;
        colaboradores: FiltroTri;
        orden: 'az' | 'za';
    };
    puedeCrear: boolean;
    puedeEditar: boolean;
    puedeVerEliminadas: boolean;
    puedeCambiarEstado: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Empresas', href: '/empresas' }] },
});

const buscar = ref(props.filtros.buscar);
const estado = ref<'' | 'activas' | 'inactivas'>(props.filtros.estado);
const sucursales = ref<FiltroTri>(props.filtros.sucursales);
const colaboradores = ref<FiltroTri>(props.filtros.colaboradores);
const orden = ref<'az' | 'za'>(props.filtros.orden);

const hayFiltrosActivos = computed(
    () =>
        buscar.value !== '' ||
        estado.value !== '' ||
        sucursales.value !== '' ||
        colaboradores.value !== '' ||
        orden.value !== 'az',
);

let temporizador: ReturnType<typeof setTimeout> | undefined;
watch([buscar, estado, sucursales, colaboradores, orden], () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => {
        router.get(
            '/empresas',
            {
                buscar: buscar.value || undefined,
                estado: estado.value || undefined,
                sucursales: sucursales.value || undefined,
                colaboradores: colaboradores.value || undefined,
                orden: orden.value === 'az' ? undefined : orden.value,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['empresas', 'filtros'],
            },
        );
    }, 300);
});

function limpiarFiltros(): void {
    buscar.value = '';
    estado.value = '';
    sucursales.value = '';
    colaboradores.value = '';
    orden.value = 'az';
}

// "Eliminadas" (internamente `activa = false`) sólo se ofrece a quien puede
// editar empresas — el backend además la ignora si se fuerza por URL.
const filtrosEstado = computed<
    { valor: '' | 'activas' | 'inactivas'; texto: string }[]
>(() => [
    { valor: '', texto: 'Todas' },
    { valor: 'activas', texto: 'Activas' },
    ...(props.puedeVerEliminadas
        ? ([{ valor: 'inactivas', texto: 'Eliminadas' }] as const)
        : []),
]);

// --- Modal de alta / edición ---
const modalAbierto = ref(false);
const empresaEnEdicion = ref<EmpresaEditable | null>(null);
const logoUrlEnEdicion = ref<string | null>(null);
// Fuerza el remontaje del formulario para reiniciar su estado en cada apertura.
const claveFormulario = ref(0);

function nuevaEmpresa(): void {
    empresaEnEdicion.value = null;
    logoUrlEnEdicion.value = null;
    claveFormulario.value++;
    modalAbierto.value = true;
}

function editarEmpresa(empresa: EmpresaTarjeta): void {
    empresaEnEdicion.value = {
        id: empresa.id,
        codigo: empresa.codigo,
        nombre_comercial: empresa.nombre_comercial,
        razon_social: empresa.razon_social,
        rfc: empresa.rfc,
        telefono: empresa.telefono,
        correo: empresa.correo,
        direccion: empresa.direccion,
        activa: empresa.activa,
    };
    logoUrlEnEdicion.value = empresa.logo_url;
    claveFormulario.value++;
    modalAbierto.value = true;
}

function alGuardar(): void {
    modalAbierto.value = false;
}

// --- Navegación al detalle ---
function verDetalle(empresa: EmpresaTarjeta): void {
    router.visit(`/empresas/${empresa.id}`);
}

const vista = useVistaPreferida('empresas');

// --- KPIs clicables (Sucursales activas / Colaboradores activos) ---
const { puede } = usePermisos();
const puedeVerSucursales = computed(() => puede('sucursales.ver'));
const puedeVerColaboradores = computed(() => puede('colaboradores.ver'));

function hrefSucursalesDe(empresa: EmpresaTarjeta): string {
    return `/sucursales?empresa_id=${empresa.id}`;
}

function hrefColaboradoresDe(empresa: EmpresaTarjeta): string {
    return `/colaboradores?empresa_id=${empresa.id}`;
}

// --- Eliminar (desactivar) / Restaurar — mismo patrón que Servicios/Index.vue ---
const confirmandoEliminar = ref<EmpresaTarjeta | null>(null);
const procesandoEstado = ref(false);

function confirmarEliminar(): void {
    if (!confirmandoEliminar.value) return;
    procesandoEstado.value = true;
    router.post(
        `/empresas/${confirmandoEliminar.value.id}/estado`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                procesandoEstado.value = false;
                confirmandoEliminar.value = null;
            },
        },
    );
}

function alternarEstado(e: EmpresaTarjeta): void {
    if (e.activa) {
        confirmandoEliminar.value = e;
    } else {
        router.post(`/empresas/${e.id}/estado`, {}, { preserveScroll: true });
    }
}

/** Conteos de la tarjeta; enlazan a su módulo sólo si el usuario puede verlo. */
function datosDe(e: EmpresaTarjeta) {
    return [
        {
            icono: Users,
            valor: e.colaboradores_activos,
            texto: e.colaboradores_activos === 1 ? 'persona' : 'personas',
            href: puedeVerColaboradores.value
                ? hrefColaboradoresDe(e)
                : undefined,
            ayuda: `${e.colaboradores_activos} colaboradores activos de ${e.nombre_comercial}`,
        },
        {
            icono: Store,
            valor: e.sucursales_activas,
            texto: e.sucursales_activas === 1 ? 'sucursal' : 'sucursales',
            href: puedeVerSucursales.value ? hrefSucursalesDe(e) : undefined,
            ayuda: `${e.sucursales_activas} sucursales activas de ${e.nombre_comercial}`,
        },
    ];
}
</script>

<template>
    <Head title="Empresas" />

    <div class="flex flex-col gap-4 p-4">
        <EncabezadoPagina titulo="Empresas">
            <template #acciones>
                <BotonesExportar
                    endpoint="/empresas/exportar"
                    :filtros="filtros"
                />
                <Button v-if="puedeCrear" @click="nuevaEmpresa">
                    <Plus class="size-4" /> Nueva empresa
                </Button>
            </template>
        </EncabezadoPagina>

        <div class="flex flex-col gap-3">
            <div class="relative w-full sm:w-[460px]">
                <Search
                    class="text-muted-foreground pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2"
                />
                <Input
                    v-model="buscar"
                    class="pl-8"
                    placeholder="Buscar por nombre, código, razón social o RFC"
                    aria-label="Buscar por nombre, código, razón social o RFC"
                />
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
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
                    <span class="text-muted-foreground">Sucursales</span>
                    <div class="w-44">
                        <SelectSimple
                            v-model="sucursales"
                            :opciones="[
                                { valor: '', etiqueta: 'Todas' },
                                { valor: 'con', etiqueta: 'Con sucursales' },
                                { valor: 'sin', etiqueta: 'Sin sucursales' },
                            ]"
                        />
                    </div>
                </label>

                <label class="flex items-center gap-1.5 text-sm">
                    <span class="text-muted-foreground">Colaboradores</span>
                    <div class="w-48">
                        <SelectSimple
                            v-model="colaboradores"
                            :opciones="[
                                { valor: '', etiqueta: 'Todas' },
                                { valor: 'con', etiqueta: 'Con colaboradores' },
                                { valor: 'sin', etiqueta: 'Sin colaboradores' },
                            ]"
                        />
                    </div>
                </label>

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
            v-if="!empresas.data.length"
            titulo="No hay empresas para mostrar"
            :icono="Building2"
            :color="COLOR.azul"
            :descripcion="
                hayFiltrosActivos
                    ? 'Ninguna empresa coincide con la búsqueda o los filtros aplicados.'
                    : puedeCrear
                      ? 'Registra la primera empresa para empezar a operar.'
                      : 'Aún no tienes empresas asignadas. Solicita acceso a un administrador.'
            "
        >
            <template v-if="hayFiltrosActivos" #acciones>
                <Button variant="outline" @click="limpiarFiltros">
                    <X class="size-4" /> Limpiar filtros
                </Button>
            </template>
            <template v-else-if="puedeCrear" #acciones>
                <Button @click="nuevaEmpresa">
                    <Plus class="size-4" /> Nueva empresa
                </Button>
            </template>
        </EstadoVacio>

        <div
            v-else-if="vista === 'cards'"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <div
                v-for="e in empresas.data"
                :key="e.id"
                role="button"
                tabindex="0"
                :aria-label="`Ver detalles de ${e.nombre_comercial}`"
                class="focus-visible:ring-ring hover:border-primary/40 flex min-w-0 cursor-pointer flex-col overflow-hidden rounded-xl border transition-colors focus-visible:ring-2 focus-visible:outline-none"
                @click="verDetalle(e)"
                @keydown.enter="verDetalle(e)"
                @keydown.space.prevent="verDetalle(e)"
            >
                <FranjaColor
                    :color="colorDe(e.nombre_comercial)"
                    :imagen="e.logo_url"
                    contener
                >
                    {{ getInitials(e.nombre_comercial) }}
                    <template v-if="!e.activa" #insignia>
                        <Badge variant="secondary">Eliminada</Badge>
                    </template>
                </FranjaColor>

                <div class="px-4 pt-3 pb-3">
                    <p class="leading-tight font-semibold break-words">
                        {{ e.nombre_comercial }}
                    </p>
                    <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                        <component
                            :is="dato.href ? Link : 'span'"
                            v-for="dato in datosDe(e)"
                            :key="dato.texto"
                            :href="dato.href"
                            :aria-label="dato.ayuda"
                            class="focus-visible:ring-ring flex min-h-8 items-center gap-1.5 rounded underline-offset-2 focus-visible:ring-2 focus-visible:outline-none"
                            :class="dato.href && 'hover:underline'"
                            @click.stop
                            @keydown.enter.stop
                            @keydown.space.stop
                        >
                            <component
                                :is="dato.icono"
                                class="text-muted-foreground size-4"
                                aria-hidden="true"
                            />
                            <b class="text-lg leading-none">{{ dato.valor }}</b>
                            {{ dato.texto }}
                        </component>
                    </div>
                </div>

                <div class="mt-auto flex flex-wrap gap-2 px-4 pb-4">
                    <BotonVer @click.stop="verDetalle(e)" />
                    <BotonEditar
                        v-if="puedeEditar"
                        @click.stop="editarEmpresa(e)"
                    />
                    <BotonEliminar
                        v-if="puedeCambiarEstado && e.activa"
                        @click.stop="alternarEstado(e)"
                    />
                    <Button
                        v-else-if="puedeCambiarEstado"
                        variant="outline"
                        size="sm"
                        @click.stop="alternarEstado(e)"
                    >
                        Restaurar
                    </Button>
                </div>
            </div>
        </div>

        <div v-else class="overflow-x-auto rounded-xl border">
            <table class="w-full min-w-[720px] text-sm">
                <thead class="bg-muted/50 text-muted-foreground text-left">
                    <tr>
                        <th class="px-3 py-2 font-medium">Empresa</th>
                        <th class="px-3 py-2 font-medium">Razón social</th>
                        <th class="px-3 py-2 font-medium">
                            Sucursales activas
                        </th>
                        <th class="px-3 py-2 font-medium">
                            Colaboradores activos
                        </th>
                        <th class="px-3 py-2 font-medium">Estado</th>
                        <th class="px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="e in empresas.data"
                        :key="e.id"
                        class="hover:bg-muted/40 border-t transition-colors"
                    >
                        <td class="px-3 py-2">
                            <p class="font-medium">{{ e.nombre_comercial }}</p>
                            <p class="text-muted-foreground font-mono text-xs">
                                {{ e.codigo }}
                            </p>
                        </td>
                        <td class="text-muted-foreground px-3 py-2">
                            {{ e.razon_social ?? '—' }}
                        </td>
                        <td class="px-3 py-2">
                            <Link
                                v-if="puedeVerSucursales"
                                :href="hrefSucursalesDe(e)"
                                class="focus-visible:ring-ring rounded underline-offset-2 hover:underline focus-visible:ring-2 focus-visible:outline-none"
                                :aria-label="`Ver sucursales activas de ${e.nombre_comercial} en el módulo Sucursales`"
                            >
                                {{ e.sucursales_activas }}
                            </Link>
                            <template v-else>{{
                                e.sucursales_activas
                            }}</template>
                        </td>
                        <td class="px-3 py-2">
                            <Link
                                v-if="puedeVerColaboradores"
                                :href="hrefColaboradoresDe(e)"
                                class="focus-visible:ring-ring rounded underline-offset-2 hover:underline focus-visible:ring-2 focus-visible:outline-none"
                                :aria-label="`Ver colaboradores activos de ${e.nombre_comercial} en el módulo Colaboradores`"
                            >
                                {{ e.colaboradores_activos }}
                            </Link>
                            <template v-else>{{
                                e.colaboradores_activos
                            }}</template>
                        </td>
                        <td class="px-3 py-2">
                            <Badge
                                :variant="e.activa ? 'success' : 'secondary'"
                            >
                                {{ e.activa ? 'Activa' : 'Eliminada' }}
                            </Badge>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <div class="flex flex-wrap justify-end gap-2">
                                <BotonVer @click="verDetalle(e)" />
                                <BotonEditar
                                    v-if="puedeEditar"
                                    @click="editarEmpresa(e)"
                                />
                                <BotonEliminar
                                    v-if="puedeCambiarEstado && e.activa"
                                    @click="alternarEstado(e)"
                                />
                                <Button
                                    v-else-if="puedeCambiarEstado"
                                    variant="outline"
                                    size="sm"
                                    @click="alternarEstado(e)"
                                >
                                    Restaurar
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Paginacion :links="empresas.links" :total="empresas.total" />

        <Dialog v-model:open="modalAbierto">
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            empresaEnEdicion
                                ? 'Editar empresa'
                                : 'Nueva empresa'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            empresaEnEdicion
                                ? 'Actualiza los datos generales, de contacto y el logotipo de la empresa.'
                                : 'Registra una nueva organización en la plataforma.'
                        }}
                    </DialogDescription>
                </DialogHeader>
                <FormularioEmpresa
                    :key="claveFormulario"
                    :empresa="empresaEnEdicion"
                    :logo-url-actual="logoUrlEnEdicion"
                    @guardado="alGuardar"
                    @cancelar="modalAbierto = false"
                />
            </DialogContent>
        </Dialog>

        <Dialog
            :open="confirmandoEliminar !== null"
            @update:open="
                (v) => {
                    if (!v) confirmandoEliminar = null;
                }
            "
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle
                        >¿Eliminar la empresa
                        <span v-if="confirmandoEliminar">{{
                            confirmandoEliminar.nombre_comercial
                        }}</span
                        >?</DialogTitle
                    >
                    <DialogDescription>
                        Esta acción la retirará de los listados y restringirá
                        sus operaciones. Sucursales, colaboradores, áreas,
                        activos y conjuntos que dependan de ella quedarán
                        suspendidos por cascada (no se borran). Podrás
                        restaurarla cuando quieras.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        variant="ghost"
                        :disabled="procesandoEstado"
                        @click="confirmandoEliminar = null"
                    >
                        Cancelar
                    </Button>
                    <Button
                        variant="destructive"
                        :disabled="procesandoEstado"
                        @click="confirmarEliminar"
                    >
                        Eliminar
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
