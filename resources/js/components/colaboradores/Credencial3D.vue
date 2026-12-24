<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import '../../../css/credencial.css';

/**
 * Credencial con volumen real (canto, dos caras, brillo y sombra). Sigue al
 * mouse, se gira arrastrando y se voltea con un toque o con Enter.
 */
defineProps<{
    nombre: string;
    puesto: string | null;
    empresa: string | null;
    sucursal: string | null;
    numero: string;
    fotoUrl?: string | null;
    activo: boolean;
}>();

/** Capas apiladas que forman el grosor del plástico. */
const CANTO = 9;

const { getInitials } = useInitials();
const escena = ref<HTMLElement | null>(null);
const volteada = ref(false);

// Resorte: `giro` persigue a `meta` y se pasa tantito, como algo que cuelga.
const giro = { x: 0, y: -70, vx: 0, vy: 0 };
const meta = { x: 0, y: 0 };
let cuadro = 0;
let arrastre: { x: number; base: number; movido: boolean } | null = null;
let quieto = false;

const reposo = () => (volteada.value ? 180 : 0);

function pintar(): void {
    const e = escena.value;
    if (!e) return;
    e.style.setProperty('--rx', `${giro.x}deg`);
    e.style.setProperty('--ry', `${giro.y}deg`);
    // El brillo recorre la mica según el ángulo.
    e.style.setProperty(
        '--luz',
        `${50 + Math.sin((giro.y * Math.PI) / 90) * 60}%`,
    );
}

function paso(): void {
    giro.vx = (giro.vx + (meta.x - giro.x) * 0.05) * 0.86;
    giro.vy = (giro.vy + (meta.y - giro.y) * 0.05) * 0.86;
    giro.x += giro.vx;
    giro.y += giro.vy;
    pintar();
    const energia =
        Math.abs(giro.vx) +
        Math.abs(giro.vy) +
        Math.abs(meta.x - giro.x) +
        Math.abs(meta.y - giro.y);
    cuadro = energia > 0.02 ? requestAnimationFrame(paso) : 0;
}

function mover(): void {
    if (quieto) {
        giro.x = 0;
        giro.y = reposo();
        pintar();
    } else if (!cuadro) {
        cuadro = requestAnimationFrame(paso);
    }
}

function seguir(ev: PointerEvent): void {
    if (arrastre) {
        const dx = ev.clientX - arrastre.x;
        if (Math.abs(dx) > 5) arrastre.movido = true;
        meta.y = arrastre.base + dx * 0.9;
    } else if (ev.pointerType === 'mouse' && escena.value) {
        const r = escena.value.getBoundingClientRect();
        meta.y = reposo() + ((ev.clientX - r.left) / r.width - 0.5) * 38;
        meta.x = ((ev.clientY - r.top) / r.height - 0.5) * -22;
    }
    mover();
}

function tomar(ev: PointerEvent): void {
    if (ev.button !== 0) return;
    arrastre = { x: ev.clientX, base: meta.y, movido: false };
    escena.value?.setPointerCapture(ev.pointerId);
}

function soltar(ev: PointerEvent): void {
    if (!arrastre) return;
    const cancelado = ev.type === 'pointercancel';
    if (arrastre.movido) {
        // Se queda en la cara más cercana a donde se soltó.
        const vueltas = Math.round(meta.y / 180);
        volteada.value = vueltas % 2 !== 0;
        giro.y -= vueltas * 180 - reposo();
    } else if (!cancelado) {
        volteada.value = !volteada.value;
    }
    arrastre = null;
    meta.x = 0;
    meta.y = reposo();
    mover();
}

function voltear(): void {
    volteada.value = !volteada.value;
    meta.y = reposo();
    mover();
}

function salir(): void {
    if (arrastre) return;
    meta.x = 0;
    meta.y = reposo();
    mover();
}

onMounted(() => {
    quieto = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    mover();
});
onBeforeUnmount(() => cancelAnimationFrame(cuadro));
</script>

<template>
    <div
        ref="escena"
        class="cr-escena"
        role="button"
        tabindex="0"
        :aria-label="`Credencial de ${nombre}. ${volteada ? 'Ver el frente' : 'Ver el reverso'}`"
        :aria-pressed="volteada"
        title="Arrástrala para girarla, tócala para voltearla"
        @pointermove="seguir"
        @pointerdown="tomar"
        @pointerup="soltar"
        @pointercancel="soltar"
        @pointerleave="salir"
        @keydown.enter.prevent="voltear"
        @keydown.space.prevent="voltear"
    >
        <div class="cr-cuerpo">
            <span class="cr-cinta" />
            <span class="cr-cinta cr-cinta-b" />
            <span class="cr-broche" />
            <span
                v-for="n in CANTO"
                :key="n"
                class="cr-capa"
                :style="{ '--z': `${n - (CANTO + 1) / 2}px` }"
            />

            <div class="cr-cara" :aria-hidden="volteada">
                <div class="cr-banda">
                    <span class="cr-ranura" />
                    <p class="line-clamp-2">{{ empresa }}</p>
                </div>
                <Avatar class="cr-foto">
                    <AvatarImage
                        v-if="fotoUrl"
                        :src="fotoUrl"
                        alt=""
                        draggable="false"
                    />
                    <AvatarFallback class="text-3xl">{{
                        getInitials(nombre)
                    }}</AvatarFallback>
                </Avatar>
                <div class="cr-texto">
                    <p class="cr-nombre">{{ nombre }}</p>
                    <p class="cr-puesto">{{ puesto || 'Sin puesto' }}</p>
                    <p class="cr-estado">
                        <span
                            :class="activo ? 'bg-green-600' : 'bg-neutral-400'"
                        />{{ activo ? 'Activo' : 'Eliminado' }}
                    </p>
                </div>
                <span class="cr-brillo" />
            </div>

            <div class="cr-cara cr-reverso" :aria-hidden="!volteada">
                <span class="cr-ranura" />
                <span class="cr-magnetica" />
                <div class="cr-texto">
                    <p class="cr-numero">{{ numero }}</p>
                    <p class="cr-puesto">Número de empleado</p>
                    <p v-if="sucursal" class="cr-sucursal">{{ sucursal }}</p>
                </div>
                <span class="cr-brillo" />
            </div>
        </div>
        <span class="cr-sombra" />
    </div>
</template>
