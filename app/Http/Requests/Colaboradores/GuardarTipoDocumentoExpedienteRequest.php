<?php

namespace App\Http\Requests\Colaboradores;

use App\Http\Controllers\TipoDocumentoExpedienteController;
use App\Models\TipoDocumentoExpediente;
use App\Soporte\NormalizadorNombre;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Alta ("Otro") o cambio de nombre de un documento de la lista del expediente.
 */
class GuardarTipoDocumentoExpedienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tipo = $this->route('tipo');

        if ($tipo instanceof TipoDocumentoExpediente) {
            return ! $tipo->base && TipoDocumentoExpedienteController::puedeConfigurar($this);
        }

        return $this->user()?->can('colaboradores.expediente-administrar') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['nombre' => ['required', 'string', 'max:100']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['nombre.required' => 'Escribe el nombre del documento.'];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tipo = $this->route('tipo');
            $ignorarId = $tipo instanceof TipoDocumentoExpediente ? $tipo->id : null;
            $repetido = TipoDocumentoExpediente::query()
                ->where('nombre_normalizado', NormalizadorNombre::catalogo($this->string('nombre')->toString()))
                // En el alta, uno que se quitó se puede volver a agregar.
                ->when(
                    $ignorarId !== null,
                    fn ($q) => $q->whereKeyNot($ignorarId),
                    fn ($q) => $q->where('activo', true),
                )
                ->exists();

            if ($repetido) {
                $validator->errors()->add('nombre', 'Ese documento ya está en la lista.');
            }
        });
    }
}
