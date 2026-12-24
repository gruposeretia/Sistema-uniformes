<script setup lang="ts">
import { Camera, Check, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, shallowRef, watch } from 'vue';
import BarraSubida from '@/components/colaboradores/expediente/BarraSubida.vue';
import CamaraDocumento from '@/components/colaboradores/expediente/CamaraDocumento.vue';
import CarpetaFisica from '@/components/colaboradores/expediente/CarpetaFisica.vue';
import HojaIlustrada from '@/components/colaboradores/expediente/HojaIlustrada.vue';
import InputError from '@/components/InputError.vue';
import { useHayCamara } from '@/composables/camara/useHayCamara';
import { estiloDocumento } from '@/lib/estilosExpediente';
import { ACCEPT_EXPEDIENTE, errorDeArchivo } from '@/lib/expediente';
import { aligerarFoto } from '@/lib/aligerarFoto';

/**
 * Elegir el archivo y verlo entrar en su carpeta: se asoma al elegirlo, baja
 * conforme avanza la subida y la carpeta se cierra al terminar.
 */
const props = defineProps<{
    id: string;
    /** Qué documento es; `null` si no se ha elegido o es agregado. */
    clave: string | null;
    estado: 'reposo' | 'guardando' | 'listo';
    avance?: number;
    error?: string;
}>();
const archivo = defineModel<File | null>({ required: true });

const hayCamara = useHayCamara();
const fotografiando = ref(false);

function alFotografiar(foto: File): void {
    archivo.value = foto;
    fotografiando.value = false;
}

const encima = ref(false);
const vistaPrevia = shallowRef<string | null>(null);

const color = computed(() => estiloDocumento(props.clave).color);
const esImagen = computed(() => archivo.value?.type.startsWith('image/'));
const extension = computed(
    () => archivo.value?.name.split('.').pop()?.toLowerCase() ?? '',
);
const mensaje = computed(
    () => (archivo.value && errorDeArchivo(archivo.value)) || props.error,
);

function liberar(): void {
    if (vistaPrevia.value) URL.revokeObjectURL(vistaPrevia.value);
    vistaPrevia.value = null;
}

watch(
    archivo,
    (nuevo) => {
        liberar();
        if (nuevo?.type === 'application/pdf' || esImagen.value) {
            vistaPrevia.value = URL.createObjectURL(nuevo as File);
        }
    },
    { immediate: true },
);
onBeforeUnmount(liberar);

const preparando = ref(false);

async function usar(nuevo: File): Promise<void> {
    preparando.value = true;
    archivo.value = await aligerarFoto(nuevo);
    preparando.value = false;
}

function alElegir(evento: Event): void {
    const campo = evento.target as HTMLInputElement;
    if (campo.files?.[0]) void usar(campo.files[0]);
    // Permite volver a elegir el mismo archivo tras quitarlo.
    campo.value = '';
}

function alSoltar(evento: DragEvent): void {
    encima.value = false;
    const nuevo = evento.dataTransfer?.files[0];
    if (nuevo && props.estado === 'reposo') void usar(nuevo);
}
</script>

<template>
    <div class="grid min-w-0 content-start gap-2">
        <CamaraDocumento
            v-if="fotografiando"
            @foto="alFotografiar"
            @cerrar="fotografiando = false"
        />
        <div v-else class="relative">
            <label
                :for="id"
                class="exp-escena bg-muted/60 focus-within:ring-ring relative flex h-80 flex-col items-center justify-end overflow-hidden rounded-2xl pb-14 transition-colors focus-within:ring-2"
                :class="[
                    estado,
                    estado === 'reposo' ? 'cursor-pointer' : 'cursor-progress',
                    encima && 'bg-accent',
                ]"
                :style="{ '--avance': avance ?? 0 }"
                @dragover.prevent="encima = true"
                @dragleave="encima = false"
                @drop.prevent="alSoltar"
            >
                <input
                    :id="id"
                    type="file"
                    class="sr-only"
                    :accept="ACCEPT_EXPEDIENTE"
                    :disabled="estado !== 'reposo'"
                    :aria-invalid="!!mensaje"
                    @change="alElegir"
                />
                <CarpetaFisica :color="color" :hojas="0">
                    <template #dentro>
                        <Transition name="exp-caer">
                            <span
                                v-if="archivo"
                                :key="`${archivo.name}-${archivo.size}`"
                                class="exp-archivo"
                            >
                                <img
                                    v-if="vistaPrevia && esImagen"
                                    :src="vistaPrevia"
                                    alt=""
                                    class="size-full object-cover object-top"
                                />
                                <iframe
                                    v-else-if="vistaPrevia"
                                    :src="`${vistaPrevia}#toolbar=0&navpanes=0&scrollbar=0&view=FitH`"
                                    title="Vista previa del archivo"
                                    tabindex="-1"
                                    class="pointer-events-none h-[400%] w-[400%] origin-top-left scale-25"
                                />
                                <HojaIlustrada
                                    v-else
                                    :clave="clave"
                                    :extension="extension"
                                />
                            </span>
                        </Transition>
                    </template>
                    <span
                        v-if="estado === 'listo'"
                        class="exp-sello absolute inset-0 m-auto flex size-16 items-center justify-center rounded-full bg-white text-green-700"
                    >
                        <Check class="size-9 stroke-3" />
                    </span>
                </CarpetaFisica>
                <span
                    class="absolute inset-x-4 bottom-4 truncate text-center text-sm"
                    role="status"
                >
                    <template v-if="estado === 'listo'">Guardado</template>
                    <template v-else-if="estado === 'guardando'"
                        >Guardando {{ Math.round(avance ?? 0) }}%</template
                    >
                    <template v-else-if="preparando"
                        >Preparando la foto…</template
                    >
                    <template v-else-if="archivo">{{ archivo.name }}</template>
                    <template v-else-if="encima">Suéltalo</template>
                    <template v-else
                        >Arrastra tu archivo o
                        <span class="font-semibold underline underline-offset-4"
                            >búscalo</span
                        ></template
                    >
                </span>
            </label>
            <button
                v-if="archivo && estado === 'reposo'"
                type="button"
                class="exp-accion crece hover:bg-background focus-visible:ring-ring absolute top-2 right-2 flex size-9 items-center justify-center rounded-full focus-visible:ring-2 focus-visible:outline-none"
                aria-label="Quitar archivo"
                title="Quitar archivo"
                @click="archivo = null"
            >
                <X class="size-4" />
            </button>
        </div>
        <button
            v-if="hayCamara && !fotografiando && estado === 'reposo'"
            type="button"
            class="exp-accion crece bg-muted/70 hover:bg-accent focus-visible:ring-ring flex h-12 items-center justify-center gap-2 rounded-full text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
            @click="fotografiando = true"
        >
            <Camera class="size-5" />
            {{ archivo ? 'Tomar otra foto' : 'Tomar foto' }}
        </button>
        <BarraSubida
            v-if="estado === 'guardando'"
            :avance="Math.min(99, avance ?? 0)"
            :titulo="
                (avance ?? 0) < 100
                    ? 'Subiendo archivo'
                    : 'Guardando en el expediente'
            "
            detalle="No cierres esta página hasta terminar"
        />
        <InputError v-else-if="mensaje" :message="mensaje" role="alert" />
        <p v-else class="text-muted-foreground text-center text-xs">
            PDF, imagen, Word, Excel, CSV o TXT, hasta 10 MB
        </p>
    </div>
</template>
