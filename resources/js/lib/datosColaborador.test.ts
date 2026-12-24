import { expect, it } from 'vitest';
import { textoDeDatos } from './datosColaborador';

it('copia cada dato con su nombre, uno por línea y sin los vacíos', () => {
    expect(
        textoDeDatos([
            { nombre: 'Nombre completo', valor: 'Ana Ruiz ' },
            { nombre: 'CURP', valor: 'RUAA900702MDFBRL01' },
            { nombre: 'Correo', valor: null },
            { nombre: 'Puesto', valor: ' ' },
        ]),
    ).toBe('Nombre completo: Ana Ruiz\nCURP: RUAA900702MDFBRL01');
});
