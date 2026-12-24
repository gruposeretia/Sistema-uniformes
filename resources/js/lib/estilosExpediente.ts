import {
    FileSpreadsheet,
    FileText,
    FileType,
    Image as ImageIcon,
} from '@lucide/vue';
import type { Component } from 'vue';

export type DibujoHoja =
    | 'tabla'
    | 'credencial'
    | 'carta'
    | 'codigo'
    | 'escudo'
    | 'recibo'
    | 'diploma'
    | 'formulario'
    | 'mapa'
    | 'tarjeta'
    | 'gota'
    | 'texto';

/** Dibujo y color de cada documento de cajón; los agregados usan el neutro. */
const ESTILOS: Record<string, { dibujo: DibujoHoja; color: string }> = {
    solicitud: { dibujo: 'formulario', color: '#6b93c4' },
    acta_nacimiento: { dibujo: 'diploma', color: '#79a876' },
    cartilla_militar: { dibujo: 'credencial', color: '#8a8f5a' },
    certificado_estudios: { dibujo: 'diploma', color: '#a67ba9' },
    comprobante_domicilio: { dibujo: 'recibo', color: '#d37b63' },
    antecedentes_penales: { dibujo: 'carta', color: '#7587a0' },
    referencias_laborales: { dibujo: 'carta', color: '#e8b85a' },
    referencias_personales: { dibujo: 'carta', color: '#cf9560' },
    croquis: { dibujo: 'mapa', color: '#55a3a0' },
    ine: { dibujo: 'credencial', color: '#c0698a' },
    curp: { dibujo: 'codigo', color: '#b5657a' },
    imss: { dibujo: 'escudo', color: '#4f9a83' },
    constancia_fiscal: { dibujo: 'codigo', color: '#79a876' },
    clabe: { dibujo: 'tarjeta', color: '#5d86b0' },
    tipo_sanguineo: { dibujo: 'gota', color: '#c9584f' },
};

const NEUTRO = { dibujo: 'texto', color: '#8b94a0' } as const;

export function estiloDocumento(clave: string | null | undefined): {
    dibujo: DibujoHoja;
    color: string;
} {
    return (clave && ESTILOS[clave]) || NEUTRO;
}

/**
 * Ícono por tipo de archivo para los que no se previsualizan.
 */
export function iconoDocumento(mime: string): Component {
    if (mime.startsWith('image/')) return ImageIcon;
    if (mime.includes('word')) return FileType;
    if (
        mime.includes('excel') ||
        mime.includes('spreadsheet') ||
        mime === 'text/csv'
    ) {
        return FileSpreadsheet;
    }

    return FileText;
}
