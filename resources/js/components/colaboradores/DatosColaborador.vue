<script setup lang="ts">
import {
    BriefcaseBusiness,
    Building2,
    Check,
    Copy,
    Fingerprint,
    Hash,
    Mail,
    MapPin,
    Network,
    Store,
} from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { computed, ref } from 'vue';
import type { Component } from 'vue';
import FichaIcono from '@/components/colaboradores/FichaIcono.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import { COLOR } from '@/lib/estilosPerfil';

/** Quién es (gafete), cómo identificarlo y dónde está en la organización. */
const props = defineProps<{
    colaborador: {
        nombre_completo: string;
        foto_url?: string | null;
        activo: boolean;
        numero_empleado: string;
        curp: string | null;
        correo: string | null;
        puesto: string | null;
        area: string | null;
        empresa_nombre: string | null;
        sucursal?: { nombre: string } | null;
        area_actual?: { nombre: string } | null;
        servicio_actual: {
            nombre: string;
            contrato: { nombre: string };
        } | null;
    };
}>();

type Dato = {
    nombre: string;
    valor: string | null;
    icono: Component;
    color: string;
};

const contacto = computed<Dato[]>(() => [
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
    },
    {
        nombre: 'Correo',
        valor: props.colaborador.correo,
        icono: Mail,
        color: COLOR.azul,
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
        },
        {
            nombre: 'Sucursal',
            valor: c.sucursal?.nombre ?? null,
            icono: Store,
            color: COLOR.turquesa,
        },
        {
            nombre: 'Área',
            valor: c.area_actual?.nombre ?? c.area,
            icono: Network,
            color: COLOR.morado,
        },
        {
            nombre: 'Puesto',
            valor: c.puesto,
            icono: BriefcaseBusiness,
            color: COLOR.terracota,
        },
        {
            nombre: 'Servicio actual',
            valor: c.servicio_actual
                ? `${c.servicio_actual.nombre}, ${c.servicio_actual.contrato.nombre}`
                : null,
            icono: MapPin,
            color: COLOR.verde,
        },
    ];
});

const { getInitials } = useInitials();
const { copy, copied } = useClipboard({ legacy: true });
const ultimo = ref('');

function copiar(dato: Dato): void {
    ultimo.value = dato.nombre;
    void copy(dato.valor ?? '');
}
</script>

<template>
    <div
        class="grid items-start gap-x-10 gap-y-10 md:grid-cols-[14rem_minmax(0,1fr)] xl:grid-cols-[14rem_minmax(0,1fr)_minmax(0,1fr)]"
    >
        <div
            class="flex justify-center overflow-hidden px-4 pb-6 md:row-span-2 xl:row-span-1"
            :style="{ '--color': COLOR.azul }"
        >
            <div class="pf-gafete flex w-48 flex-col items-center">
                <span class="pf-cinta h-12 w-5" aria-hidden="true" />
                <span
                    class="border-muted-foreground/60 z-10 -mt-1 h-4 w-8 rounded-sm border-2"
                    aria-hidden="true"
                />
                <div
                    class="bg-card -mt-1.5 w-full overflow-hidden rounded-2xl border text-center shadow-lg"
                >
                    <div class="pf-cinta px-3 pt-3 pb-10 text-white">
                        <span
                            class="mx-auto mb-2.5 block h-1.5 w-10 rounded-full bg-black/35"
                            aria-hidden="true"
                        />
                        <p class="line-clamp-2 text-sm font-semibold">
                            {{ colaborador.empresa_nombre }}
                        </p>
                    </div>
                    <Avatar class="border-card mx-auto -mt-8 size-20 border-4">
                        <AvatarImage
                            v-if="colaborador.foto_url"
                            :src="colaborador.foto_url"
                            alt=""
                        />
                        <AvatarFallback class="text-xl">{{
                            getInitials(colaborador.nombre_completo)
                        }}</AvatarFallback>
                    </Avatar>
                    <div class="px-3 pt-1 pb-4">
                        <p class="leading-tight font-semibold">
                            {{ colaborador.nombre_completo }}
                        </p>
                        <p class="text-muted-foreground mt-0.5 text-sm">
                            {{ colaborador.puesto || 'Sin puesto' }}
                        </p>
                        <p
                            class="mt-2.5 inline-flex items-center gap-1.5 text-xs"
                        >
                            <span
                                :class="[
                                    'size-2 rounded-full',
                                    colaborador.activo
                                        ? 'bg-green-600'
                                        : 'bg-muted-foreground',
                                ]"
                            />{{ colaborador.activo ? 'Activo' : 'Eliminado' }}
                        </p>
                    </div>
                </div>
            </div>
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
                        <p class="text-muted-foreground text-xs">
                            {{ d.nombre }}
                        </p>
                        <p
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
                        class="pf-pieza"
                        :style="{ '--i': i + 3 }"
                    >
                        <component
                            :is="d.valor ? 'button' : 'div'"
                            :type="d.valor ? 'button' : undefined"
                            :title="d.valor ? `Copiar ${d.nombre}` : undefined"
                            :class="[
                                'group flex w-full items-center gap-3.5 rounded-xl p-2 text-left',
                                d.valor &&
                                    'hover:bg-accent/60 focus-visible:ring-ring transition-colors focus-visible:ring-2 focus-visible:outline-none',
                            ]"
                            @click="d.valor && copiar(d)"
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
