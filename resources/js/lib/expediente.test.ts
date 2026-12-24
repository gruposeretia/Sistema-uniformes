import { describe, expect, it } from 'vitest';
import {
    armarRenglones,
    avance,
    errorDeArchivo,
    nombresDeLote,
    nombreSugerido,
    resaltar,
    terminosDe,
    tiempoRestante,
    tipoPorNombre,
} from './expediente';
import type { Documento, TipoDocumento } from './expediente';

function tipo(
    id: number,
    nombre: string,
    extra: Partial<TipoDocumento> = {},
): TipoDocumento {
    return {
        id,
        nombre,
        clave: null,
        ayuda: null,
        cantidad: 1,
        base: true,
        activo: true,
        personal: true,
        ...extra,
    };
}

function doc(id: number, nombre: string, tipoId: number | null): Documento {
    return {
        id,
        nombre,
        tipo_id: tipoId,
        personal: true,
        descripcion: null,
        activo: true,
        creado_por: null,
        total_versiones: 1,
        version_actual: null,
    };
}

const tipos = [
    tipo(1, 'Acta de nacimiento'),
    tipo(2, 'Referencias laborales', { cantidad: 2 }),
    tipo(3, 'Tipo sanguíneo'),
    tipo(4, 'Licencia', { cantidad: 0, activo: false }),
];
const documentos = [
    doc(12, 'Carta 10', 2),
    doc(11, 'Tipo A+', 3),
    doc(13, 'Contrato viejo', null),
];

describe('armarRenglones', () => {
    const resumen = (q = '') =>
        armarRenglones(tipos, documentos, terminosDe(q)).map((r) => [
            r.tipo?.id ?? null,
            r.documentos.map((d) => d.id),
            r.faltan,
        ]);

    it('sigue el orden de la lista, dice cuántos faltan y no pierde lo sin clasificar', () => {
        expect(resumen()).toEqual([
            [1, [], 1],
            [2, [12], 1],
            [3, [11], 0],
            [null, [13], 0],
        ]);
    });

    it('busca sin acentos por lo que se pide o por el documento', () => {
        expect(resumen('SANGUINEO')).toEqual([[3, [11], 0]]);
        expect(resumen('nacimiento')).toEqual([[1, [], 1]]);
        expect(resumen('carta')).toEqual([[2, [12], 0]]);
    });

    it('un documento retirado de la lista se ve mientras tenga archivos', () => {
        const renglones = armarRenglones(tipos, [doc(20, 'Licencia', 4)]);

        expect(renglones.at(-1)).toMatchObject({ faltan: 0 });
        expect(renglones.at(-1)?.documentos).toHaveLength(1);
    });
});

it('el avance exige la cantidad pedida y no cuenta lo retirado', () => {
    expect(avance(tipos, documentos)).toEqual({ completos: 1, total: 3 });
});

it('numera el nombre propuesto cuando ya hay uno', () => {
    expect(nombreSugerido(tipos[0], documentos)).toBe('Acta de nacimiento');
    expect(nombreSugerido(tipos[1], documentos)).toBe(
        'Referencias laborales 2',
    );
});

it('resalta sobre el texto original aunque lleve acentos', () => {
    expect(resaltar('Identificación', terminosDe('cion'))).toEqual([
        { texto: 'Identifica', coincide: false },
        { texto: 'ción', coincide: true },
    ]);
});

it('rechaza formatos no admitidos y archivos de más de 10 MB', () => {
    const mb = 1024 * 1024;

    expect(errorDeArchivo({ name: 'a.PDF', size: 10 * mb })).toBeNull();
    expect(errorDeArchivo({ name: 'a.pdf', size: 10 * mb + 1 })).toContain(
        '10 MB',
    );
    expect(errorDeArchivo({ name: 'a.exe', size: 1 })).toContain('formato');
});

it('reconoce el documento por el nombre del archivo sólo si es claro', () => {
    const lista = [
        tipo(1, 'Acta de nacimiento'),
        tipo(2, 'INE (IFE)'),
        tipo(3, 'CURP'),
    ];
    const reconocer = (n: string) => tipoPorNombre(n, lista)?.id ?? null;

    expect(reconocer('ACTA_NACIMIENTO juan.pdf')).toBe(1);
    expect(reconocer('ine-frente.jpg')).toBe(2);
    expect(reconocer('acta.pdf')).toBeNull();
    expect(reconocer('cine.jpg')).toBeNull();
    expect(reconocer('curp e ine.pdf')).toBeNull();
});

it('numera los repetidos de un lote contra lo guardado y entre sí', () => {
    expect(
        nombresDeLote([tipos[1], null, tipos[1], tipos[0]], documentos),
    ).toEqual([
        'Referencias laborales 2',
        '',
        'Referencias laborales 3',
        'Acta de nacimiento',
    ]);
});

it('calcula lo que falta de la subida sólo cuando ya hay ritmo', () => {
    expect(tiempoRestante(50, 100, 10_000)).toBe('Faltan unos 10 s');
    expect(tiempoRestante(10, 100, 20_000)).toBe('Faltan unos 3 min');
    expect(tiempoRestante(50, 100, 500)).toBeNull();
    expect(tiempoRestante(0, 100, 9_000)).toBeNull();
    expect(tiempoRestante(100, 100, 9_000)).toBeNull();
});
