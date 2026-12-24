<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Check, Trash2, X } from '@lucide/vue';
import { onMounted, ref, useTemplateRef } from 'vue';
import type { TipoDocumento } from '@/lib/expediente';

/**
 * "Otro", escrito directo en la lista: agrega un documento, o cambia / quita
 * uno ya agregado. Vale para todos los expedientes.
 */
const props = defineProps<{ tipo?: TipoDocumento }>();
const emit = defineEmits<{ cerrar: [] }>();

const form = useForm({ nombre: props.tipo?.nombre ?? '' });
const quitando = ref(false);
const campo = useTemplateRef<HTMLInputElement>('campo');
onMounted(() => campo.value?.select());

const opciones = {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => emit('cerrar'),
};

function guardar(): void {
    if (!form.nombre.trim()) return;
    if (props.tipo) form.put(`/expediente-tipos/${props.tipo.id}`, opciones);
    else form.post('/expediente-tipos', opciones);
}

function quitar(): void {
    if (!props.tipo) return;
    router.delete(`/expediente-tipos/${props.tipo.id}`, {
        ...opciones,
        onStart: () => (quitando.value = true),
        onFinish: () => (quitando.value = false),
    });
}

const boton =
    'exp-accion crece focus-visible:ring-ring flex size-10 shrink-0 items-center justify-center rounded-full focus-visible:ring-2 focus-visible:outline-none disabled:opacity-40';
</script>

<template>
    <form
        class="p-1"
        @submit.prevent="guardar"
        @keydown.esc.stop.prevent="emit('cerrar')"
        @keydown.up.stop
        @keydown.down.stop
    >
        <div
            class="bg-muted/70 focus-within:ring-primary flex items-center rounded-xl pr-1 pl-3 focus-within:ring-2"
        >
            <input
                ref="campo"
                v-model="form.nombre"
                type="text"
                maxlength="100"
                autocomplete="off"
                aria-label="Nombre del documento"
                aria-describedby="ft-ayuda"
                :aria-invalid="!!form.errors.nombre"
                placeholder="Licencia de manejo…"
                class="h-12 min-w-0 flex-1 bg-transparent text-base outline-none md:text-sm"
            />
            <button
                type="submit"
                :class="[
                    boton,
                    'hover:bg-background text-green-700 dark:text-green-500',
                ]"
                :disabled="form.processing || quitando || !form.nombre.trim()"
                aria-label="Guardar"
                title="Guardar (Enter)"
            >
                <Check class="size-5 stroke-3" />
            </button>
            <button
                v-if="tipo"
                type="button"
                :class="[boton, 'hover:bg-background text-destructive']"
                :disabled="form.processing || quitando"
                aria-label="Quitar de la lista"
                title="Quitar de la lista"
                @click="quitar"
            >
                <Trash2 class="size-4.5" />
            </button>
            <button
                type="button"
                :class="[boton, 'hover:bg-background']"
                aria-label="Cancelar"
                title="Cancelar (Esc)"
                @click="emit('cerrar')"
            >
                <X class="size-4.5" />
            </button>
        </div>
        <p
            id="ft-ayuda"
            role="status"
            :class="[
                'px-3 pt-1.5 text-xs',
                form.errors.nombre
                    ? 'text-destructive'
                    : 'text-muted-foreground',
            ]"
        >
            {{
                form.errors.nombre ??
                (tipo
                    ? 'Cambia en todos los expedientes. Lo ya subido se conserva.'
                    : 'Se pedirá en todos los expedientes.')
            }}
        </p>
    </form>
</template>
