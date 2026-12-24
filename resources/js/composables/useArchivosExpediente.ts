import { onBeforeUnmount } from 'vue';
import type { VersionActual } from '@/lib/expediente';

export type ArchivoAbierto = { url: string; blob: Blob };

/** Archivos que se conservan abiertos: alcanza para ir y volver al instante. */
const MAXIMO_EN_MEMORIA = 10;
const PESO_MAXIMO_PRECARGA = 6 * 1024 * 1024;

/**
 * Archivos del expediente ya descargados, por id de versión (una versión nunca
 * cambia de contenido). Volver a un documento, o pasar al siguiente ya
 * precargado, no espera a la red. Vive sólo en memoria y se libera al salir:
 * son documentos personales y no deben quedar en el equipo.
 */
export function useArchivosExpediente(base: string) {
    const abiertos = new Map<number, Promise<ArchivoAbierto>>();

    function liberar(id: number): void {
        const archivo = abiertos.get(id);
        abiertos.delete(id);
        archivo?.then(
            ({ url }) => URL.revokeObjectURL(url),
            () => undefined,
        );
    }

    async function descargar(
        documentoId: number,
        versionId: number,
    ): Promise<ArchivoAbierto> {
        const respuesta = await fetch(
            `${base}/${documentoId}/versiones/${versionId}/ver`,
            { credentials: 'same-origin' },
        );

        if (!respuesta.ok) {
            throw new Error(
                respuesta.status === 404
                    ? 'El archivo ya no está disponible.'
                    : 'No se pudo abrir el archivo.',
            );
        }

        const blob = await respuesta.blob();

        return { blob, url: URL.createObjectURL(blob) };
    }

    function abrir(
        documentoId: number,
        versionId: number,
    ): Promise<ArchivoAbierto> {
        const guardado = abiertos.get(versionId);

        if (guardado) {
            // Vuelve a ser el más reciente (Map conserva orden de inserción).
            abiertos.delete(versionId);
            abiertos.set(versionId, guardado);

            return guardado;
        }

        const archivo = descargar(documentoId, versionId);
        abiertos.set(versionId, archivo);
        // Un fallo no se recuerda: reintentar vuelve a pedirlo.
        archivo.catch(() => {
            if (abiertos.get(versionId) === archivo) abiertos.delete(versionId);
        });

        if (abiertos.size > MAXIMO_EN_MEMORIA) {
            const masAntiguo = abiertos.keys().next().value;
            if (masAntiguo !== undefined) liberar(masAntiguo);
        }

        return archivo;
    }

    function precargar(
        documentoId: number,
        version: VersionActual | null | undefined,
    ): void {
        if (
            version?.puede_previsualizar &&
            version.peso_bytes <= PESO_MAXIMO_PRECARGA
        ) {
            abrir(documentoId, version.id).catch(() => undefined);
        }
    }

    onBeforeUnmount(() => {
        for (const id of abiertos.keys()) liberar(id);
    });

    return { abrir, precargar };
}

export type ArchivosExpediente = ReturnType<typeof useArchivosExpediente>;
