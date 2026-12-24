<script setup lang="ts">
/**
 * Renglón de un listado: dibujo, nombre, datos y acciones. En celular los
 * datos bajan junto al nombre y las acciones ocupan su propio renglón.
 */
defineProps<{ titulo: string; detalle?: string | null }>();
</script>

<template>
    <li
        class="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2.5 text-sm lg:flex-nowrap"
    >
        <slot name="inicio" />
        <div class="min-w-0 flex-1">
            <p class="leading-snug font-semibold break-words">
                {{ titulo }} <slot name="insignia" />
            </p>
            <p v-if="detalle" class="text-muted-foreground text-xs break-words">
                {{ detalle }}
            </p>
        </div>
        <div
            v-if="$slots.datos"
            class="text-muted-foreground flex w-full flex-wrap items-center gap-x-4 gap-y-1 lg:w-auto lg:flex-nowrap"
        >
            <slot name="datos" />
        </div>
        <div
            v-if="$slots.acciones"
            class="flex w-full flex-wrap gap-2 lg:w-auto lg:flex-nowrap lg:justify-end"
        >
            <slot name="acciones" />
        </div>
    </li>
</template>
