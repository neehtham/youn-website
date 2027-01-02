<script setup lang="ts">
import FundraisingSummary, { type Initiative } from "@/Components/content/FundraisingSummary.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

defineProps<{ campaigns: Initiative[] }>();
const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const title = computed(() => dv.value ? "ފަންޑު ހޯދުން" : "Fundraising");
</script>

<template>
    <MainLayout>
        <Head :title="title" />
        <main class="mx-auto w-full max-w-6xl px-6 py-12 text-blue sm:px-10">
            <h1 class="mb-8 font-berlin text-4xl font-bold md:text-5xl">{{ title }}</h1>
            <ul v-if="campaigns.length" class="grid gap-6 md:grid-cols-2">
                <li v-for="campaign in campaigns" :key="campaign.url" class="overflow-hidden rounded-xl border border-blue/15">
                    <a :href="campaign.url" class="group block">
                        <img v-if="campaign.cover" :src="campaign.cover.url" :alt="campaign.cover.alt" class="aspect-video w-full object-cover" loading="lazy" />
                        <h2 class="px-6 pt-5 text-2xl font-bold group-hover:underline">{{ campaign.title }}</h2>
                    </a>
                    <FundraisingSummary :initiative="campaign" class="p-6" />
                </li>
            </ul>
            <p v-else>{{ dv ? "މިވަގުތު ފަންޑު ހޯދާ ކެމްޕޭނެއް ނެތް." : "There are no published fundraising campaigns yet." }}</p>
        </main>
    </MainLayout>
</template>
