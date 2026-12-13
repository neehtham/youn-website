<script setup lang="ts">
import ContentBody from "@/Components/content/ContentBody.vue";
import ContentGallery from "@/Components/content/ContentGallery.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head } from "@inertiajs/vue3";

defineProps<{
    content: {
        title: string;
        excerpt: string | null;
        cover_url: string | null;
        html: string;
        gallery: { id: string; url: string; alt: string }[];
        related_news: { title: string; url: string }[];
    };
}>();
</script>

<template>
    <MainLayout>
        <Head :title="content.title" />
        <article class="mx-auto w-full max-w-4xl px-6 py-10 md:py-16">
            <header class="mb-10">
                <h1 class="bg-gradient-to-r from-blue to-pink bg-clip-text pb-2 font-berlin text-4xl font-extrabold leading-tight text-transparent md:text-6xl">
                    {{ content.title }}
                </h1>
                <p v-if="content.excerpt" class="mt-2 text-xl leading-relaxed text-blue">{{ content.excerpt }}</p>
                <img v-if="content.cover_url" :src="content.cover_url" alt="" class="mt-8 max-h-[32rem] w-full rounded-xl object-contain" />
            </header>
            <ContentBody :html="content.html" />
            <ContentGallery :images="content.gallery" />
            <section v-if="content.related_news.length" class="mt-12" aria-labelledby="related-news-heading">
                <h2 id="related-news-heading" class="mb-4 font-berlin text-3xl font-bold text-blue">Related news</h2>
                <ul class="flex flex-col gap-2">
                    <li v-for="item in content.related_news" :key="item.url">
                        <a :href="item.url" class="font-semibold text-dark_pink underline underline-offset-4">{{ item.title }}</a>
                    </li>
                </ul>
            </section>
        </article>
    </MainLayout>
</template>
