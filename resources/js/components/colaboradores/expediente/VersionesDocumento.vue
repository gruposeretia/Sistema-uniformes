<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import type { Documento, VersionHistorial } from '@/lib/expediente';
import { soloFecha } from '@/lib/fecha';
import { cn } from '@/lib/utils';

/** Tira de versiones al pie del visor: un toque cambia la que se ve. */
const props = defineProps<{
    documento: Documento;
    base: string;
    versionId: number;
}>();
const emit = defineEmits<{ elegir: [version: VersionHistorial] }>();

const versiones = ref<VersionHistorial[]>([]);
const fallo = ref(false);
let peticion: AbortController | undefined;

async function cargar(): Promise<void> {
    peticion?.abort();
    peticion = new AbortController();
    const { signal } = peticion;
    versiones.value = [];
    fallo.value = false;

    try {
        const respuesta = await fetch(
            `${props.base}/${props.documento.id}/versiones`,
            {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal,
            },
        );
        if (!respuesta.ok) throw new Error();
        const datos = (await respuesta.json()) as {
            versiones: VersionHistorial[];
        };
        if (!signal.aborted) versiones.value = datos.versiones;
    } catch {
        if (!signal.aborted) fallo.value = true;
    }
}

watch(() => [props.documento.id, props.documento.version_actual?.id], cargar, {
    immediate: true,
});
onBeforeUnmount(() => peticion?.abort());
</script>

<template>
    <div
        class="scrollbar-moderna flex min-h-15 items-center gap-1.5 overflow-x-auto border-t px-3 py-2"
        role="group"
        aria-label="Versiones del documento"
    >
        <button
            v-if="fallo"
            type="button"
            class="text-sm underline"
            @click="cargar"
        >
            No se cargaron las versiones. Reintentar
        </button>
        <template v-else-if="!versiones.length">
            <span
                v-for="n in documento.total_versiones"
                :key="n"
                class="bg-muted h-10 w-28 shrink-0 animate-pulse rounded-lg"
                aria-hidden="true"
            />
        </template>
        <button
            v-for="v in versiones"
            :key="v.id"
            type="button"
            :aria-pressed="v.id === versionId"
            :title="v.comentario ?? undefined"
            :class="
                cn(
                    'focus-visible:ring-ring flex h-10 shrink-0 items-center gap-2 rounded-lg border px-3 text-sm transition-[transform,background-color] duration-200 hover:-translate-y-0.5 focus-visible:ring-2 focus-visible:outline-none active:scale-95',
                    v.id === versionId
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'hover:bg-accent',
                )
            "
            @click="emit('elegir', v)"
        >
            <span class="font-semibold">v{{ v.version }}</span>
            <span class="text-xs opacity-75">{{ soloFecha(v.subido_en) }}</span>
        </button>
    </div>
</template>
