<script setup lang="ts">
import { Loader2 } from '@lucide/vue';

/** Avance de la subida: cuánto va, qué archivo y cuánto falta. */
defineProps<{ avance: number; titulo: string; detalle?: string | null }>();
</script>

<template>
    <div class="grid gap-1.5" role="status">
        <p class="flex items-center gap-2 text-sm font-medium">
            <Loader2
                class="size-4 shrink-0 animate-spin motion-reduce:animate-none"
                aria-hidden="true"
            />
            <span class="min-w-0 flex-1 truncate">{{ titulo }}</span>
            <span class="tabular-nums">{{ Math.floor(avance) }}%</span>
        </p>
        <div
            class="bg-muted h-2 overflow-hidden rounded-full"
            role="progressbar"
            aria-label="Avance de la subida"
            :aria-valuenow="Math.floor(avance)"
            aria-valuemin="0"
            aria-valuemax="100"
        >
            <span
                class="block h-full rounded-full bg-green-600 transition-[width] duration-300 motion-reduce:transition-none"
                :style="{ width: `${avance}%` }"
            />
        </div>
        <p v-if="detalle" class="text-muted-foreground truncate text-xs">
            {{ detalle }}
        </p>
    </div>
</template>
