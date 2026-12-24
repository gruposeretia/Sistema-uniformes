<script setup lang="ts">
import {
    Camera,
    Check,
    ExternalLink,
    FileText,
    Files,
    Loader2,
    Plus,
    Trash2,
    TriangleAlert,
} from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BarraSubida from '@/components/colaboradores/expediente/BarraSubida.vue';
import CamaraDocumento from '@/components/colaboradores/expediente/CamaraDocumento.vue';
import CarpetaFisica from '@/components/colaboradores/expediente/CarpetaFisica.vue';
import HojaIlustrada from '@/components/colaboradores/expediente/HojaIlustrada.vue';
import LienzoImagen from '@/components/colaboradores/expediente/LienzoImagen.vue';
import PanelLateral from '@/components/colaboradores/expediente/PanelLateral.vue';
import SelectorTipo from '@/components/colaboradores/expediente/SelectorTipo.vue';
import { Button } from '@/components/ui/button';
import { useHayCamara } from '@/composables/camara/useHayCamara';
import type {
    ArchivoLote,
    LoteExpediente,
} from '@/composables/useLoteExpediente';
import { estiloDocumento } from '@/lib/estilosExpediente';
import { ACCEPT_EXPEDIENTE } from '@/lib/expediente';
import type { Documento, TipoDocumento } from '@/lib/expediente';
import { cn } from '@/lib/utils';

/**
 * Subir todo de golpe: se ve cada archivo, se toca qué documento es y pasa solo
 * al siguiente.
 */
const props = defineProps<{
    lote: LoteExpediente;
    tipos: TipoDocumento[];
    documentos: Documento[];
}>();
const emit = defineEmits<{ guardado: []; cerrar: [] }>();

const hayCamara = useHayCamara();
const fotografiando = ref(false);
const tomadas = ref(0);

const actual = computed(() => props.lote.actual);
const total = computed(() => props.lote.archivos.length);
const listos = computed(() => props.lote.listos.length);
const faltan = computed(
    () =>
        props.lote.archivos.filter((a) => a.tipoId === null && !a.invalido)
            .length,
);

/** Lo entregado más lo que ya se eligió en este lote, para palomearlo. */
const elegidos = computed(() =>
    props.lote.archivos.flatMap((a) =>
        a.tipoId !== null && a.id !== props.lote.actualId ? [a.tipoId] : [],
    ),
);

const tipoActual = computed({
    get: () => actual.value?.tipoId ?? null,
    set: (id) => {
        if (actual.value) actual.value.tipoId = id;
    },
});

function claveDe(archivo: ArchivoLote): string | null {
    return props.tipos.find((t) => t.id === archivo.tipoId)?.clave ?? null;
}

function esImagen(archivo: ArchivoLote): boolean {
    return archivo.archivo.type.startsWith('image/');
}

function extension(archivo: ArchivoLote): string {
    return archivo.archivo.name.split('.').pop()?.toLowerCase() ?? '';
}

function alElegir(evento: Event): void {
    const campo = evento.target as HTMLInputElement;
    void props.lote.agregar(Array.from(campo.files ?? []));
    campo.value = '';
}

/** Un instante para ver la elección antes de pasar al siguiente. */
let avance: ReturnType<typeof setTimeout> | undefined;
function alClasificar(): void {
    clearTimeout(avance);
    avance = setTimeout(props.lote.siguientePendiente, 280);
}
onBeforeUnmount(() => clearTimeout(avance));

function abrirArchivo(id: number): void {
    clearTimeout(avance);
    props.lote.actualId = id;
}

function abrirCamara(): void {
    tomadas.value = 0;
    fotografiando.value = true;
}

function alFotografiar(foto: File): void {
    tomadas.value++;
    void props.lote.agregar([foto]);
}

watch(
    () => props.lote.actualId,
    async (id) => {
        await nextTick();
        document
            .getElementById(`lote-${id}`)
            ?.scrollIntoView({ block: 'nearest', inline: 'center' });
    },
);

async function guardar(): Promise<void> {
    clearTimeout(avance);
    const { bien, mal } = await props.lote.guardar();
    if (bien) {
        toast.success(
            bien === 1
                ? 'Se guardó 1 documento.'
                : `Se guardaron ${bien} documentos.`,
        );
        emit('guardado');
    }
    if (mal) {
        toast.error(
            mal === 1
                ? '1 archivo no se pudo subir. El motivo aparece junto al archivo.'
                : `${mal} archivos no se pudieron subir. Toca los marcados en rojo para ver el motivo.`,
            { duration: 10000 },
        );
        const fallido = props.lote.archivos.find((a) => a.error);
        if (fallido) props.lote.actualId = fallido.id;
    }
}

const botonGrande =
    'exp-accion sube focus-within:ring-ring flex h-14 cursor-pointer items-center justify-center gap-2.5 rounded-full px-7 font-medium focus-within:ring-2 focus-within:ring-offset-2';
const pieza =
    'exp-accion crece bg-muted/70 hover:bg-accent focus-within:ring-ring flex h-24 w-20 shrink-0 cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl text-xs font-medium focus-within:ring-2';
</script>

<template>
    <PanelLateral
        :titulo="
            total && !fotografiando
                ? `${listos} de ${total} clasificados`
                : 'Agregar documentos'
        "
        :ayuda="
            total && !fotografiando
                ? 'Mira cada archivo y toca qué documento es.'
                : null
        "
        amplio
        @cerrar="emit('cerrar')"
    >
        <CamaraDocumento
            v-if="fotografiando"
            :tomadas="tomadas"
            @foto="alFotografiar"
            @cerrar="fotografiando = false"
        />

        <div
            v-else-if="!total && lote.preparando"
            role="status"
            class="flex min-h-96 flex-col items-center justify-center gap-4 text-sm"
        >
            <Loader2 class="size-9 animate-spin" />
            Preparando tus archivos…
        </div>

        <div
            v-else-if="!total"
            class="flex min-h-96 flex-col items-center justify-center gap-8 text-center"
        >
            <CarpetaFisica
                class="[--ancho:11rem]"
                :color="estiloDocumento(null).color"
                :hojas="3"
                abierta
            />
            <div class="grid gap-1">
                <p class="text-lg font-semibold">
                    Sube todos los documentos de una vez
                </p>
                <p class="text-muted-foreground text-sm">
                    Después eliges cuál es cada uno. PDF, imagen, Word, Excel,
                    CSV o TXT, hasta 10 MB.
                </p>
            </div>
            <div class="flex flex-wrap justify-center gap-3">
                <label
                    :class="
                        cn(
                            botonGrande,
                            'bg-primary text-primary-foreground hover:bg-primary-hover',
                        )
                    "
                >
                    <Files class="size-5" /> Elegir archivos
                    <input
                        type="file"
                        multiple
                        class="sr-only"
                        :accept="ACCEPT_EXPEDIENTE"
                        @change="alElegir"
                    />
                </label>
                <button
                    v-if="hayCamara"
                    type="button"
                    :class="
                        cn(
                            botonGrande,
                            'bg-muted hover:bg-accent focus-visible:outline-none',
                        )
                    "
                    @click="abrirCamara"
                >
                    <Camera class="size-5" /> Tomar fotos
                </button>
            </div>
        </div>

        <div v-else class="grid min-w-0 gap-4">
            <div
                class="scrollbar-moderna -mx-1 flex gap-2 overflow-x-auto p-1 pb-2"
            >
                <button
                    v-for="a in lote.archivos"
                    :id="`lote-${a.id}`"
                    :key="a.id"
                    type="button"
                    :aria-current="a.id === lote.actualId"
                    :aria-label="`${a.archivo.name}: ${a.id === lote.subiendoId ? 'subiendo' : (a.error ?? (lote.nombres.get(a.id) || 'sin clasificar'))}`"
                    :class="
                        cn(
                            'group focus-visible:ring-ring flex w-20 shrink-0 flex-col items-center gap-1.5 rounded-xl p-1.5 text-center transition-colors focus-visible:ring-2 focus-visible:outline-none',
                            a.id === lote.actualId
                                ? 'bg-accent'
                                : 'hover:bg-accent/60',
                        )
                    "
                    @click="abrirArchivo(a.id)"
                >
                    <span
                        class="exp-hoja relative block h-14 w-11 rounded-[3px] bg-white"
                    >
                        <img
                            v-if="esImagen(a)"
                            :src="a.url"
                            alt=""
                            class="size-full rounded-[3px] object-cover"
                        />
                        <HojaIlustrada
                            v-else
                            :clave="claveDe(a)"
                            :extension="extension(a)"
                        />
                        <span
                            v-if="a.id === lote.subiendoId"
                            class="absolute inset-0 flex items-center justify-center rounded-[3px] bg-black/45 text-white"
                        >
                            <Loader2 class="size-6 animate-spin" />
                        </span>
                        <TriangleAlert
                            v-else-if="a.error"
                            class="bg-destructive absolute -right-2 -bottom-1.5 size-5 rounded-full p-1 text-white"
                        />
                        <Check
                            v-else-if="a.tipoId !== null"
                            class="exp-sello absolute -right-2 -bottom-1.5 size-5 rounded-full bg-green-700 stroke-3 p-1 text-white"
                        />
                    </span>
                    <span
                        :class="
                            cn(
                                'line-clamp-2 w-full text-[11px] leading-tight',
                                a.tipoId === null && 'text-muted-foreground',
                            )
                        "
                        >{{ lote.nombres.get(a.id) || '¿Qué es?' }}</span
                    >
                </button>
                <span
                    v-if="lote.preparando"
                    role="status"
                    class="text-muted-foreground flex h-24 w-20 shrink-0 flex-col items-center justify-center gap-1.5 text-center text-xs"
                >
                    <Loader2 class="size-5 animate-spin" />
                    Preparando {{ lote.preparando }}
                </span>
                <template v-if="!lote.guardando">
                    <label :class="pieza">
                        <Plus class="size-5" /> Archivos
                        <input
                            type="file"
                            multiple
                            class="sr-only"
                            :accept="ACCEPT_EXPEDIENTE"
                            @change="alElegir"
                        />
                    </label>
                    <button
                        v-if="hayCamara"
                        type="button"
                        :class="cn(pieza, 'focus-visible:outline-none')"
                        @click="abrirCamara"
                    >
                        <Camera class="size-5" /> Foto
                    </button>
                </template>
            </div>

            <div
                v-if="actual"
                class="grid min-w-0 gap-4 @2xl:grid-cols-[minmax(0,1fr)_17rem] @4xl:grid-cols-[minmax(0,1fr)_21rem]"
            >
                <div class="min-w-0">
                    <p
                        v-if="actual.error"
                        role="alert"
                        class="bg-destructive/10 text-destructive flex items-start gap-2 rounded-lg px-3 py-2.5 text-sm font-medium"
                    >
                        <TriangleAlert class="mt-0.5 size-4 shrink-0" />
                        {{ actual.error }}
                    </p>
                    <div
                        class="bg-muted/60 relative h-[42dvh] min-h-64 overflow-hidden rounded-2xl @2xl:h-[56dvh]"
                    >
                        <Transition
                            name="exp-pasar"
                            :style="{ '--sentido': 1 }"
                        >
                            <div :key="actual.id" class="absolute inset-0">
                                <LienzoImagen
                                    v-if="esImagen(actual)"
                                    :src="actual.url"
                                    :alt="actual.archivo.name"
                                />
                                <iframe
                                    v-else-if="extension(actual) === 'pdf'"
                                    :src="`${actual.url}#navpanes=0&view=FitH`"
                                    :title="actual.archivo.name"
                                    class="size-full"
                                />
                                <div
                                    v-else
                                    class="text-muted-foreground flex size-full flex-col items-center justify-center gap-3 p-6 text-center text-sm"
                                >
                                    <FileText class="size-14 stroke-1" />
                                    Este formato no se puede ver aquí.
                                </div>
                            </div>
                        </Transition>
                    </div>
                    <div class="mt-1.5 flex items-center gap-1">
                        <p
                            class="text-muted-foreground min-w-0 flex-1 truncate text-xs"
                        >
                            {{ actual.archivo.name }}
                        </p>
                        <a
                            v-if="
                                esImagen(actual) || extension(actual) === 'pdf'
                            "
                            :href="actual.url"
                            target="_blank"
                            rel="noopener"
                            class="exp-accion crece hover:bg-accent focus-visible:ring-ring flex h-10 items-center gap-1.5 rounded-full px-3 text-sm focus-visible:ring-2 focus-visible:outline-none"
                        >
                            <ExternalLink class="size-4" /> Abrir
                        </a>
                        <button
                            type="button"
                            class="exp-accion crece hover:bg-destructive/10 hover:text-destructive focus-visible:ring-ring flex h-10 items-center gap-1.5 rounded-full px-3 text-sm focus-visible:ring-2 focus-visible:outline-none"
                            :disabled="lote.guardando"
                            @click="lote.quitar(actual.id)"
                        >
                            <Trash2 class="size-4" /> Quitar
                        </button>
                    </div>
                </div>
                <fieldset
                    v-if="!actual.invalido"
                    class="min-w-0"
                    :disabled="lote.guardando"
                >
                    <legend class="mb-1 text-sm font-semibold">
                        ¿Qué documento es?
                    </legend>
                    <SelectorTipo
                        :key="actual.id"
                        v-model="tipoActual"
                        :tipos="tipos"
                        :documentos="documentos"
                        :elegidos="elegidos"
                        completo
                        @elegido="alClasificar"
                    />
                </fieldset>
            </div>

            <div
                class="bg-background sticky -bottom-5 z-10 -mx-5 -mb-5 flex items-center justify-end gap-4 border-t py-3 pr-18 pl-5 max-sm:bottom-0"
            >
                <BarraSubida
                    v-if="lote.guardando"
                    class="min-w-0 flex-1"
                    :avance="lote.avance"
                    :titulo="`Subiendo ${Math.min(lote.intentados + 1, lote.porGuardar)} de ${lote.porGuardar}`"
                    :detalle="
                        lote.restante ?? 'No cierres esta página hasta terminar'
                    "
                />
                <p
                    v-else-if="faltan"
                    class="text-muted-foreground min-w-0 flex-1 text-sm"
                >
                    {{
                        faltan === 1
                            ? 'Falta 1 por clasificar'
                            : `Faltan ${faltan} por clasificar`
                    }}
                </p>
                <Button
                    v-if="!lote.guardando"
                    size="lg"
                    class="tabular-nums"
                    :disabled="!listos || !!lote.preparando"
                    @click="guardar"
                >
                    {{
                        !listos
                            ? 'Guardar'
                            : listos === 1
                              ? 'Guardar 1 documento'
                              : `Guardar ${listos} documentos`
                    }}
                </Button>
            </div>
        </div>
    </PanelLateral>
</template>
