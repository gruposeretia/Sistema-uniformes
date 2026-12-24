<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Maximize2, Minimize2, Search, Upload, X } from '@lucide/vue';
import { useEventListener } from '@vueuse/core';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    shallowRef,
    useTemplateRef,
    watch,
} from 'vue';
import CambiarPersona from '@/components/colaboradores/expediente/CambiarPersona.vue';
import CarpetaFisica from '@/components/colaboradores/expediente/CarpetaFisica.vue';
import PanelClasificar from '@/components/colaboradores/expediente/PanelClasificar.vue';
import PanelEditar from '@/components/colaboradores/expediente/PanelEditar.vue';
import ListaDocumentos from '@/components/colaboradores/expediente/ListaDocumentos.vue';
import PanelVersion from '@/components/colaboradores/expediente/PanelVersion.vue';
import PanelSubir from '@/components/colaboradores/expediente/PanelSubir.vue';
import VisorDocumento from '@/components/colaboradores/expediente/VisorDocumento.vue';
import { Button } from '@/components/ui/button';
import { useArchivosExpediente } from '@/composables/useArchivosExpediente';
import { useLoteExpediente } from '@/composables/useLoteExpediente';
import { estiloDocumento } from '@/lib/estilosExpediente';
import { armarRenglones, avance, terminosDe } from '@/lib/expediente';
import type {
    ColaboradorMini,
    Documento,
    TipoDocumento,
} from '@/lib/expediente';
import { cn } from '@/lib/utils';
import '../../../css/expediente.css';

/**
 * Mesa de trabajo del expediente: la documentación que se pide y el documento
 * abierto en la misma pantalla. Pasar de un documento a otro es un clic (o ↑ ↓), sin
 * diálogos intermedios.
 */
const props = defineProps<{
    colaborador: ColaboradorMini;
    tipos: TipoDocumento[];
    documentos: Documento[];
    puedeAdministrar: boolean;
    puedeDescargar: boolean;
    /** Cambiar o quitar documentos de la lista (afecta a todos). */
    puedeConfigurar: boolean;
    /** Sólo quien puede administrar el expediente puede ver documentos eliminados. */
    puedeVerEliminados?: boolean;
    /** Filtro de estado aplicado por el backend: 'activos' | 'eliminados' | 'todos'. */
    filtroEstado?: string;
}>();

const base = `/colaboradores/${props.colaborador.id}/expediente`;
const archivos = useArchivosExpediente(base);

// --- Qué se lista ---
const buscar = ref('');
const soloFaltantes = ref(false);

const terminos = computed(() => terminosDe(buscar.value));

const viendoEliminados = computed(
    () => (props.filtroEstado ?? 'activos') !== 'activos',
);

/** En la papelera sólo se ve lo eliminado: ahí nada "falta". */
const pedidos = computed(() =>
    viendoEliminados.value
        ? props.tipos.map((t) => ({ ...t, cantidad: 0 }))
        : props.tipos,
);
const progreso = computed(() => avance(pedidos.value, props.documentos));
const renglones = computed(() => {
    const todos = armarRenglones(
        pedidos.value,
        props.documentos,
        terminos.value,
    );

    return soloFaltantes.value && !viendoEliminados.value
        ? todos.filter((r) => r.faltan > 0)
        : todos;
});
const visibles = computed(() => renglones.value.flatMap((r) => r.documentos));

function claveDe(documento: Documento | null): string | null {
    return props.tipos.find((t) => t.id === documento?.tipo_id)?.clave ?? null;
}

function alternarEliminados(): void {
    router.reload({
        data: { estado: viendoEliminados.value ? 'activos' : 'eliminados' },
    });
}

// --- Qué documento está abierto ---
const seleccionadoId = ref<number | null>(null);
const comparadoId = ref<number | null>(null);
/** Donde no caben juntos, el documento toma el lugar de la lista. */
const visorMovil = ref(false);

/** Hacia dónde se movió la selección: por ahí entra el documento. */
const sentido = ref<1 | -1>(1);

const seleccionado = computed(
    () => props.documentos.find((d) => d.id === seleccionadoId.value) ?? null,
);
const comparado = computed(
    () => props.documentos.find((d) => d.id === comparadoId.value) ?? null,
);
const indice = computed(() =>
    visibles.value.findIndex((d) => d.id === seleccionadoId.value),
);

const mesa = useTemplateRef<HTMLElement>('mesa');

/** ¿Caben la lista y el documento lado a lado? (igual que `@lg` en la vista) */
function cabenJuntos(): boolean {
    return (mesa.value?.clientWidth ?? 0) >= 512;
}

/** Qué ocupa el lugar del visor, si no es el documento. */
const panel = ref<'subir' | 'clasificar' | 'version' | 'editar' | null>(null);

// En el teléfono el documento toma el lugar de la lista: se muestra desde
// arriba y, al volver, la lista regresa a donde estaba.
watch(
    () => panel.value !== null || visorMovil.value,
    async (abierto) => {
        if (cabenJuntos()) return;
        await nextTick();
        const destino = abierto
            ? mesa.value?.querySelector('[data-mesa]')
            : mesa.value?.querySelector('[aria-current="true"]');
        destino?.scrollIntoView({ block: abierto ? 'start' : 'center' });
    },
);

function elegir(id: number): void {
    const destino = visibles.value.findIndex((d) => d.id === id);
    sentido.value = destino < indice.value ? -1 : 1;
    seleccionadoId.value = id;
    visorMovil.value = true;
    panel.value = null;
}

function mover(paso: 1 | -1): void {
    const destino =
        visibles.value[indice.value === -1 ? 0 : indice.value + paso];
    if (!destino) return;
    sentido.value = paso;
    seleccionadoId.value = destino.id;
    panel.value = null;
}

function comparar(): void {
    comparadoId.value = seleccionadoId.value;
    // Se fija el actual y se abre el vecino: ya hay dos cosas que comparar.
    const vecino =
        visibles.value[indice.value + 1] ?? visibles.value[indice.value - 1];
    if (vecino) seleccionadoId.value = vecino.id;
}

// El documento abierto siempre está en la lista visible.
watch(visibles, (lista) => {
    if (lista.some((d) => d.id === seleccionadoId.value)) return;
    seleccionadoId.value = cabenJuntos() ? (lista[0]?.id ?? null) : null;
    // Versión y edición son del documento que se acaba de ir.
    if (panel.value === 'version' || panel.value === 'editar') {
        panel.value = null;
    }
    visorMovil.value = false;
});

onMounted(() => {
    if (cabenJuntos()) seleccionadoId.value = visibles.value[0]?.id ?? null;
});

// Deja listos los vecinos cuando el usuario se detiene en un documento.
watch(seleccionadoId, (_id, _previo, alLimpiar) => {
    const espera = setTimeout(() => {
        if (!props.puedeDescargar || indice.value === -1) return;
        for (const paso of [1, -1]) {
            const vecino = visibles.value[indice.value + paso];
            if (vecino) archivos.precargar(vecino.id, vecino.version_actual);
        }
    }, 300);
    alLimpiar(() => clearTimeout(espera));
});

// --- Teclado y pantalla completa ---
const campoBusqueda = useTemplateRef<HTMLInputElement>('campoBusqueda');
const ampliada = ref(false);

function hayDialogo(): boolean {
    return document.querySelector('[role="dialog"], [role="menu"]') !== null;
}

useEventListener('keydown', (evento: KeyboardEvent) => {
    if (evento.defaultPrevented || hayDialogo()) return;

    const destino = evento.target as HTMLElement;
    const escribiendo =
        destino.isContentEditable ||
        ['INPUT', 'TEXTAREA', 'SELECT'].includes(destino.tagName);
    const atajo =
        (evento.key === '/' && !escribiendo) ||
        (evento.key.toLowerCase() === 'k' &&
            (evento.ctrlKey || evento.metaKey));

    if (atajo) {
        evento.preventDefault();
        campoBusqueda.value?.focus();
        campoBusqueda.value?.select();
    } else if (evento.key === 'Escape' && !escribiendo) {
        if (panel.value) panel.value = null;
        else ampliada.value = false;
    }
});

function alEscaparBusqueda(): void {
    if (buscar.value) buscar.value = '';
    else campoBusqueda.value?.blur();
}

// --- Subir ---
/** Cada apertura arranca un formulario limpio. */
const claveSubida = ref(0);
const inicialSubida = shallowRef<{
    tipo: TipoDocumento;
    archivo: File | null;
} | null>(null);
const activos = computed(() => props.tipos.filter((t) => t.activo));
const lote = useLoteExpediente(
    base,
    () => activos.value,
    () => props.documentos,
);
const arrastrando = ref(false);
let idsPrevios = new Set<number>();

function abrirSubir(
    tipo: TipoDocumento | null = null,
    archivosSoltados: File[] = [],
): void {
    arrastrando.value = false;
    idsPrevios = new Set(props.documentos.map((d) => d.id));
    // Sin saber cuál es, o con varios a la vez, se clasifican uno por uno.
    if (!tipo || archivosSoltados.length > 1) {
        void lote.agregar(archivosSoltados, tipo?.id);
        panel.value = 'clasificar';

        return;
    }
    inicialSubida.value = { tipo, archivo: archivosSoltados[0] ?? null };
    claveSubida.value++;
    panel.value = 'subir';
}

async function alSubir(): Promise<void> {
    await nextTick();
    const nuevo = props.documentos.find((d) => !idsPrevios.has(d.id));
    idsPrevios = new Set(props.documentos.map((d) => d.id));
    if (!nuevo) return;

    buscar.value = '';
    soloFaltantes.value = false;
    seleccionadoId.value = nuevo.id;
}

function alGuardarLote(): void {
    router.reload({
        onSuccess: () => {
            void alSubir();
            if (!lote.archivos.length) panel.value = null;
        },
    });
}

function traeArchivos(evento: DragEvent): boolean {
    return (
        props.puedeAdministrar &&
        (evento.dataTransfer?.types.includes('Files') ?? false)
    );
}

function alArrastrar(evento: DragEvent): void {
    if (!traeArchivos(evento)) return;
    evento.preventDefault();
    arrastrando.value = true;
}

function alSalirArrastre(evento: DragEvent): void {
    const mesa = evento.currentTarget as HTMLElement;
    if (!mesa.contains(evento.relatedTarget as Node | null)) {
        arrastrando.value = false;
    }
}

function alSoltar(evento: DragEvent): void {
    if (!traeArchivos(evento)) return;
    // Ya lo recibió la carpeta del panel abierto.
    if (evento.defaultPrevented) {
        arrastrando.value = false;

        return;
    }
    evento.preventDefault();
    abrirSubir(null, Array.from(evento.dataTransfer?.files ?? []));
}

// --- Versión, edición y estado del documento abierto ---
/** Recién eliminado: se puede deshacer unos segundos, sin preguntar antes. */
const eliminado = shallowRef<Documento | null>(null);
let olvido: ReturnType<typeof setTimeout> | undefined;
onBeforeUnmount(() => clearTimeout(olvido));

function alternarEstado(documento: Documento): void {
    clearTimeout(olvido);
    router.post(
        `${base}/${documento.id}/estado`,
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                eliminado.value = documento.activo ? documento : null;
                olvido = setTimeout(() => (eliminado.value = null), 8000);
            },
        },
    );
}

function deshacerEliminado(): void {
    if (eliminado.value) {
        alternarEstado({ ...eliminado.value, activo: false });
    }
}

const botonBarra =
    'exp-accion focus-visible:ring-ring hover:bg-accent flex size-11 shrink-0 items-center justify-center rounded-full focus-visible:ring-2 focus-visible:outline-none';
</script>

<template>
    <div
        ref="mesa"
        :class="
            cn(
                '@container/mesa relative flex flex-col',
                ampliada
                    ? 'bg-background fixed inset-0 z-40 p-3'
                    : 'sm:h-[calc(100dvh-var(--resta,9.5rem))] sm:min-h-[560px]',
            )
        "
        @dragover="alArrastrar"
        @dragleave="alSalirArrastre"
        @drop="alSoltar"
    >
        <div
            class="mb-3 flex flex-wrap items-center gap-2 @min-[68rem]:flex-nowrap"
        >
            <slot name="inicio">
                <div class="w-full min-w-0 lg:w-auto">
                    <CambiarPersona :colaborador="colaborador" />
                </div>
            </slot>
            <label
                class="bg-muted/70 focus-within:bg-background focus-within:ring-primary flex h-11 min-w-0 flex-1 basis-full cursor-text items-center gap-3 rounded-full px-4 transition-shadow focus-within:ring-2 sm:min-w-48 sm:basis-0"
            >
                <Search class="text-muted-foreground size-5 shrink-0" />
                <input
                    ref="campoBusqueda"
                    v-model="buscar"
                    type="text"
                    autocomplete="off"
                    aria-label="Buscar en el expediente"
                    placeholder="Buscar en el expediente"
                    class="min-w-0 flex-1 bg-transparent text-base outline-none"
                    @keydown.down.prevent="mover(1)"
                    @keydown.up.prevent="mover(-1)"
                    @keydown.enter.prevent="visorMovil = !!seleccionado"
                    @keydown.esc.prevent="alEscaparBusqueda"
                />
                <button
                    v-if="buscar"
                    type="button"
                    class="hover:bg-accent focus-visible:ring-ring -mr-2 flex size-8 items-center justify-center rounded-lg focus-visible:ring-2 focus-visible:outline-none"
                    aria-label="Limpiar búsqueda"
                    @click="buscar = ''"
                >
                    <X class="size-4" />
                </button>
                <kbd
                    v-else
                    class="text-muted-foreground bg-background hidden rounded-md border px-2 py-0.5 font-sans text-xs lg:block"
                    title="Pulsa / para buscar"
                    >/</kbd
                >
            </label>
            <div class="flex w-full items-center gap-1 sm:w-auto">
                <button
                    v-if="progreso.total && !viendoEliminados"
                    type="button"
                    :aria-pressed="soloFaltantes"
                    :title="
                        soloFaltantes ? 'Ver todo' : 'Ver sólo lo que falta'
                    "
                    :class="
                        cn(
                            'focus-visible:ring-ring flex h-11 items-center gap-2.5 rounded-full py-1 pr-4 pl-1.5 text-sm transition-colors focus-visible:ring-2 focus-visible:outline-none active:scale-95',
                            soloFaltantes
                                ? 'bg-accent font-medium'
                                : 'hover:bg-accent',
                        )
                    "
                    @click="soloFaltantes = !soloFaltantes"
                >
                    <svg
                        viewBox="0 0 36 36"
                        class="size-8 -rotate-90"
                        fill="none"
                        stroke-width="4"
                        aria-hidden="true"
                    >
                        <circle
                            cx="18"
                            cy="18"
                            r="15"
                            class="stroke-muted-foreground/20"
                        />
                        <circle
                            cx="18"
                            cy="18"
                            r="15"
                            pathLength="100"
                            stroke-linecap="round"
                            :stroke-dasharray="`${progreso.completos ? (progreso.completos / progreso.total) * 100 : 0} 100`"
                            :class="
                                cn(
                                    'transition-[stroke-dasharray] duration-700 motion-reduce:transition-none',
                                    progreso.completos
                                        ? 'stroke-green-600'
                                        : 'stroke-transparent',
                                )
                            "
                        />
                    </svg>
                    <span class="whitespace-nowrap tabular-nums">
                        {{
                            progreso.completos === progreso.total
                                ? 'Completo'
                                : soloFaltantes
                                  ? `Faltan ${progreso.total - progreso.completos}`
                                  : `${progreso.completos} de ${progreso.total}`
                        }}
                    </span>
                </button>
                <button
                    v-if="puedeVerEliminados"
                    type="button"
                    :class="
                        cn(
                            botonBarra,
                            'exp-bote',
                            viendoEliminados &&
                                'bg-destructive/10 text-destructive hover:bg-destructive/20',
                        )
                    "
                    :aria-pressed="viendoEliminados"
                    aria-label="Ver documentos eliminados"
                    title="Papelera"
                    @click="alternarEliminados"
                >
                    <svg
                        viewBox="0 0 24 24"
                        class="size-5 overflow-visible"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <g class="tapa-bote">
                            <path d="M4 6h16M9 6V4.5h6V6" />
                        </g>
                        <path d="M6 9l1 11h10l1-11M10 12.5v4M14 12.5v4" />
                    </svg>
                </button>
                <button
                    type="button"
                    :class="cn(botonBarra, 'crece hidden lg:flex')"
                    :aria-pressed="ampliada"
                    :aria-label="
                        ampliada ? 'Salir de pantalla completa' : 'Ampliar'
                    "
                    :title="ampliada ? 'Reducir (Esc)' : 'Ampliar'"
                    @click="ampliada = !ampliada"
                >
                    <component
                        :is="ampliada ? Minimize2 : Maximize2"
                        class="size-4.5"
                    />
                </button>
                <button
                    v-if="puedeAdministrar"
                    type="button"
                    class="exp-accion sube bg-primary text-primary-foreground hover:bg-primary-hover focus-visible:ring-ring ml-auto flex h-11 items-center gap-2 rounded-full px-5 text-sm font-medium focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none sm:ml-1"
                    @click="abrirSubir()"
                >
                    <Upload class="size-4.5" />
                    {{
                        lote.archivos.length && panel !== 'clasificar'
                            ? `Continuar (${lote.archivos.length})`
                            : 'Agregar'
                    }}
                </button>
            </div>
        </div>

        <div
            data-mesa
            class="flex min-h-0 flex-1 scroll-mt-4 flex-col overflow-hidden rounded-xl border"
        >
            <div
                v-if="!renglones.length && !panel"
                class="flex min-h-80 flex-1 flex-col items-center justify-center gap-4 p-6 text-center"
            >
                <CarpetaFisica
                    class="[--ancho:9rem]"
                    :color="estiloDocumento(null).color"
                    :hojas="0"
                    abierta
                />
                <p class="max-w-sm text-sm" role="status">
                    <template v-if="terminos.length"
                        >Ningún documento coincide con «{{
                            buscar.trim()
                        }}».</template
                    >
                    <template v-else-if="viendoEliminados"
                        >No hay documentos eliminados.</template
                    >
                    <template v-else-if="soloFaltantes"
                        >No falta ningún documento.</template
                    >
                    <template v-else>Este expediente está vacío.</template>
                </p>
                <Button
                    v-if="terminos.length"
                    variant="outline"
                    @click="
                        buscar = '';
                        soloFaltantes = false;
                    "
                    >Ver toda la lista</Button
                >
                <Button
                    v-else-if="soloFaltantes"
                    variant="outline"
                    @click="soloFaltantes = false"
                    >Ver toda la lista</Button
                >
            </div>

            <div
                v-else
                :class="
                    cn(
                        'flex min-h-0 flex-1',
                        (panel || visorMovil) && 'max-sm:min-h-[80dvh]',
                    )
                "
            >
                <ListaDocumentos
                    :class="
                        cn(
                            '@lg:max-w-56 @lg:border-r @3xl:max-w-72 @5xl:max-w-88',
                            comparado && !panel && '@5xl:max-w-64',
                            (panel || visorMovil) && '@max-lg:hidden',
                        )
                    "
                    :renglones="renglones"
                    :seleccionado-id="
                        panel === 'subir' || panel === 'clasificar'
                            ? null
                            : seleccionadoId
                    "
                    :comparado-id="comparadoId"
                    :subiendo-tipo-id="
                        panel === 'subir'
                            ? (inicialSubida?.tipo.id ?? null)
                            : null
                    "
                    :terminos="terminos"
                    :base="base"
                    :puede-descargar="puedeDescargar"
                    :puede-administrar="puedeAdministrar && !viendoEliminados"
                    :puede-configurar="puedeConfigurar"
                    @subir="abrirSubir"
                    @elegir="elegir"
                    @mover="mover"
                />
                <PanelSubir
                    v-if="panel === 'subir' && inicialSubida"
                    :key="claveSubida"
                    :base="base"
                    :tipo="inicialSubida.tipo"
                    :documentos="documentos"
                    :archivo="inicialSubida.archivo"
                    @subido="alSubir"
                    @cerrar="panel = null"
                />
                <PanelClasificar
                    v-else-if="panel === 'clasificar'"
                    :lote="lote"
                    :tipos="activos"
                    :documentos="documentos"
                    @guardado="alGuardarLote"
                    @cerrar="panel = null"
                />
                <PanelVersion
                    v-else-if="panel === 'version' && seleccionado"
                    :key="`version-${seleccionado.id}`"
                    :base="base"
                    :documento="seleccionado"
                    :clave="claveDe(seleccionado)"
                    @cerrar="panel = null"
                />
                <PanelEditar
                    v-else-if="panel === 'editar' && seleccionado"
                    :key="`editar-${seleccionado.id}`"
                    :base="base"
                    :documento="seleccionado"
                    :tipos="tipos"
                    :documentos="documentos"
                    @cerrar="panel = null"
                />
                <div
                    v-else-if="seleccionado"
                    :class="
                        cn(
                            'flex min-w-0 flex-1 @3xl:divide-x',
                            !visorMovil && '@max-lg:hidden',
                        )
                    "
                >
                    <VisorDocumento
                        :documento="seleccionado"
                        :base="base"
                        :archivos="archivos"
                        :puede-administrar="puedeAdministrar"
                        :puede-descargar="puedeDescargar"
                        :posicion="{ indice, total: visibles.length }"
                        :sentido="sentido"
                        @mover="mover"
                        @comparar="comparar"
                        @cerrar="visorMovil = false"
                        @nueva-version="panel = 'version'"
                        @editar="panel = 'editar'"
                        @alternar-estado="alternarEstado(seleccionado)"
                    />
                    <VisorDocumento
                        v-if="comparado"
                        class="@max-3xl:hidden"
                        :documento="comparado"
                        :base="base"
                        :archivos="archivos"
                        :puede-administrar="false"
                        :puede-descargar="puedeDescargar"
                        fijado
                        @cerrar="comparadoId = null"
                    />
                </div>
                <div
                    v-else
                    class="bg-muted/60 flex min-w-0 flex-1 flex-col items-center justify-center gap-5 p-6 text-center @max-lg:hidden"
                >
                    <CarpetaFisica
                        class="[--ancho:9rem]"
                        :color="estiloDocumento(null).color"
                        :hojas="0"
                        abierta
                    />
                    <p class="text-muted-foreground max-w-xs text-sm">
                        {{
                            puedeAdministrar
                                ? 'Toca un documento de la lista para subirlo, o suelta aquí el archivo.'
                                : 'Todavía no hay documentos entregados.'
                        }}
                    </p>
                </div>
            </div>
        </div>

        <Transition name="exp-aviso">
            <div
                v-if="eliminado"
                class="bg-foreground text-background absolute inset-x-4 bottom-20 z-20 mx-auto flex w-fit max-w-full items-center gap-3 rounded-full py-1.5 pr-1.5 pl-5 text-sm shadow-lg"
                role="status"
            >
                <span class="truncate"
                    >Eliminaste «{{ eliminado.nombre }}»</span
                >
                <button
                    type="button"
                    class="exp-accion bg-background/15 hover:bg-background/25 focus-visible:ring-background h-9 shrink-0 rounded-full px-4 font-semibold focus-visible:ring-2 focus-visible:outline-none"
                    @click="deshacerEliminado"
                >
                    Deshacer
                </button>
            </div>
        </Transition>

        <div
            v-if="arrastrando"
            class="bg-background/90 pointer-events-none absolute inset-x-0 top-16 bottom-0 z-30 flex flex-col items-center justify-center gap-6 rounded-xl @5xl:left-88"
        >
            <CarpetaFisica
                class="[--ancho:11rem]"
                :color="estiloDocumento(null).color"
                :hojas="3"
                abierta
            />
            <p class="text-lg font-medium">
                Suelta aquí uno o varios, o uno sobre su lugar en la lista
            </p>
        </div>
    </div>
</template>
