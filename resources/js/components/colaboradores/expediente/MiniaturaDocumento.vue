<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import HojaIlustrada from '@/components/colaboradores/expediente/HojaIlustrada.vue';
import type { Documento } from '@/lib/expediente';

/** Foto real si el archivo es imagen; si no, la hoja dibujada de lo que es. */
const props = defineProps<{
    documento: Documento;
    clave: string | null;
    base: string;
    puedeDescargar: boolean;
}>();

const fallo = ref(false);
const version = computed(() => props.documento.version_actual);
const url = computed(() =>
    props.puedeDescargar &&
    !fallo.value &&
    version.value?.mime.startsWith('image/')
        ? `${props.base}/${props.documento.id}/versiones/${version.value.id}/miniatura`
        : null,
);

watch(
    () => version.value?.id,
    () => (fallo.value = false),
);
</script>

<template>
    <span
        class="exp-hoja relative block h-14 w-11 shrink-0 overflow-hidden rounded-[3px] bg-[#fffefb]"
        aria-hidden="true"
    >
        <img
            v-if="url"
            :src="url"
            alt=""
            loading="lazy"
            decoding="async"
            class="size-full object-cover"
            @error="fallo = true"
        />
        <HojaIlustrada
            v-else
            :clave="clave"
            :extension="version?.extension ?? ''"
        />
    </span>
</template>
