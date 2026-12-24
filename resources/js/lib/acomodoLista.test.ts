import { expect, it } from 'vitest';
import { ALTO_LISTA, acomodoLista } from './acomodoLista';

it('se abre hacia abajo cuando cabe completa', () => {
    expect(acomodoLista(500, 400)).toEqual({
        haciaArriba: false,
        alto: ALTO_LISTA,
    });
});

it('se abre hacia arriba en el último campo de una ventana', () => {
    expect(acomodoLista(420, 90)).toEqual({
        haciaArriba: true,
        alto: ALTO_LISTA,
    });
});

it('se encoge a lo que cabe, sin volverse inservible', () => {
    expect(acomodoLista(100, 200)).toEqual({ haciaArriba: false, alto: 136 });
    expect(acomodoLista(40, 60).alto).toBe(80);
});
