<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import CampoLibre from '@/components/colaboradores/expediente/CampoLibre.vue';
import EscenaCarpeta from '@/components/colaboradores/expediente/EscenaCarpeta.vue';
import PanelLateral from '@/components/colaboradores/expediente/PanelLateral.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { avisarFallo } from '@/lib/fallosSubida';
import { errorDeArchivo, nombreSugerido } from '@/lib/expediente';
import type { Documento, TipoDocumento } from '@/lib/expediente';

/** Alta de un documento que ya se sabe cuál es (se tocó su lugar en la lista). */
const props = defineProps<{
    base: string;
    tipo: TipoDocumento;
    documentos: Documento[];
    archivo: File | null;
}>();
const emit = defineEmits<{ subido: []; cerrar: [] }>();

const form = useForm<{
    tipo_documento_id: number;
    nombre: string;
    descripcion: string;
    archivo: File | null;
}>({
    tipo_documento_id: props.tipo.id,
    nombre: nombreSugerido(props.tipo, props.documentos),
    descripcion: '',
    archivo: props.archivo,
});

/** Pausa para ver el archivo guardado en su carpeta antes de seguir. */
const PAUSA_GUARDADO = 850;
const guardado = ref(false);
const estado = computed(() =>
    guardado.value ? 'listo' : form.processing ? 'guardando' : 'reposo',
);
let pausa: ReturnType<typeof setTimeout> | undefined;
onBeforeUnmount(() => clearTimeout(pausa));

watch(
    () => form.archivo,
    () => form.clearErrors('archivo'),
);

const incompleto = computed(
    () =>
        !form.archivo ||
        errorDeArchivo(form.archivo) !== null ||
        !form.nombre.trim(),
);

function enviar(): void {
    form.post(props.base, {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        ...avisarFallo(form),
        onSuccess: () => {
            emit('subido');
            guardado.value = true;
            pausa = setTimeout(() => emit('cerrar'), PAUSA_GUARDADO);
        },
    });
}
</script>

<template>
    <PanelLateral
        :titulo="tipo.nombre"
        :ayuda="tipo.ayuda"
        @cerrar="emit('cerrar')"
    >
        <form
            class="grid min-w-0 gap-5 @xl:grid-cols-2"
            @submit.prevent="enviar"
        >
            <EscenaCarpeta
                id="ee-archivo"
                v-model="form.archivo"
                :clave="tipo.clave"
                :estado="estado"
                :avance="form.progress?.percentage"
                :error="form.errors.archivo"
            />
            <div class="grid min-w-0 content-start gap-3">
                <InputError :message="form.errors.tipo_documento_id" />
                <CampoLibre
                    id="ee-nombre"
                    v-model="form.nombre"
                    etiqueta="Nombre"
                    :maximo="150"
                    :error="form.errors.nombre"
                    destacado
                />
                <CampoLibre
                    id="ee-descripcion"
                    v-model="form.descripcion"
                    etiqueta="Nota (opcional)"
                    :maximo="500"
                    :error="form.errors.descripcion"
                    multilinea
                />
            </div>
            <div class="flex justify-end gap-2 @xl:col-span-2">
                <Button
                    type="submit"
                    size="lg"
                    :disabled="estado !== 'reposo' || incompleto"
                >
                    Guardar
                </Button>
            </div>
        </form>
    </PanelLateral>
</template>
