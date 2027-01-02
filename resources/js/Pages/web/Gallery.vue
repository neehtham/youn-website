<script setup lang="ts">
import type { CuratedAlbum } from "./GalleryAlbum.vue";
import GalleryGrid from "@/Components/content/GalleryGrid.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";

interface Album {
    category: "event" | "news";
    title: string;
    href: string;
    images: { url: string; alt: string }[];
}

const props = defineProps<{ albums: Album[]; curated: Omit<CuratedAlbum, "images">[] }>();
const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const title = computed(() => dv.value ? "ފޮޓޯ ގެލެރީ" : "Gallery");
const selected = ref<"all" | Album["category"]>("all");
const labels = computed(() => ({
    all: dv.value ? "ހުރިހާ" : "All",
    event: dv.value ? "ޕްރޮގްރާމްތައް" : "Programmes",
    news: dv.value ? "ޚަބަރު" : "News",
}));
const showFilters = computed(() => new Set(props.albums.map(album => album.category)).size > 1);
const visible = computed(() => props.albums.filter(album => selected.value === "all" || selected.value === album.category));
</script>

<template>
    <MainLayout>
        <Head :title="title" />
        <main class="mx-auto w-full max-w-6xl px-4 pb-16 pt-6 text-blue sm:px-8 md:pt-10">
            <header class="mb-6 flex flex-wrap items-center justify-between gap-5 md:mb-9">
                <h1 class="font-berlin text-4xl font-bold md:text-5xl">{{ title }}</h1>
            </header>
            <ul v-if="curated.length" class="mb-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="album in curated" :key="album.href">
                    <a :href="album.href" class="group block h-full overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-blue/15 hover:ring-pink">
                        <img v-if="album.cover" :src="album.cover.url" :alt="album.cover.alt" class="aspect-video w-full object-cover" loading="lazy" />
                        <div class="p-5">
                            <time v-if="album.date" :datetime="album.date" dir="ltr" class="text-sm font-semibold text-dark_pink">{{ album.date }}</time>
                            <h2 class="text-2xl font-bold group-hover:underline">{{ album.title }}</h2>
                            <p class="mt-2 line-clamp-3">{{ album.description }}</p>
                        </div>
                    </a>
                </li>
            </ul>
                <div v-if="showFilters" role="group" :aria-label="dv ? 'ފޮޓޯ ވަކިކުރޭ' : 'Filter images'"
                    class="mb-6 flex flex-wrap gap-2">
                    <button v-for="(label, category) in labels" :key="category" type="button"
                        :aria-pressed="selected === category" @click="selected = category"
                        class="rounded-full px-4 py-2 text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue"
                        :class="selected === category ? 'bg-blue text-white' : 'bg-blue/5 hover:bg-blue/10'">
                        {{ label }}
                    </button>
                </div>
            <div v-if="visible.length" class="space-y-12">
                <section v-for="album in visible" :key="album.href" :aria-label="album.title">
                    <p class="mb-1 text-sm font-semibold text-dark_pink">{{ labels[album.category] }}</p>
                    <h2 class="mb-5 text-2xl font-bold md:text-3xl">
                        <a :href="album.href" class="hover:underline focus-visible:underline">
                            <bdi>{{ album.title }}</bdi>
                            <i aria-hidden="true" class="pi pi-arrow-right ms-2 text-base rtl:rotate-180"></i>
                        </a>
                    </h2>
                    <GalleryGrid :images="album.images" :source="album" featured />
                </section>
            </div>
            <p v-else-if="!curated.length" class="border-t border-blue/15 py-8">
                {{ dv ? "މިހާތަނަށް ފޮޓޯއެއް ޝާއިޢުކޮށްފައެއް ނުވޭ." : "No photos have been published yet." }}
            </p>
        </main>
    </MainLayout>
</template>
