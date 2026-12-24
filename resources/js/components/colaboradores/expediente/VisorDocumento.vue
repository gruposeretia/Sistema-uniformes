<script setup lang="ts">
import {
    ChevronLeft,
    ChevronRight,
    Columns2,
    Download,
    ExternalLink,
    Info,
    Lock,
    MoreHorizontal,
    Pencil,
    RotateCcw,
    Trash2,
    UploadCloud,
    X,
} from '@lucide/vue';
import { computed, shallowRef, watch } from 'vue';
import ContenidoArchivo from '@/components/colaboradores/expediente/ContenidoArchivo.vue';
import VersionesDocumento from '@/components/colaboradores/expediente/VersionesDocumento.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import type { ArchivosExpediente } from '@/composables/useArchivosExpediente';
import { formatoPeso } from '@/lib/expediente';
import type {
    Documento,
    VersionActual,
    VersionHistorial,
} from '@/lib/expediente';
import { fechaHora } from '@/lib/fecha';

const props = defineProps<{
    documento: Documento;
    base: string;
    archivos: ArchivosExpediente;
    puedeAdministrar: boolean;
    puedeDescargar: boolean;
    /** Visor fijado para comparar: sólo muestra, no administra ni navega. */
    fijado?: boolean;
    posicion?: { indice: number; total: number };
    /** 1 si se avanzó en la lista, -1 si se retrocedió: por dónde entra la hoja. */
    sentido?: 1 | -1;
}>();

const emit = defineEmits<{
    mover: [paso: 1 | -1];
    comparar: [];
    cerrar: [];
    nuevaVersion: [];
    editar: [];
    alternarEstado: [];
}>();

const elegida = shallowRef<VersionHistorial | null>(null);

// Otro documento, o una versión recién subida: se vuelve a la vigente.
watch(
    () => [props.documento.id, props.documento.version_actual?.id],
    () => (elegida.value = null),
);

const version = computed<VersionActual | VersionHistorial | null>(
    () => elegida.value ?? props.documento.version_actual,
);
const esAnterior = computed(
    () => version.value?.id !== props.documento.version_actual?.id,
);
const urlVersion = computed(
    () => `${props.base}/${props.documento.id}/versiones/${version.value?.id}`,
);

const datos = computed(() => {
    const v = version.value;
    if (!v) return [];

    return [
        ['Archivo', v.nombre_archivo_original],
        ['Tamaño', formatoPeso(v.peso_bytes)],
        ['Subido por', v.subido_por ?? '—'],
        ['Fecha', fechaHora(v.subido_en, { dateStyle: 'medium' })],
        ...('comentario' in v && v.comentario
            ? [['Comentario', v.comentario]]
            : []),
        ...('hash_sha256' in v ? [['SHA-256', v.hash_sha256]] : []),
    ];
});
</script>

<template>
    <article class="@container/visor flex min-h-0 min-w-0 flex-1 flex-col">
        <header class="flex min-h-14 items-center gap-1 border-b px-2">
            <Button
                v-if="!fijado"
                variant="ghost"
                size="icon"
                class="@lg/mesa:hidden"
                aria-label="Volver a la lista"
                @click="emit('cerrar')"
            >
                <X class="size-5" />
            </Button>

            <div class="min-w-0 flex-1 px-2">
                <h3 class="truncate text-sm font-semibold">
                    {{ documento.nombre }}
                </h3>
                <p
                    v-if="esAnterior && version"
                    class="text-xs text-amber-700 dark:text-amber-400"
                >
                    Versión anterior (v{{ version.version }})
                </p>
            </div>

            <template v-if="posicion && posicion.total > 1">
                <Button
                    variant="ghost"
                    size="icon"
                    class="exp-accion izquierda"
                    aria-label="Documento anterior"
                    title="Documento anterior (↑)"
                    :disabled="posicion.indice === 0"
                    @click="emit('mover', -1)"
                >
                    <ChevronLeft class="size-5" />
                </Button>
                <span
                    class="text-muted-foreground text-xs whitespace-nowrap tabular-nums"
                    >{{ posicion.indice + 1 }} / {{ posicion.total }}</span
                >
                <Button
                    variant="ghost"
                    size="icon"
                    class="exp-accion derecha"
                    aria-label="Documento siguiente"
                    title="Documento siguiente (↓)"
                    :disabled="posicion.indice === posicion.total - 1"
                    @click="emit('mover', 1)"
                >
                    <ChevronRight class="size-5" />
                </Button>
            </template>

            <Popover>
                <PopoverTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="exp-accion crece"
                        aria-label="Datos del documento"
                        title="Datos del documento"
                    >
                        <Info class="size-4.5" />
                    </Button>
                </PopoverTrigger>
                <PopoverContent align="end" class="w-80">
                    <p v-if="documento.descripcion" class="mb-3 text-sm">
                        {{ documento.descripcion }}
                    </p>
                    <dl class="space-y-2 text-sm">
                        <div v-for="[nombre, valor] in datos" :key="nombre">
                            <dt class="text-muted-foreground text-xs">
                                {{ nombre }}
                            </dt>
                            <dd class="break-words">{{ valor }}</dd>
                        </div>
                    </dl>
                </PopoverContent>
            </Popover>

            <template v-if="fijado">
                <Button
                    variant="ghost"
                    size="icon"
                    class="exp-accion crece"
                    aria-label="Dejar de comparar"
                    title="Dejar de comparar"
                    @click="emit('cerrar')"
                >
                    <X class="size-5" />
                </Button>
            </template>
            <template v-else>
                <Button
                    v-if="puedeDescargar && version"
                    variant="ghost"
                    size="icon"
                    class="exp-accion crece hidden @3xl/mesa:inline-flex"
                    aria-label="Comparar con otro documento"
                    title="Comparar con otro documento"
                    @click="emit('comparar')"
                >
                    <Columns2 class="size-4.5" />
                </Button>
                <Button
                    v-if="puedeDescargar && version"
                    variant="ghost"
                    size="icon"
                    class="exp-accion baja"
                    as-child
                >
                    <a
                        :href="`${urlVersion}/descargar`"
                        aria-label="Descargar"
                        title="Descargar"
                        ><Download class="size-4.5"
                    /></a>
                </Button>
                <Button
                    v-if="puedeDescargar && version?.puede_previsualizar"
                    variant="ghost"
                    size="icon"
                    class="exp-accion crece hidden @xl/visor:inline-flex"
                    as-child
                >
                    <a
                        :href="`${urlVersion}/ver`"
                        target="_blank"
                        rel="noopener"
                        aria-label="Abrir en otra pestaña"
                        title="Abrir en otra pestaña"
                        ><ExternalLink class="size-4.5"
                    /></a>
                </Button>
                <template v-if="puedeAdministrar">
                    <Button
                        variant="ghost"
                        size="icon"
                        class="exp-accion sube hidden @xl/visor:inline-flex"
                        aria-label="Subir nueva versión"
                        title="Subir nueva versión"
                        @click="emit('nuevaVersion')"
                    >
                        <UploadCloud class="size-4.5" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="exp-accion crece hidden @xl/visor:inline-flex"
                        aria-label="Editar datos"
                        title="Editar datos"
                        @click="emit('editar')"
                    >
                        <Pencil class="size-4.5" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        :class="[
                            'exp-accion crece hidden @xl/visor:inline-flex',
                            documento.activo &&
                                'hover:bg-destructive/10 hover:text-destructive',
                        ]"
                        :aria-label="
                            documento.activo ? 'Eliminar' : 'Restaurar'
                        "
                        :title="documento.activo ? 'Eliminar' : 'Restaurar'"
                        @click="emit('alternarEstado')"
                    >
                        <component
                            :is="documento.activo ? Trash2 : RotateCcw"
                            class="size-4.5"
                        />
                    </Button>
                </template>
                <DropdownMenu
                    v-if="
                        puedeAdministrar ||
                        (puedeDescargar && version?.puede_previsualizar)
                    "
                >
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="exp-accion crece @xl/visor:hidden"
                            aria-label="Más acciones"
                            title="Más acciones"
                        >
                            <MoreHorizontal class="size-5" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem
                            v-if="
                                puedeDescargar && version?.puede_previsualizar
                            "
                            as-child
                        >
                            <a
                                :href="`${urlVersion}/ver`"
                                target="_blank"
                                rel="noopener"
                                ><ExternalLink class="size-4" /> Abrir en otra
                                pestaña</a
                            >
                        </DropdownMenuItem>
                        <template v-if="puedeAdministrar">
                            <DropdownMenuItem @click="emit('nuevaVersion')">
                                <UploadCloud class="size-4" /> Subir nueva
                                versión
                            </DropdownMenuItem>
                            <DropdownMenuItem @click="emit('editar')">
                                <Pencil class="size-4" /> Editar datos
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                :variant="
                                    documento.activo ? 'destructive' : 'default'
                                "
                                @click="emit('alternarEstado')"
                            >
                                <component
                                    :is="documento.activo ? Trash2 : RotateCcw"
                                    class="size-4"
                                />
                                {{
                                    documento.activo ? 'Eliminar' : 'Restaurar'
                                }}
                            </DropdownMenuItem>
                        </template>
                    </DropdownMenuContent>
                </DropdownMenu>
            </template>
        </header>

        <div
            class="bg-muted/60 relative min-h-0 flex-1 overflow-hidden"
            :style="{ '--sentido': sentido ?? 1 }"
        >
            <Transition v-if="puedeDescargar && version" name="exp-pasar">
                <ContenidoArchivo
                    :key="documento.id"
                    class="absolute inset-0"
                    :documento-id="documento.id"
                    :nombre="documento.nombre"
                    :version="version"
                    :archivos="archivos"
                    :descargar-url="`${urlVersion}/descargar`"
                />
            </Transition>
            <div
                v-else
                class="text-muted-foreground flex size-full flex-col items-center justify-center gap-3 p-6 text-center text-sm"
            >
                <Lock class="size-12 stroke-1" aria-hidden="true" />
                {{
                    version
                        ? 'Tu rol puede ver la lista, pero no abrir los archivos.'
                        : 'Este documento no tiene un archivo disponible.'
                }}
            </div>
        </div>

        <VersionesDocumento
            v-if="documento.total_versiones > 1 && version"
            :documento="documento"
            :base="base"
            :version-id="version.id"
            @elegir="(v) => (elegida = v)"
        />
    </article>
</template>
