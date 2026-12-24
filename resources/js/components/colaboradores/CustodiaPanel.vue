<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowUpRight,
    Minus,
    Plus,
    SearchX,
    ShieldAlert,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CampoLibre from '@/components/colaboradores/expediente/CampoLibre.vue';
import FichaIcono from '@/components/colaboradores/FichaIcono.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { COLOR, estiloActivo } from '@/lib/estilosPerfil';
import { ETIQUETA_VARIANTE, textoVariante } from '@/lib/etiquetasCantidad';
import { soloFecha } from '@/lib/fecha';
import { varianteBadgeFinalidad } from '@/lib/finalidadCustodia';
import { cn } from '@/lib/utils';
import '../../../css/perfil.css';

type PendienteFila = {
    tipo: 'unidad' | 'cantidad';
    tipo_etiqueta: string;
    finalidad: 'uso_personal' | 'redistribucion' | null;
    finalidad_etiqueta: string;
    activo: string;
    talla: string | null;
    cantidad: number;
    referencia: string | null;
    entrega_id: number | null;
    entrega_folio: string | null;
    detalle_entrega_id: number | null;
    unidad_activo_id: number | null;
    unidad_public_token: string | null;
};

type IncidenciaFila = {
    activo: string;
    talla: string | null;
    cantidad: number;
    tipo: 'robado' | 'perdido';
    tipo_etiqueta: string;
    motivo: string;
    observacion: string | null;
    entrega_folio: string | null;
    usuario: string | null;
    ocurrido_en: string | null;
};

const props = defineProps<{
    colaboradorId: number;
    pendientes: PendienteFila[];
    incidencias: IncidenciaFila[];
    puedeReportar: boolean;
    puedeVerEntregas: boolean;
}>();

const piezas = computed(() =>
    props.pendientes.reduce((suma, f) => suma + f.cantidad, 0),
);

/** Renglón que se está reportando: el formulario se abre en su ficha. */
const reportando = ref<number | null>(null);

const form = useForm<{
    detalle_entrega_id: number | null;
    tipo: 'robado' | 'perdido';
    cantidad: number;
    motivo: string;
    observacion: string;
}>({
    detalle_entrega_id: null,
    tipo: 'robado',
    cantidad: 1,
    motivo: '',
    observacion: '',
});

function abrirReportarIncidencia(fila: PendienteFila): void {
    form.reset();
    form.clearErrors();
    form.detalle_entrega_id = fila.detalle_entrega_id;
    form.cantidad = fila.cantidad;
    reportando.value = fila.detalle_entrega_id;
}

function enviarIncidencia(): void {
    form.post(`/colaboradores/${props.colaboradorId}/custodia/incidencia`, {
        preserveScroll: true,
        onSuccess: () => (reportando.value = null),
    });
}

const TIPOS = [
    { valor: 'robado', etiqueta: 'Robo', icono: ShieldAlert },
    { valor: 'perdido', etiqueta: 'Pérdida', icono: SearchX },
] as const;

const botonRedondo =
    'hover:bg-background focus-visible:ring-ring flex size-10 items-center justify-center rounded-full transition focus-visible:ring-2 focus-visible:outline-none active:scale-90 disabled:opacity-40';
</script>

<template>
    <div class="grid gap-8">
        <div
            v-if="!pendientes.length && !incidencias.length"
            class="group flex flex-col items-center gap-3 rounded-xl border px-6 py-14 text-center"
        >
            <svg
                viewBox="0 0 120 80"
                class="pf-gancho h-24"
                fill="none"
                :stroke="COLOR.azul"
                stroke-width="4"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path
                    d="M52 15a8 8 0 1 1 11 7.5c-2 .8-3 2.3-3 4.5v5L13 60c-5 3-3 10 3 10h88c6 0 8-7 3-10L60 32"
                />
            </svg>
            <p class="font-semibold">No tiene nada asignado</p>
            <p class="text-muted-foreground max-w-sm text-sm">
                Lo que reciba en una entrega aparecerá aquí hasta que lo
                devuelva.
            </p>
        </div>

        <section v-if="pendientes.length">
            <h2 class="mb-3 font-semibold">
                Tiene a su cargo
                <span class="text-muted-foreground font-normal"
                    >{{ piezas }} {{ piezas === 1 ? 'pieza' : 'piezas' }} por
                    devolver</span
                >
            </h2>
            <ul
                class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,15rem),1fr))] gap-4"
            >
                <li
                    v-for="(f, i) in pendientes"
                    :key="`${f.tipo}-${f.unidad_activo_id ?? f.detalle_entrega_id}`"
                    :class="
                        cn(
                            'pf-pieza',
                            reportando !== null &&
                                reportando === f.detalle_entrega_id &&
                                f.tipo === 'cantidad' &&
                                'sm:col-span-2',
                        )
                    "
                    :style="{
                        '--i': i,
                        '--color': estiloActivo(f.activo).color,
                    }"
                >
                    <form
                        v-if="
                            f.tipo === 'cantidad' &&
                            reportando === f.detalle_entrega_id
                        "
                        class="grid h-full content-start gap-3 rounded-2xl border p-4"
                        @submit.prevent="enviarIncidencia"
                        @keydown.esc.stop="reportando = null"
                    >
                        <div class="group flex items-center gap-3">
                            <FichaIcono
                                :icono="estiloActivo(f.activo).icono"
                                :color="estiloActivo(f.activo).color"
                            />
                            <div class="min-w-0 flex-1">
                                <h3 class="text-sm font-semibold">
                                    ¿Qué pasó con {{ f.activo }}?
                                </h3>
                                <p class="text-muted-foreground text-xs">
                                    Ya no se esperará su devolución.
                                </p>
                            </div>
                            <button
                                type="button"
                                :class="[botonRedondo, 'hover:bg-accent']"
                                aria-label="Cancelar reporte"
                                title="Cancelar (Esc)"
                                @click="reportando = null"
                            >
                                <X class="size-5" />
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <div
                                role="group"
                                aria-label="Qué pasó"
                                class="flex min-w-48 flex-1 gap-2"
                            >
                                <button
                                    v-for="t in TIPOS"
                                    :key="t.valor"
                                    type="button"
                                    :aria-pressed="form.tipo === t.valor"
                                    :class="
                                        cn(
                                            'focus-visible:ring-ring flex h-12 flex-1 items-center justify-center gap-2 rounded-xl text-sm font-medium transition focus-visible:ring-2 focus-visible:outline-none active:scale-95',
                                            form.tipo === t.valor
                                                ? 'bg-destructive text-white'
                                                : 'bg-muted/70 hover:bg-accent',
                                        )
                                    "
                                    @click="form.tipo = t.valor"
                                >
                                    <component :is="t.icono" class="size-4.5" />
                                    {{ t.etiqueta }}
                                </button>
                            </div>
                            <div
                                role="group"
                                aria-label="Cantidad"
                                class="bg-muted/70 flex h-12 items-center rounded-xl px-1"
                            >
                                <button
                                    type="button"
                                    :class="botonRedondo"
                                    aria-label="Quitar una pieza"
                                    :disabled="form.cantidad <= 1"
                                    @click="form.cantidad--"
                                >
                                    <Minus class="size-4" />
                                </button>
                                <span
                                    class="min-w-16 text-center text-sm tabular-nums"
                                    role="status"
                                    ><strong>{{ form.cantidad }}</strong> de
                                    {{ f.cantidad }}</span
                                >
                                <button
                                    type="button"
                                    :class="botonRedondo"
                                    aria-label="Agregar una pieza"
                                    :disabled="form.cantidad >= f.cantidad"
                                    @click="form.cantidad++"
                                >
                                    <Plus class="size-4" />
                                </button>
                            </div>
                        </div>
                        <InputError :message="form.errors.tipo" />
                        <InputError :message="form.errors.cantidad" />
                        <InputError
                            :message="
                                (form.errors as Record<string, string>).negocio
                            "
                        />
                        <CampoLibre
                            id="incidencia-motivo"
                            v-model="form.motivo"
                            etiqueta="Motivo"
                            :maximo="255"
                            :error="form.errors.motivo"
                        />
                        <CampoLibre
                            id="incidencia-observacion"
                            v-model="form.observacion"
                            etiqueta="Observación (opcional)"
                            :maximo="1000"
                            :error="form.errors.observacion"
                            multilinea
                        />
                        <Button
                            type="submit"
                            variant="destructive"
                            class="justify-self-end"
                            :disabled="form.processing || !form.motivo.trim()"
                        >
                            Reportar
                            {{ form.tipo === 'robado' ? 'robo' : 'pérdida' }}
                        </Button>
                    </form>

                    <article
                        v-else
                        class="pf-activo bg-card flex h-full flex-col overflow-hidden rounded-2xl border"
                    >
                        <div
                            class="pf-plato relative flex h-28 items-center justify-center"
                        >
                            <component
                                :is="estiloActivo(f.activo).icono"
                                class="pf-dibujo size-14 stroke-[1.4]"
                                aria-hidden="true"
                            />
                            <span
                                v-if="f.cantidad > 1"
                                class="bg-background absolute top-3 right-3 rounded-full px-2.5 py-1 text-sm font-semibold tabular-nums shadow-sm"
                                >{{ f.cantidad }} piezas</span
                            >
                        </div>
                        <div class="flex flex-1 flex-col gap-2 p-4 text-sm">
                            <h3 class="font-semibold break-words">
                                {{ f.activo }}
                            </h3>
                            <p class="text-muted-foreground">
                                <template v-if="f.tipo === 'unidad'"
                                    >Código
                                    <span class="text-foreground">{{
                                        f.referencia
                                    }}</span></template
                                >
                                <template v-else
                                    >{{ ETIQUETA_VARIANTE }}:
                                    <span class="text-foreground font-medium">{{
                                        textoVariante(f.talla)
                                    }}</span></template
                                >
                            </p>
                            <p>
                                <Badge
                                    :variant="
                                        varianteBadgeFinalidad(f.finalidad)
                                    "
                                    >{{ f.finalidad_etiqueta }}</Badge
                                >
                            </p>
                            <div
                                class="mt-auto flex flex-wrap items-center gap-x-4 pt-1"
                            >
                                <component
                                    :is="
                                        puedeVerEntregas && f.entrega_id
                                            ? Link
                                            : 'span'
                                    "
                                    v-if="f.entrega_folio"
                                    :href="
                                        puedeVerEntregas && f.entrega_id
                                            ? `/entregas/${f.entrega_id}`
                                            : undefined
                                    "
                                    :class="
                                        cn(
                                            'inline-flex min-h-9 items-center gap-1',
                                            puedeVerEntregas && f.entrega_id
                                                ? 'font-medium underline-offset-4 hover:underline'
                                                : 'text-muted-foreground',
                                        )
                                    "
                                    >{{ f.entrega_folio
                                    }}<ArrowUpRight
                                        v-if="puedeVerEntregas && f.entrega_id"
                                        class="size-3.5"
                                /></component>
                                <Link
                                    v-if="
                                        f.tipo === 'unidad' &&
                                        f.unidad_public_token
                                    "
                                    :href="`/activos/unidades/${f.unidad_public_token}`"
                                    class="inline-flex min-h-9 items-center gap-1 font-medium underline-offset-4 hover:underline"
                                    >Ver unidad<ArrowUpRight class="size-3.5"
                                /></Link>
                            </div>
                            <Button
                                v-if="f.tipo === 'cantidad' && puedeReportar"
                                variant="outline"
                                size="sm"
                                class="hover:border-destructive/50 hover:bg-destructive/10 hover:text-destructive"
                                @click="abrirReportarIncidencia(f)"
                            >
                                <AlertTriangle class="size-3.5" />
                                Reportar robo o pérdida
                            </Button>
                        </div>
                    </article>
                </li>
            </ul>
        </section>

        <section v-if="incidencias.length">
            <h2 class="mb-3 font-semibold">Robos y pérdidas reportados</h2>
            <ul class="grid gap-3 md:grid-cols-2">
                <li
                    v-for="(x, i) in incidencias"
                    :key="i"
                    class="pf-pieza group bg-destructive/5 flex items-start gap-3.5 rounded-2xl p-4 text-sm"
                    :style="{ '--i': i }"
                >
                    <FichaIcono
                        :icono="x.tipo === 'robado' ? ShieldAlert : SearchX"
                        :color="COLOR.rojo"
                    />
                    <div class="min-w-0">
                        <p class="font-semibold break-words">
                            {{ x.tipo_etiqueta }}: {{ x.cantidad }} {{ x.activo
                            }}<template v-if="x.talla"
                                >, {{ x.talla }}</template
                            >
                        </p>
                        <p class="mt-0.5 break-words">{{ x.motivo }}</p>
                        <p
                            v-if="x.observacion"
                            class="text-muted-foreground mt-0.5 break-words"
                        >
                            {{ x.observacion }}
                        </p>
                        <p class="text-muted-foreground mt-1.5 text-xs">
                            {{ soloFecha(x.ocurrido_en)
                            }}<template v-if="x.usuario"
                                >, por {{ x.usuario }}</template
                            ><template v-if="x.entrega_folio"
                                >, entrega {{ x.entrega_folio }}</template
                            >
                        </p>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
