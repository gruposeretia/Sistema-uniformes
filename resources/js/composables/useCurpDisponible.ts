import { onBeforeUnmount, ref, watch } from 'vue';
import { xsrfToken } from '@/lib/utils';
import { formatoCurpValido } from '@/lib/validacionCurpRfc';

// Aviso ANTICIPADO de disponibilidad (UX). NUNCA sustituye la
// validación real de `GuardarColaboradorRequest` (Rule::unique + el índice
// único en BD siguen siendo la autoridad final ante una carrera de
// concurrencia) — sólo evita que el usuario llene el resto del formulario
// para enterarse hasta el final de que la CURP ya existe.
export type EstadoDisponibilidad =
    | 'idle'
    | 'invalido'
    | 'validando'
    | 'disponible'
    | 'duplicado'
    | 'error';

type MensajeEstado = { texto: string; clase: string } | null;

/**
 * Switch EXHAUSTIVO (la rama `default` fuerza `never`): si algún día se
 * agrega un valor nuevo a `EstadoDisponibilidad` sin darle mensaje aquí,
 * `vue-tsc`/`npm run check` fallan en build — no un estado que
 * silenciosamente no muestra nada (la regresión real que tuvo esta pantalla:
 * `estadoCurp === 'invalido'` existía pero ningún `<p v-else-if>` lo cubría,
 * así que escribir algo como "ASASAS¿" no mostraba ningún aviso).
 */
export function mensajeDeEstado(estado: EstadoDisponibilidad): MensajeEstado {
    switch (estado) {
        case 'idle':
            return null;
        case 'invalido':
            return {
                texto: 'Formato de CURP incompleto o inválido (18 caracteres, formato CURP mexicano).',
                clase: 'text-destructive text-xs',
            };
        case 'validando':
            return {
                texto: 'Validando CURP…',
                clase: 'text-muted-foreground text-xs',
            };
        case 'disponible':
            return {
                texto: 'CURP disponible.',
                clase: 'text-xs text-emerald-600',
            };
        case 'duplicado':
            return {
                texto: 'Esta CURP ya está registrada.',
                clase: 'text-destructive text-xs',
            };
        case 'error':
            return {
                texto: 'No se pudo verificar la CURP en este momento; se validará al guardar.',
                clase: 'text-muted-foreground text-xs',
            };
        default: {
            const _exhaustivo: never = estado;
            return _exhaustivo;
        }
    }
}

export function useCurpDisponible(
    curp: () => string,
    /** El colaborador que se edita; `null` en un alta. */
    propio: () => { id: number; curp: string | null } | null,
) {
    const estadoCurp = ref<EstadoDisponibilidad>('idle');
    let controladorCurp: AbortController | undefined;
    let temporizadorCurp: ReturnType<typeof setTimeout> | undefined;
    let secuenciaCurp = 0;

    async function validarCurp(): Promise<void> {
        const valor = curp().trim().toUpperCase();

        if (!formatoCurpValido(valor)) {
            estadoCurp.value = valor === '' ? 'idle' : 'invalido';
            return;
        }

        // La CURP propia sin cambios en edición no necesita ir al servidor.
        if (propio()?.curp && valor === propio()?.curp) {
            estadoCurp.value = 'disponible';
            return;
        }

        controladorCurp?.abort();
        controladorCurp = new AbortController();
        const miTurno = ++secuenciaCurp;
        estadoCurp.value = 'validando';

        try {
            // POST (nunca query string): la CURP es dato personal y no debe
            // quedar registrada en logs de acceso, proxies o herramientas de
            // monitoreo que capturan URLs.
            const cuerpo: Record<string, string> = { curp: valor };
            const actual = propio();
            if (actual) {
                cuerpo.colaborador_id = String(actual.id);
            }
            const res = await fetch('/colaboradores/validar-curp', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify(cuerpo),
                signal: controladorCurp.signal,
            });
            // Respuesta obsoleta (el usuario ya cambió la CURP de nuevo):
            // nunca debe pisar el estado de un valor más reciente.
            if (miTurno !== secuenciaCurp) return;
            if (!res.ok) {
                estadoCurp.value = 'error';
                return;
            }
            // `null` = el backend (autoridad del catálogo de entidades) no
            // reconoce el formato aunque pasó la prevalidación local.
            const data = (await res.json()) as { disponible: boolean | null };
            estadoCurp.value =
                data.disponible === true
                    ? 'disponible'
                    : data.disponible === false
                      ? 'duplicado'
                      : 'invalido';
        } catch {
            if (miTurno === secuenciaCurp) estadoCurp.value = 'error';
        }
    }

    watch(curp, () => {
        clearTimeout(temporizadorCurp);
        temporizadorCurp = setTimeout(validarCurp, 500);
    });

    onBeforeUnmount(() => {
        clearTimeout(temporizadorCurp);
        controladorCurp?.abort();
    });

    return { estadoCurp };
}
