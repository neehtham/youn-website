<script setup lang="ts">
import GalleryGrid from "./GalleryGrid.vue";
import { usePage } from "@inertiajs/vue3";

const page = usePage();
defineProps<{ images: { id: string; url: string; alt: string }[] }>();
</script>

<template>
    <section v-if="images.length" class="mt-12" aria-labelledby="gallery-heading">
        <h2 id="gallery-heading" class="mb-6 text-3xl font-bold font-berlin text-blue">{{ page.props.publicLocale === "dv" ? "ފޮޓޯ ގެލެރީ" : "Gallery" }}</h2>
        <GalleryGrid :images="images" />
    </section>
</template>
