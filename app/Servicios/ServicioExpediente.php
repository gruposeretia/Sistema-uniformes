<?php

namespace App\Servicios;

use App\Enums\CategoriaDocumentoExpediente;
use App\Models\Colaborador;
use App\Models\DocumentoExpediente;
use App\Models\TipoDocumentoExpediente;
use App\Models\User;
use App\Models\VersionDocumentoExpediente;
use App\Soporte\AccesoEmpresa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Arma el payload del expediente digital de un colaborador (carpetas +
 * documentos + permisos del usuario actual). Única fuente de verdad: la usan
 * tanto la página dedicada del expediente (`DocumentoExpedienteController::index()`)
 * como el perfil del colaborador, que lo embebe como pestaña.
 *
 * AISLAMIENTO MULTIEMPRESA (traslado de colaborador entre empresas):
 *
 * - Categorías PERSONALES (`CategoriaDocumentoExpediente::viajaConLaPersona()`
 *   → Identificación / Personal / Fiscal / Seguridad social): viajan con la persona; las
 *   ve el CUSTODIO ACTUAL (acceso a la empresa actual del colaborador) o el
 *   alcance global. Un usuario con acceso sólo por empresa de ORIGEN NO es
 *   custodio y NO las ve.
 * - Categorías EMPRESARIALES: se filtran POR VERSIÓN. Cada versión sólo es
 *   visible para quien tenga acceso a la empresa bajo la que se incorporó
 *   (`version->empresaOrigenId()`) — sea el custodio actual de esa empresa o un
 *   usuario con acceso histórico a la empresa de origen. La "versión vigente"
 *   que ve un usuario es la de número más alto ENTRE LAS VISIBLES para él.
 *
 * La AUTORIZACIÓN de las rutas de LECTURA (`puedeAbrirExpediente()`) admite el
 * acceso a la empresa ACTUAL o a la empresa de origen de al menos una versión
 * empresarial. Las rutas de ESCRITURA siguen exigiendo empresa ACTUAL
 * (`ColaboradorPolicy::administrarExpediente`), sin cambios.
 */
class ServicioExpediente
{
    /**
     * Mimes que se pueden mostrar inline (`Content-Disposition: inline`) en
     * el navegador. Todo lo demás (Excel, Word…) sólo se ofrece para
     * descargar, nunca inline.
     *
     * @var list<string>
     */
    public const MIMES_PREVIEW_INLINE = [
        'image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'text/plain', 'text/csv',
    ];

    public static function esPrevisualizable(string $mime): bool
    {
        return in_array($mime, self::MIMES_PREVIEW_INLINE, true);
    }

    /**
     * Estados de filtro válidos para un usuario que SÍ puede ver eliminados.
     * Cualquier otro valor (incluyendo el de un usuario sin ese permiso) cae
     * en "activos" — los documentos eliminados son contenido archivado, nunca
     * el default.
     *
     * @var list<string>
     */
    private const FILTROS_CON_ELIMINADOS = ['eliminados', 'todos'];

    /** Lado mayor (px) de la miniatura de la lista. */
    private const MINIATURA_LADO = 240;

    /** GD descomprime ~5 bytes por píxel: por encima de esto no se intenta. */
    private const MINIATURA_MAX_PIXELES = 16_000_000;

    /**
     * ¿El usuario puede ver ESTA versión concreta?
     *
     * - Alcance global → siempre.
     * - Personal (viaja con la persona) → sólo el CUSTODIO ACTUAL (acceso a la
     *   empresa actual del colaborador). Un usuario con acceso sólo histórico
     *   NO es custodio.
     * - Empresarial → por empresa de ORIGEN de la versión (custodio actual de
     *   esa empresa o acceso histórico a ella). Sin origen registrado
     *   (no debería tras el backfill) → fail-closed: sólo el custodio actual.
     */
    public function usuarioPuedeVerVersion(User $usuario, DocumentoExpediente $documento, VersionDocumentoExpediente $version): bool
    {
        if ($usuario->tieneAlcanceGlobal()) {
            return true;
        }

        $documento->loadMissing('colaborador:id,empresa_id');
        $esCustodioActual = $documento->colaborador !== null
            && $usuario->puedeAccederEmpresa($documento->colaborador->empresa_id);

        if ($documento->categoria->viajaConLaPersona()) {
            return $esCustodioActual;
        }

        $empresaOrigenId = $version->empresaOrigenId();

        if ($empresaOrigenId === null) {
            return $esCustodioActual;
        }

        return $usuario->puedeAccederEmpresa($empresaOrigenId);
    }

    /**
     * Versiones del documento visibles para el usuario, ordenadas de la más
     * reciente a la más antigua.
     *
     * @return Collection<int, VersionDocumentoExpediente>
     */
    public function versionesVisibles(User $usuario, DocumentoExpediente $documento): Collection
    {
        return $documento->versiones
            ->filter(fn (VersionDocumentoExpediente $v): bool => $this->usuarioPuedeVerVersion($usuario, $documento, $v))
            ->sortByDesc('version')
            ->values();
    }

    /**
     * Versión VIGENTE para el usuario: la de número más alto entre las que
     * puede ver. `null` si no hay ninguna visible.
     */
    public function versionVigenteVisible(User $usuario, DocumentoExpediente $documento): ?VersionDocumentoExpediente
    {
        return $this->versionesVisibles($usuario, $documento)->first();
    }

    /**
     * ¿El documento (slot) aparece para el usuario? Personal → sólo el custodio
     * actual (o global). Empresarial → sólo si tiene al menos una versión
     * visible.
     */
    public function slotVisible(User $usuario, DocumentoExpediente $documento): bool
    {
        if ($usuario->tieneAlcanceGlobal()) {
            return true;
        }

        if ($documento->categoria->viajaConLaPersona()) {
            $documento->loadMissing('colaborador:id,empresa_id');

            return $documento->colaborador !== null
                && $usuario->puedeAccederEmpresa($documento->colaborador->empresa_id);
        }

        return $this->versionesVisibles($usuario, $documento)->isNotEmpty();
    }

    /**
     * ¿El usuario puede abrir las rutas de LECTURA del expediente de este
     * colaborador? Requiere el permiso correspondiente Y acceso a la empresa
     * ACTUAL del colaborador O a la empresa de ORIGEN de al menos una versión
     * empresarial de su expediente (acceso histórico, sólo lectura).
     *
     * @param  'ver'|'descargar'  $accion
     */
    public function puedeAbrirExpediente(User $usuario, Colaborador $colaborador, string $accion): bool
    {
        $permiso = $accion === 'descargar'
            ? 'colaboradores.expediente-descargar'
            : 'colaboradores.expediente-ver';

        if (! $usuario->can($permiso)) {
            return false;
        }

        return $usuario->tieneAlcanceGlobal()
            || $usuario->puedeAccederEmpresa($colaborador->empresa_id)
            || $this->tieneAccesoHistorico($usuario, $colaborador);
    }

    /**
     * ¿El usuario tiene acceso histórico de LECTURA al expediente de este
     * colaborador? = tiene acceso a la empresa de origen de al menos una
     * versión de una categoría EMPRESARIAL de su expediente. Nunca por
     * categorías personales (esas viajan con el custodio actual).
     */
    public function tieneAccesoHistorico(User $usuario, Colaborador $colaborador): bool
    {
        if ($usuario->tieneAlcanceGlobal() || $usuario->puedeAccederEmpresa($colaborador->empresa_id)) {
            return true;
        }

        $idsAutorizados = app(AccesoEmpresa::class)->idsAutorizados($usuario);

        if ($idsAutorizados->isEmpty()) {
            return false;
        }

        $empresariales = collect(CategoriaDocumentoExpediente::cases())
            ->reject(fn (CategoriaDocumentoExpediente $c): bool => $c->viajaConLaPersona())
            ->map(fn (CategoriaDocumentoExpediente $c): string => $c->value)
            ->all();

        return DB::table('documento_expediente_version_empresa as ve')
            ->join('documento_expediente_versiones as v', 'v.id', '=', 've.documento_expediente_version_id')
            ->join('documentos_expediente as d', 'd.id', '=', 'v.documento_expediente_id')
            ->where('d.colaborador_id', $colaborador->getKey())
            ->whereIn('d.categoria', $empresariales)
            ->whereIn('ve.empresa_id', $idsAutorizados)
            ->exists();
    }

    /**
     * Cuántos slots del expediente ve el usuario (para el KPI del perfil).
     */
    public function contarSlotsVisibles(Colaborador $colaborador, User $usuario): int
    {
        return $this->cargarDocumentos($colaborador)
            ->filter(fn (DocumentoExpediente $d): bool => $d->activo && $this->slotVisible($usuario, $d))
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Colaborador $colaborador, User $usuario, string $filtroEstado = 'activos'): array
    {
        $puedeVerEliminados = $usuario->can('administrarExpediente', $colaborador);
        $filtroAplicado = $puedeVerEliminados && in_array($filtroEstado, self::FILTROS_CON_ELIMINADOS, true)
            ? $filtroEstado
            : 'activos';

        $documentos = $this->cargarDocumentos($colaborador)
            ->filter(function (DocumentoExpediente $d) use ($filtroAplicado): bool {
                return match ($filtroAplicado) {
                    'activos' => $d->activo,
                    'eliminados' => ! $d->activo,
                    default => true,
                };
            })
            ->filter(fn (DocumentoExpediente $d): bool => $this->slotVisible($usuario, $d))
            ->sortBy('nombre')
            ->values();

        return [
            'tipos' => $this->tiposPayload($colaborador, $usuario, $documentos),
            // Renombrar o quitar documentos de la lista afecta a todas las empresas.
            'puedeConfigurar' => $usuario->can('colaboradores.expediente-administrar') && $usuario->tieneAlcanceGlobal(),
            'documentos' => $documentos->map(fn (DocumentoExpediente $d): array => $this->documentoPayload($d, $usuario))->all(),
            // Escritura: sólo empresa ACTUAL. Descarga: incluye acceso histórico
            // (coincide con lo que permiten las rutas).
            'puedeAdministrar' => $usuario->can('administrarExpediente', $colaborador),
            'puedeDescargar' => $this->puedeAbrirExpediente($usuario, $colaborador, 'descargar'),
            'puedeVerEliminados' => $puedeVerEliminados,
            'filtroEstado' => $filtroAplicado,
        ];
    }

    /**
     * Documentación que se pide. Un tipo retirado sigue apareciendo mientras
     * esta persona tenga documentos de él. Quien sólo tiene acceso HISTÓRICO
     * recibe únicamente los tipos de lo que ve: decirle que "falta" algo que
     * no puede ver sería falso.
     *
     * @param  Collection<int, DocumentoExpediente>  $documentos
     * @return array<int, array<string, mixed>>
     */
    private function tiposPayload(Colaborador $colaborador, User $usuario, Collection $documentos): array
    {
        $usados = $documentos->pluck('tipo_documento_id')->filter()->unique()->values();
        $esCustodio = $usuario->tieneAlcanceGlobal() || $usuario->puedeAccederEmpresa($colaborador->empresa_id);

        return TipoDocumentoExpediente::query()
            ->where(fn ($q) => $q
                ->whereIn('id', $usados)
                ->when($esCustodio, fn ($s) => $s->orWhere('activo', true)))
            ->orderBy('orden')
            ->get()
            ->map(fn (TipoDocumentoExpediente $t): array => [
                'id' => $t->id,
                'clave' => $t->clave,
                'nombre' => $t->nombre,
                'ayuda' => $t->ayuda,
                'cantidad' => $t->activo ? $t->cantidad_requerida : 0,
                'base' => $t->base,
                'activo' => $t->activo,
                'personal' => $t->categoria->viajaConLaPersona(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function documentoPayload(DocumentoExpediente $documento, User $usuario): array
    {
        $visibles = $this->versionesVisibles($usuario, $documento);
        $actual = $visibles->first();

        return [
            'id' => $documento->id,
            'categoria' => $documento->categoria->value,
            'tipo_id' => $documento->tipo_documento_id,
            'personal' => $documento->categoria->viajaConLaPersona(),
            'nombre' => $documento->nombre,
            'descripcion' => $documento->descripcion,
            'activo' => $documento->activo,
            'creado_por' => $documento->creadoPor?->name,
            'total_versiones' => $visibles->count(),
            'version_actual' => $actual === null ? null : [
                'id' => $actual->id,
                'version' => $actual->version,
                'nombre_archivo_original' => $actual->nombre_archivo_original,
                'mime' => $actual->mime,
                'extension' => $actual->extension,
                'peso_bytes' => $actual->peso_bytes,
                'subido_en' => $actual->created_at?->toIso8601String(),
                'subido_por' => $actual->subidoPor?->name,
                'puede_previsualizar' => self::esPrevisualizable($actual->mime),
            ],
        ];
    }

    /**
     * Ruta (disco privado) de la miniatura JPEG de una versión de imagen. Se
     * genera la primera vez y se reutiliza: una versión nunca cambia de
     * archivo. `null` si no es imagen, es demasiado grande para procesarla en
     * memoria o está dañada — nunca lanza, la miniatura es accesoria.
     */
    public function rutaMiniatura(VersionDocumentoExpediente $version): ?string
    {
        if (! str_starts_with($version->mime, 'image/')) {
            return null;
        }

        $disco = Storage::disk('local');
        $destino = "expedientes-miniaturas/{$version->getKey()}.jpg";

        if ($disco->exists($destino)) {
            return $destino;
        }

        try {
            $binario = (string) $disco->get($version->ruta);
            $medidas = @getimagesizefromstring($binario);

            if ($medidas === false || $medidas[0] * $medidas[1] > self::MINIATURA_MAX_PIXELES) {
                return null;
            }

            $imagen = @imagecreatefromstring($binario);

            if ($imagen === false) {
                return null;
            }

            $escala = min(1, self::MINIATURA_LADO / max($medidas[0], $medidas[1]));
            $ancho = max(1, (int) round($medidas[0] * $escala));
            $alto = max(1, (int) round($medidas[1] * $escala));

            // Fondo blanco: un PNG/WEBP transparente saldría negro en JPEG.
            $lienzo = imagecreatetruecolor($ancho, $alto);
            imagefill($lienzo, 0, 0, (int) imagecolorallocate($lienzo, 255, 255, 255));
            imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, $ancho, $alto, $medidas[0], $medidas[1]);

            $giro = $version->mime === 'image/jpeg' ? $this->giroExif($disco->path($version->ruta)) : 0;

            if ($giro !== 0) {
                $lienzo = imagerotate($lienzo, $giro, 0) ?: $lienzo;
            }

            ob_start();
            imagejpeg($lienzo, null, 78);
            $disco->put($destino, (string) ob_get_clean());

            return $destino;
        } catch (Throwable $e) {
            Log::warning('No se pudo generar la miniatura del expediente', [
                'version_id' => $version->getKey(),
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Giro (grados, sentido antihorario de GD) que endereza una foto de
     * celular según su orientación EXIF.
     */
    private function giroExif(string $rutaAbsoluta): int
    {
        if (! function_exists('exif_read_data')) {
            return 0;
        }

        $exif = @exif_read_data($rutaAbsoluta);

        return match (is_array($exif) ? ($exif['Orientation'] ?? 1) : 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
    }

    /**
     * Carga los slots del colaborador con TODAS sus versiones (y su empresa de
     * origen). Un expediente tiene pocos slots y pocas versiones cada uno.
     *
     * @return Collection<int, DocumentoExpediente>
     */
    private function cargarDocumentos(Colaborador $colaborador): Collection
    {
        return $colaborador->documentosExpediente()
            ->with([
                'versiones' => fn ($q) => $q->with(['subidoPor:id,name', 'origenEmpresa:id,documento_expediente_version_id,empresa_id'])->orderByDesc('version'),
                'creadoPor:id,name',
                'colaborador:id,empresa_id',
            ])
            ->orderBy('nombre')
            ->get();
    }
}
