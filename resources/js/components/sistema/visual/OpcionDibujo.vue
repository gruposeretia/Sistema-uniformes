<script setup lang="ts">
import type { Component } from 'vue';
import FichaIcono from '@/components/colaboradores/FichaIcono.vue';

/**
 * Opción que se elige por su dibujo. El `<input>` real (radio o checkbox) va
 * en el slot con clase `sr-only`: conserva teclado, lector y `v-model`.
 */
defineProps<{
    icono: Component;
    color: string;
    texto: string;
    marcada: boolean;
}>();
</script>

<template>
    <label
        class="group has-[:focus-visible]:ring-ring relative flex min-w-32 cursor-pointer flex-col items-center gap-2 rounded-xl border-2 px-4 py-3 text-center text-sm font-medium has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-50 has-[:focus-visible]:ring-2"
        :class="marcada ? 'border-primary' : 'border-border'"
    >
        <slot />
        <FichaIcono :icono="icono" :color="color" style="--lado: 3.1rem" />
        {{ texto }}
    </label>
</template>
