<?php

namespace App\Http\Controllers;

use App\Acciones\SubirDocumentoExpediente;
use App\Acciones\SubirVersionDocumentoExpediente;
use App\Http\Requests\Colaboradores\ActualizarDocumentoExpedienteRequest;
use App\Http\Requests\Colaboradores\GuardarDocumentoExpedienteRequest;
use App\Http\Requests\Colaboradores\SubirVersionDocumentoRequest;
use App\Models\Colaborador;
use App\Models\DocumentoExpediente;
use App\Models\TipoDocumentoExpediente;
use App\Models\User;
use App\Models\VersionDocumentoExpediente;
use App\Servicios\ServicioAuditoria;
use App\Servicios\ServicioExpediente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Expediente digital de un colaborador: la documentación que se pide
 * (`TipoDocumentoExpediente`) y lo que ya se entregó, cada documento con un historial de versiones append-only. Todas las acciones se
 * autorizan contra el `Colaborador` padre (`ColaboradorPolicy`), nunca contra
 * el documento suelto.
 */
class DocumentoExpedienteController extends Controller
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioExpediente $expediente,
    ) {}

    public function index(Colaborador $colaborador, Request $request): Response
    {
        // Lectura del expediente: acceso a la empresa ACTUAL del colaborador o
        // acceso histórico a la empresa de origen de alguna versión empresarial.
        abort_unless($this->expediente->puedeAbrirExpediente($request->user(), $colaborador, 'ver'), 403);

        return Inertia::render('Colaboradores/Expediente', [
            'colaborador' => [
                'id' => $colaborador->id,
                'nombre_completo' => $colaborador->nombre_completo,
                'numero_empleado' => $colaborador->numero_empleado,
                'foto_url' => $colaborador->foto_ruta !== null ? route('colaboradores.foto', $colaborador) : null,
            ],
            ...$this->expediente->payload($colaborador, $request->user(), (string) $request->query('estado', 'activos')),
        ]);
    }

    public function store(GuardarDocumentoExpedienteRequest $request, Colaborador $colaborador, SubirDocumentoExpediente $accion): RedirectResponse|JsonResponse
    {
        $documento = $accion->ejecutar(
            $colaborador,
            TipoDocumentoExpediente::query()->whereKey($request->validated('tipo_documento_id'))->firstOrFail(),
            $request->validated('nombre'),
            $request->validated('descripcion'),
            $request->file('archivo'),
            $request->user(),
        );

        // Al subir varios de golpe se guardan uno por uno, sin recargar la página.
        if ($request->expectsJson()) {
            return response()->json(['id' => $documento->id], 201);
        }

        return back()->with('toast', ['type' => 'success', 'message' => 'Documento subido al expediente.']);
    }

    public function nuevaVersion(SubirVersionDocumentoRequest $request, Colaborador $colaborador, DocumentoExpediente $documento, SubirVersionDocumentoExpediente $accion): RedirectResponse
    {
        $this->verificarPertenece($colaborador, $documento);

        $accion->ejecutar($documento, $request->file('archivo'), $request->validated('comentario'), $request->user());

        return back()->with('toast', ['type' => 'success', 'message' => 'Nueva versión guardada.']);
    }

    public function update(ActualizarDocumentoExpedienteRequest $request, Colaborador $colaborador, DocumentoExpediente $documento): RedirectResponse
    {
        $this->verificarPertenece($colaborador, $documento);

        $tipo = $request->tipo();
        $anteriores = ['nombre' => $documento->nombre, 'descripcion' => $documento->descripcion, 'documento' => $documento->tipo?->nombre];

        $documento->update([
            'nombre' => $request->validated('nombre'),
            'descripcion' => $request->validated('descripcion'),
            ...($tipo === null ? [] : ['tipo_documento_id' => $tipo->id, 'categoria' => $tipo->categoria]),
        ]);

        $this->auditoria->registrar('colaboradores', 'expediente-editar', [
            'tipo_entidad' => DocumentoExpediente::class,
            'entidad_id' => $documento->id,
            'empresa_id' => $colaborador->empresa_id,
            'descripcion' => 'Edición de metadatos del documento "'.$anteriores['nombre'].'" en el expediente de '.$colaborador->nombre_completo,
            'valores_anteriores' => $anteriores,
            'valores_nuevos' => ['nombre' => $documento->nombre, 'descripcion' => $documento->descripcion, 'documento' => $tipo?->nombre],
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Documento actualizado.']);
    }

    public function toggle(Request $request, Colaborador $colaborador, DocumentoExpediente $documento): RedirectResponse
    {
        $this->authorize('administrarExpediente', $colaborador);
        $this->verificarPertenece($colaborador, $documento);

        $documento->update(['activo' => ! $documento->activo]);

        $this->auditoria->registrar('colaboradores', $documento->activo ? 'expediente-restaurar' : 'expediente-eliminar', [
            'tipo_entidad' => DocumentoExpediente::class,
            'entidad_id' => $documento->id,
            'empresa_id' => $colaborador->empresa_id,
            'descripcion' => ($documento->activo ? 'Restauración' : 'Eliminación').' del documento "'.$documento->nombre.'" en el expediente de '.$colaborador->nombre_completo,
            'valores_anteriores' => ['activo' => ! $documento->activo],
            'valores_nuevos' => ['activo' => $documento->activo],
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => $documento->activo ? 'Documento restaurado.' : 'Documento eliminado.']);
    }

    public function descargar(Request $request, Colaborador $colaborador, DocumentoExpediente $documento): StreamedResponse
    {
        abort_unless($this->expediente->puedeAbrirExpediente($request->user(), $colaborador, 'descargar'), 403);
        $this->verificarPertenece($colaborador, $documento);
        $this->verificarVisible($colaborador, $documento, $request->user());

        $version = $this->expediente->versionVigenteVisible($request->user(), $documento);
        abort_if($version === null, 404);
        abort_unless(Storage::disk('local')->exists($version->ruta), 404);

        return Storage::disk('local')->download($version->ruta, $version->nombre_archivo_original, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function ver(Request $request, Colaborador $colaborador, DocumentoExpediente $documento): StreamedResponse
    {
        abort_unless($this->expediente->puedeAbrirExpediente($request->user(), $colaborador, 'descargar'), 403);
        $this->verificarPertenece($colaborador, $documento);
        $this->verificarVisible($colaborador, $documento, $request->user());

        $version = $this->expediente->versionVigenteVisible($request->user(), $documento);
        abort_if($version === null, 404);
        abort_unless(ServicioExpediente::esPrevisualizable($version->mime), 415);
        abort_unless(Storage::disk('local')->exists($version->ruta), 404);

        return Storage::disk('local')->response($version->ruta, $version->nombre_archivo_original, [
            'Content-Type' => $version->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function versiones(Request $request, Colaborador $colaborador, DocumentoExpediente $documento): JsonResponse
    {
        abort_unless($this->expediente->puedeAbrirExpediente($request->user(), $colaborador, 'ver'), 403);
        $this->verificarPertenece($colaborador, $documento);
        $this->verificarVisible($colaborador, $documento, $request->user());

        $documento->load(['versiones' => fn ($q) => $q->with(['subidoPor:id,name', 'origenEmpresa:id,documento_expediente_version_id,empresa_id'])]);

        $versiones = $this->expediente->versionesVisibles($request->user(), $documento)
            ->map(fn (VersionDocumentoExpediente $v): array => [
                'id' => $v->id,
                'version' => $v->version,
                'nombre_archivo_original' => $v->nombre_archivo_original,
                'mime' => $v->mime,
                'extension' => $v->extension,
                'peso_bytes' => $v->peso_bytes,
                'puede_previsualizar' => ServicioExpediente::esPrevisualizable($v->mime),
                'hash_sha256' => $v->hash_sha256,
                'comentario' => $v->comentario,
                'subido_por' => $v->subidoPor?->name,
                'subido_en' => $v->created_at?->toIso8601String(),
            ]);

        return response()->json(['versiones' => $versiones]);
    }

    public function descargarVersion(Request $request, Colaborador $colaborador, DocumentoExpediente $documento, VersionDocumentoExpediente $version): StreamedResponse
    {
        $this->autorizarVersion($request, $colaborador, $documento, $version);

        return Storage::disk('local')->download($version->ruta, 'v'.$version->version.'-'.$version->nombre_archivo_original, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Muestra una versión CONCRETA inline (el visor recorre versiones sin
     * descargarlas). Misma autorización que `descargarVersion()`.
     */
    public function verVersion(Request $request, Colaborador $colaborador, DocumentoExpediente $documento, VersionDocumentoExpediente $version): SymfonyResponse
    {
        $this->autorizarVersion($request, $colaborador, $documento, $version);
        abort_unless(ServicioExpediente::esPrevisualizable($version->mime), 415);

        return $this->conRevalidacion($request, $version->hash_sha256, Storage::disk('local')->response($version->ruta, $version->nombre_archivo_original, [
            'Content-Type' => $version->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]));
    }

    /**
     * Miniatura de una versión de imagen para la lista de documentos. 404 si
     * el archivo no es imagen o no se pudo reducir (la lista pinta su icono).
     */
    public function miniatura(Request $request, Colaborador $colaborador, DocumentoExpediente $documento, VersionDocumentoExpediente $version): SymfonyResponse
    {
        $this->autorizarVersion($request, $colaborador, $documento, $version);

        $ruta = $this->expediente->rutaMiniatura($version);
        abort_if($ruta === null, 404);

        return $this->conRevalidacion($request, 'mini-'.$version->hash_sha256, Storage::disk('local')->response($ruta, null, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]));
    }

    /**
     * Autorización común de todo acceso al archivo de una versión concreta.
     * Aislamiento por versión: una subida bajo otra empresa no se sirve aunque
     * se conozca su id (categorías empresariales).
     */
    private function autorizarVersion(Request $request, Colaborador $colaborador, DocumentoExpediente $documento, VersionDocumentoExpediente $version): void
    {
        abort_unless($this->expediente->puedeAbrirExpediente($request->user(), $colaborador, 'descargar'), 403);
        $this->verificarPertenece($colaborador, $documento);
        $this->verificarVisible($colaborador, $documento, $request->user());
        abort_unless($version->documento_expediente_id === $documento->id, 404);
        $version->loadMissing('origenEmpresa:id,documento_expediente_version_id,empresa_id');
        abort_unless($this->expediente->usuarioPuedeVerVersion($request->user(), $documento, $version), 404);
        abort_unless(Storage::disk('local')->exists($version->ruta), 404);
    }

    /**
     * El navegador puede guardar el archivo, pero SIEMPRE revalida contra el
     * servidor (`no-cache`): repetir un documento cuesta un 304 y la
     * autorización se vuelve a comprobar en cada acceso.
     */
    private function conRevalidacion(Request $request, string $etag, StreamedResponse $respuesta): SymfonyResponse
    {
        $respuesta->setPrivate();
        $respuesta->headers->addCacheControlDirective('no-cache');
        $respuesta->setEtag($etag);

        if ($respuesta->isNotModified($request)) {
            return new SymfonyResponse(status: 304, headers: [
                'ETag' => (string) $respuesta->getEtag(),
                'Cache-Control' => 'no-cache, private',
            ]);
        }

        return $respuesta;
    }

    private function verificarPertenece(Colaborador $colaborador, DocumentoExpediente $documento): void
    {
        abort_unless($documento->colaborador_id === $colaborador->id, 404);
    }

    /**
     * Un documento eliminado (`activo = false`) es contenido archivado: sólo
     * quien puede administrar el expediente (y por tanto restaurarlo) puede
     * seguir viéndolo/descargándolo. Para cualquier otro usuario se comporta
     * como si no existiera (404), igual que `verificarPertenece()`.
     */
    private function verificarVisible(Colaborador $colaborador, DocumentoExpediente $documento, User $usuario): void
    {
        abort_if(! $documento->activo && ! $usuario->can('administrarExpediente', $colaborador), 404);
    }
}
