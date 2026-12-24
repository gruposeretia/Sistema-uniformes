<script setup lang="ts">
import type { Component } from 'vue';
import '../../../../css/visual.css';

/** Contenedor de `FilaVisual`; con título y color encabeza un grupo. */
defineProps<{ titulo?: string; icono?: Component; color?: string }>();
</script>

<template>
    <section
        class="overflow-hidden rounded-xl border"
        :aria-label="titulo || undefined"
    >
        <h2
            v-if="titulo && color"
            class="vs-tono flex items-center gap-2.5 px-4 py-2.5 text-sm font-semibold"
            :style="{ '--color': color }"
        >
            <component
                :is="icono"
                v-if="icono"
                class="size-5"
                aria-hidden="true"
            />
            {{ titulo }}
        </h2>
        <ul class="divide-y">
            <slot />
        </ul>
    </section>
</template>
