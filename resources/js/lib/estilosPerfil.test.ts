import { Footprints, Package, Shirt, Smartphone } from '@lucide/vue';
import { describe, expect, it } from 'vitest';
import { estiloActivo, Pantalon } from '@/lib/estilosPerfil';

describe('estiloActivo', () => {
    it('reconoce el activo sin importar acentos ni mayúsculas', () => {
        expect(estiloActivo('PANTALÓN Operativo').icono).toBe(Pantalon);
        expect(estiloActivo('Camisa Operativa').icono).toBe(Shirt);
        expect(estiloActivo('Calzado de Seguridad').icono).toBe(Footprints);
        expect(estiloActivo('Teléfono corporativo').icono).toBe(Smartphone);
    });

    it('usa el dibujo neutro para lo que no reconoce', () => {
        expect(estiloActivo('Escritorio ejecutivo').icono).toBe(Package);
    });
});
