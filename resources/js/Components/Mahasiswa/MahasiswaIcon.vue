
<script setup>
defineProps({ name: { type: String, required: true }, size: { type: [Number, String], default: 20 } })
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0">
        <template v-if="name === 'home'"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z" /></template>
        <template v-else-if="name === 'menu'"><path d="M4 6h16M4 12h16M4 18h16" /></template>
        <template v-else-if="name === 'filter'"><path d="M4 6h16M7 12h10M10 18h4"/><circle cx="8" cy="6" r="1.5" fill="currentColor"/><circle cx="15" cy="12" r="1.5" fill="currentColor"/><circle cx="11" cy="18" r="1.5" fill="currentColor"/></template>
        <template v-else-if="name === 'search'"><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></template>
        <template v-else-if="name === 'store'"><path d="M3 10 5 4h14l2 6M4 10v10h16V10M9 20v-6h6v6" /><path d="M3 10c0 2 3 3 5 0 2 3 6 3 8 0 2 3 5 2 5 0" /></template>
        <template v-else-if="name === 'cart'"><circle cx="9" cy="20" r="1" /><circle cx="18" cy="20" r="1" /><path d="M2 3h2l2.5 12.2a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 1.9-1.4L22 8H5" /></template>
        <template v-else-if="name === 'user'"><circle cx="12" cy="8" r="4" /><path d="M4 21a8 8 0 0 1 16 0" /></template>
        <template v-else-if="name === 'bell'"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" /></template>
        <template v-else-if="name === 'grid'"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></template>
        <template v-else-if="name === 'utensils'"><path d="M7 3v7M4 3v4a3 3 0 0 0 6 0V3M7 10v11M17 3v18M17 3c3 2 4 5 4 8h-4"/></template>
        <template v-else-if="name === 'coffee'"><path d="M5 8h13v8a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4zM18 10h1a3 3 0 0 1 0 6h-1M8 3v2M13 3v2"/></template>
        <template v-else-if="name === 'cookie'"><path d="M20.5 13A8.5 8.5 0 1 1 11 3.5a3 3 0 0 0 3.5 3.5A3 3 0 0 0 17 10a3 3 0 0 0 3.5 3Z"/><circle cx="8" cy="11" r=".8"/><circle cx="11" cy="16" r=".8"/><circle cx="7" cy="16" r=".8"/></template>
        <template v-else-if="name === 'heart'"><path d="M20.8 8.8c0 5.2-8.8 11-8.8 11s-8.8-5.8-8.8-11A4.8 4.8 0 0 1 12 6.2a4.8 4.8 0 0 1 8.8 2.6Z"/></template>
        <template v-else-if="name === 'heart-filled'"><path d="M20.8 8.8c0 5.2-8.8 11-8.8 11s-8.8-5.8-8.8-11A4.8 4.8 0 0 1 12 6.2a4.8 4.8 0 0 1 8.8 2.6Z" fill="currentColor"/></template>
        <template v-else-if="name === 'clock'"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></template>
        <template v-else-if="name === 'wallet'"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 9h18M15 14h3"/></template>
        <template v-else-if="name === 'receipt'"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM8 8h8M8 12h8M8 16h4"/></template>
        <template v-else-if="name === 'map-pin'"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></template>
        <template v-else-if="name === 'plus'"><path d="M12 5v14M5 12h14"/></template>
        <template v-else-if="name === 'minus'"><path d="M5 12h14"/></template>
        <template v-else-if="name === 'trash'"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></template>
        <template v-else-if="name === 'chevron-right'"><path d="m9 18 6-6-6-6"/></template>
        <template v-else-if="name === 'chevron-left'"><path d="m15 18-6-6 6-6"/></template>
        <template v-else-if="name === 'chevron-down'"><path d="m6 9 6 6 6-6"/></template>
        <template v-else-if="name === 'help-circle'"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4"/><path d="M12 17.5h.01"/></template>
        <template v-else-if="name === 'mail'"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></template>
        <template v-else-if="name === 'whatsapp'"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/><path d="M9.5 9.2c.2-.4.4-.4.6-.4h.5c.2 0 .4.1.5.4l.6 1.4c.1.2 0 .4-.1.6l-.4.5c-.1.1-.1.3 0 .5.4.7 1 1.3 1.7 1.7.2.1.4.1.5 0l.5-.4c.2-.1.4-.2.6-.1l1.4.6c.3.1.4.3.4.5v.5c0 .2 0 .4-.4.6-.5.3-1.4.5-2.5 0-1.5-.6-3.1-2.2-3.7-3.7-.5-1.1-.3-2 0-2.5Z"/></template>
        <template v-else-if="name === 'arrow-left'"><path d="M19 12H5M12 19l-7-7 7-7"/></template>
        <template v-else-if="name === 'check'"><path d="m5 12 4 4L19 6"/></template>
        <template v-else-if="name === 'credit-card'"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></template>
        <template v-else-if="name === 'star'"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/></template>
        <template v-else-if="name === 'star-filled'"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z" fill="currentColor"/></template>
        <template v-else-if="name === 'logout'"><path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></template>
        <template v-else-if="name === 'close'"><path d="M18 6 6 18M6 6l12 12"/></template>
        <template v-else><circle cx="12" cy="12" r="9"/></template>
    </svg>
</template>
