<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import ExpedienteExplorer from '@/components/colaboradores/ExpedienteExplorer.vue';
import type {
    ColaboradorMini,
    Documento,
    TipoDocumento,
} from '@/lib/expediente';
import { Button } from '@/components/ui/button';

/**
 * Expediente a página completa: destino de los enlaces directos y del salto de
 * una persona a otra (`CambiarPersona`). La pestaña "Expediente" del perfil usa
 * el mismo `ExpedienteExplorer`.
 */
defineProps<{
    colaborador: ColaboradorMini;
    tipos: TipoDocumento[];
    puedeConfigurar: boolean;
    documentos: Documento[];
    puedeAdministrar: boolean;
    puedeDescargar: boolean;
    puedeVerEliminados: boolean;
    filtroEstado: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Colaboradores', href: '/colaboradores' },
            { title: 'Expediente', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="`Expediente de ${colaborador.nombre_completo}`" />

    <div class="flex w-full flex-col gap-4 p-4">
        <Button variant="ghost" size="sm" as-child class="w-fit">
            <Link :href="`/colaboradores/${colaborador.id}`">
                <ArrowLeft class="size-4" /> Volver al perfil
            </Link>
        </Button>

        <ExpedienteExplorer
            :colaborador="colaborador"
            :tipos="tipos"
            :puede-configurar="puedeConfigurar"
            :documentos="documentos"
            :puede-administrar="puedeAdministrar"
            :puede-descargar="puedeDescargar"
            :puede-ver-eliminados="puedeVerEliminados"
            :filtro-estado="filtroEstado"
        />
    </div>
</template>
