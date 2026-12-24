<script lang="ts">
import type { Component } from 'vue';

export type Pestana = {
    id: string;
    nombre: string;
    icono: Component;
    cuenta?: number;
};

/** Dónde quedó la marca: la barra se vuelve a montar al cambiar de sección. */
let ultima: { x: number; ancho: number } | null = null;
</script>

<script setup lang="ts">
import { useResizeObserver } from '@vueuse/core';
import { nextTick, onMounted, ref, useTemplateRef, watch } from 'vue';
import { cn } from '@/lib/utils';
import '../../../css/perfil.css';

/** Secciones del perfil: todas en la misma pantalla, a un clic. */
defineProps<{ pestanas: Pestana[] }>();
const actual = defineModel<string>({ required: true });

const barra = useTemplateRef<HTMLElement>('barra');
const marca = ref<{ x: number; ancho: number } | null>(ultima);

/** La marca se desliza hasta la sección elegida. */
function colocar(): void {
    const boton = barra.value?.querySelector<HTMLElement>(
        '[aria-pressed="true"]',
    );
    if (!boton) return;
    ultima = { x: boton.offsetLeft, ancho: boton.offsetWidth };
    marca.value = ultima;
}

onMounted(() => requestAnimationFrame(() => requestAnimationFrame(colocar)));
watch(actual, colocar, { flush: 'post' });
useResizeObserver(barra, colocar);

/** La barra se dibuja dentro de cada sección: el foco sigue a la elegida. */
async function elegir(id: string): Promise<void> {
    actual.value = id;
    await nextTick();
    document
        .querySelector<HTMLElement>('[data-pestana][aria-pressed="true"]')
        ?.focus({ preventScroll: true });
}
</script>

<template>
    <div
        ref="barra"
        role="group"
        aria-label="Secciones del perfil"
        class="bg-muted/70 relative flex h-11 w-full shrink-0 items-center rounded-full p-1 sm:w-auto"
    >
        <span
            v-if="marca"
            class="pf-marca bg-background absolute top-1 left-0 h-9 rounded-full shadow-sm transition-[transform,width] duration-300 ease-[cubic-bezier(0.34,1.3,0.64,1)]"
            :style="{
                width: `${marca.ancho}px`,
                transform: `translateX(${marca.x}px)`,
            }"
            aria-hidden="true"
        />
        <button
            v-for="p in pestanas"
            :key="p.id"
            type="button"
            data-pestana
            :aria-pressed="p.id === actual"
            :class="
                cn(
                    'focus-visible:ring-ring relative flex h-9 flex-1 items-center justify-center gap-2 rounded-full px-2.5 text-sm transition-colors focus-visible:ring-2 focus-visible:outline-none sm:px-3.5',
                    p.id === actual
                        ? 'text-foreground'
                        : 'text-muted-foreground hover:text-foreground',
                )
            "
            @click="elegir(p.id)"
        >
            <component :is="p.icono" class="hidden size-4 sm:block" />
            {{ p.nombre }}
            <span v-if="p.cuenta" class="text-xs tabular-nums opacity-70">{{
                p.cuenta
            }}</span>
        </button>
    </div>
</template>
