import { onBeforeUnmount, onMounted, ref } from 'vue'

export function usePwaInstall() {
    const canInstallPwa = ref(false)

    function syncAvailability() {
        canInstallPwa.value = Boolean(window.__pwaDeferredPrompt)
    }

    function handleInstalled() {
        canInstallPwa.value = false
    }

    async function promptInstallPwa() {
        const promptEvent = window.__pwaDeferredPrompt
        if (!promptEvent) return

        promptEvent.prompt()
        try {
            await promptEvent.userChoice
        } finally {
            window.__pwaDeferredPrompt = null
            canInstallPwa.value = false
        }
    }

    onMounted(() => {
        window.addEventListener('pwa-install-available', syncAvailability)
        window.addEventListener('pwa-installed', handleInstalled)
        syncAvailability()
    })

    onBeforeUnmount(() => {
        window.removeEventListener('pwa-install-available', syncAvailability)
        window.removeEventListener('pwa-installed', handleInstalled)
    })

    return {
        canInstallPwa,
        promptInstallPwa,
    }
}
