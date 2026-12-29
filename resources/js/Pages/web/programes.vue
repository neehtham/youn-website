<script setup lang="ts">
import NewsList from "@/Components/content/NewsList.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";

const page = usePage();

defineProps<{
    title: string;
    isNews?: boolean;
    items: { title: string; excerpt: string | null; cover_url: string | null; url: string; published_at: string }[];
}>();
</script>

<template>
    <MainLayout>
        <Head :title="title" />
        <section class="mx-auto w-full max-w-5xl px-6 py-10 md:py-16">
            <h1 class="mb-8 font-berlin text-4xl font-bold text-blue md:text-5xl">{{ title }}</h1>
            <NewsList v-if="isNews && items.length" :stories="items" />
            <ul v-else-if="items.length" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="item in items" :key="item.url">
                    <a :href="item.url" class="group block h-full overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-blue/15 hover:ring-pink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue">
                        <img v-if="item.cover_url" :src="item.cover_url" alt="" loading="lazy" class="aspect-video w-full object-cover" />
                        <div class="p-5">
                            <h2 class="font-berlin text-2xl font-bold text-blue group-hover:underline">{{ item.title }}</h2>
                            <p v-if="item.excerpt" class="mt-2 leading-relaxed text-blue">{{ item.excerpt }}</p>
                        </div>
                    </a>
                </li>
            </ul>
            <p v-else class="text-blue">{{ page.props.publicLocale === "dv" ? "އައު މަޢުލޫމާތު ފަހުން ބައްލަވާ." : "Check back soon for updates." }}</p>
        </section>
    </MainLayout>
</template>
