<?php

namespace App\Models;

use App\Enums\CategoriaDocumentoExpediente;
use App\Models\Concerns\NombreNormalizado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Documento que se pide en todo expediente. Catálogo de PLATAFORMA: los `base`
 * vienen de cajón y son fijos; el resto lo agrega el usuario con "Otro".
 *
 * @property int $id
 * @property string|null $clave
 * @property string $nombre
 * @property string $nombre_normalizado
 * @property string|null $ayuda
 * @property CategoriaDocumentoExpediente $categoria
 * @property int $cantidad_requerida
 * @property bool $base
 * @property bool $activo
 * @property int $orden
 */
class TipoDocumentoExpediente extends Model
{
    use NombreNormalizado;

    /** Único tipo que Entregas y Devoluciones usan para verificar identidad. */
    public const CLAVE_INE = 'ine';

    protected $table = 'tipos_documento_expediente';

    protected $fillable = [
        'nombre',
        'categoria',
        'activo',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaDocumentoExpediente::class,
            'cantidad_requerida' => 'integer',
            'base' => 'boolean',
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    /**
     * @return HasMany<DocumentoExpediente, $this>
     */
    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoExpediente::class, 'tipo_documento_id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public static function ine(): self
    {
        return self::query()->where('clave', self::CLAVE_INE)->firstOrFail();
    }
}
