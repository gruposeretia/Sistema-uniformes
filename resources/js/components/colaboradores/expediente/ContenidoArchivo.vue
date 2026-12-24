<script setup lang="ts">
import { Download, FileWarning, Loader2, RefreshCw } from '@lucide/vue';
import { computed, shallowRef, watch } from 'vue';
import LienzoImagen from '@/components/colaboradores/expediente/LienzoImagen.vue';
import { Button } from '@/components/ui/button';
import type {
    ArchivoAbierto,
    ArchivosExpediente,
} from '@/composables/useArchivosExpediente';
import { iconoDocumento } from '@/lib/estilosExpediente';
import type { VersionActual } from '@/lib/expediente';

/** Pinta el archivo de una versión según su formato. */
const props = defineProps<{
    documentoId: number;
    nombre: string;
    version: VersionActual;
    archivos: ArchivosExpediente;
    descargarUrl: string;
}>();

const MAXIMO_FILAS_CSV = 200;

type Contenido = ArchivoAbierto & { versionId: number; texto: string };

const contenido = shallowRef<Contenido | null>(null);
const error = shallowRef<string | null>(null);
const lento = shallowRef(false);
const intento = shallowRef(0);

const esTextual = computed(() => props.version.mime.startsWith('text/'));
const listo = computed(() => contenido.value?.versionId === props.version.id);
const filasCsv = computed(() =>
    props.version.mime === 'text/csv' && contenido.value
        ? contenido.value.texto
              .split(/\r?\n/)
              .filter((l) => l.trim() !== '')
              .slice(0, MAXIMO_FILAS_CSV)
              .map((l) => l.split(','))
        : null,
);

watch(
    [() => props.version.id, intento],
    async (_nuevo, _previo, alLimpiar) => {
        let vigente = true;
        // El indicador sólo aparece si tarda: entre documentos ya precargados
        // no hay parpadeo.
        const espera = setTimeout(() => (lento.value = true), 150);
        alLimpiar(() => {
            vigente = false;
            clearTimeout(espera);
        });

        error.value = null;
        lento.value = false;

        if (!props.version.puede_previsualizar) {
            clearTimeout(espera);

            return;
        }

        const versionId = props.version.id;

        try {
            const archivo = await props.archivos.abrir(
                props.documentoId,
                versionId,
            );
            const texto = esTextual.value ? await archivo.blob.text() : '';
            if (vigente) contenido.value = { ...archivo, versionId, texto };
        } catch (e) {
            if (vigente) {
                error.value =
                    e instanceof Error && !(e instanceof TypeError)
                        ? e.message
                        : 'No hay conexión con el servidor.';
            }
        } finally {
            clearTimeout(espera);
            if (vigente) lento.value = false;
        }
    },
    { immediate: true },
);
</script>

<template>
    <div>
        <div
            v-if="!version.puede_previsualizar"
            class="flex size-full flex-col items-center justify-center gap-4 p-6 text-center"
        >
            <component
                :is="iconoDocumento(version.mime)"
                class="text-muted-foreground size-16 stroke-1"
            />
            <p class="max-w-xs text-sm">
                Los archivos {{ version.extension.toUpperCase() }} se abren en
                su programa.
            </p>
            <Button as-child>
                <a :href="descargarUrl"
                    ><Download class="size-4" /> Descargar</a
                >
            </Button>
        </div>

        <div
            v-else-if="error"
            role="alert"
            class="flex size-full flex-col items-center justify-center gap-4 p-6 text-center"
        >
            <FileWarning
                class="text-muted-foreground size-16 stroke-1"
                aria-hidden="true"
            />
            <p class="text-sm">{{ error }}</p>
            <Button variant="outline" @click="intento++">
                <RefreshCw class="size-4" /> Reintentar
            </Button>
        </div>

        <template v-else-if="listo && contenido">
            <LienzoImagen
                v-if="version.mime.startsWith('image/')"
                :src="contenido.url"
                :alt="nombre"
            />
            <iframe
                v-else-if="version.mime === 'application/pdf'"
                :key="contenido.versionId"
                :src="`${contenido.url}#navpanes=0&view=FitH`"
                :title="nombre"
                class="size-full"
            />
            <div
                v-else-if="filasCsv"
                class="scrollbar-moderna size-full overflow-auto"
            >
                <table class="bg-background w-full text-sm">
                    <tbody>
                        <tr
                            v-for="(fila, i) in filasCsv"
                            :key="i"
                            class="border-b first:font-medium"
                        >
                            <td
                                v-for="(celda, j) in fila"
                                :key="j"
                                class="px-3 py-1.5 whitespace-nowrap"
                            >
                                {{ celda }}
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p
                    v-if="filasCsv.length === MAXIMO_FILAS_CSV"
                    class="text-muted-foreground p-3 text-xs"
                >
                    Se muestran las primeras {{ MAXIMO_FILAS_CSV }} filas.
                </p>
            </div>
            <pre
                v-else
                class="bg-background scrollbar-moderna size-full overflow-auto p-6 text-sm whitespace-pre-wrap"
                >{{ contenido.texto }}</pre>
        </template>

        <div
            v-else-if="lento"
            role="status"
            class="flex size-full items-center justify-center"
        >
            <Loader2 class="text-muted-foreground size-7 animate-spin" />
            <span class="sr-only">Abriendo documento…</span>
        </div>
    </div>
</template>
