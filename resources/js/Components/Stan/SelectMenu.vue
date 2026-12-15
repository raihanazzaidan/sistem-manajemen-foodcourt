<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({
    modelValue: { type: [String, Number, Boolean], default: '' },
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: 'Pilih opsi' },
    disabled: { type: Boolean, default: false },
    size: { type: String, default: 'normal' },
    align: { type: String, default: 'left' },
    menuWidth: { type: String, default: 'trigger' },
})

const emit = defineEmits(['update:modelValue', 'change'])
const root = ref(null)
const trigger = ref(null)
const popup = ref(null)
const open = ref(false)
const activeIndex = ref(-1)
const popupStyle = ref({})

const selected = computed(() => props.options.find(option => String(option.value) === String(props.modelValue)))

function choose(option) {
    if (option?.disabled) return
    emit('update:modelValue', option.value)
    emit('change', option.value)
    closeMenu()
}

function closeMenu() {
    open.value = false
    activeIndex.value = -1
}

async function updatePosition() {
    if (!open.value || !trigger.value) return
    await nextTick()

    const rect = trigger.value.getBoundingClientRect()
    const visualViewport = window.visualViewport
    const viewportWidth = visualViewport?.width || window.innerWidth
    const viewportHeight = visualViewport?.height || window.innerHeight
    const viewportLeft = visualViewport?.offsetLeft || 0
    const viewportTop = visualViewport?.offsetTop || 0
    const gutter = 8
    const width = props.menuWidth === 'auto'
        ? Math.min(Math.max(rect.width, 180), viewportWidth - gutter * 2)
        : Math.min(rect.width, viewportWidth - gutter * 2)
    let left = props.align === 'right' ? rect.right - width : rect.left
    left = Math.min(Math.max(viewportLeft + gutter, left), viewportLeft + viewportWidth - width - gutter)

    const below = viewportTop + viewportHeight - rect.bottom - 10
    const above = rect.top - viewportTop - 10
    const placeAbove = below < 180 && above > below
    const availableHeight = Math.max(72, placeAbove ? above : below)
    const maxHeight = Math.max(72, Math.min(280, Math.floor(availableHeight - 8), Math.floor(viewportHeight * 0.42)))
    const estimatedHeight = Math.min(props.options.length * 42 + 12, maxHeight)
    const top = placeAbove
        ? Math.max(viewportTop + gutter, rect.top - estimatedHeight - 8)
        : Math.min(viewportTop + viewportHeight - estimatedHeight - gutter, rect.bottom + 8)

    popupStyle.value = {
        position: 'fixed',
        top: `${top}px`,
        left: `${left}px`,
        width: `${width}px`,
        maxHeight: `${maxHeight}px`,
        zIndex: 120,
    }
}

async function openMenu() {
    if (props.disabled) return
    if (open.value) {
        closeMenu()
        return
    }

    open.value = true
    activeIndex.value = Math.max(0, props.options.findIndex(option => String(option.value) === String(props.modelValue)))
    await updatePosition()
}

function onOutsideClick(event) {
    if (!open.value) return
    if (root.value?.contains(event.target) || popup.value?.contains(event.target)) return
    closeMenu()
}

function moveActive(step) {
    const enabled = props.options.map((option, index) => option.disabled ? -1 : index).filter(index => index >= 0)
    if (!enabled.length) return
    const current = enabled.indexOf(activeIndex.value)
    const next = current < 0 ? (step > 0 ? 0 : enabled.length - 1) : (current + step + enabled.length) % enabled.length
    activeIndex.value = enabled[next]
    nextTick(() => popup.value?.querySelector(`[data-option-index="${activeIndex.value}"]`)?.scrollIntoView({ block: 'nearest' }))
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        if (!open.value) return
        closeMenu()
        trigger.value?.focus()
        return
    }

    const isTriggerFocused = document.activeElement === trigger.value
    if (!open.value && !isTriggerFocused) return

    if (event.key === 'ArrowDown') {
        event.preventDefault()
        if (!open.value) openMenu()
        else moveActive(1)
    }
    if (event.key === 'ArrowUp') {
        event.preventDefault()
        if (!open.value) openMenu()
        else moveActive(-1)
    }
    if (event.key === 'Enter' && open.value && activeIndex.value >= 0) {
        event.preventDefault()
        choose(props.options[activeIndex.value])
    }
}

function handleViewportChange() {
    if (open.value) updatePosition()
}

onMounted(() => {
    document.addEventListener('pointerdown', onOutsideClick)
    document.addEventListener('keydown', onKeydown)
    document.addEventListener('scroll', handleViewportChange, true)
    window.addEventListener('resize', handleViewportChange)
    window.visualViewport?.addEventListener('resize', handleViewportChange)
    window.visualViewport?.addEventListener('scroll', handleViewportChange)
})

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onOutsideClick)
    document.removeEventListener('keydown', onKeydown)
    document.removeEventListener('scroll', handleViewportChange, true)
    window.removeEventListener('resize', handleViewportChange)
    window.visualViewport?.removeEventListener('resize', handleViewportChange)
    window.visualViewport?.removeEventListener('scroll', handleViewportChange)
})
</script>

<template>
    <div ref="root" class="relative w-full min-w-0">
        <button
            ref="trigger"
            type="button"
            :disabled="disabled"
            :aria-expanded="open"
            aria-haspopup="listbox"
            class="flex w-full min-w-0 items-center justify-between gap-3 rounded-lg border border-[#dce4ee] bg-white px-3 text-left text-sm text-[#334155] outline-none transition hover:border-[#aebed0] focus:border-[#0b3c6f] focus:ring-2 focus:ring-[#0b3c6f]/10 disabled:cursor-not-allowed disabled:bg-[#f5f7fa] disabled:opacity-60"
            :class="size === 'compact' ? 'h-9 sm:h-10' : 'h-10 sm:h-11'"
            @click="openMenu"
        >
            <span class="min-w-0 truncate" :class="selected ? 'text-[#1e293b]' : 'text-[#94a3b8]'">
                {{ selected?.label || placeholder }}
            </span>
            <svg class="h-4 w-4 shrink-0 text-[#64748b] transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>
    </div>

    <Teleport to="body">
        <div
            v-if="open"
            ref="popup"
            role="listbox"
            :style="popupStyle"
            class="overflow-y-auto rounded-xl border border-[#dce4ee] bg-white p-1.5 shadow-2xl"
            style="overscroll-behavior: contain; font-family: Inter, Arial, sans-serif;"
        >
            <button
                v-for="(option, index) in options"
                :key="String(option.value)"
                :data-option-index="index"
                type="button"
                role="option"
                :disabled="option.disabled"
                :aria-selected="String(option.value) === String(modelValue)"
                class="flex min-h-10 w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition"
                :class="[
                    String(option.value) === String(modelValue) ? 'bg-[#edf3fa] font-semibold text-[#0b3c6f]' : 'text-[#334155] hover:bg-[#f1f5f9]',
                    activeIndex === index ? 'ring-1 ring-inset ring-[#0b3c6f]/30' : '',
                    option.disabled ? 'cursor-not-allowed opacity-40' : '',
                ]"
                @mouseenter="activeIndex = index"
                @click="choose(option)"
            >
                <span class="min-w-0 break-words">{{ option.label }}</span>
                <span v-if="String(option.value) === String(modelValue)" class="shrink-0 text-[#0b3c6f]">✓</span>
            </button>
            <p v-if="!options.length" class="px-3 py-4 text-center text-xs text-[#94a3b8]">Tidak ada pilihan.</p>
        </div>
    </Teleport>
</template>
