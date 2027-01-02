<script setup lang="ts">
import ContentBody from "@/Components/content/ContentBody.vue";
import FundraisingSummary, { type Initiative } from "@/Components/content/FundraisingSummary.vue";
import GalleryGrid from "@/Components/content/GalleryGrid.vue";
import VisitorForm from "@/Components/content/VisitorForm.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

defineProps<{
    initiative: Initiative;
    preview: boolean;
    indexUrl: string | null;
    eventTitle: string | null;
    inquiryReceived: string | null;
}>();
const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
</script>

<template>
    <MainLayout>
        <Head :title="initiative.title" />
        <article class="mx-auto w-full max-w-4xl space-y-7 px-6 py-12 text-blue sm:px-10">
            <a v-if="indexUrl" :href="indexUrl" class="font-semibold text-dark_pink underline underline-offset-4">
                {{ eventTitle || (dv ? "ފަންޑު ހޯދުން" : "Fundraising") }}
            </a>
            <h1 class="font-berlin text-4xl font-bold md:text-5xl">{{ initiative.title }}</h1>
            <figure v-if="initiative.cover">
                <img :src="initiative.cover.url" :alt="initiative.cover.alt" class="max-h-[28rem] w-full rounded-xl object-contain" />
                <figcaption v-if="initiative.cover.caption" class="mt-2 text-sm">{{ initiative.cover.caption }}</figcaption>
            </figure>
            <FundraisingSummary :initiative="initiative" class="rounded-xl bg-blue/5 p-5 sm:p-6" />
            <ContentBody v-if="initiative.html" :html="initiative.html" />
            <p v-else-if="initiative.description" class="whitespace-pre-line leading-relaxed">{{ initiative.description }}</p>
            <GalleryGrid v-if="initiative.images?.length" :images="initiative.images" />
            <a v-if="initiative.proposal_url" :href="initiative.proposal_url" class="inline-block rounded-lg border border-blue px-4 py-2 font-semibold hover:bg-blue/5">
                {{ dv ? "ޕްރޮޕޯޒަލް ޑައުންލޯޑުކުރޭ" : "Download proposal" }} (PDF)
            </a>
            <VisitorForm v-if="initiative.inquiry_url || inquiryReceived !== null"
                kind="inquiry" :action="initiative.inquiry_url ?? ''" />
        </article>
    </MainLayout>
</template>
