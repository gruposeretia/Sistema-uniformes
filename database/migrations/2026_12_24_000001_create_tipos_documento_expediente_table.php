<?php

use App\Soporte\NormalizadorNombre;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documentación que se pide en TODO expediente (catálogo de plataforma).
     * Las filas `base` son los 15 documentos de cajón: no se renombran ni se
     * quitan. Las demás las agrega el usuario con "Otro".
     *
     * `categoria` sigue siendo la frontera de visibilidad entre empresas
     * (`CategoriaDocumentoExpediente::viajaConLaPersona()`): cada documento la
     * hereda de su tipo.
     */
    public function up(): void
    {
        Schema::create('tipos_documento_expediente', function (Blueprint $table): void {
            $table->id();
            $table->string('clave', 40)->nullable()->unique();
            $table->string('nombre', 100);
            $table->string('nombre_normalizado', 100)->unique();
            $table->string('ayuda', 120)->nullable();
            $table->string('categoria', 40);
            $table->unsignedTinyInteger('cantidad_requerida')->default(1);
            $table->boolean('base')->default(false);
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });

        $base = [
            ['solicitud', 'Solicitud elaborada', null, 'personal', 1],
            ['acta_nacimiento', 'Acta de nacimiento', null, 'personal', 1],
            ['cartilla_militar', 'Cartilla o precartilla del Servicio Militar', null, 'personal', 1],
            ['certificado_estudios', 'Certificado de estudios', 'Mínimo secundaria', 'personal', 1],
            ['comprobante_domicilio', 'Comprobante de domicilio', 'Actual o el más reciente', 'personal', 1],
            ['antecedentes_penales', 'Carta de no antecedentes penales', null, 'personal', 1],
            ['referencias_laborales', 'Referencias laborales', null, 'personal', 2],
            ['referencias_personales', 'Referencias personales', null, 'personal', 2],
            ['croquis', 'Croquis del domicilio', null, 'personal', 1],
            ['ine', 'INE (IFE)', null, 'identificacion', 1],
            ['curp', 'CURP', null, 'personal', 1],
            ['imss', 'Número de IMSS', null, 'seguridad_social', 1],
            ['constancia_fiscal', 'Constancia de Situación Fiscal', null, 'fiscal', 1],
            ['clabe', 'Cuenta CLABE bancaria', null, 'personal', 1],
            ['tipo_sanguineo', 'Tipo sanguíneo de laboratorio', null, 'personal', 1],
        ];

        $ahora = now();

        foreach ($base as $i => [$clave, $nombre, $ayuda, $categoria, $cantidad]) {
            DB::table('tipos_documento_expediente')->insert([
                'clave' => $clave,
                'nombre' => $nombre,
                'nombre_normalizado' => NormalizadorNombre::catalogo($nombre),
                'ayuda' => $ayuda,
                'categoria' => $categoria,
                'cantidad_requerida' => $cantidad,
                'base' => true,
                'activo' => true,
                'orden' => $i + 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }

        Schema::table('documentos_expediente', function (Blueprint $table): void {
            $table->foreignId('tipo_documento_id')->nullable()->after('categoria')
                ->constrained('tipos_documento_expediente')->cascadeOnUpdate()->restrictOnDelete();
        });

        // Sólo se clasifica lo inequívoco: el INE (como lo guardan Entregas y
        // Devoluciones) y lo que ya se llama igual que un documento de cajón,
        // dentro de las categorías personales para no cambiar quién lo ve. Lo
        // demás queda sin tipo, visible y reclasificable.
        $tipos = DB::table('tipos_documento_expediente')->get(['id', 'clave', 'categoria', 'nombre_normalizado']);
        $ine = $tipos->firstWhere('clave', 'ine');

        DB::table('documentos_expediente')
            ->whereIn('categoria', ['identificacion', 'fiscal', 'seguridad_social'])
            ->select(['id', 'categoria', 'nombre'])
            ->chunkById(500, function ($documentos) use ($tipos, $ine): void {
                foreach ($documentos as $documento) {
                    $nombre = NormalizadorNombre::catalogo($documento->nombre);
                    $esIne = $documento->categoria === 'identificacion'
                        && preg_match('/^(ine\b|identificación oficial)/iu', trim($documento->nombre)) === 1;
                    $tipo = $esIne ? $ine : $tipos->firstWhere('nombre_normalizado', $nombre);

                    if ($tipo !== null) {
                        DB::table('documentos_expediente')->where('id', $documento->id)->update([
                            'tipo_documento_id' => $tipo->id,
                            'categoria' => $tipo->categoria,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('documentos_expediente', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('tipo_documento_id');
        });

        Schema::dropIfExists('tipos_documento_expediente');
    }
};
