<?php

namespace App\Http\Requests\Colaboradores;

use App\Models\Colaborador;
use App\Models\DocumentoExpediente;
use App\Models\TipoDocumentoExpediente;
use App\Models\VersionDocumentoExpediente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Edición de metadatos de un documento del expediente (nombre, descripción y
 * qué documento es). No toca el archivo ni el historial de versiones.
 *
 * Con versiones registradas sólo se puede reclasificar entre tipos con la MISMA
 * visibilidad (personal ↔ personal, empresarial ↔ empresarial): cruzar esa
 * frontera reescribiría retroactivamente qué empresas ven qué versiones.
 */
class ActualizarDocumentoExpedienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $colaborador = $this->route('colaborador');

        return $colaborador instanceof Colaborador
            && ($this->user()?->can('administrarExpediente', $colaborador) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Un documento anterior a la lista puede seguir sin clasificar.
            'tipo_documento_id' => [
                Rule::requiredIf(fn (): bool => $this->documento()?->tipo_documento_id !== null),
                'nullable', 'integer',
                Rule::exists('tipos_documento_expediente', 'id'),
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $documento = $this->documento();
            $tipo = $this->tipo();

            if ($documento === null || $tipo === null || $tipo->id === $documento->tipo_documento_id) {
                return;
            }

            if (! $tipo->activo) {
                $validator->errors()->add('tipo_documento_id', 'Ese documento ya no está en la lista.');

                return;
            }

            $cruzaFrontera = $tipo->categoria->viajaConLaPersona() !== $documento->categoria->viajaConLaPersona();

            if ($cruzaFrontera && VersionDocumentoExpediente::query()->where('documento_expediente_id', $documento->getKey())->exists()) {
                $validator->errors()->add(
                    'tipo_documento_id',
                    'Este archivo no puede pasar a ese documento porque cambiaría quién lo ve. Súbelo de nuevo en su lugar.',
                );
            }
        });
    }

    /**
     * Tipo elegido, o `null` si sigue sin clasificar.
     */
    public function tipo(): ?TipoDocumentoExpediente
    {
        return TipoDocumentoExpediente::query()->find($this->integer('tipo_documento_id'));
    }

    private function documento(): ?DocumentoExpediente
    {
        $documento = $this->route('documento');

        return $documento instanceof DocumentoExpediente ? $documento : null;
    }
}
