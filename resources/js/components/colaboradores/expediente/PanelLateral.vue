<script setup lang="ts">
import { X } from '@lucide/vue';
import { onMounted, useId, useTemplateRef } from 'vue';

/**
 * Panel de trabajo que ocupa el lugar del visor (subir, nueva versión, editar):
 * la lista sigue a la vista y nada tapa la pantalla.
 */
defineProps<{
    titulo: string;
    ayuda?: string | null;
    /** Usa todo el ancho disponible. */
    amplio?: boolean;
}>();
const emit = defineEmits<{ cerrar: [] }>();

const id = useId();
const encabezado = useTemplateRef<HTMLElement>('encabezado');
// Quien usa teclado o lector de pantalla aterriza en lo que acaba de abrir.
onMounted(() => encabezado.value?.focus({ preventScroll: true }));
</script>

<template>
    <section
        class="exp-panel @container flex min-h-0 min-w-0 flex-1 flex-col"
        :aria-labelledby="id"
        @keydown.esc.stop="emit('cerrar')"
    >
        <header class="flex min-h-14 items-center gap-2 border-b pr-2 pl-5">
            <div class="min-w-0 flex-1 py-2">
                <h3
                    :id="id"
                    ref="encabezado"
                    tabindex="-1"
                    class="truncate text-sm font-semibold outline-none"
                >
                    {{ titulo }}
                </h3>
                <p v-if="ayuda" class="text-muted-foreground text-xs">
                    {{ ayuda }}
                </p>
            </div>
            <button
                type="button"
                class="exp-accion crece hover:bg-accent focus-visible:ring-ring flex size-10 shrink-0 items-center justify-center rounded-full focus-visible:ring-2 focus-visible:outline-none"
                aria-label="Cerrar"
                title="Cerrar (Esc)"
                @click="emit('cerrar')"
            >
                <X class="size-5" />
            </button>
        </header>
        <div
            class="scrollbar-moderna min-h-0 flex-1 overflow-y-auto p-5 max-sm:pb-20"
        >
            <div :class="!amplio && 'mx-auto w-full max-w-3xl'">
                <slot />
            </div>
        </div>
    </section>
</template>
