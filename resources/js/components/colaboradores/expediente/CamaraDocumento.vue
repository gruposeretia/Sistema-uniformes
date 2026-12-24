<script setup lang="ts">
import { SwitchCamera, X } from '@lucide/vue';
import { onMounted, ref, shallowRef, useTemplateRef } from 'vue';
import { useCamaraFoto } from '@/composables/useCamaraFoto';
import { LADO_FOTO_DOCUMENTO } from '@/lib/aligerarFoto';

/** Cámara dentro del propio panel. Quien la usa decide si sigue tomando. */
defineProps<{
    /** Fotos tomadas hasta ahora; muestra «Listo» para terminar. */
    tomadas?: number;
}>();
const emit = defineEmits<{ foto: [archivo: File]; cerrar: [] }>();

const {
    estado,
    mensajeError,
    puedeCambiarCamara,
    iniciar,
    cambiarCamara,
    capturar,
} = useCamaraFoto({ ladoMaximo: LADO_FOTO_DOCUMENTO, nombre: 'foto' });

const video = useTemplateRef<HTMLVideoElement>('video');
const disparos = ref(0);
const ocupada = shallowRef(false);

onMounted(() => {
    if (video.value) void iniciar(video.value);
});

async function disparar(): Promise<void> {
    if (ocupada.value) return;
    ocupada.value = true;
    const foto = await capturar();
    ocupada.value = false;
    if (!foto) return;
    disparos.value++;
    emit('foto', foto);
}
</script>

<template>
    <div
        class="relative flex h-[min(34rem,68dvh)] flex-col overflow-hidden rounded-2xl bg-black text-white"
    >
        <video
            ref="video"
            class="min-h-0 w-full flex-1 object-contain"
            playsinline
            muted
        />
        <span
            v-if="disparos"
            :key="disparos"
            class="exp-destello pointer-events-none absolute inset-0 bg-white"
        />
        <p
            v-if="mensajeError || estado === 'iniciando'"
            :role="mensajeError ? 'alert' : 'status'"
            class="absolute inset-x-6 top-1/3 text-center text-sm"
        >
            {{ mensajeError ?? 'Abriendo la cámara…' }}
        </p>
        <div class="grid grid-cols-3 items-center px-4 py-3">
            <button
                type="button"
                class="exp-accion flex h-11 min-w-11 items-center justify-center justify-self-start rounded-full bg-white/15 px-3 text-sm font-medium hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                :aria-label="tomadas ? undefined : 'Cerrar cámara'"
                @click="emit('cerrar')"
            >
                <template v-if="tomadas">Listo ({{ tomadas }})</template>
                <X v-else class="size-5" />
            </button>
            <button
                type="button"
                class="size-16 justify-self-center rounded-full border-4 border-white bg-white bg-clip-content p-1 transition-transform hover:scale-105 focus-visible:ring-4 focus-visible:ring-white/50 focus-visible:outline-none active:scale-90 disabled:opacity-40"
                aria-label="Tomar foto"
                title="Tomar foto"
                :disabled="estado !== 'activa' || ocupada"
                @click="disparar"
            />
            <button
                v-if="puedeCambiarCamara"
                type="button"
                class="exp-accion gira flex size-11 items-center justify-center justify-self-end rounded-full bg-white/15 hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                aria-label="Cambiar de cámara"
                title="Cambiar de cámara"
                @click="cambiarCamara"
            >
                <SwitchCamera class="size-5" />
            </button>
        </div>
    </div>
</template>
