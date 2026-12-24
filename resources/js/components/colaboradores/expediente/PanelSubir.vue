<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import CampoLibre from '@/components/colaboradores/expediente/CampoLibre.vue';
import EscenaCarpeta from '@/components/colaboradores/expediente/EscenaCarpeta.vue';
import PanelLateral from '@/components/colaboradores/expediente/PanelLateral.vue';
import SelectorTipo from '@/components/colaboradores/expediente/SelectorTipo.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { errorDeArchivo, nombreSugerido } from '@/lib/expediente';
import type { Documento, TipoDocumento } from '@/lib/expediente';

/**
 * Alta de documentos. Si se soltaron varios archivos, se registran uno tras
 * otro sin cerrar el panel.
 */
const props = defineProps<{
    base: string;
    tipos: TipoDocumento[];
    documentos: Documento[];
    /** Documento (si ya se sabe cuál es) y archivos con los que se abre. */
    inicial: { tipoId: number | null; archivos: File[] };
}>();
const emit = defineEmits<{ subido: []; cerrar: [] }>();

const form = useForm<{
    tipo_documento_id: number | null;
    nombre: string;
    descripcion: string;
    archivo: File | null;
}>({ tipo_documento_id: null, nombre: '', descripcion: '', archivo: null });

/** Pausa para ver el archivo guardado en su carpeta antes de seguir. */
const PAUSA_GUARDADO = 850;
const guardado = ref(false);
const estado = computed(() =>
    guardado.value ? 'listo' : form.processing ? 'guardando' : 'reposo',
);
let pausa: ReturnType<typeof setTimeout> | undefined;
onBeforeUnmount(() => clearTimeout(pausa));

const indice = ref(0);
const total = computed(() => props.inicial.archivos.length);
let propuesto = '';

const tipo = computed(
    () => props.tipos.find((t) => t.id === form.tipo_documento_id) ?? null,
);

function preparar(): void {
    clearTimeout(pausa);
    guardado.value = false;
    form.nombre = '';
    form.descripcion = '';
    form.clearErrors();
    propuesto = '';
    // Con varios archivos sueltos, cada uno puede ser un documento distinto.
    form.tipo_documento_id = props.inicial.tipoId;
    proponerNombre();
    form.archivo = props.inicial.archivos[indice.value] ?? null;
}

/** El nombre sale de lo que se eligió, sin pisar lo que ya se escribió. */
function proponerNombre(): void {
    if (!tipo.value || form.nombre !== propuesto) return;
    propuesto = nombreSugerido(tipo.value, props.documentos);
    form.nombre = propuesto;
}

watch(
    () => form.tipo_documento_id,
    () => {
        form.clearErrors('tipo_documento_id');
        proponerNombre();
    },
);
watch(
    () => form.archivo,
    () => form.clearErrors('archivo'),
);

preparar();

const incompleto = computed(
    () =>
        !form.archivo ||
        errorDeArchivo(form.archivo) !== null ||
        !form.tipo_documento_id ||
        !form.nombre.trim(),
);

function siguiente(): void {
    if (indice.value + 1 < total.value) {
        indice.value++;
        preparar();
    } else {
        emit('cerrar');
    }
}

function enviar(): void {
    form.post(props.base, {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            emit('subido');
            guardado.value = true;
            pausa = setTimeout(siguiente, PAUSA_GUARDADO);
        },
    });
}
</script>

<template>
    <PanelLateral
        :titulo="
            (inicial.tipoId && tipo ? tipo.nombre : 'Agregar documento') +
            (total > 1 ? ` (${indice + 1} de ${total})` : '')
        "
        :ayuda="inicial.tipoId ? tipo?.ayuda : null"
        @cerrar="emit('cerrar')"
    >
        <form
            class="grid min-w-0 gap-5 @xl:grid-cols-2"
            @submit.prevent="enviar"
        >
            <EscenaCarpeta
                id="ee-archivo"
                v-model="form.archivo"
                :clave="tipo?.clave ?? null"
                :estado="estado"
                :avance="form.progress?.percentage"
                :error="form.errors.archivo"
            />
            <div class="grid min-w-0 content-start gap-3">
                <SelectorTipo
                    v-if="!inicial.tipoId"
                    v-model="form.tipo_documento_id"
                    :tipos="tipos"
                    :documentos="documentos"
                />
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
                    v-if="total > 1"
                    type="button"
                    variant="ghost"
                    :disabled="estado !== 'reposo'"
                    @click="siguiente"
                    >Omitir este</Button
                >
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
