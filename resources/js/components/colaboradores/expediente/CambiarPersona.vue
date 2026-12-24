<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChevronsUpDown, Loader2, Search } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { useInitials } from '@/composables/useInitials';
import type { ColaboradorMini } from '@/lib/expediente';
import { cn } from '@/lib/utils';

/**
 * Persona del expediente abierto; al tocarla se busca otra y se salta directo
 * a su expediente, sin volver al listado.
 */
const props = defineProps<{
    colaborador: ColaboradorMini;
    /** A dónde se salta: el perfil completo o sólo el expediente. */
    destino?: 'perfil' | 'expediente';
}>();

type Resultado = {
    id: number;
    nombre_completo: string;
    numero_empleado: string;
    sucursal: string | null;
};

const { getInitials } = useInitials();

const abierto = ref(false);
const termino = ref('');
const resultados = ref<Resultado[]>([]);
const cargando = ref(false);
const fallo = ref(false);
const marcado = ref(0);
let temporizador: ReturnType<typeof setTimeout> | undefined;
let peticion: AbortController | undefined;

async function buscar(): Promise<void> {
    peticion?.abort();
    peticion = new AbortController();
    const { signal } = peticion;
    cargando.value = true;
    fallo.value = false;

    try {
        const respuesta = await fetch(
            `/colaboradores/buscar?q=${encodeURIComponent(termino.value.trim())}`,
            {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal,
            },
        );
        if (!respuesta.ok) throw new Error();
        const datos = (await respuesta.json()) as {
            colaboradores: Resultado[];
        };
        if (signal.aborted) return;
        resultados.value = datos.colaboradores;
        marcado.value = 0;
    } catch {
        if (signal.aborted) return;
        resultados.value = [];
        fallo.value = true;
    }
    cargando.value = false;
}

function cancelar(): void {
    clearTimeout(temporizador);
    peticion?.abort();
}

watch(abierto, (visible) => {
    cancelar();
    if (!visible) return;
    termino.value = '';
    void buscar();
});
watch(termino, () => {
    clearTimeout(temporizador);
    if (abierto.value) temporizador = setTimeout(buscar, 150);
});
onBeforeUnmount(cancelar);

const mensaje = computed(() => {
    if (cargando.value || resultados.value.length) return null;

    return fallo.value
        ? 'No se pudo buscar. Intenta de nuevo.'
        : 'Nadie coincide con esa búsqueda.';
});

function ir(persona: Resultado | undefined): void {
    if (!persona) return;
    abierto.value = false;
    router.visit(
        `/colaboradores/${persona.id}${props.destino === 'perfil' ? '' : '/expediente'}`,
    );
}

function mover(paso: number): void {
    const n = resultados.value.length;
    if (n) marcado.value = (marcado.value + paso + n) % n;
}
</script>

<template>
    <Popover v-model:open="abierto">
        <PopoverTrigger as-child>
            <slot>
                <button
                    type="button"
                    class="hover:bg-accent focus-visible:ring-ring flex h-12 w-full min-w-0 items-center gap-2.5 rounded-xl px-2 text-left focus-visible:ring-2 focus-visible:outline-none"
                    title="Ir al expediente de otra persona"
                >
                    <Avatar class="size-9 shrink-0">
                        <AvatarImage
                            v-if="colaborador.foto_url"
                            :src="colaborador.foto_url"
                            alt=""
                        />
                        <AvatarFallback class="text-xs">{{
                            getInitials(colaborador.nombre_completo)
                        }}</AvatarFallback>
                    </Avatar>
                    <span class="min-w-0 lg:max-w-52">
                        <span class="block truncate text-sm font-semibold">{{
                            colaborador.nombre_completo
                        }}</span>
                        <span class="text-muted-foreground block text-xs">{{
                            colaborador.numero_empleado
                        }}</span>
                    </span>
                    <ChevronsUpDown
                        class="text-muted-foreground ml-auto size-4 shrink-0"
                    />
                    <span class="sr-only">Cambiar de persona</span>
                </button>
            </slot>
        </PopoverTrigger>
        <PopoverContent
            align="start"
            class="w-[min(24rem,calc(100vw-2rem))] p-0"
        >
            <div class="flex items-center gap-2.5 border-b px-4">
                <Loader2
                    v-if="cargando"
                    class="text-muted-foreground size-4 animate-spin"
                />
                <Search v-else class="text-muted-foreground size-4" />
                <input
                    v-model="termino"
                    type="text"
                    role="combobox"
                    aria-label="Buscar persona"
                    aria-controls="cp-resultados"
                    aria-expanded="true"
                    :aria-activedescendant="
                        resultados.length ? `cp-${marcado}` : undefined
                    "
                    autocomplete="off"
                    placeholder="Nombre, número o CURP"
                    class="h-12 min-w-0 flex-1 bg-transparent text-base outline-none md:text-sm"
                    @keydown.down.prevent="mover(1)"
                    @keydown.up.prevent="mover(-1)"
                    @keydown.enter.prevent="ir(resultados[marcado])"
                />
            </div>
            <p
                v-if="mensaje"
                class="text-muted-foreground p-6 text-center text-sm"
                role="status"
            >
                {{ mensaje }}
            </p>
            <ul
                id="cp-resultados"
                role="listbox"
                aria-label="Personas"
                class="scrollbar-moderna max-h-80 overflow-y-auto p-1.5"
            >
                <li
                    v-for="(p, i) in resultados"
                    :id="`cp-${i}`"
                    :key="p.id"
                    role="option"
                    :aria-selected="i === marcado"
                    :class="
                        cn(
                            'flex cursor-pointer items-center gap-3 rounded-lg p-2',
                            i === marcado && 'bg-accent',
                        )
                    "
                    @mousemove="marcado = i"
                    @click="ir(p)"
                >
                    <Avatar class="size-8 shrink-0">
                        <AvatarFallback class="text-xs">{{
                            getInitials(p.nombre_completo)
                        }}</AvatarFallback>
                    </Avatar>
                    <span class="min-w-0 text-sm">
                        <span class="block truncate font-medium">{{
                            p.nombre_completo
                        }}</span>
                        <span
                            class="text-muted-foreground block truncate text-xs"
                            >{{ p.numero_empleado }}
                            <template v-if="p.sucursal"
                                >en {{ p.sucursal }}</template
                            ></span
                        >
                    </span>
                </li>
            </ul>
        </PopoverContent>
    </Popover>
</template>
