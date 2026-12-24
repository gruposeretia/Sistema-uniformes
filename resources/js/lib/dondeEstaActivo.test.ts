import { describe, expect, it } from 'vitest';
import { SIN_TALLA, columnasTalla, porRenglon } from './dondeEstaActivo';

describe('columnasTalla', () => {
    it('respeta el orden del activo y agrega al final las que ya no tiene', () => {
        expect(
            columnasTalla(
                ['S', 'M', 'L'],
                [{ talla: 'L' }, { talla: 'XL' }],
                [{ talla: 'S' }],
            ),
        ).toEqual(['S', 'M', 'L', 'XL']);
    });

    it('sin tallas deja una sola columna', () => {
        expect(columnasTalla([], [{ talla: null }, { talla: null }])).toEqual([
            SIN_TALLA,
        ]);
    });
});

describe('porRenglon', () => {
    it('junta las tallas de una persona sin mezclar finalidades', () => {
        const filas = [
            { quien: 1, grupo: 'uso', talla: 'S', cantidad: 1 },
            { quien: 1, grupo: 'uso', talla: 'M', cantidad: 2 },
            { quien: 1, grupo: 'redistribuir', talla: 'M', cantidad: 5 },
            { quien: 2, grupo: 'uso', talla: null, cantidad: 3 },
        ];

        const renglones = porRenglon(filas, (f) => `${f.grupo}|${f.quien}`);

        expect(renglones.map((r) => [r.porTalla, r.total])).toEqual([
            [{ S: 1, M: 2 }, 3],
            [{ M: 5 }, 5],
            [{ [SIN_TALLA]: 3 }, 3],
        ]);
    });
});
