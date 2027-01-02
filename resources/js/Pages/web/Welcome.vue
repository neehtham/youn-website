<script setup lang="ts">
import NewsCountdown, { type HighlightedStory } from "@/Components/content/NewsCountdown.vue";
import NewsList, { type NewsStory } from "@/Components/content/NewsList.vue";
import type { PropType } from "vue";
import EventHighlight from "@/Components/webCompornents/eventHighlight.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import HighlightCarrosell from "@/Components/webCompornents/highlightCarrosell.vue";
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import mainCarrosell from "@/Components/webCompornents/mainCarrosell.vue";

const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const programmes = computed(() => page.props.localizedNavigation ? `/${page.props.publicLocale}/Programes` : "/Programes");

const props = defineProps({
    highlight: Object as PropType<HighlightedStory | null>,
    news: {
        type: Array as PropType<NewsStory[]>,
        required: true,
    },
    events: {
        type: Array,
        required: true,
    },
});
</script>

<template class="">
    <MainLayout>
        <div v-if="highlight" class="mx-auto mt-8 w-full max-w-6xl px-6 sm:px-10">
            <NewsCountdown :story="highlight" />
        </div>
        <section v-if="news.length" class="mx-auto w-full max-w-6xl px-6 pb-4 pt-10 sm:px-10 lg:pt-14">
            <div class="mb-7 flex items-baseline justify-between gap-4">
                <h1 class="text-3xl font-bold text-blue md:text-4xl">{{ dv ? "އެންމެ ފަހުގެ ޚަބަރު" : "Latest news" }}</h1>
                <a :href="page.props.localizedNavigation ? '/' + page.props.publicLocale + '/News' : '/News'"
                    class="shrink-0 font-semibold text-dark_pink underline underline-offset-4">
                    {{ dv ? "ހުރިހާ ޚަބަރުތައް" : "All news" }}
                </a>
            </div>
            <NewsList :stories="news" />
        </section>
        <div class="hidden w-full max-w-6xl grow px-10 pt-12 xl:block">
            <div class="flex justify-center items-center">
                <mainCarrosell v-if="!dv && !news.length" />
            </div>
            <div
                class="flex pt-5 justify-between w-full font-hadings font-bold"
            >
                <p class="text-3xl text-blue">{{ dv ? "ޕްރޮގްރާމްތައް" : "Our Programmes" }}</p>
                <a :href="programmes">
                    <p class="text-2xl text-blue hover:underline">
                        {{ dv ? "އިތުރަށް" : "View more" }}
                    </p>
                </a>
            </div>
            <div class="p-12 xl:block hidden justify-center items-center">
                <EventHighlight :events="props.events"></EventHighlight>
            </div>
        </div>
        <div class="w-full max-w-md xl:hidden">
            <div class="max-w-xl mx-auto w-full justify-center items-center">
                <div class="flex justify-center">
                    <mainCarrosell v-if="!dv && !news.length" />
                </div>
                <div
                    class="flex justify-center pt-2 font-hadings font-bold max-w-s m-2"
                >
                    <p class="text-3xl text-blue">{{ dv ? "ޕްރޮގްރާމްތައް" : "Our Programmes" }}</p>
                    <a :href="programmes" class="ms-4 self-center text-base text-dark_pink underline">
                        {{ dv ? "އިތުރަށް" : "View more" }}
                    </a>
                </div>
                <div class="flex xl:hidden justify-center items-center">
                    <HighlightCarrosell :events="props.events" />
                </div>
            </div>
        </div>
    </MainLayout>
</template>
