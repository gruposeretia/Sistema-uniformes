<script setup lang="ts">
import { Inbox } from '@lucide/vue';
import type { Component } from 'vue';
import '../../../css/visual.css';

defineProps<{
    titulo: string;
    descripcion?: string;
    /** Con dibujo y color se muestra en grande. */
    icono?: Component;
    color?: string;
}>();
</script>

<template>
    <div
        class="border-sidebar-border/70 dark:border-sidebar-border flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed px-6 py-14 text-center"
    >
        <div
            v-if="icono && color"
            class="vs-tono mb-1 flex size-28 items-center justify-center rounded-3xl"
            :style="{ '--color': color }"
            aria-hidden="true"
        >
            <component :is="icono" class="size-14" stroke-width="1.6" />
        </div>
        <div v-else class="bg-muted text-muted-foreground rounded-full p-3">
            <slot name="icono"><Inbox class="size-6" /></slot>
        </div>
        <div class="space-y-1">
            <p class="font-medium">{{ titulo }}</p>
            <p v-if="descripcion" class="text-muted-foreground text-sm">
                {{ descripcion }}
            </p>
        </div>
        <div class="mt-1 flex flex-wrap items-center justify-center gap-2">
            <slot name="acciones" />
        </div>
    </div>
</template>
