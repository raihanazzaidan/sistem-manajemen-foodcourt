<script setup>
defineProps({
    name: { type: String, required: true },
    size: { type: [Number, String], default: 18 },
})
</script>

<template>
    <svg
        class="block shrink-0"
        :width="size"
        :height="size"
        :style="{ width: Number(size) + 'px', height: Number(size) + 'px', minWidth: Number(size) + 'px', minHeight: Number(size) + 'px' }"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <template v-if="name === 'dashboard'">
            <rect x="3" y="3" width="8" height="8" rx="1" />
            <rect x="13" y="3" width="8" height="5" rx="1" />
            <rect x="13" y="10" width="8" height="11" rx="1" />
            <rect x="3" y="13" width="8" height="8" rx="1" />
        </template>
        <template v-else-if="name === 'orders'">
            <rect x="5" y="3" width="14" height="18" rx="2" />
            <path d="M9 3V2H15V3M9 9H15M9 13H15M9 17H13" />
        </template>
        <template v-else-if="name === 'menu-items'">
            <path d="M7 3v7M4 3v4a3 3 0 0 0 6 0V3M7 10v11M17 3v18M17 3c3 2 4 5 4 8h-4" />
        </template>
        <template v-else-if="name === 'history'">
            <path d="M3 12a9 9 0 1 0 2.6-6.4L3 8" />
            <path d="M3 3v5h5M12 7v5l3 2" />
        </template>
        <template v-else-if="name === 'wallet'">
            <rect x="3" y="5" width="18" height="15" rx="2" />
            <path d="M3 9h18M15 14h3" />
        </template>
        <template v-else-if="name === 'store-settings'">
            <path d="M3 10 5 4h14l2 6" />
            <path d="M4 10v11h16V10M9 21v-6h6v6" />
            <path d="M3 10c0 2 3 3 5 0 2 3 6 3 8 0 2 3 5 2 5 0" />
        </template>
        <template v-else-if="name === 'tenant'">
            <path d="M3 10L5 4H19L21 10M4 10V21H20V10M9 21V14H15V21" />
            <path d="M3 10C3 12 6 13 8 10C10 13 14 13 16 10C18 13 21 12 21 10" />
        </template>
        <template v-else-if="name === 'students'">
            <circle cx="9" cy="8" r="3" />
            <path d="M3 20V18C3 15.8 4.8 14 7 14H11C13.2 14 15 15.8 15 18V20M16 5.5C17.8 5.9 19 7.1 19 9C19 10.7 18 11.9 16.5 12.3M17 15H18C19.7 15 21 16.3 21 18V20" />
        </template>
        <template v-else-if="name === 'table'">
            <rect x="3" y="3" width="18" height="18" rx="2" />
            <path d="M3 9H21M9 3V21M15 3V21M3 15H21" />
        </template>
        <template v-else-if="name === 'announcement'">
            <path d="M3 11V13H7L18 18V6L7 11H3Z" />
            <path d="M7 13L9 20H13L11 15M21 9V15" />
        </template>
        <template v-else-if="name === 'activity'">
            <path d="M4 6H20M4 12H20M4 18H20" />
            <circle cx="2.5" cy="6" r=".5" fill="currentColor" />
            <circle cx="2.5" cy="12" r=".5" fill="currentColor" />
            <circle cx="2.5" cy="18" r=".5" fill="currentColor" />
        </template>
        <template v-else-if="name === 'trash'">
            <path d="M4 7H20M10 11V17M14 11V17M6 7L7 21H17L18 7M9 7V4H15V7" />
        </template>
        <template v-else-if="name === 'report'">
            <path d="M4 20V11M10 20V5M16 20V9M22 20V3" />
        </template>
        <template v-else-if="name === 'payment'">
            <rect x="2" y="5" width="20" height="14" rx="2" />
            <path d="M2 10H22M6 15H10" />
        </template>
        <template v-else-if="name === 'bell'">
            <path d="M18 8C18 4.7 15.3 2 12 2C8.7 2 6 4.7 6 8C6 15 3 16 3 18H21C21 16 18 15 18 8Z" />
            <path d="M10 21H14" />
        </template>
        <template v-else-if="name === 'menu'">
            <path d="M4 6H20M4 12H20M4 18H20" />
        </template>
        <template v-else-if="name === 'close'">
            <path d="M18 6L6 18M6 6L18 18" />
        </template>
        <template v-else-if="name === 'more'">
            <circle cx="5" cy="12" r="1" fill="currentColor" />
            <circle cx="12" cy="12" r="1" fill="currentColor" />
            <circle cx="19" cy="12" r="1" fill="currentColor" />
        </template>
        <template v-else-if="name === 'logout'">
            <path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7" />
        </template>
        <template v-else-if="name === 'domain'">
            <circle cx="12" cy="12" r="4" />
            <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8" />
        </template>
        <template v-else-if="name === 'refresh-cw'">
            <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
            <path d="M3 3v5h5" />
            <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16" />
            <path d="M16 16h5v5" />
        </template>
        <template v-else>
            <circle cx="12" cy="12" r="9" />
        </template>
    </svg>
</template>
