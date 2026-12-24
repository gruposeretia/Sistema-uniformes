<script setup lang="ts">
import {
    BriefcaseBusiness,
    Building2,
    Check,
    ClipboardCopy,
    Copy,
    Fingerprint,
    Hash,
    Loader2,
    Mail,
    MapPin,
    Network,
    Pencil,
    Store,
    UserRound,
} from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { computed, ref } from 'vue';
import type { Component } from 'vue';
import Credencial3D from '@/components/colaboradores/Credencial3D.vue';
import FichaIcono from '@/components/colaboradores/FichaIcono.vue';
import type { ColaboradorEditable } from '@/components/colaboradores/FormularioColaborador.vue';
import InputError from '@/components/InputError.vue';
import BuscadorAsync from '@/components/sistema/BuscadorAsync.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type {
    CampoEditable,
    EdicionColaborador,
} from '@/composables/useEdicionColaborador';
import { textoDeDatos } from '@/lib/datosColaborador';
import { COLOR } from '@/lib/estilosPerfil';

/** Quién es (credencial), cómo identificarlo y dónde está; se edita aquí mismo. */
const props = defineProps<{
    colaborador: ColaboradorEditable & {
        empresa_nombre: string | null;
        servicio_actual: {
            nombre: string;
            contrato: { nombre: string };
        } | null;
    };
    puedeEditar: boolean;
    puedeCambiarEmpresa: boolean;
    edicion: EdicionColaborador;
}>();

const emit = defineEmits<{ cambiarEmpresa: []; cambiarServicio: [] }>();

type Dato = {
    nombre: string;
    valor: string | null;
    icono: Component;
    color: string;
    campo?: CampoEditable;
    /** Cambio que lleva sus propias reglas y se hace en su ventana. */
    cambiar?: () => void;
};

const contacto = computed<Dato[]>(() => [
    {
        nombre: 'Nombre completo',
        valor: props.colaborador.nombre_completo,
        icono: UserRound,
        color: COLOR.morado,
        campo: 'nombre_completo',
    },
    {
        nombre: 'Número de empleado',
        valor: props.colaborador.numero_empleado,
        icono: Hash,
        color: COLOR.ambar,
    },
    {
        nombre: 'CURP',
        valor: props.colaborador.curp,
        icono: Fingerprint,
        color: COLOR.rosa,
        campo: 'curp',
    },
    {
        nombre: 'Correo',
        valor: props.colaborador.correo,
        icono: Mail,
        color: COLOR.azul,
        campo: 'correo',
    },
]);

/** De lo general a lo particular: dónde está parada la persona. */
const organizacion = computed<Dato[]>(() => {
    const c = props.colaborador;

    return [
        {
            nombre: 'Empresa',
            valor: c.empresa_nombre,
            icono: Building2,
            color: COLOR.azul,
            cambiar: props.puedeCambiarEmpresa
                ? () => emit('cambiarEmpresa')
                : undefined,
        },
        {
            nombre: 'Sucursal',
            valor: c.sucursal?.nombre ?? null,
            icono: Store,
            color: COLOR.turquesa,
            campo: 'sucursal_id',
        },
        {
            nombre: 'Área',
            valor: c.area_actual?.nombre ?? c.area,
            icono: Network,
            color: COLOR.morado,
            campo: 'area_id',
        },
        {
            nombre: 'Puesto',
            valor: c.puesto,
            icono: BriefcaseBusiness,
            color: COLOR.terracota,
            campo: 'puesto',
        },
        {
            nombre: 'Servicio actual',
            valor: c.servicio_actual
                ? `${c.servicio_actual.nombre}, ${c.servicio_actual.contrato.nombre}`
                : null,
            icono: MapPin,
            color: COLOR.verde,
            cambiar: props.puedeEditar
                ? () => emit('cambiarServicio')
                : undefined,
        },
    ];
});

// Refs sueltos: así la plantilla los usa sin `.value`.
const { editando, sucursal, area, form, estadoCurp } = props.edicion;
const avisoCurp = computed(() =>
    form.errors.curp || form.curp === props.colaborador.curp
        ? null
        : props.edicion.mensajeCurp(),
);

/** La credencial se va escribiendo mientras se edita. */
const enCredencial = computed(() => {
    const c = props.colaborador;

    return editando.value
        ? {
              nombre: form.nombre_completo,
              puesto: form.puesto,
              sucursal: sucursal.value?.nombre ?? null,
          }
        : {
              nombre: c.nombre_completo,
              puesto: c.puesto,
              sucursal: c.sucursal?.nombre ?? null,
          };
});

const TODOS = 'Todos los datos';
const { copy, copied } = useClipboard({ legacy: true });
const ultimo = ref('');

function copiar(nombre: string, texto: string): void {
    ultimo.value = nombre;
    void copy(texto);
}

function copiarTodos(): void {
    copiar(TODOS, textoDeDatos([...contacto.value, ...organizacion.value]));
}
</script>

<template>
    <div
        class="grid items-start gap-x-10 gap-y-8 md:grid-cols-[14rem_minmax(0,1fr)] xl:grid-cols-[14rem_minmax(0,1fr)_minmax(0,1fr)]"
    >
        <form id="dc-form" class="hidden" @submit.prevent="edicion.guardar()" />
        <div
            class="overflow-hidden px-2 md:row-span-3 xl:row-span-2"
            :style="{ '--color': COLOR.azul }"
        >
            <Credencial3D
                v-bind="enCredencial"
                :empresa="colaborador.empresa_nombre"
                :numero="colaborador.numero_empleado"
                :foto-url="colaborador.foto_url"
                :activo="colaborador.activo"
            />
        </div>

        <div
            :class="[
                'flex min-h-9 flex-wrap items-center justify-end gap-2 md:col-start-2 xl:col-span-2',
                editando &&
                    'bg-background/95 sticky top-2 z-20 rounded-xl border p-2 shadow-sm',
            ]"
        >
            <template v-if="editando">
                <p class="hidden flex-1 px-2 text-sm font-medium sm:block">
                    Editando datos
                </p>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="form.processing"
                    @click="editando = false"
                    >Cancelar</Button
                >
                <Button
                    type="submit"
                    form="dc-form"
                    size="sm"
                    :disabled="form.processing || estadoCurp === 'duplicado'"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                    />
                    {{ form.processing ? 'Guardando' : 'Guardar cambios' }}
                </Button>
            </template>
            <Button
                v-else
                type="button"
                variant="outline"
                size="sm"
                @click="copiarTodos"
            >
                <Check
                    v-if="copied && ultimo === TODOS"
                    class="size-4 text-green-600"
                />
                <ClipboardCopy v-else class="size-4" />
                {{
                    copied && ultimo === TODOS
                        ? 'Datos copiados'
                        : 'Copiar todos los datos'
                }}
            </Button>
        </div>

        <section>
            <h2 class="mb-4 font-semibold">Organización</h2>
            <ul>
                <li
                    v-for="(d, i) in organizacion"
                    :key="d.nombre"
                    class="pf-pieza group relative flex items-center gap-3.5 pb-5 last:pb-0"
                    :style="{ '--i': i }"
                >
                    <span
                        v-if="i < organizacion.length - 1"
                        class="pf-linea bg-border absolute top-11 bottom-1 left-[1.1875rem] w-0.5 rounded-full"
                        aria-hidden="true"
                    />
                    <FichaIcono :icono="d.icono" :color="d.color" />
                    <div class="min-w-0 flex-1">
                        <component
                            :is="editando && d.campo ? 'label' : 'p'"
                            :for="
                                editando && d.campo
                                    ? `dc-${d.campo}`
                                    : undefined
                            "
                            class="text-muted-foreground block text-xs"
                        >
                            {{ d.nombre }}
                        </component>
                        <div v-if="editando && d.campo" class="mt-1 grid gap-1">
                            <BuscadorAsync
                                v-if="d.campo === 'sucursal_id'"
                                id="dc-sucursal_id"
                                :model-value="sucursal"
                                @update:model-value="
                                    sucursal = $event as typeof sucursal
                                "
                                :buscar="
                                    (q, s) => edicion.buscar('sucursales', q, s)
                                "
                                :etiqueta="(o) => String(o.nombre)"
                                :invalido="!!form.errors.sucursal_id"
                                placeholder="Elige una sucursal"
                                placeholder-busqueda="Buscar sucursal"
                                sin-resultados="No hay sucursales con ese nombre."
                            />
                            <BuscadorAsync
                                v-else-if="d.campo === 'area_id'"
                                id="dc-area_id"
                                :model-value="area"
                                @update:model-value="
                                    area = $event as typeof area
                                "
                                :buscar="
                                    (q, s) => edicion.buscar('areas', q, s)
                                "
                                :etiqueta="(o) => String(o.nombre)"
                                :invalido="!!form.errors.area_id"
                                :placeholder="form.area || 'Sin área'"
                                placeholder-busqueda="Buscar área"
                                sin-resultados="No hay áreas con ese nombre."
                            />
                            <Input
                                v-else
                                id="dc-puesto"
                                form="dc-form"
                                v-model="form.puesto"
                                maxlength="255"
                                :aria-invalid="!!form.errors.puesto"
                            />
                            <InputError :message="form.errors[d.campo]" />
                        </div>
                        <p
                            v-else
                            :class="[
                                'text-sm break-words',
                                d.valor
                                    ? 'font-medium'
                                    : 'text-muted-foreground',
                            ]"
                        >
                            {{ d.valor || 'Sin asignar' }}
                        </p>
                    </div>
                    <button
                        v-if="
                            !editando && (d.cambiar || (d.campo && puedeEditar))
                        "
                        type="button"
                        class="text-muted-foreground hover:bg-accent hover:text-foreground focus-visible:ring-ring flex size-9 shrink-0 items-center justify-center rounded-full transition-colors focus-visible:ring-2 focus-visible:outline-none"
                        :aria-label="`${d.cambiar ? 'Cambiar' : 'Editar'} ${d.nombre}`"
                        :title="`${d.cambiar ? 'Cambiar' : 'Editar'} ${d.nombre}`"
                        @click="
                            d.cambiar ? d.cambiar() : edicion.abrir(d.campo)
                        "
                    >
                        <Pencil class="size-4" />
                    </button>
                </li>
            </ul>
        </section>

        <div class="grid gap-8 md:col-start-2 xl:col-start-3">
            <section>
                <h2 class="mb-2 font-semibold">Identificación y contacto</h2>
                <ul class="-mx-2">
                    <li
                        v-for="(d, i) in contacto"
                        :key="d.nombre"
                        class="pf-pieza flex items-center"
                        :style="{ '--i': i + 3 }"
                    >
                        <div
                            v-if="editando && d.campo"
                            class="group flex w-full items-center gap-3.5 p-2"
                        >
                            <FichaIcono :icono="d.icono" :color="d.color" />
                            <div class="grid min-w-0 flex-1 gap-1">
                                <label
                                    :for="`dc-${d.campo}`"
                                    class="text-muted-foreground text-xs"
                                    >{{ d.nombre }}</label
                                >
                                <Input
                                    v-if="d.campo === 'curp'"
                                    id="dc-curp"
                                    form="dc-form"
                                    v-model="form.curp"
                                    class="uppercase"
                                    maxlength="18"
                                    autocomplete="off"
                                    :aria-invalid="!!form.errors.curp"
                                />
                                <Input
                                    v-else-if="d.campo === 'correo'"
                                    id="dc-correo"
                                    form="dc-form"
                                    v-model="form.correo"
                                    type="email"
                                    maxlength="255"
                                    :aria-invalid="!!form.errors.correo"
                                />
                                <Input
                                    v-else
                                    id="dc-nombre_completo"
                                    form="dc-form"
                                    v-model="form.nombre_completo"
                                    maxlength="255"
                                    :aria-invalid="
                                        !!form.errors.nombre_completo
                                    "
                                />
                                <InputError :message="form.errors[d.campo]" />
                                <p
                                    v-if="d.campo === 'curp' && avisoCurp"
                                    :class="avisoCurp.clase"
                                >
                                    {{ avisoCurp.texto }}
                                </p>
                            </div>
                        </div>
                        <template v-else>
                            <component
                                :is="d.valor ? 'button' : 'div'"
                                :type="d.valor ? 'button' : undefined"
                                :title="
                                    d.valor ? `Copiar ${d.nombre}` : undefined
                                "
                                :class="[
                                    'group flex min-w-0 flex-1 items-center gap-3.5 rounded-xl p-2 text-left',
                                    d.valor &&
                                        'hover:bg-accent/60 focus-visible:ring-ring transition-colors focus-visible:ring-2 focus-visible:outline-none',
                                ]"
                                @click="d.valor && copiar(d.nombre, d.valor)"
                            >
                                <FichaIcono :icono="d.icono" :color="d.color" />
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="text-muted-foreground block text-xs"
                                        >{{ d.nombre }}</span
                                    >
                                    <span
                                        :class="[
                                            'block text-sm break-words',
                                            d.valor
                                                ? 'font-medium'
                                                : 'text-muted-foreground',
                                        ]"
                                        >{{ d.valor || 'Sin registrar' }}</span
                                    >
                                </span>
                                <template v-if="d.valor">
                                    <Check
                                        v-if="copied && ultimo === d.nombre"
                                        class="size-4 shrink-0 text-green-600"
                                    />
                                    <Copy
                                        v-else
                                        class="text-muted-foreground size-4 shrink-0 transition-transform group-hover:scale-115"
                                    />
                                    <span class="sr-only">Copiar</span>
                                </template>
                            </component>
                            <button
                                v-if="!editando && d.campo && puedeEditar"
                                type="button"
                                class="text-muted-foreground hover:bg-accent hover:text-foreground focus-visible:ring-ring flex size-9 shrink-0 items-center justify-center rounded-full transition-colors focus-visible:ring-2 focus-visible:outline-none"
                                :aria-label="`Editar ${d.nombre}`"
                                :title="`Editar ${d.nombre}`"
                                @click="edicion.abrir(d.campo)"
                            >
                                <Pencil class="size-4" />
                            </button>
                            <span
                                v-else-if="puedeEditar && !editando"
                                class="size-9 shrink-0"
                            />
                        </template>
                    </li>
                </ul>
            </section>
            <slot />
        </div>
        <span class="sr-only" role="status">{{
            copied ? `${ultimo} copiado` : ''
        }}</span>
    </div>
</template>
