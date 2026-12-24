<script setup lang="ts">
import type { Component } from 'vue';
import '../../../../css/visual.css';

/** Franja de color que encabeza una tarjeta: imagen, dibujo o contenido. */
defineProps<{
    color: string;
    icono?: Component;
    imagen?: string | null;
    /** Un logotipo se ve completo; una foto llena la franja. */
    contener?: boolean;
}>();
</script>

<template>
    <div
        class="vs-tono relative flex h-20 shrink-0 items-center justify-center text-2xl font-bold"
        :style="{ '--color': color }"
    >
        <img
            v-if="imagen"
            :src="imagen"
            alt=""
            loading="lazy"
            class="size-full"
            :class="contener ? 'object-contain p-2' : 'object-cover'"
        />
        <component
            :is="icono"
            v-else-if="icono"
            class="size-10"
            stroke-width="1.6"
            aria-hidden="true"
        />
        <slot v-else />
        <div class="absolute top-2 right-2"><slot name="insignia" /></div>
    </div>
</template>
