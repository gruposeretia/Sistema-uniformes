/**
 * Acomoda lo que manda el servidor en renglones con una columna por talla.
 * Sólo ordena para mostrar: las cantidades ya vienen calculadas.
 */

/** Columna de lo que no lleva talla. */
export const SIN_TALLA = '';

type ConTalla = { talla: string | null; cantidad: number };

export type RenglonTallas<T> = {
    clave: string;
    origen: T;
    porTalla: Record<string, number>;
    total: number;
};

/** Las tallas del activo en su orden, y al final las que ya no tiene. */
export function columnasTalla(
    delActivo: string[],
    ...conTalla: { talla: string | null }[][]
): string[] {
    const usadas = conTalla.flat().map((x) => x.talla ?? SIN_TALLA);

    return [...new Set([...delActivo, ...usadas])];
}

/** Junta en un renglón todas las tallas que comparten clave. */
export function porRenglon<T extends ConTalla>(
    filas: T[],
    clave: (fila: T) => string,
): RenglonTallas<T>[] {
    const renglones = new Map<string, RenglonTallas<T>>();

    for (const fila of filas) {
        const k = clave(fila);
        const talla = fila.talla ?? SIN_TALLA;
        const renglon = renglones.get(k) ?? {
            clave: k,
            origen: fila,
            porTalla: {},
            total: 0,
        };
        renglon.porTalla[talla] =
            (renglon.porTalla[talla] ?? 0) + fila.cantidad;
        renglon.total += fila.cantidad;
        renglones.set(k, renglon);
    }

    return [...renglones.values()];
}
