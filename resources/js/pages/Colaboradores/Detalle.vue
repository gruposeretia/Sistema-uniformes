<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import CustodiaPendienteBaja from '@/components/colaboradores/CustodiaPendienteBaja.vue';
import type { EstadoCustodiaBaja } from '@/components/colaboradores/CustodiaPendienteBaja.vue';
import {
    ArrowLeft,
    ArrowLeftRight,
    ArrowUpRight,
    Boxes,
    Camera,
    ChevronsUpDown,
    FolderOpen,
    History,
    MapPin,
    PackageCheck,
    Power,
    Undo2,
    UserRound,
} from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import CambiarEmpresaDialog from '@/components/colaboradores/CambiarEmpresaDialog.vue';
import CambiarFotoDialog from '@/components/colaboradores/CambiarFotoDialog.vue';
import CuentaAccesoPanel from '@/components/colaboradores/CuentaAccesoPanel.vue';
import CustodiaPanel from '@/components/colaboradores/CustodiaPanel.vue';
import DatosColaborador from '@/components/colaboradores/DatosColaborador.vue';
import DialogCambiarServicio from '@/components/colaboradores/DialogCambiarServicio.vue';
import CambiarPersona from '@/components/colaboradores/expediente/CambiarPersona.vue';
import FichaIcono from '@/components/colaboradores/FichaIcono.vue';
import ExpedienteExplorer from '@/components/colaboradores/ExpedienteExplorer.vue';
import type { ColaboradorEditable } from '@/components/colaboradores/FormularioColaborador.vue';
import LineaLaboral from '@/components/colaboradores/LineaLaboral.vue';
import type { Periodo } from '@/components/colaboradores/LineaLaboral.vue';
import PestanasPerfil from '@/components/colaboradores/PestanasPerfil.vue';
import type { Pestana } from '@/components/colaboradores/PestanasPerfil.vue';
import BotonEditar from '@/components/sistema/BotonEditar.vue';
import BotonEliminar from '@/components/sistema/BotonEliminar.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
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
import { useEdicionColaborador } from '@/composables/useEdicionColaborador';
import { useInitials } from '@/composables/useInitials';
import { COLOR } from '@/lib/estilosPerfil';
import type { Documento, TipoDocumento } from '@/lib/expediente';

type ColaboradorPerfil = ColaboradorEditable & {
    empresa_nombre: string | null;
    servicio_actual: {
        id: number;
        nombre: string;
        contrato: { id: number; nombre: string };
    } | null;
};

type ExpedientePayload = {
    id: number;
    nombre_completo: string;
    numero_empleado: string;
    foto_url: string | null;
    tipos: TipoDocumento[];
    puedeConfigurar: boolean;
    documentos: Documento[];
    puedeAdministrar: boolean;
    puedeDescargar: boolean;
    puedeVerEliminados: boolean;
    filtroEstado: string;
};

type HistoricoEmpresa = {
    empresa_id: number;
    empresa: string;
    entregas: number;
    devoluciones: number;
};

type PendienteFila = {
    tipo: 'unidad' | 'cantidad';
    tipo_etiqueta: string;
    finalidad: 'uso_personal' | 'redistribucion' | null;
    finalidad_etiqueta: string;
    activo: string;
    talla: string | null;
    cantidad: number;
    referencia: string | null;
    entrega_id: number | null;
    entrega_folio: string | null;
    detalle_entrega_id: number | null;
    unidad_activo_id: number | null;
    unidad_public_token: string | null;
};

type IncidenciaFila = {
    activo: string;
    talla: string | null;
    cantidad: number;
    tipo: 'robado' | 'perdido';
    tipo_etiqueta: string;
    motivo: string;
    observacion: string | null;
    entrega_folio: string | null;
    usuario: string | null;
    ocurrido_en: string | null;
};

const props = defineProps<{
    colaborador: ColaboradorPerfil;
    kpis: {
        documentos: number;
        entregas: number;
        devoluciones: number;
        activos_asignados: number;
    };
    historicoPorEmpresa: HistoricoEmpresa[] | null;
    /** Llega después de pintar la página; `null` si no puede verlo. */
    periodos?: Periodo[] | null;
    puedeEditar: boolean;
    puedeEliminar: boolean;
    puedeCambiarEmpresa: boolean;
    puedeVerHistorico: boolean;
    puedeVerExpediente: boolean;
    puedeVerEntregas: boolean;
    puedeVerDevoluciones: boolean;
    puedeReportarIncidenciaCustodia: boolean;
    puedeRegistrarDevoluciones: boolean;
    expediente: ExpedientePayload | null;
    custodia: {
        pendientes: PendienteFila[];
        incidencias: IncidenciaFila[];
    };
    /** Sólo llega si el usuario puede ver la cuenta asociada. */
    cuenta: {
        usuario: { id: number; name: string; email: string } | null;
        puede_administrar: boolean;
    } | null;
    /** Revisión de custodia de un cambio de servicio todavía abierta. */
    cambioServicioEnCurso: number | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Colaboradores', href: '/colaboradores' },
            { title: 'Perfil', href: '#' },
        ],
    },
});

const { getInitials } = useInitials();

// Se entra directo al expediente; lo demás está a un clic, en el mismo marco.
const seccion = ref(props.expediente ? 'expediente' : 'datos');
const pestanas = computed<Pestana[]>(() => [
    ...(props.expediente
        ? [{ id: 'expediente', nombre: 'Expediente', icono: FolderOpen }]
        : []),
    { id: 'datos', nombre: 'Datos', icono: UserRound },
    {
        id: 'activos',
        nombre: 'Activos',
        icono: Boxes,
        cuenta: props.kpis.activos_asignados,
    },
    { id: 'historial', nombre: 'Historial', icono: History },
]);

const operaciones = computed(() => [
    {
        ruta: 'entregas',
        nombre: 'Entregas',
        total: props.kpis.entregas,
        icono: PackageCheck,
        color: COLOR.azul,
        enlace: props.puedeVerEntregas,
    },
    {
        ruta: 'devoluciones',
        nombre: 'Devoluciones',
        total: props.kpis.devoluciones,
        icono: Undo2,
        color: COLOR.verde,
        enlace: props.puedeVerDevoluciones,
    },
]);

// --- Editar: cada dato se vuelve campo en su lugar, sin otra pantalla ---
const edicion = useEdicionColaborador(() => props.colaborador);

function abrirEditar(): void {
    seccion.value = 'datos';
    void edicion.abrir();
}

// "Editar" del listado llega aquí con los campos ya abiertos.
onMounted(() => {
    if (!new URLSearchParams(window.location.search).has('editar')) return;
    router.replace({
        url: window.location.pathname,
        preserveState: true,
        preserveScroll: true,
    });
    if (props.puedeEditar) abrirEditar();
});

// --- Eliminar / restaurar ---
const modalEstado = ref(false);
const procesandoEstado = ref(false);
const estadoCustodiaBaja = ref<EstadoCustodiaBaja>('cargando');

function alternarEstado(): void {
    if (props.colaborador.activo) {
        modalEstado.value = true;
    } else {
        router.post(
            `/colaboradores/${props.colaborador.id}/estado`,
            {},
            { preserveScroll: true },
        );
    }
}

function confirmarEliminar(): void {
    procesandoEstado.value = true;
    router.post(
        `/colaboradores/${props.colaborador.id}/estado`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                procesandoEstado.value = false;
                modalEstado.value = false;
            },
        },
    );
}

// --- Foto de perfil ---
const modalFoto = ref(false);

// --- Cambiar servicio (ubicación operativa vigente) ---
const modalServicio = ref(false);

// --- Transferir a otra empresa ---
const modalEmpresa = ref(false);
</script>

<template>
    <Head :title="colaborador.nombre_completo" />

    <div class="flex w-full flex-col gap-3 p-4">
        <header class="flex flex-wrap items-center gap-x-3 gap-y-3">
            <Button
                variant="ghost"
                size="icon"
                as-child
                class="-ml-2 shrink-0 rounded-full"
            >
                <Link
                    href="/colaboradores"
                    aria-label="Volver a colaboradores"
                    title="Volver a colaboradores"
                >
                    <ArrowLeft class="size-5" />
                </Link>
            </Button>
            <div class="group relative shrink-0">
                <Avatar class="size-14">
                    <AvatarImage
                        v-if="colaborador.foto_url"
                        :src="colaborador.foto_url"
                        :alt="colaborador.nombre_completo"
                    />
                    <AvatarFallback class="text-lg">
                        {{ getInitials(colaborador.nombre_completo) }}
                    </AvatarFallback>
                </Avatar>
                <button
                    v-if="puedeEditar"
                    type="button"
                    class="bg-background hover:bg-accent focus-visible:ring-ring absolute -right-1 -bottom-1 flex size-7 items-center justify-center rounded-full border shadow-sm transition-transform group-hover:scale-110 focus-visible:ring-2 focus-visible:outline-none"
                    aria-label="Cambiar foto de perfil"
                    title="Cambiar foto"
                    @click="modalFoto = true"
                >
                    <Camera class="size-3.5" />
                </button>
            </div>
            <div class="min-w-0 flex-1 basis-48">
                <div class="flex items-center gap-1">
                    <h1 class="truncate text-lg font-semibold tracking-tight">
                        {{ colaborador.nombre_completo }}
                    </h1>
                    <CambiarPersona :colaborador="colaborador" destino="perfil">
                        <button
                            type="button"
                            class="text-muted-foreground hover:bg-accent hover:text-foreground focus-visible:ring-ring flex size-8 shrink-0 items-center justify-center rounded-full transition-colors focus-visible:ring-2 focus-visible:outline-none"
                            aria-label="Cambiar de persona"
                            title="Ir a otra persona"
                        >
                            <ChevronsUpDown class="size-4" />
                        </button>
                    </CambiarPersona>
                    <Badge v-if="!colaborador.activo" variant="secondary"
                        >Eliminado</Badge
                    >
                </div>
                <p class="text-muted-foreground truncate text-sm">
                    {{
                        [colaborador.puesto, colaborador.empresa_nombre]
                            .filter(Boolean)
                            .join(' en ')
                    }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <BotonEditar v-if="puedeEditar" @click="abrirEditar" />
                <Button
                    v-if="puedeEditar"
                    variant="outline"
                    size="sm"
                    @click="modalServicio = true"
                >
                    <MapPin class="size-3.5" /> Cambiar servicio
                </Button>
                <Button
                    v-if="puedeCambiarEmpresa"
                    variant="outline"
                    size="sm"
                    @click="modalEmpresa = true"
                >
                    <ArrowLeftRight class="size-3.5" /> Cambiar empresa
                </Button>
                <BotonEliminar
                    v-if="puedeEliminar && colaborador.activo"
                    @click="alternarEstado"
                />
                <Button
                    v-else-if="puedeEliminar"
                    variant="default"
                    size="sm"
                    @click="alternarEstado"
                >
                    <Power class="size-3.5" /> Restaurar
                </Button>
            </div>
        </header>

        <p
            v-if="cambioServicioEnCurso"
            class="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm text-amber-700 dark:text-amber-400"
        >
            Hay un cambio de servicio en curso: falta resolver su custodia antes
            de completarlo.
            <Link
                :href="`/cambios-servicio/${cambioServicioEnCurso}`"
                class="ml-1 font-medium underline underline-offset-2"
                >Continuar la revisión</Link
            >
        </p>

        <ExpedienteExplorer
            v-if="seccion === 'expediente' && expediente"
            class="[--resta:17.5rem] xl:[--resta:14.75rem] min-[87.5rem]:[--resta:11.5rem]"
            :colaborador="{
                id: expediente.id,
                nombre_completo: expediente.nombre_completo,
                numero_empleado: expediente.numero_empleado,
                foto_url: expediente.foto_url,
            }"
            :tipos="expediente.tipos"
            :puede-configurar="expediente.puedeConfigurar"
            :documentos="expediente.documentos"
            :puede-administrar="expediente.puedeAdministrar"
            :puede-descargar="expediente.puedeDescargar"
            :puede-ver-eliminados="expediente.puedeVerEliminados"
            :filtro-estado="expediente.filtroEstado"
        >
            <template #inicio>
                <PestanasPerfil v-model="seccion" :pestanas="pestanas" />
            </template>
        </ExpedienteExplorer>

        <template v-else>
            <div class="flex">
                <PestanasPerfil v-model="seccion" :pestanas="pestanas" />
            </div>

            <div
                v-if="seccion === 'datos'"
                class="rounded-xl border p-4 sm:p-6"
            >
                <DatosColaborador
                    :colaborador="colaborador"
                    :puede-editar="puedeEditar"
                    :puede-cambiar-empresa="puedeCambiarEmpresa"
                    :edicion="edicion"
                    @cambiar-empresa="modalEmpresa = true"
                    @cambiar-servicio="modalServicio = true"
                >
                    <CuentaAccesoPanel
                        v-if="cuenta"
                        :colaborador-id="colaborador.id"
                        :usuario="cuenta.usuario"
                        :puede-administrar="cuenta.puede_administrar"
                    />
                </DatosColaborador>
            </div>

            <CustodiaPanel
                v-else-if="seccion === 'activos'"
                :colaborador-id="colaborador.id"
                :pendientes="custodia.pendientes"
                :incidencias="custodia.incidencias"
                :puede-reportar="puedeReportarIncidenciaCustodia"
                :puede-ver-entregas="puedeVerEntregas"
            />

            <div v-else class="rounded-xl border p-4 sm:p-6">
                <div class="grid grid-cols-2 gap-3 sm:flex">
                    <component
                        :is="o.enlace ? Link : 'div'"
                        v-for="o in operaciones"
                        :key="o.ruta"
                        :href="
                            o.enlace
                                ? `/${o.ruta}?colaborador_id=${colaborador.id}`
                                : undefined
                        "
                        :class="[
                            'group flex items-center gap-3.5 rounded-2xl border p-3 text-sm sm:min-w-44',
                            o.enlace &&
                                'hover:bg-accent focus-visible:ring-ring transition-colors focus-visible:ring-2 focus-visible:outline-none',
                        ]"
                    >
                        <FichaIcono :icono="o.icono" :color="o.color" />
                        <span class="flex-1">
                            <span
                                class="block text-lg leading-tight font-semibold tabular-nums"
                                >{{ o.total }}</span
                            >
                            <span class="text-muted-foreground">{{
                                o.nombre
                            }}</span>
                        </span>
                        <ArrowUpRight
                            v-if="o.enlace"
                            class="text-muted-foreground size-4 self-start transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                        />
                    </component>
                </div>
                <ul
                    v-if="historicoPorEmpresa && historicoPorEmpresa.length > 1"
                    class="text-muted-foreground mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm"
                >
                    <li v-for="h in historicoPorEmpresa" :key="h.empresa_id">
                        <span class="text-foreground font-medium">{{
                            h.empresa
                        }}</span
                        >: {{ h.entregas }} entregas,
                        {{ h.devoluciones }} devoluciones
                    </li>
                </ul>
                <div v-if="puedeVerHistorico" class="mt-8">
                    <LineaLaboral v-if="periodos" :periodos="periodos" />
                    <div
                        v-else
                        class="animate-pulse space-y-3"
                        role="status"
                        aria-label="Cargando historial"
                    >
                        <div class="bg-muted h-4 w-48 rounded" />
                        <div class="bg-muted h-4 w-72 rounded" />
                        <div class="bg-muted h-4 w-60 rounded" />
                    </div>
                </div>
            </div>
        </template>

        <Dialog v-model:open="modalEstado">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>¿Eliminar este colaborador?</DialogTitle>
                    <DialogDescription>
                        Esta acción lo retirará de los listados y nuevas
                        operaciones. Su historial de entregas, acuses y
                        expediente digital no se modifican, y podrás restaurarlo
                        cuando quieras.
                    </DialogDescription>
                </DialogHeader>
                <CustodiaPendienteBaja
                    v-if="modalEstado"
                    :colaborador-id="colaborador.id"
                    @estado="(v) => (estadoCustodiaBaja = v)"
                />
                <DialogFooter>
                    <Button
                        variant="ghost"
                        :disabled="procesandoEstado"
                        @click="modalEstado = false"
                    >
                        Cancelar
                    </Button>
                    <Button
                        variant="destructive"
                        :disabled="
                            procesandoEstado || estadoCustodiaBaja !== 'libre'
                        "
                        @click="confirmarEliminar"
                    >
                        Eliminar
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <CambiarFotoDialog
            v-model:open="modalFoto"
            :colaborador-id="colaborador.id"
            :foto-actual-url="colaborador.foto_url"
        />

        <DialogCambiarServicio
            v-model:open="modalServicio"
            :colaborador-id="colaborador.id"
            :empresa-id="colaborador.empresa_id"
            :servicio-actual="colaborador.servicio_actual"
            :puede-registrar-devoluciones="puedeRegistrarDevoluciones"
        />

        <CambiarEmpresaDialog
            v-if="puedeCambiarEmpresa"
            v-model:open="modalEmpresa"
            :colaborador-id="colaborador.id"
            :empresa-actual-id="colaborador.empresa_id"
            :empresa-actual-nombre="colaborador.empresa_nombre"
            :sucursal-actual="colaborador.sucursal?.nombre ?? null"
            :area-actual="colaborador.area_actual?.nombre ?? colaborador.area"
        />
    </div>
</template>
