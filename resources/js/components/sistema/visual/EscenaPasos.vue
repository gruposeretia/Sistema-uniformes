<script setup lang="ts">
import { ArrowRight, Plus } from '@lucide/vue';
import type { Component } from 'vue';
import '../../../../css/visual.css';

/** Dibuja lo que hace la pantalla: de dónde sale y a dónde llega. */
withDefaults(
    defineProps<{
        pasos: {
            icono: Component;
            /** Sin color: todavía falta elegirlo. */
            color?: string | null;
            texto: string;
            detalle?: string | null;
        }[];
        union?: 'flecha' | 'mas' | 'ninguna';
    }>(),
    { union: 'flecha' },
);
</script>

<template>
    <div
        class="flex items-start justify-center gap-3 py-2 text-center text-sm sm:gap-8"
    >
        <template v-for="(paso, i) in pasos" :key="i">
            <component
                :is="union === 'mas' ? Plus : ArrowRight"
                v-if="i && union !== 'ninguna'"
                class="text-muted-foreground mt-6 size-6 shrink-0"
                aria-hidden="true"
            />
            <div class="w-28 min-w-0 sm:w-36">
                <span
                    class="mx-auto mb-2 flex size-18 items-center justify-center rounded-2xl border-2"
                    :class="
                        paso.color
                            ? 'vs-tono border-transparent'
                            : 'text-muted-foreground border-dashed'
                    "
                    :style="{ '--color': paso.color ?? undefined }"
                    aria-hidden="true"
                >
                    <component
                        :is="paso.icono"
                        class="size-9"
                        stroke-width="1.6"
                    />
                </span>
                <p class="font-semibold break-words">{{ paso.texto }}</p>
                <p
                    v-if="paso.detalle"
                    class="text-muted-foreground text-xs break-words"
                >
                    {{ paso.detalle }}
                </p>
            </div>
        </template>
    </div>
</template>
