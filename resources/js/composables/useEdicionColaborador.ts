import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import type { ColaboradorEditable } from '@/components/colaboradores/FormularioColaborador.vue';
import {
    mensajeDeEstado,
    useCurpDisponible,
} from '@/composables/useCurpDisponible';

export type CampoEditable =
    | 'nombre_completo'
    | 'curp'
    | 'correo'
    | 'sucursal_id'
    | 'area_id'
    | 'puesto';

type Opcion = { id: number; nombre: string };

/**
 * Edición de los datos del colaborador en su propio perfil. Vive en la página
 * (no en la sección Datos) para que cambiar de pestaña no pierda lo escrito.
 */
export function useEdicionColaborador(colaborador: () => ColaboradorEditable) {
    const editando = ref(false);
    const sucursal = ref<Opcion | null>(null);
    const area = ref<Opcion | null>(null);
    const form = useForm({
        nombre_completo: '',
        curp: '',
        correo: '',
        puesto: '',
        sucursal_id: null as number | null,
        area_id: null as number | null,
        area: null as string | null,
    });

    const { estadoCurp } = useCurpDisponible(
        () => (editando.value ? form.curp : ''),
        colaborador,
    );

    async function abrir(campo: CampoEditable = 'nombre_completo') {
        if (!editando.value) {
            const c = colaborador();
            sucursal.value = c.sucursal;
            area.value = c.area_actual;
            form.nombre_completo = c.nombre_completo;
            form.curp = c.curp ?? '';
            form.correo = c.correo ?? '';
            form.puesto = c.puesto ?? '';
            // Área escrita a mano en registros antiguos: se conserva mientras
            // no se elija una del catálogo.
            form.area = c.area_actual ? null : c.area;
            form.clearErrors();
            editando.value = true;
        }
        await nextTick();
        document.getElementById(`dc-${campo}`)?.focus();
    }

    function guardar(): void {
        form.sucursal_id = sucursal.value?.id ?? null;
        form.area_id = area.value?.id ?? null;
        form.put(`/colaboradores/${colaborador().id}`, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                editando.value = false;
            },
            onError: (errores) => {
                const primero = Object.keys(errores)[0];
                void nextTick(() =>
                    document.getElementById(`dc-${primero}`)?.focus(),
                );
            },
        });
    }

    async function buscar(
        recurso: 'sucursales' | 'areas',
        q: string,
        signal?: AbortSignal,
    ): Promise<Opcion[]> {
        const res = await fetch(
            `/${recurso}/buscar?empresa_id=${colaborador().empresa_id}&q=${encodeURIComponent(q)}`,
            {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal,
            },
        );

        return res.ok ? ((await res.json())[recurso] ?? []) : [];
    }

    return {
        editando,
        sucursal,
        area,
        form,
        estadoCurp,
        mensajeCurp: () => mensajeDeEstado(estadoCurp.value),
        abrir,
        guardar,
        buscar,
    };
}

export type EdicionColaborador = ReturnType<typeof useEdicionColaborador>;
