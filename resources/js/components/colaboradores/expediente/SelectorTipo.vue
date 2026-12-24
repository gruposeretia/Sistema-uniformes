<script setup lang="ts">
import { Check } from '@lucide/vue';
import { RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import { computed } from 'vue';
import HojaIlustrada from '@/components/colaboradores/expediente/HojaIlustrada.vue';
import type { Documento, TipoDocumento } from '@/lib/expediente';
import { cn } from '@/lib/utils';

/** Qué documento es, tocando su hoja. La palomita marca los ya entregados. */
const props = defineProps<{
    tipos: TipoDocumento[];
    documentos: Documento[];
    /** Tipos ya elegidos para otros archivos, aún sin guardar. */
    elegidos?: number[];
    /** Muestra la lista entera, sin desplazamiento propio. */
    completo?: boolean;
}>();
/** Se tocó un documento (no al recorrerlos con el teclado). */
const emit = defineEmits<{ elegido: [] }>();

const modelo = defineModel<number | null>({ required: true });

const entregados = computed(
    () =>
        new Set([
            ...props.documentos.map((d) => d.tipo_id),
            ...(props.elegidos ?? []),
        ]),
);
</script>

<template>
    <RadioGroupRoot
        :model-value="modelo ?? undefined"
        :class="
            cn(
                '-mx-1 grid grid-cols-2 gap-1 p-1',
                !completo && 'scrollbar-moderna max-h-64 overflow-y-auto',
            )
        "
        aria-label="Qué documento es"
        @update:model-value="(v) => (modelo = Number(v))"
    >
        <RadioGroupItem
            v-for="t in tipos"
            :key="t.id"
            :value="t.id"
            @click="$event.detail > 0 && emit('elegido')"
            :class="
                cn(
                    'group focus-visible:ring-ring flex min-h-12 items-center gap-2.5 rounded-lg p-1.5 text-left text-[13px] leading-tight transition-colors focus-visible:ring-2 focus-visible:outline-none',
                    modelo === t.id
                        ? 'bg-primary text-primary-foreground font-medium'
                        : 'hover:bg-accent',
                )
            "
        >
            <span
                class="exp-hoja relative block h-9 w-7 shrink-0 rounded-[2px]"
            >
                <HojaIlustrada :clave="t.clave" />
                <Check
                    v-if="entregados.has(t.id)"
                    class="absolute -right-1.5 -bottom-1.5 size-4 rounded-full bg-green-700 stroke-3 p-0.5 text-white"
                    aria-label="Ya lo tienes"
                />
            </span>
            <span class="line-clamp-2 min-w-0">{{ t.nombre }}</span>
        </RadioGroupItem>
    </RadioGroupRoot>
</template>
