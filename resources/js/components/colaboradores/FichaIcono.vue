<script setup lang="ts">
import type { Component } from 'vue';
import '../../../css/perfil.css';

/** Ícono en su ficha de color; reacciona al pasar el mouse sobre su `group`. */
defineProps<{ icono: Component; color: string }>();
</script>

<template>
    <span class="pf-ficha" :style="{ '--color': color }" aria-hidden="true">
        <component :is="icono" />
    </span>
</template>
