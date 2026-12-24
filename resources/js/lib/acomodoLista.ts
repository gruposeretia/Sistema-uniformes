/** Alto normal de la lista de un buscador, en px. */
export const ALTO_LISTA = 224;
/** Lo que ocupan el campo de búsqueda y los bordes. */
const MARCO = 64;
/** Lo que agregan "+ Crear" o la sugerencia. */
const EXTRA = 38;
/** Menos de dos renglones ya no sirve: mejor que la ventana haga scroll. */
const MINIMO = 80;

/** Abre hacia abajo salvo que no quepa y arriba haya más espacio. */
export function acomodoLista(
    arriba: number,
    abajo: number,
    conExtra = false,
): { haciaArriba: boolean; alto: number } {
    const marco = MARCO + (conExtra ? EXTRA : 0);
    const haciaArriba = abajo < marco + ALTO_LISTA && arriba > abajo;
    const libre = (haciaArriba ? arriba : abajo) - marco;

    return {
        haciaArriba,
        alto: Math.round(Math.min(ALTO_LISTA, Math.max(MINIMO, libre))),
    };
}
