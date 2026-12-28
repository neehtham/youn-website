<script setup lang="ts">
import GalleryGrid from "@/Components/content/GalleryGrid.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";

type Category = "all" | "event" | "news" | "page" | "podcast";
interface Source {
    category: Exclude<Category, "all">;
    title: string;
    alt: string;
    url: string;
    href: string;
}

const props = defineProps<{ images: Source[][] }>();
const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const title = computed(() => dv.value ? "ފޮޓޯ ގެލެރީ" : "Gallery");
const selected = ref<Category>("all");
const categories = computed(() => [
    { id: "all", label: dv.value ? "ހުރިހާ" : "All" },
    { id: "event", label: dv.value ? "ޕްރޮގްރާމްތައް" : "Programmes" },
    { id: "news", label: dv.value ? "ޚަބަރު" : "News" },
    { id: "page", label: dv.value ? "ސަފްޙާތައް" : "Pages" },
    { id: "podcast", label: dv.value ? "ޕޮޑްކާސްޓް" : "Podcast" },
] as const);

function photosFor(category: Category) {
    return props.images.flatMap(sources => sources.find(source => category === "all" || source.category === category) ?? []);
}

const filters = computed(() => categories.value.map(category => ({
    ...category,
    photos: photosFor(category.id),
})).filter(category => category.photos.length));
const visible = computed(() => filters.value.find(filter => filter.id === selected.value)?.photos ?? []);
</script>

<template>
    <MainLayout>
        <Head :title="title" />
        <main class="mx-auto w-full max-w-6xl px-4 pb-16 pt-6 text-blue sm:px-8 md:pt-10">
            <header class="mb-6 flex flex-wrap items-center justify-between gap-5 md:mb-9">
                <h1 class="font-berlin text-4xl font-bold md:text-5xl">{{ title }}</h1>
                <div v-if="filters.length > 1" role="group" :aria-label="dv ? 'ފޮޓޯ ވަކިކުރޭ' : 'Filter images'"
                    class="flex flex-wrap gap-2">
                    <button v-for="filter in filters" :key="filter.id" type="button"
                        :aria-pressed="selected === filter.id" @click="selected = filter.id"
                        class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue"
                        :class="selected === filter.id ? 'bg-blue text-white' : 'bg-blue/5 hover:bg-blue/10'">
                        {{ filter.label }}
                        <span class="text-xs tabular-nums opacity-80">{{ filter.photos.length }}</span>
                    </button>
                </div>
            </header>
            <GalleryGrid v-if="visible.length" :images="visible" featured />
            <p v-else class="border-t border-blue/15 py-8">
                {{ dv ? "މިހާތަނަށް ފޮޓޯއެއް ޝާއިޢުކޮށްފައެއް ނުވޭ." : "No photos have been published yet." }}
            </p>
        </main>
    </MainLayout>
</template>
