<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { cn } from '@/lib/utils';

/** Campo de texto amplio con etiqueta dentro del propio recuadro. */
defineProps<{
    id: string;
    etiqueta: string;
    error?: string;
    maximo: number;
    multilinea?: boolean;
    destacado?: boolean;
}>();

const modelo = defineModel<string>({ required: true });
</script>

<template>
    <div class="grid gap-1.5">
        <label
            :for="id"
            :class="
                cn(
                    'bg-muted/70 focus-within:bg-background focus-within:ring-primary block cursor-text rounded-xl px-4 py-2.5 transition-shadow focus-within:ring-2',
                    error && 'ring-destructive ring-2',
                )
            "
        >
            <span class="text-muted-foreground block text-xs">{{
                etiqueta
            }}</span>
            <component
                :is="multilinea ? 'textarea' : 'input'"
                :id="id"
                :value="modelo"
                :maxlength="maximo"
                :rows="multilinea ? 2 : undefined"
                :aria-invalid="!!error"
                :class="
                    cn(
                        'block w-full resize-none bg-transparent text-base outline-none',
                        destacado ? 'font-semibold' : 'md:text-sm',
                    )
                "
                @input="modelo = ($event.target as HTMLInputElement).value"
            />
        </label>
        <InputError :message="error" />
    </div>
</template>
