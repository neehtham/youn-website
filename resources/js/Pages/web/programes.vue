<script setup lang="ts">
import NewsCountdown, { type HighlightedStory } from "@/Components/content/NewsCountdown.vue";
import NewsList, { type NewsStory } from "@/Components/content/NewsList.vue";
import ProgrammeList, { type ProgrammeCard } from "@/Components/content/ProgrammeList.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const props = defineProps<{
    title: string;
    isNews?: boolean;
    highlight?: HighlightedStory | null;
    items: (ProgrammeCard & NewsStory)[];
    upcoming?: ProgrammeCard[];
    past?: ProgrammeCard[];
}>();

const groups = computed(() => [
    { title: dv.value ? "ކުރިޔަށް އޮތް ޕްރޮގްރާމް" : "Upcoming programmes", items: props.upcoming ?? [] },
    { title: dv.value ? "ނިމިގެން ދިޔަ ޕްރޮގްރާމް" : "Past programmes", items: props.past ?? [] },
    { title: dv.value ? "ތާރީޚެއް ނެތް ޕްރޮގްރާމް" : "Programmes without dates", items: props.items },
].filter(group => group.items.length));
</script>

<template>
    <MainLayout>
        <Head :title="title" />
        <section class="mx-auto w-full max-w-5xl px-6 py-10 md:py-16">
            <h1 class="mb-8 font-berlin text-4xl font-bold text-blue md:text-5xl">{{ title }}</h1>
            <NewsCountdown v-if="highlight" :story="highlight" class="mb-8" />
            <NewsList v-if="isNews && items.length" :stories="items" />
            <div v-else-if="!isNews && groups.length" class="space-y-12">
                <section v-for="group in groups" :key="group.title">
                    <h2 class="mb-5 text-2xl font-bold text-blue">{{ group.title }}</h2>
                    <ProgrammeList :items="group.items" />
                </section>
            </div>
            <p v-else class="text-blue">{{ dv ? "އައު މަޢުލޫމާތު ފަހުން ބައްލަވާ." : "Check back soon for updates." }}</p>
        </section>
    </MainLayout>
</template>
