/** Lado mayor de las fotos de documentos: se lee bien y pesa cerca de 1 MB. */
export const LADO_FOTO_DOCUMENTO = 2400;
const PESO_SIN_TOCAR = 1.5 * 1024 * 1024;

/**
 * Reduce las fotos pesadas del teléfono antes de subirlas. Los documentos, las
 * fotos ligeras y lo que no se pueda procesar se devuelven tal cual.
 */
export async function aligerarFoto(archivo: File): Promise<File> {
    if (!/^image\/(jpeg|png|webp)$/.test(archivo.type)) return archivo;
    if (archivo.size <= PESO_SIN_TOCAR) return archivo;

    try {
        // `from-image` respeta la orientación con que se tomó la foto.
        const foto = await createImageBitmap(archivo, {
            imageOrientation: 'from-image',
        });
        const escala = Math.min(
            1,
            LADO_FOTO_DOCUMENTO / Math.max(foto.width, foto.height),
        );
        const lienzo = document.createElement('canvas');
        lienzo.width = Math.round(foto.width * escala);
        lienzo.height = Math.round(foto.height * escala);
        const ctx = lienzo.getContext('2d');
        if (!ctx) return archivo;
        // El JPEG no tiene transparencia: sin fondo saldría negro.
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, lienzo.width, lienzo.height);
        ctx.drawImage(foto, 0, 0, lienzo.width, lienzo.height);
        foto.close();

        const blob = await new Promise<Blob | null>((listo) =>
            lienzo.toBlob(listo, 'image/jpeg', 0.85),
        );
        if (!blob || blob.size >= archivo.size) return archivo;

        return new File([blob], `${archivo.name.replace(/\.[^.]+$/, '')}.jpg`, {
            type: 'image/jpeg',
        });
    } catch {
        return archivo;
    }
}
