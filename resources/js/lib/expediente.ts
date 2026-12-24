/**
 * Tipos y lógica pura del expediente digital (búsqueda, orden, agrupación).
 * Todo ocurre sobre los documentos que ya llegaron con la página: buscar no
 * hace peticiones, por eso responde en la misma pulsación.
 */
/** Documento de la lista que se pide en todo expediente. */
export type TipoDocumento = {
    id: number;
    /** Identifica a los de cajón (dibujo y color); `null` en los agregados. */
    clave: string | null;
    nombre: string;
    ayuda: string | null;
    /** Cuántos se piden; 0 si se retiró de la lista. */
    cantidad: number;
    base: boolean;
    activo: boolean;
    /** Acompaña a la persona si cambia de empresa. */
    personal: boolean;
};

export type VersionActual = {
    id: number;
    version: number;
    nombre_archivo_original: string;
    mime: string;
    extension: string;
    peso_bytes: number;
    subido_en: string;
    subido_por: string | null;
    puede_previsualizar: boolean;
};

/** Fila de `GET .../versiones`. */
export type VersionHistorial = VersionActual & {
    hash_sha256: string;
    comentario: string | null;
};

export type Documento = {
    id: number;
    /** `null` en documentos anteriores a la lista. */
    tipo_id: number | null;
    personal: boolean;
    nombre: string;
    descripcion: string | null;
    activo: boolean;
    creado_por: string | null;
    total_versiones: number;
    version_actual: VersionActual | null;
};

export type ColaboradorMini = {
    id: number;
    nombre_completo: string;
    numero_empleado: string;
    foto_url: string | null;
};

export const EXTENSIONES_EXPEDIENTE = [
    'pdf',
    'jpg',
    'jpeg',
    'png',
    'webp',
    'xls',
    'xlsx',
    'doc',
    'docx',
    'csv',
    'txt',
];
export const PESO_MAXIMO_MB = 10;

/** Atributo `accept` de los selectores de archivo del expediente. */
export const ACCEPT_EXPEDIENTE = EXTENSIONES_EXPEDIENTE.map(
    (e) => `.${e}`,
).join(',');

/**
 * Minúsculas y sin acentos, conservando la longitud (carácter a carácter) para
 * que las posiciones encontradas sirvan para resaltar el texto original.
 */
export function normalizar(texto: string): string {
    return Array.from(texto, (c) => {
        const base = c.normalize('NFD').charAt(0).toLowerCase();

        return base.length === c.length ? base : c;
    }).join('');
}

export function terminosDe(busqueda: string): string[] {
    return normalizar(busqueda).split(/\s+/).filter(Boolean);
}

/** Un lugar de la lista: lo entregado y cuántos faltan. */
export type Renglon = {
    /** `null`: documentos que aún no se han clasificado. */
    tipo: TipoDocumento | null;
    documentos: Documento[];
    faltan: number;
};

/**
 * La lista del expediente en su orden. Cada término debe aparecer en el nombre
 * de lo que se pide o en algún dato del documento.
 */
export function armarRenglones(
    tipos: TipoDocumento[],
    documentos: Documento[],
    terminos: string[] = [],
): Renglon[] {
    const coincide = (...datos: (string | null | undefined)[]): boolean => {
        const texto = normalizar(datos.filter(Boolean).join('\n'));

        return terminos.every((t) => texto.includes(t));
    };

    return [...tipos, null]
        .map((tipo) => {
            const propios = documentos.filter(
                (d) => d.tipo_id === (tipo?.id ?? null),
            );
            const faltan = Math.max(0, (tipo?.cantidad ?? 0) - propios.length);

            return {
                tipo,
                documentos: propios
                    .filter((d) =>
                        coincide(
                            tipo?.nombre,
                            d.nombre,
                            d.descripcion,
                            d.version_actual?.nombre_archivo_original,
                            d.version_actual?.subido_por,
                        ),
                    )
                    .sort((a, b) =>
                        a.nombre.localeCompare(b.nombre, 'es', {
                            numeric: true,
                        }),
                    ),
                faltan: coincide(tipo?.nombre) ? faltan : 0,
            };
        })
        .filter((r) => r.documentos.length > 0 || r.faltan > 0);
}

/** Avance contra lo que se pide; tener de más no compensa lo que falta. */
export function avance(
    tipos: TipoDocumento[],
    documentos: Documento[],
): { completos: number; total: number } {
    const pedidos = tipos.filter((t) => t.cantidad > 0);

    return {
        total: pedidos.length,
        completos: pedidos.filter(
            (t) =>
                documentos.filter((d) => d.tipo_id === t.id).length >=
                t.cantidad,
        ).length,
    };
}

/** Nombre propuesto al subir: el de lo que se pide, numerado si ya hay uno. */
export function nombreSugerido(
    tipo: TipoDocumento,
    documentos: Documento[],
): string {
    return nombresDeLote([tipo], documentos)[0];
}

export type Fragmento = { texto: string; coincide: boolean };

/** Parte el texto en fragmentos para resaltar lo que coincide. */
export function resaltar(texto: string, terminos: string[]): Fragmento[] {
    const base = normalizar(texto);
    const marcas = Array.from({ length: texto.length }, () => false);

    for (const t of terminos) {
        for (let i = base.indexOf(t); i !== -1; i = base.indexOf(t, i + 1)) {
            marcas.fill(true, i, i + t.length);
        }
    }

    const fragmentos: Fragmento[] = [];

    for (let i = 0; i < texto.length; i++) {
        const ultimo = fragmentos.at(-1);

        if (ultimo?.coincide === marcas[i]) {
            ultimo.texto += texto[i];
        } else {
            fragmentos.push({ texto: texto[i], coincide: marcas[i] });
        }
    }

    return fragmentos;
}

/** Motivo por el que el archivo no se puede subir, o `null` si es válido. */
export function errorDeArchivo(archivo: {
    name: string;
    size: number;
}): string | null {
    const extension = archivo.name.split('.').pop()?.toLowerCase() ?? '';

    if (!EXTENSIONES_EXPEDIENTE.includes(extension)) {
        return 'Este formato no se admite. Usa PDF, imagen, Word, Excel, CSV o TXT.';
    }

    if (archivo.size > PESO_MAXIMO_MB * 1024 * 1024) {
        return `El archivo pesa más de ${PESO_MAXIMO_MB} MB.`;
    }

    return null;
}

export function formatoPeso(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/** Palabras del nombre de un documento que no lo distinguen de otros. */
const PALABRAS_COMUNES = new Set(['de', 'del', 'la', 'el', 'no', 'o', 'y']);

function palabras(texto: string): string[] {
    return normalizar(texto)
        .replace(/\(.*?\)/g, ' ')
        .split(/[^a-z0-9ñ]+/)
        .filter((p) => p && !PALABRAS_COMUNES.has(p));
}

/**
 * Qué documento es según el nombre del archivo («acta_nacimiento.pdf»). Sólo
 * si trae todas las palabras del documento; ante la duda, `null`.
 */
export function tipoPorNombre(
    archivo: string,
    tipos: TipoDocumento[],
): TipoDocumento | null {
    const presentes = new Set(palabras(archivo.replace(/\.[^.]+$/, '')));
    const candidatos = tipos
        .map((tipo) => ({ tipo, claves: palabras(tipo.nombre) }))
        .filter(
            ({ claves }) =>
                claves.length > 0 && claves.every((c) => presentes.has(c)),
        )
        .sort((a, b) => b.claves.length - a.claves.length);

    return candidatos.length &&
        candidatos[0].claves.length !== candidatos[1]?.claves.length
        ? candidatos[0].tipo
        : null;
}

/** Nombre de cada archivo del lote, numerado contra lo guardado y entre sí. */
export function nombresDeLote(
    elegidos: (TipoDocumento | null)[],
    documentos: Documento[],
): string[] {
    const usados = new Map<number, number>();

    return elegidos.map((tipo) => {
        if (!tipo) return '';
        const previos =
            usados.get(tipo.id) ??
            documentos.filter((d) => d.tipo_id === tipo.id).length;
        usados.set(tipo.id, previos + 1);

        return previos ? `${tipo.nombre} ${previos + 1}` : tipo.nombre;
    });
}

/** Por qué falló una subida, según lo que respondió el servidor. */
export function motivoDeFallo(estado?: number): string {
    switch (estado) {
        case 413:
            return `El servidor no aceptó el tamaño del archivo (máximo ${PESO_MAXIMO_MB} MB).`;
        case 401:
        case 419:
            return 'Tu sesión terminó. Vuelve a entrar para continuar.';
        case 403:
            return 'No tienes permiso para subir documentos.';
        case undefined:
            return 'Se perdió la conexión. Revisa tu internet e inténtalo de nuevo.';
        default:
            return 'El servidor no pudo guardar el archivo. Inténtalo de nuevo.';
    }
}

/** Tiempo que falta al ritmo que se lleva; `null` si aún no se puede saber. */
export function tiempoRestante(
    enviados: number,
    total: number,
    transcurridoMs: number,
): string | null {
    if (enviados <= 0 || transcurridoMs < 1500 || enviados >= total) {
        return null;
    }
    const segundos = Math.ceil(
        ((total - enviados) * transcurridoMs) / enviados / 1000,
    );

    return segundos < 60
        ? `Faltan unos ${segundos} s`
        : `Faltan unos ${Math.ceil(segundos / 60)} min`;
}
