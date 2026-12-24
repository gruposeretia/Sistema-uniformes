export type DatoCopiable = { nombre: string; valor: string | null };

/** "CURP: XXXX", un dato por línea; lo que está vacío no se copia. */
export function textoDeDatos(datos: DatoCopiable[]): string {
    return datos
        .filter((d) => d.valor?.trim())
        .map((d) => `${d.nombre}: ${d.valor!.trim()}`)
        .join('\n');
}
