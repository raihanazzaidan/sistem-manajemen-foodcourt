<script setup>
import { computed, watch } from 'vue'
import { formatRupiah } from '../../Utils/mahasiswa'

const props = defineProps({
    groups: { type: Array, default: () => [] },
    modelValue: { type: Array, default: () => [] },
})

const emit = defineEmits(['update:modelValue', 'change'])

const selectedSet = computed(() => new Set((props.modelValue || []).map(id => Number(id))))

function isSingleSelect(group) {
    return Number(group.max_pilih) === 1
}

function groupMin(group) {
    return group.is_required ? Math.max(1, Number(group.min_pilih || 1)) : Number(group.min_pilih || 0)
}

function groupMax(group) {
    return Number(group.max_pilih || 0)
}

function groupRuleLabel(group) {
    const min = groupMin(group)
    const max = groupMax(group)
    if (isSingleSelect(group)) {
        return group.is_required ? 'Pilih 1 opsi' : 'Pilih maksimal 1 opsi'
    }
    if (min > 0 && max > 0) return `Pilih ${min}–${max} opsi`
    if (max > 0) return `Pilih maksimal ${max} opsi`
    if (min > 0) return `Pilih minimal ${min} opsi`
    return 'Pilih satu atau lebih'
}

function selectedCountInGroup(group) {
    return (group.options || []).filter(opt => selectedSet.value.has(Number(opt.id))).length
}

function isGroupValid(group) {
    const count = selectedCountInGroup(group)
    const min = groupMin(group)
    const max = groupMax(group)
    if (count < min) return false
    if (max > 0 && count > max) return false
    return true
}

function isOptionDisabled(group, option) {
    if (option.is_available === false) return true
    if (isSingleSelect(group)) return false
    if (selectedSet.value.has(Number(option.id))) return false
    const max = groupMax(group)
    return max > 0 && selectedCountInGroup(group) >= max
}

function toggleOption(group, option) {
    if (option.is_available === false) return
    const optionId = Number(option.id)
    const groupOptionIds = new Set((group.options || []).map(opt => Number(opt.id)))
    const next = new Set(selectedSet.value)

    if (isSingleSelect(group)) {
        const alreadySelected = next.has(optionId)
        for (const id of groupOptionIds) {
            next.delete(id)
        }
        if (!alreadySelected || group.is_required) {
            next.add(optionId)
        }
    } else if (next.has(optionId)) {
        next.delete(optionId)
    } else {
        const max = groupMax(group)
        if (max > 0 && selectedCountInGroup(group) >= max) return
        next.add(optionId)
    }

    emit('update:modelValue', Array.from(next))
}

const addonTotal = computed(() => {
    let total = 0
    for (const group of props.groups || []) {
        for (const option of group.options || []) {
            if (selectedSet.value.has(Number(option.id))) {
                total += Number(option.harga_tambahan || 0)
            }
        }
    }
    return total
})

const isValid = computed(() => (props.groups || []).every(isGroupValid))

watch([addonTotal, isValid], () => {
    emit('change', {
        addonTotal: addonTotal.value,
        isValid: isValid.value,
    })
}, { immediate: true })
</script>

<template>
    <div v-if="groups.length" class="space-y-3">
        <div
            v-for="group in groups"
            :key="group.id"
            class="rounded-xl border border-[#dce4ee] bg-[#fafbfd] p-3.5"
        >
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <h4 class="text-sm font-bold text-[#111827]">{{ group.nama_grup }}</h4>
                    <p class="mt-0.5 text-xs text-[#64748b]">{{ groupRuleLabel(group) }}</p>
                </div>
                <span
                    class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-bold"
                    :class="group.is_required
                        ? (isGroupValid(group) ? 'bg-[#edf3fa] text-[#0b3c6f]' : 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200')
                        : 'bg-slate-100 text-[#64748b]'"
                >
                    {{ group.is_required ? 'Wajib' : 'Opsional' }}
                </span>
            </div>

            <div class="mt-2.5 divide-y divide-[#e8eef5] rounded-lg border border-[#e5eaf1] bg-white">
                <label
                    v-for="option in group.options || []"
                    :key="option.id"
                    class="flex cursor-pointer items-center justify-between gap-3 px-3 py-2.5 text-sm transition"
                    :class="isOptionDisabled(group, option) ? 'cursor-not-allowed opacity-55' : 'hover:bg-[#f8fafc]'"
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <input
                            :type="isSingleSelect(group) ? 'radio' : 'checkbox'"
                            :name="`addon-group-${group.id}`"
                            :checked="selectedSet.has(Number(option.id))"
                            :disabled="isOptionDisabled(group, option)"
                            class="h-4 w-4 border-[#cbd5e1] text-[#0b3c6f] focus:ring-[#0b3c6f]"
                            @change="toggleOption(group, option)"
                        >
                        <span class="truncate font-medium text-[#111827]">{{ option.nama_opsi }}</span>
                        <span v-if="option.is_available === false" class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-[#64748b]">
                            Habis
                        </span>
                    </span>
                    <span class="shrink-0 text-xs font-semibold" :class="Number(option.harga_tambahan || 0) > 0 ? 'text-[#0b3c6f]' : 'text-[#64748b]'">
                        {{ Number(option.harga_tambahan || 0) > 0 ? `+${formatRupiah(option.harga_tambahan)}` : 'Gratis' }}
                    </span>
                </label>
            </div>
        </div>
    </div>
</template>
