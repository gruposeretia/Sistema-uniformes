<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ChevronDown,
    Layers,
    Settings2,
    SlidersHorizontal,
    Wrench,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CeldaTalla from '@/components/sistema/visual/CeldaTalla.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

/**
 * Acción única por fila/card de existencia ("Gestionar ▾"), en vez de varios
 * botones sueltos: agrupa las operaciones contextuales sobre ESA existencia
 * concreta (empresa + almacén + activo + variante ya conocidos por la fila).
 * Mismo componente en "Existencias globales" (`Inventario/Index.vue`) y en
 * "Existencias por almacén" del detalle del activo (`Activos/Detalle.vue`)
 * para que ambas pantallas se vean y se usen igual.
 *
 * "Configurar mínimo" cambia de comportamiento según dónde se use: si llega
 * `activoHref`, navega al detalle del activo (Existencias globales no tiene
 * su propio diálogo de mínimo por renglón); si no, emite el evento para que
 * la propia pantalla abra su diálogo (detalle del activo). Sin permiso de
 * mínimos pero con `activoHref`, el enlace se ofrece igual como "Ver
 * desglose" — nunca desaparece el único acceso a más detalle del activo.
 *
 * "Corregir existencia" (`inventario.ajustar`) y "Cambiar condición"
 * (`activos.condicion`) son capacidades INDEPENDIENTES: cada opción depende
 * sólo de su propio permiso (el backend revalida ambos).
 */
type Variante = {
    id: number;
    talla: string | null;
    cantidad: number;
    minimo: number;
};

const props = defineProps<{
    puedeAjustar: boolean;
    puedeCondicion: boolean;
    puedeMinimos: boolean;
    activoHref?: string;
    /** Con varias variantes, el menú pregunta primero sobre cuál se actúa. */
    variantes?: Variante[];
}>();

const emit = defineEmits<{
    'corregir-existencia': [id?: number];
    'cambiar-condicion': [id?: number];
    'configurar-minimo': [id?: number];
}>();

const elegida = ref<Variante | null>(null);
const actual = computed(() =>
    props.variantes?.length === 1 ? props.variantes[0] : elegida.value,
);
const faltaElegir = computed(() => !!props.variantes?.length && !actual.value);
const soloVer = computed(() => !props.puedeAjustar && !props.puedeCondicion);
</script>

<template>
    <DropdownMenu
        v-if="puedeAjustar || puedeCondicion || puedeMinimos || activoHref"
        @update:open="elegida = null"
    >
        <DropdownMenuTrigger as-child>
            <slot name="disparador">
                <Button variant="outline" size="sm">
                    <Wrench class="size-3.5" />
                    Gestionar
                    <ChevronDown class="size-3.5 opacity-60" />
                </Button>
            </slot>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            v-if="faltaElegir && !soloVer"
            align="end"
            class="w-64"
        >
            <DropdownMenuLabel>¿Cuál talla?</DropdownMenuLabel>
            <div class="grid grid-cols-3 gap-1.5 p-1.5">
                <DropdownMenuItem
                    v-for="v in variantes"
                    :key="v.id"
                    class="cursor-pointer p-0"
                    @select.prevent="elegida = v"
                >
                    <CeldaTalla v-bind="v" class="w-full" />
                </DropdownMenuItem>
            </div>
        </DropdownMenuContent>
        <DropdownMenuContent v-else align="end" class="w-56">
            <DropdownMenuLabel v-if="actual" class="font-normal">
                <b class="font-semibold">{{
                    actual.talla ? `Talla ${actual.talla}` : 'Sin talla'
                }}</b>
                <span class="text-muted-foreground block text-xs">
                    Hay {{ actual.cantidad }}, mínimo {{ actual.minimo }}
                </span>
            </DropdownMenuLabel>
            <DropdownMenuItem
                v-if="puedeAjustar"
                class="cursor-pointer"
                @select="emit('corregir-existencia', actual?.id)"
            >
                <SlidersHorizontal class="size-3.5" />
                Corregir existencia
            </DropdownMenuItem>
            <DropdownMenuItem
                v-if="puedeCondicion"
                class="cursor-pointer"
                @select="emit('cambiar-condicion', actual?.id)"
            >
                <AlertTriangle class="size-3.5" />
                Cambiar condición
            </DropdownMenuItem>
            <DropdownMenuItem
                v-if="puedeMinimos && !activoHref"
                class="cursor-pointer"
                @select="emit('configurar-minimo', actual?.id)"
            >
                <Settings2 class="size-3.5" />
                Configurar mínimo
            </DropdownMenuItem>
            <DropdownMenuItem v-if="activoHref" as-child class="cursor-pointer">
                <Link :href="activoHref" class="flex w-full items-center gap-2">
                    <Settings2 v-if="puedeMinimos" class="size-3.5" />
                    <Layers v-else class="size-3.5" />
                    {{ puedeMinimos ? 'Configurar mínimo' : 'Ver desglose' }}
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
