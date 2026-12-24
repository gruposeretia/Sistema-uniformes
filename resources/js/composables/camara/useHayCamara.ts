import { onMounted, ref } from 'vue';

/** ¿El equipo tiene cámara? Se sabe sin pedir permiso para usarla. */
export function useHayCamara() {
    const hayCamara = ref(false);

    onMounted(async () => {
        try {
            const equipos = await navigator.mediaDevices.enumerateDevices();
            hayCamara.value = equipos.some((e) => e.kind === 'videoinput');
        } catch {
            // Sin conexión segura o sin soporte: no se ofrece la cámara.
        }
    });

    return hayCamara;
}
