<script setup lang="ts">
import { computed } from 'vue';
import { COLOR, nivelExistencia } from '@/lib/estilosPerfil';
import '../../../../css/visual.css';

/** Una talla y cuántas quedan. Rojo: agotada. Amarillo: por agotarse. */
const props = defineProps<{
    talla: string | null;
    cantidad: number;
    minimo: number;
}>();

const nivel = computed(() => nivelExistencia(props.cantidad, props.minimo));
const TONOS = {
    agotado: { color: COLOR.rojo, texto: 'agotada' },
    bajo: { color: COLOR.ambar, texto: 'por agotarse' },
    normal: { color: COLOR.neutro, texto: '' },
};
const descripcion = computed(() =>
    [
        props.talla ? `Talla ${props.talla}` : 'Sin talla',
        `quedan ${props.cantidad}`,
        `mínimo ${props.minimo}`,
        TONOS[nivel.value].texto,
    ]
        .filter(Boolean)
        .join(', '),
);
</script>

<template>
    <span
        class="block min-w-14 rounded-lg px-2 py-1 text-center"
        :class="nivel === 'normal' ? 'bg-muted' : 'vs-tono'"
        :style="{ '--color': TONOS[nivel].color }"
        :title="descripcion"
        :aria-label="descripcion"
        role="img"
    >
        <span class="block text-xs leading-tight break-words opacity-80">{{
            talla ?? 'Única'
        }}</span>
        <span class="block text-lg leading-tight font-bold tabular-nums">{{
            cantidad.toLocaleString('es-MX')
        }}</span>
    </span>
</template>
