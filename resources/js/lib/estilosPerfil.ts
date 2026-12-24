import {
    BriefcaseBusiness,
    Eye,
    Factory,
    Footprints,
    Glasses,
    Hand,
    HardHat,
    KeyRound,
    Laptop,
    Monitor,
    Package,
    Radio,
    ShieldCheck,
    Shirt,
    Smartphone,
    Truck,
    UserRound,
    Users,
    Warehouse,
    Wrench,
    createLucideIcon,
} from '@lucide/vue';
import type { Component } from 'vue';

/** Colores del perfil: los mismos tonos de las carpetas del expediente. */
export const COLOR = {
    azul: '#5d86b0',
    verde: '#4f9a83',
    ambar: '#d9a441',
    morado: '#a67ba9',
    rosa: '#c0698a',
    terracota: '#d37b63',
    turquesa: '#55a3a0',
    rojo: '#c9584f',
    neutro: '#8b94a0',
} as const;

/** Lucide no trae pantalón. */
export const Pantalon = createLucideIcon('Pantalon', [
    ['path', { d: 'M7 3h10l2 18h-5l-2-11-2 11H5L7 3Z', key: 'pierna' }],
    ['path', { d: 'M6.6 7h10.8', key: 'pretina' }],
]);

type EstiloActivo = { icono: Component; color: string };

/** El catálogo es libre, así que el dibujo se deduce del nombre del activo. */
const ACTIVOS: [RegExp, EstiloActivo][] = [
    [
        /camis|playera|polo|chamarra|chaleco|sudadera|sueter|filipina|bata|uniforme|overol|impermeable/,
        { icono: Shirt, color: COLOR.azul },
    ],
    [/pantalon|jeans|falda/, { icono: Pantalon, color: COLOR.verde }],
    [
        /calzado|bota|zapato|tenis/,
        { icono: Footprints, color: COLOR.terracota },
    ],
    [/casco|gorra|sombrero|cachucha/, { icono: HardHat, color: COLOR.ambar }],
    [/guante/, { icono: Hand, color: COLOR.verde }],
    [/lente|gafas|careta/, { icono: Glasses, color: COLOR.turquesa }],
    [/laptop|notebook|portatil/, { icono: Laptop, color: COLOR.morado }],
    [
        /monitor|pantalla|computadora|\bpc\b/,
        { icono: Monitor, color: COLOR.morado },
    ],
    [
        /celular|telefono|tablet|movil|iphone/,
        { icono: Smartphone, color: COLOR.rosa },
    ],
    [/radio/, { icono: Radio, color: COLOR.turquesa }],
    [
        /vehiculo|camioneta|automovil|\bauto\b|motocicleta/,
        { icono: Truck, color: COLOR.verde },
    ],
    [
        /herramienta|taladro|martillo|llave|desarmador/,
        { icono: Wrench, color: COLOR.ambar },
    ],
];

const limpiar = (texto: string): string =>
    texto
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

export function estiloActivo(nombre: string): EstiloActivo {
    const limpio = limpiar(nombre);

    return (
        ACTIVOS.find(([patron]) => patron.test(limpio))?.[1] ?? {
            icono: Package,
            color: COLOR.neutro,
        }
    );
}

const CATALOGO: [RegExp, EstiloActivo][] = [
    [/prenda|superior|abrigo|ropa/, { icono: Shirt, color: COLOR.azul }],
    [/inferior/, { icono: Pantalon, color: COLOR.verde }],
    [/accesorio|proteccion/, { icono: HardHat, color: COLOR.ambar }],
    [/computo/, { icono: Laptop, color: COLOR.morado }],
];

/** Tipos y categorías: mismo dibujo que los activos que agrupan. */
export function estiloCatalogo(nombre: string): EstiloActivo {
    const limpio = limpiar(nombre);

    return (
        CATALOGO.find(([patron]) => patron.test(limpio))?.[1] ??
        estiloActivo(nombre)
    );
}

const AREAS: [RegExp, Component][] = [
    [/almacen|inventario/, Warehouse],
    [/logistica|transporte|reparto/, Truck],
    [/mantenimiento|taller/, Wrench],
    [/produccion|planta|manufactura/, Factory],
    [/sistemas|tecnologia/, Laptop],
    [/administra|finanzas|contab|direccion|juridic/, BriefcaseBusiness],
];

export function iconoArea(nombre: string): Component {
    const limpio = limpiar(nombre);

    return AREAS.find(([patron]) => patron.test(limpio))?.[1] ?? Users;
}

const ROTACION = [
    COLOR.azul,
    COLOR.verde,
    COLOR.terracota,
    COLOR.morado,
    COLOR.ambar,
    COLOR.turquesa,
    COLOR.rosa,
];

/** Color estable para un nombre (persona, empresa, área): siempre el mismo. */
export function colorDe(texto: string | null | undefined): string {
    let suma = 7;
    for (const letra of texto ?? '') {
        suma = (suma * 31 + letra.charCodeAt(0)) >>> 0;
    }

    return ROTACION[suma % ROTACION.length];
}

export type NivelExistencia = 'agotado' | 'bajo' | 'normal';

export function nivelExistencia(
    cantidad: number,
    minimo: number,
): NivelExistencia {
    if (cantidad <= 0) return 'agotado';

    return cantidad <= minimo ? 'bajo' : 'normal';
}

const ICONOS_ROL: Record<string, Component> = {
    superadministrador: ShieldCheck,
    administrador: BriefcaseBusiness,
    supervisor: Eye,
    encargado: Warehouse,
    colaborador: UserRound,
};

/** Dibujo de cada rol base; los personalizados llevan una llave. */
export function iconoRol(nombre: string): Component {
    return ICONOS_ROL[nombre] ?? KeyRound;
}
