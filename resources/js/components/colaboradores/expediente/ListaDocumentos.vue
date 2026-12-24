<script setup lang="ts">
import { Columns2, Layers, Pencil, Plus } from '@lucide/vue';
import { nextTick, ref, useTemplateRef, watch } from 'vue';
import FormularioTipo from '@/components/colaboradores/expediente/FormularioTipo.vue';
import HojaIlustrada from '@/components/colaboradores/expediente/HojaIlustrada.vue';
import MiniaturaDocumento from '@/components/colaboradores/expediente/MiniaturaDocumento.vue';
import { resaltar } from '@/lib/expediente';
import type { Documento, Renglon, TipoDocumento } from '@/lib/expediente';
import { soloFecha } from '@/lib/fecha';
import { cn } from '@/lib/utils';

/**
 * La documentación que se pide: lo entregado es una hoja que se abre; lo que
 * falta, un hueco donde se sube (clic o soltando el archivo).
 */
const props = defineProps<{
    renglones: Renglon[];
    seleccionadoId: number | null;
    comparadoId: number | null;
    /** Lugar que se está llenando en el panel de al lado. */
    subiendoTipoId: number | null;
    terminos: string[];
    base: string;
    puedeDescargar: boolean;
    puedeAdministrar: boolean;
    puedeConfigurar: boolean;
}>();

const emit = defineEmits<{
    elegir: [id: number];
    mover: [paso: 1 | -1];
    subir: [tipo: TipoDocumento, archivos: File[]];
}>();

/** Documento de la lista que se está cambiando aquí mismo, o uno nuevo. */
const editando = ref<number | 'nuevo' | null>(null);

/** Renglón sobre el que se está arrastrando un archivo. */
const sobre = ref<number | null>(null);

function alSoltar(evento: DragEvent, tipo: TipoDocumento | null): void {
    sobre.value = null;
    if (!props.puedeAdministrar || !tipo?.activo) return;

    // Sólo aquí se detiene: en el resto de la mesa se pregunta cuál es.
    evento.preventDefault();
    evento.stopPropagation();
    emit('subir', tipo, Array.from(evento.dataTransfer?.files ?? []));
}

/** Segunda línea: a qué corresponde, si el nombre no lo dice; si no, la fecha. */
function detalle(d: Documento, tipo: TipoDocumento | null): string {
    return tipo && !d.nombre.startsWith(tipo.nombre)
        ? tipo.nombre
        : soloFecha(d.version_actual?.subido_en);
}

const lista = useTemplateRef<HTMLElement>('lista');

function botonSeleccionado(): HTMLElement | null {
    return lista.value?.querySelector('[aria-current="true"]') ?? null;
}

watch(
    () => props.seleccionadoId,
    async (_id, previo) => {
        // Al abrir, la lista se queda en su primer documento.
        if (previo === null) return;
        await nextTick();
        const contenedor = lista.value;
        const boton = botonSeleccionado();
        if (!contenedor || !boton) return;

        // Desplaza sólo la lista: `scrollIntoView` movería también la página.
        const marco = contenedor.getBoundingClientRect();
        const fila = boton.getBoundingClientRect();
        if (fila.top < marco.top + 8) {
            contenedor.scrollTop -= marco.top + 8 - fila.top;
        } else if (fila.bottom > marco.bottom) {
            contenedor.scrollTop += fila.bottom - marco.bottom + 8;
        }
    },
);

async function alMover(paso: 1 | -1): Promise<void> {
    emit('mover', paso);
    await nextTick();
    botonSeleccionado()?.focus({ preventScroll: true });
}
</script>

<template>
    <div class="flex min-h-0 min-w-0 flex-1 flex-col">
        <div
            ref="lista"
            class="scrollbar-moderna min-h-0 flex-1 overflow-y-auto p-2"
            @keydown.down.prevent="alMover(1)"
            @keydown.up.prevent="alMover(-1)"
        >
            <ul
                v-for="(r, i) in renglones"
                :key="r.tipo?.id ?? 'sin-clasificar'"
                :aria-label="r.tipo?.nombre ?? 'Sin clasificar'"
                :class="
                    cn(
                        'exp-fila relative rounded-lg transition-colors',
                        sobre !== null &&
                            sobre === r.tipo?.id &&
                            'bg-accent ring-primary ring-2',
                    )
                "
                :style="{ '--i': i }"
                @dragover.prevent="sobre = r.tipo?.id ?? null"
                @dragleave="sobre = null"
                @drop="alSoltar($event, r.tipo)"
            >
                <li
                    v-if="!r.tipo"
                    class="text-muted-foreground px-2 pt-4 pb-1 text-xs font-medium"
                >
                    Sin clasificar
                </li>
                <li v-for="d in r.documentos" :key="d.id">
                    <button
                        type="button"
                        :aria-current="d.id === seleccionadoId || undefined"
                        :class="
                            cn(
                                'group focus-visible:ring-ring flex w-full items-center gap-3.5 rounded-lg p-2 text-left transition-colors focus-visible:ring-2 focus-visible:outline-none',
                                d.id === seleccionadoId
                                    ? 'bg-accent'
                                    : 'hover:bg-accent/50',
                                !d.activo && 'opacity-60',
                            )
                        "
                        @click="emit('elegir', d.id)"
                    >
                        <MiniaturaDocumento
                            :documento="d"
                            :clave="r.tipo?.clave ?? null"
                            :base="base"
                            :puede-descargar="puedeDescargar"
                        />
                        <span class="min-w-0 flex-1">
                            <span
                                class="line-clamp-2 text-sm leading-snug font-medium"
                                ><template
                                    v-for="(f, j) in resaltar(
                                        d.nombre,
                                        terminos,
                                    )"
                                    :key="j"
                                    ><mark
                                        v-if="f.coincide"
                                        class="rounded-xs bg-yellow-200 text-inherit dark:bg-yellow-500/40"
                                        >{{ f.texto }}</mark
                                    ><template v-else>{{
                                        f.texto
                                    }}</template></template
                                ></span
                            >
                            <span
                                class="text-muted-foreground block truncate text-xs"
                                >{{ detalle(d, r.tipo) }}</span
                            >
                        </span>
                        <span
                            v-if="d.total_versiones > 1"
                            class="text-muted-foreground flex items-center gap-1 text-xs tabular-nums"
                            :title="`${d.total_versiones} versiones`"
                        >
                            <Layers class="size-3.5" />{{ d.total_versiones }}
                        </span>
                        <Columns2
                            v-if="d.id === comparadoId"
                            class="text-primary size-4 shrink-0"
                            aria-label="En comparación"
                        />
                    </button>
                </li>
                <li v-if="r.tipo && editando === r.tipo.id">
                    <FormularioTipo :tipo="r.tipo" @cerrar="editando = null" />
                </li>
                <li v-else-if="r.faltan && r.tipo">
                    <component
                        :is="puedeAdministrar ? 'button' : 'div'"
                        :type="puedeAdministrar ? 'button' : undefined"
                        :class="
                            cn(
                                'flex w-full items-center gap-3.5 rounded-lg p-2 text-left',
                                subiendoTipoId === r.tipo.id && 'bg-accent',
                                puedeAdministrar &&
                                    'group hover:bg-accent/50 focus-visible:ring-ring transition-colors focus-visible:ring-2 focus-visible:outline-none',
                            )
                        "
                        @click="puedeAdministrar && emit('subir', r.tipo, [])"
                    >
                        <span class="exp-hueco" aria-hidden="true">
                            <HojaIlustrada :clave="r.tipo.clave" />
                            <Plus v-if="puedeAdministrar" class="exp-mas" />
                        </span>
                        <span
                            :class="
                                cn(
                                    'min-w-0 flex-1',
                                    !r.tipo.base && puedeConfigurar && 'pr-9',
                                )
                            "
                        >
                            <span
                                class="text-muted-foreground group-hover:text-foreground line-clamp-2 text-sm leading-snug transition-colors"
                                >{{ r.tipo.nombre }}</span
                            >
                            <span class="text-muted-foreground block text-xs">
                                {{
                                    r.tipo.cantidad > 1
                                        ? `Faltan ${r.faltan} de ${r.tipo.cantidad}`
                                        : 'Falta'
                                }}
                            </span>
                        </span>
                    </component>
                </li>
                <li
                    v-if="
                        r.tipo &&
                        !r.tipo.base &&
                        r.tipo.activo &&
                        puedeConfigurar &&
                        editando !== r.tipo.id
                    "
                    class="absolute right-1 bottom-3"
                >
                    <button
                        type="button"
                        class="exp-accion crece hover:bg-background focus-visible:ring-ring text-muted-foreground flex size-9 items-center justify-center rounded-full focus-visible:ring-2 focus-visible:outline-none"
                        :aria-label="`Cambiar o quitar «${r.tipo.nombre}» de la lista`"
                        title="Cambiar o quitar de la lista"
                        @click="editando = r.tipo.id"
                    >
                        <Pencil class="size-4" />
                    </button>
                </li>
            </ul>
        </div>
        <div v-if="puedeAdministrar && !terminos.length" class="border-t p-2">
            <FormularioTipo
                v-if="editando === 'nuevo'"
                @cerrar="editando = null"
            />
            <button
                v-else
                type="button"
                class="group hover:bg-accent/50 focus-visible:ring-ring flex w-full items-center gap-3.5 rounded-lg p-2 text-left text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:outline-none"
                @click="editando = 'nuevo'"
            >
                <span class="exp-hueco" aria-hidden="true">
                    <Plus class="exp-mas fija" />
                </span>
                Otro
            </button>
        </div>
    </div>
</template>
