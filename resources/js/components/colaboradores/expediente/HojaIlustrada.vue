<script setup lang="ts">
import { computed } from 'vue';
import { estiloDocumento } from '@/lib/estilosExpediente';

/** Dibujo de la hoja según lo que es: credencial, carta firmada, mapa… */
const props = defineProps<{ clave: string | null; extension?: string }>();

const color = computed(() => estiloDocumento(props.clave).color);
const dibujo = computed(() =>
    ['xls', 'xlsx', 'csv'].includes(props.extension ?? '')
        ? 'tabla'
        : estiloDocumento(props.clave).dibujo,
);
</script>

<template>
    <svg
        viewBox="0 0 44 56"
        class="size-full"
        fill="none"
        stroke-linecap="round"
        stroke-linejoin="round"
        :style="{ color }"
        aria-hidden="true"
    >
        <rect width="44" height="56" fill="#fffefb" />
        <g v-if="dibujo === 'tabla'" stroke="#c9ccd1">
            <path d="M6 10h32v5H6z" fill="currentColor" stroke="none" />
            <path
                d="M6 10h32v29H6zM6 21h32M6 27h32M6 33h32M17 10v29M28 10v29"
            />
        </g>
        <g v-else-if="dibujo === 'credencial'">
            <rect
                x="5"
                y="14"
                width="34"
                height="23"
                rx="2.5"
                fill="currentColor"
                fill-opacity=".2"
                stroke="currentColor"
            />
            <circle cx="13.5" cy="22" r="3" fill="currentColor" />
            <path d="M8 32c0-6 11-6 11 0z" fill="currentColor" />
            <path d="M24 21h11M24 26h11M24 31h7" stroke="#9aa0a8" />
        </g>
        <g v-else-if="dibujo === 'carta'">
            <path d="M13 8h18" stroke="#4b5563" stroke-width="2" />
            <path
                d="M7 15h30M7 19h30M7 23h30M7 27h22"
                stroke="#c9ccd1"
                stroke-width="1.4"
            />
            <path
                d="M9 40c3-8 6-8 5-2s4-7 6-4-1 6 3 3 3-1 5-1"
                stroke="#2f5fb3"
                stroke-width="1.5"
            />
            <path d="M7 43h25" stroke="#9aa0a8" />
        </g>
        <g v-else-if="dibujo === 'codigo'">
            <path d="M6 8h16v3H6z" fill="currentColor" />
            <path
                d="M6 17h18M6 21h18M6 25h14"
                stroke="#c9ccd1"
                stroke-width="1.4"
            />
            <path
                d="M29 16h3v3h-3zM35 16h3v3h-3zM29 22h3v3h-3zM33 20h2v2h-2zM36 23h2v2h-2z"
                fill="#374151"
            />
            <path
                d="M6 32h32M6 36h32M6 40h20"
                stroke="#c9ccd1"
                stroke-width="1.4"
            />
        </g>
        <g v-else-if="dibujo === 'escudo'">
            <path
                d="M22 7l8 3v6c0 6-4 9-8 11-4-2-8-5-8-11v-6z"
                fill="currentColor"
            />
            <path d="M22 12.5v8M18 16.5h8" stroke="#fff" stroke-width="2" />
            <path
                d="M8 33h28M8 37h28M8 41h16"
                stroke="#c9ccd1"
                stroke-width="1.4"
            />
        </g>
        <g v-else-if="dibujo === 'recibo'">
            <path
                d="M9 6h26v35l-3.2-3-3.3 3-3.2-3-3.3 3-3.2-3-3.3 3-3.2-3L9 41z"
                fill="#fff"
                stroke="#c9ccd1"
            />
            <path
                d="M14 13h16M14 18h10M28 18h2M14 22h10M28 22h2"
                stroke="#c9ccd1"
                stroke-width="1.4"
            />
            <path d="M14 30h16" stroke="currentColor" stroke-width="3" />
        </g>
        <g v-else-if="dibujo === 'diploma'">
            <rect x="4" y="5" width="36" height="37" stroke="currentColor" />
            <path d="M14 12h16" stroke="#4b5563" stroke-width="2" />
            <path d="M10 18h24M13 22h18" stroke="#c9ccd1" stroke-width="1.4" />
            <path d="M19 34l-2 8 5-3 5 3-2-8z" fill="currentColor" />
            <circle cx="22" cy="31" r="5" fill="currentColor" />
            <circle cx="22" cy="31" r="2.5" fill="#fffefb" />
        </g>
        <g v-else-if="dibujo === 'formulario'">
            <path
                d="M7 11l2 2 3-4M7 21l2 2 3-4M7 31l2 2 3-4"
                stroke="currentColor"
                stroke-width="2"
            />
            <path
                d="M17 12h20M17 22h20M17 32h13"
                stroke="#c9ccd1"
                stroke-width="1.6"
            />
        </g>
        <g v-else-if="dibujo === 'mapa'">
            <path
                d="M4 14h36M4 30h36M14 6v36M31 6v36"
                stroke="#d5d8dc"
                stroke-width="3"
            />
            <path
                d="M14 39V30h17v-9"
                stroke="currentColor"
                stroke-width="2"
                stroke-dasharray="3 3"
            />
            <path
                d="M31 22c-5-6-6-8-6-10a6 6 0 0 1 12 0c0 2-1 4-6 10z"
                fill="currentColor"
            />
            <circle cx="31" cy="12" r="2.2" fill="#fffefb" />
        </g>
        <g v-else-if="dibujo === 'tarjeta'">
            <rect
                x="4"
                y="13"
                width="36"
                height="24"
                rx="3"
                fill="currentColor"
            />
            <path
                d="M4 19h36"
                stroke="#26313f"
                stroke-width="4"
                stroke-linecap="butt"
            />
            <path
                d="M8 27h5M15 27h5M22 27h5M29 27h5M8 32h12"
                stroke="#fff"
                stroke-width="1.6"
            />
        </g>
        <g v-else-if="dibujo === 'gota'">
            <path
                d="M22 6c6 8 9 12 9 16a9 9 0 0 1-18 0c0-4 3-8 9-16z"
                fill="currentColor"
            />
            <path d="M17 22a5 5 0 0 0 4 5" stroke="#fff" stroke-width="1.6" />
            <path d="M8 37h28M8 41h18" stroke="#c9ccd1" stroke-width="1.5" />
        </g>
        <path
            v-else
            d="M7 10h18M7 17h30M7 22h30M7 27h30M7 32h24M7 37h12"
            stroke="#c9ccd1"
            stroke-width="1.5"
        />
        <text
            v-if="extension"
            x="38"
            y="52"
            text-anchor="end"
            font-size="7"
            font-weight="600"
            fill="#6b7280"
        >
            {{ extension.toUpperCase() }}
        </text>
    </svg>
</template>
