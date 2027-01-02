<script setup lang="ts">
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

export interface NewsStory {
    title: string;
    excerpt: string | null;
    cover_url: string | null;
    cover_alt?: string;
    url: string;
    published_at: string;
}

defineProps<{ stories: NewsStory[] }>();

const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
</script>

<template>
    <ul class="grid gap-8 lg:grid-cols-2">
        <li v-for="(story, index) in stories" :key="story.url"
            :class="{ 'lg:row-span-2': index === 0 }">
            <a :href="story.url"
                class="group flex h-full gap-5 rounded-xl text-blue focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-pink"
                :class="index === 0 ? 'flex-col' : 'items-start border-t border-blue/15 pt-5'">
                <div v-if="story.cover_url" class="overflow-hidden rounded-xl"
                    :class="index === 0 ? 'aspect-video w-full' : 'aspect-square w-1/3 shrink-0 sm:aspect-[4/3]'">
                    <img :src="story.cover_url" :alt="story.cover_alt ?? ''" :loading="index === 0 ? 'eager' : 'lazy'"
                        class="h-full w-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-105" />
                </div>
                <div class="min-w-0 break-words">
                    <time :datetime="story.published_at" class="text-sm font-semibold text-dark_pink" dir="ltr">
                        {{ story.published_at.slice(0, 10) }}
                    </time>
                    <h2 class="mt-2 font-bold group-hover:underline group-hover:underline-offset-4"
                        :class="[index === 0 ? 'text-3xl sm:text-4xl' : 'text-xl sm:text-2xl', dv ? 'leading-relaxed' : 'leading-tight']">
                        {{ story.title }}
                    </h2>
                    <p v-if="story.excerpt" class="mt-3 text-base leading-relaxed text-slate-700"
                        :class="{ 'line-clamp-3': index !== 0 }">
                        {{ story.excerpt }}
                    </p>
                </div>
            </a>
        </li>
    </ul>
</template>
