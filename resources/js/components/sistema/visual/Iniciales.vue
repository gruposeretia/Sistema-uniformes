<script setup lang="ts">
import { getInitials } from '@/composables/useInitials';
import { colorDe } from '@/lib/estilosPerfil';
import '../../../../css/visual.css';

/** Foto de la persona o empresa; sin foto, sus iniciales en su color. */
withDefaults(
    defineProps<{
        nombre: string | null | undefined;
        foto?: string | null;
        /** Lado en rem. */
        lado?: number;
    }>(),
    { foto: null, lado: 2.5 },
);
</script>

<template>
    <span
        class="vs-tono flex shrink-0 items-center justify-center overflow-hidden rounded-full font-semibold select-none"
        :style="{
            '--color': colorDe(nombre),
            width: `${lado}rem`,
            height: `${lado}rem`,
            fontSize: `${lado * 0.36}rem`,
        }"
        aria-hidden="true"
    >
        <img
            v-if="foto"
            :src="foto"
            alt=""
            loading="lazy"
            class="size-full object-cover"
        />
        <template v-else>{{
            getInitials(nombre?.replace(/\(.*?\)/g, '')) || '?'
        }}</template>
    </span>
</template>
