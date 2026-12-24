<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import CampoLibre from '@/components/colaboradores/expediente/CampoLibre.vue';
import EscenaCarpeta from '@/components/colaboradores/expediente/EscenaCarpeta.vue';
import PanelLateral from '@/components/colaboradores/expediente/PanelLateral.vue';
import { Button } from '@/components/ui/button';
import { avisarFallo } from '@/lib/fallosSubida';
import { errorDeArchivo } from '@/lib/expediente';
import type { Documento } from '@/lib/expediente';

const props = defineProps<{
    base: string;
    documento: Documento;
    clave: string | null;
}>();
const emit = defineEmits<{ cerrar: [] }>();

const form = useForm<{ archivo: File | null; comentario: string }>({
    archivo: null,
    comentario: '',
});

/** Pausa para ver el archivo guardado en su carpeta antes de seguir. */
const PAUSA_GUARDADO = 850;
const guardado = ref(false);
const estado = computed(() =>
    guardado.value ? 'listo' : form.processing ? 'guardando' : 'reposo',
);
let pausa: ReturnType<typeof setTimeout> | undefined;
onBeforeUnmount(() => clearTimeout(pausa));

function enviar(): void {
    form.post(`${props.base}/${props.documento.id}/version`, {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        ...avisarFallo(form),
        onSuccess: () => {
            guardado.value = true;
            pausa = setTimeout(() => emit('cerrar'), PAUSA_GUARDADO);
        },
    });
}
</script>

<template>
    <PanelLateral
        :titulo="`Nueva versión de «${documento.nombre}»`"
        ayuda="Las anteriores se conservan."
        @cerrar="emit('cerrar')"
    >
        <form class="grid min-w-0 gap-4" @submit.prevent="enviar">
            <EscenaCarpeta
                id="ee-archivo-version"
                v-model="form.archivo"
                :clave="clave"
                :estado="estado"
                :avance="form.progress?.percentage"
                :error="form.errors.archivo"
            />
            <CampoLibre
                id="ee-comentario"
                v-model="form.comentario"
                etiqueta="¿Qué cambió? (opcional)"
                :maximo="300"
                :error="form.errors.comentario"
                multilinea
            />
            <div class="flex justify-end gap-2">
                <Button
                    type="submit"
                    size="lg"
                    :disabled="
                        estado !== 'reposo' ||
                        !form.archivo ||
                        errorDeArchivo(form.archivo) !== null
                    "
                >
                    Guardar versión
                </Button>
            </div>
        </form>
    </PanelLateral>
</template>
