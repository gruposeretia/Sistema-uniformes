<script setup lang="ts">
import { RotateCw, ZoomIn, ZoomOut } from '@lucide/vue';
import { useElementSize } from '@vueuse/core';
import { computed, reactive, ref, useTemplateRef, watch } from 'vue';

/** Imagen con acercar, girar y arrastrar (doble clic alterna el zoom). */
const props = defineProps<{ src: string; alt: string }>();

const ESCALA_MAXIMA = 6;

const marco = useTemplateRef<HTMLElement>('marco');
const { width, height } = useElementSize(marco);

const escala = ref(1);
const giro = ref(0);
const desplazo = reactive({ x: 0, y: 0 });
const natural = reactive({ ancho: 0, alto: 0 });
const arrastre = ref<{ x: number; y: number } | null>(null);

function reiniciar(): void {
    escala.value = 1;
    desplazo.x = 0;
    desplazo.y = 0;
}

watch(
    () => props.src,
    () => {
        reiniciar();
        giro.value = 0;
    },
);

// Girada 90°, la imagen debe volver a caber en el marco por el otro lado.
const ajusteGiro = computed(() => {
    if (giro.value % 180 === 0 || !natural.ancho || !width.value) return 1;

    const derecho = Math.min(
        width.value / natural.ancho,
        height.value / natural.alto,
    );
    const girado = Math.min(
        width.value / natural.alto,
        height.value / natural.ancho,
    );

    return girado / derecho;
});

const estilo = computed(() => ({
    transform: `translate(${desplazo.x}px, ${desplazo.y}px) scale(${escala.value * ajusteGiro.value}) rotate(${giro.value}deg)`,
    transition: arrastre.value ? 'none' : undefined,
}));

function acercar(factor: number): void {
    escala.value = Math.min(ESCALA_MAXIMA, Math.max(1, escala.value * factor));
    if (escala.value === 1) reiniciar();
}

function girar(): void {
    giro.value += 90;
    reiniciar();
}

function alCargar(evento: Event): void {
    const img = evento.target as HTMLImageElement;
    natural.ancho = img.naturalWidth;
    natural.alto = img.naturalHeight;
}

function alPresionar(evento: PointerEvent): void {
    if (escala.value === 1) return;
    arrastre.value = {
        x: evento.clientX - desplazo.x,
        y: evento.clientY - desplazo.y,
    };
    marco.value?.setPointerCapture(evento.pointerId);
}

function alArrastrar(evento: PointerEvent): void {
    if (!arrastre.value) return;
    desplazo.x = evento.clientX - arrastre.value.x;
    desplazo.y = evento.clientY - arrastre.value.y;
}

// Ctrl + rueda (y el gesto de pellizco del trackpad) acerca; la rueda sola
// sigue desplazando la página.
function alGirarRueda(evento: WheelEvent): void {
    if (!evento.ctrlKey && !evento.metaKey) return;
    evento.preventDefault();
    acercar(evento.deltaY < 0 ? 1.15 : 1 / 1.15);
}
</script>

<template>
    <div class="relative size-full overflow-hidden">
        <div
            ref="marco"
            class="absolute inset-4"
            :class="
                escala > 1
                    ? 'cursor-grab touch-none active:cursor-grabbing'
                    : 'cursor-zoom-in'
            "
            @dblclick="escala > 1 ? reiniciar() : acercar(2.5)"
            @pointerdown="alPresionar"
            @pointermove="alArrastrar"
            @pointerup="arrastre = null"
            @pointercancel="arrastre = null"
            @wheel="alGirarRueda"
        >
            <img
                :src="src"
                :alt="alt"
                :style="estilo"
                draggable="false"
                class="size-full object-contain drop-shadow-lg transition-transform duration-150 select-none motion-reduce:transition-none"
                @load="alCargar"
            />
        </div>
        <div
            class="bg-background/90 absolute bottom-3 left-1/2 flex -translate-x-1/2 items-center rounded-full border p-1 shadow-md backdrop-blur-sm"
        >
            <button
                type="button"
                class="boton-lienzo"
                aria-label="Alejar"
                title="Alejar"
                :disabled="escala === 1"
                @click="acercar(1 / 1.5)"
            >
                <ZoomOut class="size-4" />
            </button>
            <button
                type="button"
                class="hover:bg-accent focus-visible:ring-ring h-9 w-14 rounded-full text-xs tabular-nums focus-visible:ring-2 focus-visible:outline-none"
                title="Ajustar a la ventana"
                aria-label="Ajustar a la ventana"
                @click="reiniciar"
            >
                {{ Math.round(escala * 100) }}%
            </button>
            <button
                type="button"
                class="boton-lienzo"
                aria-label="Acercar"
                title="Acercar"
                :disabled="escala === ESCALA_MAXIMA"
                @click="acercar(1.5)"
            >
                <ZoomIn class="size-4" />
            </button>
            <button
                type="button"
                class="boton-lienzo"
                aria-label="Girar"
                title="Girar"
                @click="girar"
            >
                <RotateCw class="size-4" />
            </button>
        </div>
    </div>
</template>

<style scoped>
@reference '../../../../css/app.css';

.boton-lienzo {
    @apply hover:bg-accent focus-visible:ring-ring flex size-9 items-center justify-center rounded-full transition-transform hover:scale-110 focus-visible:ring-2 focus-visible:outline-none active:scale-90 disabled:opacity-35;
}
</style>
