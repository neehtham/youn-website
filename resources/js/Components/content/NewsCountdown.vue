<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref } from "vue";

export interface HighlightedStory {
    title: string;
    url: string;
    ends_at: string;
}

const props = defineProps<{ story: HighlightedStory }>();
const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const now = ref(Date.now());
const remaining = computed(() => Math.max(0, Math.ceil((Date.parse(props.story.ends_at) - now.value) / 1000)));
const days = computed(() => Math.floor(remaining.value / 86400));
const clock = computed(() => [
    Math.floor(remaining.value / 3600) % 24,
    Math.floor(remaining.value / 60) % 60,
    remaining.value % 60,
].map(part => String(part).padStart(2, "0")).join(":"));

let timer: ReturnType<typeof setInterval>;
onMounted(() => {
    timer = setInterval(() => { now.value = Date.now(); }, 1000);
});
onUnmounted(() => clearInterval(timer));
</script>

<template>
    <aside v-if="remaining" class="flex w-full flex-wrap items-center justify-between gap-5 rounded-xl bg-blue px-6 py-5 text-white">
        <div class="min-w-0">
            <p class="text-sm font-semibold">{{ dv ? "ޚާއްޞަ ޚަބަރު" : "Highlighted news" }}</p>
            <a :href="story.url" class="text-2xl font-bold leading-relaxed hover:underline">{{ story.title }}</a>
        </div>
        <div>
            <p class="text-sm">
                {{ dv ? "ނިމޭ ގަޑި" : "Ends" }}
                <time :datetime="story.ends_at" dir="ltr">{{ story.ends_at.slice(0, 16).replace("T", " ") }}</time>
                <span dir="ltr"> ({{ page.props.siteTimezone }})</span>
            </p>
            <p class="mt-1 flex items-baseline gap-2 text-lg font-semibold tabular-nums">
                <span v-if="days">{{ days }} {{ dv ? "ދުވަސް" : (days === 1 ? "day" : "days") }}</span>
                <span dir="ltr">{{ clock }}</span>
            </p>
        </div>
    </aside>
</template>
