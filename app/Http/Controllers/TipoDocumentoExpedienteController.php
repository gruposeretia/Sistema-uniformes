<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaDocumentoExpediente;
use App\Http\Requests\Colaboradores\GuardarTipoDocumentoExpedienteRequest;
use App\Models\TipoDocumentoExpediente;
use App\Servicios\ServicioAuditoria;
use App\Soporte\NormalizadorNombre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Documentos que el usuario agrega a la lista del expediente ("Otro"). Es un
 * catálogo de plataforma: agregar basta con administrar expedientes; renombrar
 * o quitar afecta a lo que otros ya usan y exige alcance global. Los `base`
 * nunca cambian.
 */
class TipoDocumentoExpedienteController extends Controller
{
    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    public function store(GuardarTipoDocumentoExpedienteRequest $request): RedirectResponse
    {
        $nombre = $request->validated('nombre');

        // Volver a agregar uno que se quitó lo reactiva con sus documentos.
        $tipo = TipoDocumentoExpediente::query()
            ->where('nombre_normalizado', NormalizadorNombre::catalogo($nombre))
            ->first() ?? new TipoDocumentoExpediente([
                // Lo que no es de cajón queda ligado a la empresa que lo subió.
                'categoria' => CategoriaDocumentoExpediente::Otros,
                'orden' => (int) TipoDocumentoExpediente::query()->max('orden') + 1,
            ]);

        $tipo->fill(['nombre' => $nombre, 'activo' => true])->save();
        $this->auditar($tipo, 'expediente-tipo-agregar', "Se agregó \"{$tipo->nombre}\" a la documentación del expediente.");

        return back()->with('toast', ['type' => 'success', 'message' => "«{$tipo->nombre}» ya está en la lista."]);
    }

    public function update(GuardarTipoDocumentoExpedienteRequest $request, TipoDocumentoExpediente $tipo): RedirectResponse
    {
        $anterior = $tipo->nombre;
        $tipo->update(['nombre' => $request->validated('nombre')]);
        $this->auditar($tipo, 'expediente-tipo-editar', "\"{$anterior}\" ahora se llama \"{$tipo->nombre}\" en la documentación del expediente.");

        return back()->with('toast', ['type' => 'success', 'message' => 'Nombre actualizado.']);
    }

    /**
     * Quitar sólo deja de pedirlo: los documentos ya subidos se conservan y se
     * siguen viendo en su expediente.
     */
    public function destroy(Request $request, TipoDocumentoExpediente $tipo): RedirectResponse
    {
        abort_unless(self::puedeConfigurar($request) && ! $tipo->base, 403);

        $tipo->update(['activo' => false]);
        $this->auditar($tipo, 'expediente-tipo-quitar', "Se quitó \"{$tipo->nombre}\" de la documentación del expediente.");

        return back()->with('toast', ['type' => 'success', 'message' => "«{$tipo->nombre}» ya no se pide."]);
    }

    public static function puedeConfigurar(Request $request): bool
    {
        $usuario = $request->user();

        return $usuario !== null
            && $usuario->can('colaboradores.expediente-administrar')
            && $usuario->tieneAlcanceGlobal();
    }

    private function auditar(TipoDocumentoExpediente $tipo, string $accion, string $descripcion): void
    {
        $this->auditoria->registrar('colaboradores', $accion, [
            'tipo_entidad' => TipoDocumentoExpediente::class,
            'entidad_id' => $tipo->getKey(),
            'empresa_id' => null,
            'descripcion' => $descripcion,
        ]);
    }
}
