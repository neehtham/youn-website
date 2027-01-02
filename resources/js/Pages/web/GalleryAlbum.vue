<script setup lang="ts">
import GalleryGrid from "@/Components/content/GalleryGrid.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

interface Image {
    url: string;
    alt: string;
    caption: string | null;
}

export interface CuratedAlbum {
    title: string;
    description: string;
    date: string | null;
    href: string;
    cover: Image | null;
    images: Image[];
}

defineProps<{ album: CuratedAlbum; indexUrl: string; preview: boolean }>();
const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
</script>

<template>
    <MainLayout>
        <Head :title="album.title" />
        <article class="mx-auto w-full max-w-5xl px-6 py-12 text-blue sm:px-10 md:py-16">
            <p v-if="preview" class="mb-4 rounded-lg bg-yellow-100 p-3">{{ dv ? "ޑްރާފްޓް ޕްރިވިއު" : "Draft preview" }}</p>
            <a :href="indexUrl" class="font-semibold text-dark_pink underline underline-offset-4">{{ dv ? "ފޮޓޯ ގެލެރީ" : "Gallery" }}</a>
            <header class="my-7 space-y-3">
                <h1 class="font-berlin text-4xl font-bold md:text-5xl">{{ album.title }}</h1>
                <time v-if="album.date" :datetime="album.date" dir="ltr">{{ album.date }}</time>
                <p class="whitespace-pre-line text-lg leading-relaxed">{{ album.description }}</p>
            </header>
            <figure v-if="album.cover" class="mb-8">
                <img :src="album.cover.url" :alt="album.cover.alt" class="max-h-[32rem] w-full rounded-xl bg-blue/5 object-contain" />
                <figcaption v-if="album.cover.caption" class="mt-2 text-sm">{{ album.cover.caption }}</figcaption>
            </figure>
            <GalleryGrid v-if="album.images.length" :images="album.images" />
        </article>
    </MainLayout>
</template>
