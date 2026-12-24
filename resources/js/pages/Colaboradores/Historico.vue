<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import LineaLaboral from '@/components/colaboradores/LineaLaboral.vue';
import type { Periodo } from '@/components/colaboradores/LineaLaboral.vue';
import EncabezadoPagina from '@/components/sistema/EncabezadoPagina.vue';

defineProps<{
    colaborador: {
        id: number;
        nombre_completo: string;
        numero_empleado: string;
        empresa_actual: string | null;
    };
    periodos: Periodo[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Colaboradores', href: '/colaboradores' },
            { title: 'Perfil', href: '#' },
            { title: 'Histórico laboral', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="`Histórico laboral — ${colaborador.nombre_completo}`" />

    <div class="flex flex-col gap-4 p-4">
        <Link
            :href="`/colaboradores/${colaborador.id}`"
            class="text-muted-foreground hover:text-foreground flex w-fit items-center gap-1 text-sm"
        >
            <ArrowLeft class="size-4" /> Volver al perfil
        </Link>

        <EncabezadoPagina
            titulo="Histórico laboral"
            :descripcion="`Empresas por las que ha pasado ${colaborador.nombre_completo} (N.º ${colaborador.numero_empleado}), de lo más reciente a lo más antiguo. Sólo se muestran fechas y datos que realmente existen registrados.`"
        />

        <LineaLaboral :periodos="periodos" />
    </div>
</template>
