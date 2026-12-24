---
paths:
    - 'app/{Servicios/ServicioExpediente.php,Acciones/SubirVersionDocumentoExpediente.php,Http/Requests/Colaboradores/ActualizarDocumentoExpedienteRequest.php,Http/Controllers/DocumentoExpedienteController.php}'
---

# Colaboradores Controllers

## Expediente: aislamiento multiempresa POR VERSIÓN + categoría inmutable

Tras un traslado de colaborador entre empresas:

- **LECTURA** (`index`/`versiones`/`descargar`/`ver`/`descargarVersion`): autorizan vía `ServicioExpediente::puedeAbrirExpediente($user,$colaborador,'ver'|'descargar')` (permiso `expediente-ver`/`-descargar` + acceso a la empresa ACTUAL **o** `tieneAccesoHistorico` = acceso a la empresa de origen de ≥1 versión de categoría EMPRESARIAL). NO usan `ColaboradorPolicy::verExpediente/descargarExpediente` (siguen existiendo para la pestaña embebida del perfil). `GET /colaboradores/{id}` (perfil) sigue 403 para un usuario sólo-origen — es intencional.
- **ESCRITURA** (`store`/`nuevaVersion`/`update`/`toggle`): SIN CAMBIOS, exigen `administrarExpediente` (empresa ACTUAL).
- **Visibilidad por versión** (`ServicioExpediente::usuarioPuedeVerVersion/versionesVisibles/versionVigenteVisible/slotVisible`, única fuente): personales (`CategoriaDocumentoExpediente::viajaConLaPersona()` → Identificación/Personal/Fiscal/SeguridadSocial) sólo para el CUSTODIO ACTUAL (o alcance global) — un usuario de acceso sólo-histórico NO las ve. Empresariales por `documento_expediente_version_empresa` (1:1 con `documento_expediente_versiones`, escrito en `SubirDocumento/SubirVersion` con la empresa vigente): la ve quien acceda a la empresa de origen de esa versión. La "versión vigente" que ve un usuario es la más alta ENTRE LAS VISIBLES, nunca la global. Fail-closed si falta empresa de origen. `payload.puedeDescargar` = `puedeAbrirExpediente(...,'descargar')`.
- La CATEGORÍA del slot es INMUTABLE en cuanto tiene ≥1 versión (`ActualizarDocumentoExpedienteRequest::withValidator` con `exists()`) — define la frontera histórica de visibilidad.
- Entregas/Devoluciones/Acuses ya aíslan solos por su `empresa_id` congelado.

## Expediente: lista de documentación (`tipos_documento_expediente`)

- Todo expediente pide los 15 documentos de cajón (`base = true`, creados por la migración): no se renombran ni se quitan. "Otro" agrega tipos para TODOS los expedientes (basta `expediente-administrar`); renombrar/quitar exige además alcance global. Quitar = `activo = false`, nunca borra documentos.
- El usuario elige el TIPO; `categoria` se hereda de él y es sólo la frontera de visibilidad entre empresas. Con versiones registradas, un documento sólo se reclasifica entre tipos con el mismo `viajaConLaPersona()`.
- `CategoriaDocumentoExpediente::Identificacion` es EXCLUSIVA del INE: Entregas/Devoluciones muestran como identidad el documento activo más reciente de esa categoría. Un tipo nuevo de la persona va en `Personal`.
- Quien sólo tiene acceso histórico no recibe los tipos pendientes: no se le puede decir que "falta" algo que no puede ver.

## Expediente: visor único y archivos por ID de versión

- `versiones/{version}/ver|descargar|miniatura` enlazan por **id** de la versión, nunca por su número (`versiones()` y `version_actual` entregan `id`). Las tres comparten `autorizarVersion()`; cualquier ruta nueva que sirva un archivo del expediente debe pasar por ahí.
- `ver` y `miniatura` responden `private, no-cache` + ETag: el navegador revalida SIEMPRE (304) para que perder el permiso surta efecto de inmediato. No subir a `max-age`.
- La búsqueda es local sobre los documentos ya cargados (`lib/expediente.ts`), sin peticiones. `useArchivosExpediente` guarda en memoria los últimos archivos abiertos y los libera al salir; no persistirlos (son datos personales).
