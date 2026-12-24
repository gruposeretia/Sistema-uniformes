<?php

namespace App\Enums;

/**
 * Clasificación interna de un documento del expediente: decide su visibilidad
 * entre empresas. El usuario no la elige; la hereda de su
 * `TipoDocumentoExpediente`. `Identificacion` es SÓLO para el INE: de ahí lo
 * toman Entregas y Devoluciones (`ServicioIdentidadColaborador`).
 */
enum CategoriaDocumentoExpediente: string
{
    case Identificacion = 'identificacion';
    case Personal = 'personal';
    case Contratos = 'contratos';
    case Fiscal = 'fiscal';
    case SeguridadSocial = 'seguridad_social';
    case Comprobantes = 'comprobantes';
    case Constancias = 'constancias';
    case EntregasAcuses = 'entregas_acuses';
    case Otros = 'otros';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Identificacion => 'Identificación',
            self::Personal => 'Personal',
            self::Contratos => 'Contratos',
            self::Fiscal => 'Fiscal',
            self::SeguridadSocial => 'Seguridad social',
            self::Comprobantes => 'Comprobantes',
            self::Constancias => 'Constancias',
            self::EntregasAcuses => 'Entregas / acuses',
            self::Otros => 'Otros',
        };
    }

    /**
     * ¿Los documentos de esta carpeta pertenecen a la PERSONA y la acompañan
     * si cambia de empresa? Identidad y datos de gobierno viajan; el resto es
     * documentación de la relación laboral con una empresa concreta y su
     * visibilidad queda CONGELADA a la empresa bajo la que se incorporó cada
     * versión (ver `documento_expediente_version_empresa` + `ServicioExpediente`).
     */
    public function viajaConLaPersona(): bool
    {
        return match ($this) {
            self::Identificacion, self::Personal, self::Fiscal, self::SeguridadSocial => true,
            default => false,
        };
    }
}
