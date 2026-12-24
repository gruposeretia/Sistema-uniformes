<script setup lang="ts">
import { computed } from 'vue';

/**
 * Carpeta de oficina con sus hojas dentro. Dentro de un `.group` se entreabre
 * al pasar el mouse (ver `resources/css/expediente.css`). Decorativa: el
 * nombre y la acción los pone quien la usa.
 */
const props = defineProps<{
    color: string;
    hojas: number;
    abierta?: boolean;
}>();

const papeles = computed(() => Math.min(3, props.hojas));
</script>

<template>
    <span
        class="exp-carpeta"
        :class="{ abierta }"
        :style="{ '--color': color }"
        aria-hidden="true"
    >
        <span class="exp-fondo" />
        <span v-for="n in papeles" :key="n" class="exp-papel" />
        <slot name="dentro" />
        <span class="exp-tapa"><slot /></span>
    </span>
</template>
