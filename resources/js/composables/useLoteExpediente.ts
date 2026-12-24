import { useHttp } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { computed, onBeforeUnmount, reactive, ref, toRaw } from 'vue';
import { aligerarFoto } from '@/lib/aligerarFoto';
import {
    errorDeArchivo,
    motivoDeFallo,
    nombresDeLote,
    tiempoRestante,
    tipoPorNombre,
} from '@/lib/expediente';
import type { Documento, TipoDocumento } from '@/lib/expediente';

export type ArchivoLote = {
    id: number;
    archivo: File;
    url: string;
    tipoId: number | null;
    /** Por qué no se puede subir, o por qué falló. */
    error: string | null;
    /** El archivo en sí no sirve: sólo queda quitarlo. */
    invalido: boolean;
};

/**
 * Archivos por clasificar. Vive en la pantalla y no en el panel, así cerrar el
 * panel para consultar otro documento no pierde lo avanzado.
 */
export function useLoteExpediente(
    base: string,
    tipos: () => TipoDocumento[],
    documentos: () => Documento[],
) {
    const archivos = ref<ArchivoLote[]>([]);
    const actualId = ref<number | null>(null);
    const guardando = ref(false);
    const guardados = ref(0);
    const porGuardar = ref(0);
    const intentados = ref(0);
    const subiendoId = ref<number | null>(null);
    /** Archivos que aún se están preparando (reduciendo fotos). */
    const preparando = ref(0);
    const pesoTotal = ref(0);
    const pesoEnviado = ref(0);
    let inicio = 0;
    let siguienteId = 1;
    let montado = true;

    const actual = computed(
        () => archivos.value.find((a) => a.id === actualId.value) ?? null,
    );
    const nombres = computed(() => {
        const lista = nombresDeLote(
            archivos.value.map(
                (a) => tipos().find((t) => t.id === a.tipoId) ?? null,
            ),
            documentos(),
        );

        return new Map(archivos.value.map((a, i) => [a.id, lista[i]]));
    });
    const listos = computed(() =>
        archivos.value.filter((a) => a.tipoId !== null && !a.invalido),
    );

    const peticion = useHttp<{
        tipo_documento_id: number | null;
        nombre: string;
        archivo: File | null;
    }>({ tipo_documento_id: null, nombre: '', archivo: null });

    async function agregar(
        nuevos: File[],
        tipoId: number | null = null,
    ): Promise<void> {
        preparando.value += nuevos.length;
        for (const original of nuevos) {
            const archivo = await aligerarFoto(original);
            preparando.value--;
            if (!montado) return;
            const error = errorDeArchivo(archivo);
            const nuevo = reactive<ArchivoLote>({
                id: siguienteId++,
                archivo,
                url: URL.createObjectURL(archivo),
                tipoId:
                    tipoId ?? tipoPorNombre(archivo.name, tipos())?.id ?? null,
                error,
                invalido: error !== null,
            });
            archivos.value.push(nuevo);
            actualId.value ??= nuevo.id;
        }
    }

    function quitar(id: number): void {
        const i = archivos.value.findIndex((a) => a.id === id);
        if (i === -1) return;
        URL.revokeObjectURL(archivos.value[i].url);
        archivos.value.splice(i, 1);
        if (actualId.value === id) {
            actualId.value =
                (archivos.value[i] ?? archivos.value[i - 1])?.id ?? null;
        }
    }

    /** Pasa al siguiente sin clasificar, dando la vuelta a la lista. */
    function siguientePendiente(): void {
        const i = archivos.value.findIndex((a) => a.id === actualId.value);
        const pendiente = [
            ...archivos.value.slice(i + 1),
            ...archivos.value.slice(0, i + 1),
        ].find((a) => a.tipoId === null && !a.invalido);
        if (pendiente) actualId.value = pendiente.id;
    }

    function motivo(e: unknown): string {
        const errores = peticion.errors;
        const validacion =
            errores.archivo ?? errores.tipo_documento_id ?? errores.nombre;

        return validacion
            ? String(validacion)
            : motivoDeFallo(
                  (e as { response?: { status?: number } })?.response?.status,
              );
    }

    /** Sube lo clasificado, uno por uno. Lo que falla se queda con su motivo. */
    async function guardar(): Promise<{ bien: number; mal: number }> {
        if (guardando.value) return { bien: 0, mal: 0 };
        // Los nombres se fijan antes: al guardar uno, los demás se renumeran.
        const cola = listos.value.map((a) => ({
            archivo: a,
            nombre: nombres.value.get(a.id) ?? '',
        }));
        let mal = 0;
        guardando.value = true;
        guardados.value = 0;
        intentados.value = 0;
        porGuardar.value = cola.length;
        pesoTotal.value = cola.reduce((t, c) => t + c.archivo.archivo.size, 0);
        pesoEnviado.value = 0;
        inicio = Date.now();
        cola.forEach((c) => (c.archivo.error = null));

        for (const { archivo: item, nombre } of cola) {
            if (!montado) break;
            subiendoId.value = item.id;
            peticion.clearErrors();
            peticion.tipo_documento_id = item.tipoId;
            peticion.nombre = nombre;
            peticion.archivo = toRaw(item.archivo);
            try {
                await peticion.post(base);
                guardados.value++;
                quitar(item.id);
            } catch (e) {
                mal++;
                item.error = motivo(e);
            }
            pesoEnviado.value += item.archivo.size;
            intentados.value++;
        }

        peticion.archivo = null;
        subiendoId.value = null;
        guardando.value = false;

        return { bien: guardados.value, mal };
    }

    /** Porcentaje de todo el lote, contando lo que va del archivo actual. */
    const enviado = computed(() => {
        const item = archivos.value.find((a) => a.id === subiendoId.value);

        return (
            pesoEnviado.value +
            ((item?.archivo.size ?? 0) * (peticion.progress?.percentage ?? 0)) /
                100
        );
    });
    const avance = computed(() =>
        // El 100 % se reserva para cuando el servidor ya confirmó.
        Math.min(99, (enviado.value / Math.max(1, pesoTotal.value)) * 100),
    );
    const restante = computed(() =>
        tiempoRestante(enviado.value, pesoTotal.value, Date.now() - inicio),
    );

    // Cerrar la pestaña con archivos sin guardar pide confirmación.
    useEventListener(window, 'beforeunload', (evento) => {
        if (archivos.value.length) evento.preventDefault();
    });
    onBeforeUnmount(() => {
        montado = false;
        archivos.value.forEach((a) => URL.revokeObjectURL(a.url));
    });

    return reactive({
        archivos,
        actualId,
        actual,
        nombres,
        listos,
        guardando,
        guardados,
        porGuardar,
        intentados,
        subiendoId,
        preparando,
        avance,
        restante,
        agregar,
        quitar,
        siguientePendiente,
        guardar,
    });
}

export type LoteExpediente = ReturnType<typeof useLoteExpediente>;
