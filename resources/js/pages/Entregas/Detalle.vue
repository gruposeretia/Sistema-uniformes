<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Download,
    FileSignature,
    PenLine,
    Undo2,
    Warehouse,
} from '@lucide/vue';
import { computed } from 'vue';
import FichaIcono from '@/components/colaboradores/FichaIcono.vue';
import EncabezadoPagina from '@/components/sistema/EncabezadoPagina.vue';
import FilaVisual from '@/components/sistema/visual/FilaVisual.vue';
import FranjaColor from '@/components/sistema/visual/FranjaColor.vue';
import Iniciales from '@/components/sistema/visual/Iniciales.vue';
import ListaFilas from '@/components/sistema/visual/ListaFilas.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { varianteBadgeEstadoEntrega } from '@/lib/estadoEntrega';
import { COLOR, estiloActivo } from '@/lib/estilosPerfil';
import { fechaHora } from '@/lib/fecha';
import { varianteBadgeFinalidad } from '@/lib/finalidadCustodia';
import { claseEstadoVisibleUnidad } from '@/lib/estadoVisibleUnidad';

const props = defineProps<{
    entrega: {
        id: number;
        folio: string;
        estado: string;
        estado_etiqueta: string;
        fecha_entrega: string;
        confirmada_en: string | null;
        notas: string | null;
        empresa: string | null;
        almacen: string | null;
        servicio: { nombre: string; contrato: string } | null;
        colaborador: {
            nombre_completo: string;
            numero_empleado: string;
        } | null;
        /** Redistribución: custodia de la que salieron los bienes. */
        origen_custodia: {
            id: number;
            nombre_completo: string;
            numero_empleado: string;
        } | null;
        sucursal: string;
        encargado: string;
        items: {
            activo: string;
            talla: string | null;
            cantidad: number;
            evidencias: { url: string; mime: string }[];
            unidad_codigo: string | null;
            unidad_estado_visible: string | null;
            unidad_estado_visible_etiqueta: string | null;
            conjunto: string | null;
            finalidad: 'uso_personal' | 'redistribucion' | null;
            finalidad_etiqueta: string;
            recibido_de: {
                entrega_id: number;
                folio: string;
                colaborador: string | null;
            } | null;
            redistribuido_a: {
                entrega_id: number;
                folio: string;
                colaborador: string | null;
                cantidad: number;
                talla: string | null;
                unidad_codigo: string | null;
            }[];
        }[];
        correcciones: {
            id: number;
            motivo: string;
            por: string;
            fecha: string;
        }[];
    };
    acuse: {
        id: number;
        folio: string;
        firmado_en: string;
        tiene_pdf: boolean;
        firma_metodo: 'dibujada' | 'archivo';
        firma_archivo: { nombre: string; es_pdf: boolean } | null;
    } | null;
    permisos: {
        firmar: boolean;
        corregir: boolean;
        ver_pdf: boolean;
        ver_firma: boolean;
        devolver: boolean;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Entregas', href: '/entregas' },
            { title: 'Detalle', href: '#' },
        ],
    },
});

const pendiente = props.entrega.estado === 'pendiente_firma';

// Cadena de custodia visible sólo si algún renglón vino de otra custodia o
// se redistribuyó después (Almacén → custodio → destinatario).
const itemsConTrazabilidad = props.entrega.items.filter(
    (it) => it.recibido_de !== null || it.redistribuido_a.length > 0,
);

// Mediodía UTC: el mismo día en la zona del sistema (la fecha es "Y-m-d").
const diaEntrega = computed(() =>
    fechaHora(`${props.entrega.fecha_entrega}T12:00:00Z`, {
        dateStyle: 'full',
        timeStyle: undefined,
    }),
);

/** Lo secundario de la entrega, sin campos vacíos. */
const datos = computed(() =>
    [
        [
            'Servicio al entregar',
            props.entrega.servicio
                ? `${props.entrega.servicio.contrato} — ${props.entrega.servicio.nombre}`
                : 'Servicio no registrado',
        ],
        ['Empresa', props.entrega.empresa],
        ['Acuse', props.acuse?.folio],
        [
            'Firma de quien recibe',
            !props.acuse
                ? null
                : props.acuse.firma_archivo
                  ? `Archivo subido a distancia (${props.acuse.firma_archivo.es_pdf ? 'PDF' : 'imagen'}: ${props.acuse.firma_archivo.nombre})`
                  : 'Dibujada en el dispositivo',
        ],
        ['Notas', props.entrega.notas],
    ].filter((d): d is [string, string] => !!d[1]),
);
</script>

<template>
    <Head :title="`Entrega ${entrega.folio}`" />

    <div class="flex w-full flex-col gap-6 p-4">
        <EncabezadoPagina :titulo="`Entrega ${entrega.folio}`">
            <template #acciones>
                <Badge :variant="varianteBadgeEstadoEntrega(entrega.estado)">{{
                    entrega.estado_etiqueta
                }}</Badge>
            </template>
        </EncabezadoPagina>

        <div class="flex flex-wrap gap-2">
            <Button v-if="pendiente && permisos.firmar" as-child>
                <Link :href="`/entregas/${entrega.id}/firmar`">
                    <PenLine class="size-4" /> Capturar firma de recepción
                </Link>
            </Button>
            <Button
                v-if="acuse?.tiene_pdf && permisos.ver_pdf"
                variant="outline"
                as-child
            >
                <a :href="`/acuses/${acuse.id}/pdf`" target="_blank">
                    <Download class="size-4" /> Ver comprobante PDF
                </a>
            </Button>
            <Button
                v-if="acuse && permisos.ver_firma"
                variant="outline"
                as-child
            >
                <a :href="`/acuses/${acuse.id}/firma`" target="_blank">
                    <FileSignature class="size-4" /> Firma de quien recibe
                </a>
            </Button>
            <Button
                v-if="acuse && permisos.ver_firma"
                variant="outline"
                as-child
            >
                <a :href="`/acuses/${acuse.id}/firma-operador`" target="_blank">
                    <FileSignature class="size-4" /> Firma de quien entrega
                </a>
            </Button>
            <Button v-if="permisos.devolver" variant="outline" as-child>
                <Link :href="`/devoluciones/crear?entrega_id=${entrega.id}`">
                    <Undo2 class="size-4" /> Devolver
                </Link>
            </Button>
        </div>

        <section class="rounded-xl border" aria-label="Datos de la entrega">
            <div
                class="flex flex-col gap-4 p-4 text-sm md:flex-row md:items-center md:justify-between"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <Iniciales
                        v-if="entrega.origen_custodia"
                        :nombre="entrega.origen_custodia.nombre_completo"
                        :lado="3.5"
                    />
                    <FichaIcono
                        v-else
                        :icono="Warehouse"
                        :color="COLOR.ambar"
                        style="--lado: 3.5rem"
                    />
                    <div class="min-w-0">
                        <p class="font-semibold break-words">
                            {{
                                entrega.origen_custodia
                                    ? entrega.origen_custodia.nombre_completo
                                    : (entrega.almacen ?? 'Sin almacén')
                            }}
                        </p>
                        <p
                            v-if="entrega.origen_custodia"
                            class="text-muted-foreground text-xs"
                        >
                            Salió de su custodia, N.º
                            {{ entrega.origen_custodia.numero_empleado }}
                        </p>
                        <p class="text-muted-foreground text-xs break-words">
                            Entregó {{ entrega.encargado }}
                        </p>
                    </div>
                </div>
                <ArrowRight
                    class="text-muted-foreground ml-4 size-6 shrink-0 rotate-90 md:ml-0 md:rotate-0"
                    aria-hidden="true"
                />
                <div class="flex min-w-0 items-center gap-3">
                    <Iniciales
                        :nombre="entrega.colaborador?.nombre_completo"
                        :lado="3.5"
                    />
                    <div class="min-w-0">
                        <p class="font-semibold break-words">
                            {{
                                entrega.colaborador?.nombre_completo ??
                                'Sin colaborador'
                            }}
                        </p>
                        <p class="text-muted-foreground text-xs break-words">
                            {{ entrega.sucursal
                            }}<template v-if="entrega.colaborador"
                                >, N.º
                                {{
                                    entrega.colaborador.numero_empleado
                                }}</template
                            >
                        </p>
                    </div>
                </div>
                <div class="min-w-0 md:text-right">
                    <p class="font-semibold first-letter:uppercase">
                        {{ diaEntrega }}
                    </p>
                    <p v-if="acuse" class="text-muted-foreground text-xs">
                        Firmada {{ fechaHora(acuse.firmado_en) }}
                    </p>
                    <p
                        v-else-if="pendiente"
                        class="text-xs font-medium text-amber-700 dark:text-amber-400"
                    >
                        Falta la firma
                    </p>
                </div>
            </div>
            <dl
                class="grid gap-x-6 gap-y-2 border-t px-4 py-3 text-sm sm:grid-cols-2 lg:grid-cols-4"
            >
                <div v-for="[nombre, valor] in datos" :key="nombre">
                    <dt class="text-muted-foreground text-xs">{{ nombre }}</dt>
                    <dd class="break-words whitespace-pre-line">{{ valor }}</dd>
                </div>
            </dl>
        </section>

        <section class="flex flex-col gap-3" aria-labelledby="que-se-llevo">
            <h2 id="que-se-llevo" class="text-base font-semibold">
                Qué se llevó
            </h2>
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <li
                    v-for="(it, i) in entrega.items"
                    :key="i"
                    class="flex min-w-0 flex-col overflow-hidden rounded-xl border text-sm"
                >
                    <FranjaColor
                        :color="estiloActivo(it.activo).color"
                        :icono="estiloActivo(it.activo).icono"
                    />
                    <div class="flex flex-1 flex-col gap-2 px-4 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold break-words">
                                    {{ it.activo }}
                                </p>
                                <p
                                    v-if="it.unidad_codigo"
                                    class="font-mono text-xs break-all"
                                >
                                    {{ it.unidad_codigo }}
                                </p>
                                <p
                                    v-else-if="it.talla"
                                    class="text-muted-foreground text-xs"
                                >
                                    Talla {{ it.talla }}
                                </p>
                                <p
                                    v-if="it.conjunto"
                                    class="text-muted-foreground text-xs break-words"
                                >
                                    Conjunto {{ it.conjunto }}
                                </p>
                            </div>
                            <p class="text-xl font-bold tabular-nums">
                                <span class="sr-only">Cantidad</span>
                                {{ it.cantidad }}
                            </p>
                        </div>
                        <div class="mt-auto flex flex-wrap gap-1.5">
                            <Badge
                                v-if="it.unidad_estado_visible"
                                variant="outline"
                                class="text-xs"
                                :class="
                                    claseEstadoVisibleUnidad(
                                        it.unidad_estado_visible,
                                    )
                                "
                            >
                                {{ it.unidad_estado_visible_etiqueta }}
                            </Badge>
                            <Badge
                                :variant="varianteBadgeFinalidad(it.finalidad)"
                                class="text-xs"
                                >{{ it.finalidad_etiqueta }}</Badge
                            >
                        </div>
                        <div
                            v-if="it.evidencias.length"
                            class="flex flex-wrap gap-1.5"
                        >
                            <a
                                v-for="(ev, k) in it.evidencias"
                                :key="k"
                                :href="ev.url"
                                target="_blank"
                                rel="noopener"
                                class="block"
                            >
                                <img
                                    :src="ev.url"
                                    alt="Evidencia del renglón"
                                    class="size-12 rounded border object-cover"
                                />
                            </a>
                        </div>
                    </div>
                </li>
            </ul>
        </section>

        <Card v-if="itemsConTrazabilidad.length">
            <CardHeader>
                <CardTitle class="text-base"
                    >Trazabilidad de custodia</CardTitle
                >
            </CardHeader>
            <CardContent>
                <ul class="flex flex-col gap-3 text-sm">
                    <li
                        v-for="(it, i) in itemsConTrazabilidad"
                        :key="i"
                        class="rounded-lg border p-3"
                    >
                        <p class="font-medium">{{ it.activo }}</p>
                        <!-- Código de unidad y variante son conceptos distintos: nunca se muestra el código como si fuera una talla. -->
                        <p
                            v-if="it.unidad_codigo"
                            class="text-muted-foreground text-xs"
                        >
                            Unidad:
                            <span class="text-foreground font-mono">{{
                                it.unidad_codigo
                            }}</span>
                        </p>
                        <p
                            v-else-if="it.talla"
                            class="text-muted-foreground text-xs"
                        >
                            Talla / variante:
                            <span class="text-foreground">{{ it.talla }}</span>
                        </p>
                        <dl v-if="it.recibido_de" class="mt-2 grid gap-0.5">
                            <dt class="text-muted-foreground text-xs">
                                Recibido de la custodia de
                            </dt>
                            <dd>
                                {{ it.recibido_de.colaborador ?? '—' }} ·
                                Entrega
                                <Link
                                    :href="`/entregas/${it.recibido_de.entrega_id}`"
                                    class="underline underline-offset-2"
                                    >{{ it.recibido_de.folio }}</Link
                                >
                            </dd>
                        </dl>
                        <div v-if="it.redistribuido_a.length" class="mt-2">
                            <p class="text-muted-foreground text-xs">
                                Redistribuido después a
                            </p>
                            <ul class="mt-1 flex flex-col gap-1.5">
                                <li
                                    v-for="r in it.redistribuido_a"
                                    :key="`${r.entrega_id}-${r.cantidad}`"
                                    class="bg-muted/40 grid gap-x-4 gap-y-0.5 rounded-md px-2 py-1.5 text-xs sm:grid-cols-3"
                                >
                                    <p>
                                        <span class="text-muted-foreground"
                                            >Destinatario:</span
                                        >
                                        {{ r.colaborador ?? '—' }}
                                    </p>
                                    <p>
                                        <span class="text-muted-foreground">{{
                                            it.unidad_codigo
                                                ? 'Cantidad:'
                                                : 'Cantidad entregada:'
                                        }}</span>
                                        {{ r.cantidad }}
                                        <template v-if="it.unidad_codigo">{{
                                            r.cantidad === 1
                                                ? 'unidad'
                                                : 'unidades'
                                        }}</template>
                                    </p>
                                    <p>
                                        <span class="text-muted-foreground"
                                            >Entrega:</span
                                        >
                                        <Link
                                            :href="`/entregas/${r.entrega_id}`"
                                            class="underline underline-offset-2"
                                            >{{ r.folio }}</Link
                                        >
                                    </p>
                                </li>
                            </ul>
                        </div>
                    </li>
                </ul>
            </CardContent>
        </Card>

        <section
            v-if="entrega.correcciones.length"
            class="flex flex-col gap-3"
            aria-labelledby="correcciones"
        >
            <h2 id="correcciones" class="text-base font-semibold">
                Correcciones
            </h2>
            <ListaFilas>
                <FilaVisual
                    v-for="c in entrega.correcciones"
                    :key="c.id"
                    :titulo="c.motivo"
                >
                    <template #inicio>
                        <FichaIcono :icono="PenLine" :color="COLOR.ambar" />
                    </template>
                    <template #datos>
                        <span>{{ c.por }}</span>
                        <span>{{ fechaHora(c.fecha) }}</span>
                    </template>
                </FilaVisual>
            </ListaFilas>
        </section>
    </div>
</template>
