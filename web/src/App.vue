<script setup lang="ts">
/**
 * Minimal shell: brand header + a tab switch between the two pagination
 * flavors. Deliberately no router: one screen doesn't earn one, and adding
 * vue-router is a better exercise than deleting it.
 */
import { ref } from 'vue'

import OrdersFeed from './components/OrdersFeed.vue'
import OrdersTable from './components/OrdersTable.vue'

const tabs = [
    { id: 'table', label: 'Table (offset)' },
    { id: 'feed', label: 'Feed (cursor)' },
] as const

type TabId = (typeof tabs)[number]['id']
const activeTab = ref<TabId>('table')
</script>

<template>
    <div class="min-h-screen bg-neutral-50 text-neutral-900">
        <header class="border-b border-neutral-200 bg-white">
            <div
                class="mx-auto flex max-w-4xl items-center justify-between px-4 py-3"
            >
                <!-- bg-brand/text-brand come from the --color-brand token in
             src/style.css (@theme). Never hardcode the hex in a component. -->
                <h1
                    class="flex items-center gap-2 text-lg font-semibold tracking-tight"
                >
                    <span
                        class="bg-brand size-2.5 rounded-full"
                        aria-hidden="true"
                    ></span>
                    Widget Orders
                    <span class="font-normal text-neutral-400"
                        >Widget Orders</span
                    >
                </h1>
                <nav
                    class="flex gap-1 rounded-lg bg-neutral-100 p-1"
                    aria-label="Pagination flavor"
                >
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        class="rounded-md px-3 py-1 text-sm"
                        :class="
                            activeTab === tab.id
                                ? 'bg-white font-medium shadow-sm'
                                : 'text-neutral-500 hover:text-neutral-800'
                        "
                        :aria-pressed="activeTab === tab.id"
                        @click="activeTab = tab.id"
                    >
                        {{ tab.label }}
                    </button>
                </nav>
            </div>
        </header>

        <!-- v-if unmounts the inactive component, but switching back is still
         instant: TanStack Query's cache outlives the component, so remounting
         renders cached data first and revalidates in the background. -->
        <main class="mx-auto max-w-4xl px-4 py-6">
            <OrdersTable v-if="activeTab === 'table'" />
            <OrdersFeed v-else />
        </main>
    </div>
</template>
