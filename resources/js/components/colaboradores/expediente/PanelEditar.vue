<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import CampoLibre from '@/components/colaboradores/expediente/CampoLibre.vue';
import PanelLateral from '@/components/colaboradores/expediente/PanelLateral.vue';
import SelectorTipo from '@/components/colaboradores/expediente/SelectorTipo.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import type { Documento, TipoDocumento } from '@/lib/expediente';

const props = defineProps<{
    base: string;
    documento: Documento;
    tipos: TipoDocumento[];
    documentos: Documento[];
}>();
const emit = defineEmits<{ cerrar: [] }>();

const form = useForm<{
    tipo_documento_id: number | null;
    nombre: string;
    descripcion: string;
}>({
    tipo_documento_id: props.documento.tipo_id,
    nombre: props.documento.nombre,
    descripcion: props.documento.descripcion ?? '',
});

// Cruzar entre personal y de empresa cambiaría quién ve el archivo: el servidor
// lo rechaza, así que no se ofrece.
const compatibles = computed(() =>
    props.tipos.filter(
        (t) =>
            t.id === props.documento.tipo_id ||
            (t.activo && t.personal === props.documento.personal),
    ),
);

function enviar(): void {
    form.put(`${props.base}/${props.documento.id}`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit('cerrar'),
    });
}
</script>

<template>
    <PanelLateral
        titulo="Editar datos"
        ayuda="El archivo no se modifica."
        @cerrar="emit('cerrar')"
    >
        <form class="grid min-w-0 gap-3" @submit.prevent="enviar">
            <SelectorTipo
                v-if="compatibles.length"
                v-model="form.tipo_documento_id"
                :tipos="compatibles"
                :documentos="documentos"
            />
            <InputError :message="form.errors.tipo_documento_id" />
            <CampoLibre
                id="ee-nombre-editar"
                v-model="form.nombre"
                etiqueta="Nombre"
                :maximo="150"
                :error="form.errors.nombre"
                destacado
            />
            <CampoLibre
                id="ee-descripcion-editar"
                v-model="form.descripcion"
                etiqueta="Nota (opcional)"
                :maximo="500"
                :error="form.errors.descripcion"
                multilinea
            />
            <div class="flex justify-end gap-2">
                <Button
                    type="submit"
                    size="lg"
                    :disabled="form.processing || !form.nombre.trim()"
                    >Guardar cambios</Button
                >
            </div>
        </form>
    </PanelLateral>
</template>
