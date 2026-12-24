<script setup lang="ts">
import type { Component } from 'vue';
import '../../../../css/visual.css';

/** Un número con su dibujo y su color. */
defineProps<{
    icono: Component;
    color: string;
    valor: number | string;
    etiqueta: string;
}>();
</script>

<template>
    <div
        class="vs-tono flex min-w-0 items-center gap-3 rounded-xl px-4 py-3"
        :style="{ '--color': color }"
    >
        <component
            :is="icono"
            class="size-7 shrink-0"
            stroke-width="1.7"
            aria-hidden="true"
        />
        <div class="min-w-0">
            <p class="text-2xl leading-tight font-bold tabular-nums">
                {{
                    typeof valor === 'number'
                        ? valor.toLocaleString('es-MX')
                        : valor
                }}
            </p>
            <p class="text-sm leading-snug font-medium break-words">
                {{ etiqueta }}
            </p>
        </div>
    </div>
</template>
