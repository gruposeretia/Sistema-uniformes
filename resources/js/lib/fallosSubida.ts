import { toast } from 'vue-sonner';
import { motivoDeFallo } from '@/lib/expediente';

/**
 * Avisos para una subida: lo que rechaza la validación, el servidor (413, 500,
 * sesión vencida) o la falta de conexión se dice junto al archivo y en un
 * aviso, en vez de la pantalla de error cruda.
 */
export function avisarFallo(form: {
    setError(campo: 'archivo', mensaje: string): unknown;
}) {
    const avisar = (estado?: number): false => {
        const motivo = motivoDeFallo(estado);
        form.setError('archivo', motivo);
        toast.error(motivo, { duration: 10000 });

        return false;
    };

    return {
        onError: (errores: Record<string, string>) => {
            toast.error(
                Object.values(errores)[0] ?? 'No se pudo subir el archivo.',
            );
        },
        // El 403 ya tiene su propio aviso global.
        onHttpException: (respuesta: { status: number }) =>
            respuesta.status === 403 ? undefined : avisar(respuesta.status),
        onNetworkError: () => avisar(),
    };
}
