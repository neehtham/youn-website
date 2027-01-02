<script setup lang="ts">
import DonationDetails, { type BankDetails } from "@/Components/content/DonationDetails.vue";
import ContentBody from "@/Components/content/ContentBody.vue";
import ContentGallery from "@/Components/content/ContentGallery.vue";
import FundraisingSummary, { type Initiative } from "@/Components/content/FundraisingSummary.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";

const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");

defineProps<{
    preview?: boolean;
    donation?: BankDetails;
    donationOpportunities?: Initiative[];
    content: {
        title: string;
        excerpt: string | null;
        cover_url: string | null;
        cover_alt: string;
        starts_at: string | null;
        ends_at: string | null;
        location: string | null;
        html: string;
        gallery: { id: string; url: string; alt: string }[];
        published_at: string | null;
        related_event: { title: string; url: string } | null;
        related_news: { title: string; url: string }[];
    };
}>();
</script>

<template>
    <MainLayout>
        <Head :title="content.title" />
        <article class="mx-auto w-full max-w-4xl px-6 py-12 sm:px-10 md:py-16 lg:px-14">
            <p v-if="preview" class="mb-4 rounded-lg bg-yellow-100 p-3 text-blue">{{ dv ? "ޑްރާފްޓް ޕްރިވިއު" : "Draft preview" }}</p>
            <header class="mb-10">
                <div v-if="content.published_at || content.related_event" class="mb-5 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm font-semibold text-blue">
                    <time v-if="content.published_at" :datetime="content.published_at" dir="ltr">
                        {{ content.published_at.slice(0, 10) }}
                    </time>
                    <a v-if="content.related_event" :href="content.related_event.url" class="text-dark_pink underline underline-offset-4">
                        {{ dv ? "ގުޅުންހުރި ޕްރޮގްރާމް" : "Programme" }} · {{ content.related_event.title }}
                    </a>
                </div>
                <h1 class="bg-gradient-to-r from-blue to-pink bg-clip-text pb-2 font-berlin text-4xl font-extrabold leading-tight text-transparent md:text-6xl">
                    {{ content.title }}
                </h1>
                <p v-if="content.excerpt" class="mt-2 text-xl leading-relaxed text-blue">{{ content.excerpt }}</p>
                <dl v-if="content.starts_at || content.location" class="mt-5 grid gap-3 text-blue sm:grid-cols-2">
                    <div v-if="content.starts_at">
                        <dt class="font-semibold">{{ dv ? "ފަށާ ތާރީޚު" : "Starts" }}</dt>
                        <dd><time :datetime="content.starts_at" dir="ltr">{{ content.starts_at.slice(0, 16).replace("T", " ") }}</time> ({{ page.props.siteTimezone }})</dd>
                    </div>
                    <div v-if="content.ends_at">
                        <dt class="font-semibold">{{ dv ? "ނިމޭ ތާރީޚު" : "Ends" }}</dt>
                        <dd><time :datetime="content.ends_at" dir="ltr">{{ content.ends_at.slice(0, 16).replace("T", " ") }}</time> ({{ page.props.siteTimezone }})</dd>
                    </div>
                    <div v-if="content.location">
                        <dt class="font-semibold">{{ dv ? "ތަން" : "Location" }}</dt>
                        <dd>{{ content.location }}</dd>
                    </div>
                </dl>
                <img v-if="content.cover_url" :src="content.cover_url" :alt="content.cover_alt" class="mt-8 max-h-[32rem] w-full rounded-xl object-contain" />
            </header>
            <ContentBody class="mx-2 my-12 sm:mx-6 md:mx-10" :html="content.html" />
            <DonationDetails v-if="donation" :details="donation" />
            <ContentGallery :images="content.gallery" />
            <section v-if="donationOpportunities?.length" class="mt-12 text-blue" aria-labelledby="programme-donations">
                <h2 id="programme-donations" class="mb-5 text-3xl font-bold">{{ dv ? "އެހީދޭނެ ފުރުސަތުތައް" : "Donation opportunities" }}</h2>
                <div class="grid gap-5">
                    <article v-for="opportunity in donationOpportunities" :key="opportunity.url" class="rounded-xl border border-blue/15 p-5 sm:p-6">
                        <h3 class="mb-3 text-xl font-bold"><a :href="opportunity.url" class="hover:underline">{{ opportunity.title }}</a></h3>
                        <p v-if="opportunity.description" class="mb-4 whitespace-pre-line">{{ opportunity.description }}</p>
                        <FundraisingSummary :initiative="opportunity" />
                        <div class="mt-4 flex flex-wrap gap-x-5 gap-y-3">
                            <a v-if="opportunity.proposal_url" :href="opportunity.proposal_url" class="font-semibold underline underline-offset-4">
                                {{ dv ? "ޕްރޮޕޯޒަލް ޑައުންލޯޑުކުރޭ" : "Download proposal" }} (PDF)
                            </a>
                            <a v-if="opportunity.inquiry_url" :href="opportunity.url" class="font-semibold text-dark_pink underline underline-offset-4">
                                {{ dv ? "ސުވާލެއް ފޮނުއްވާ" : "Ask about this opportunity" }}
                            </a>
                        </div>
                    </article>
                </div>
            </section>
            <section v-if="content.related_news.length" class="mt-12" aria-labelledby="related-news-heading">
                <h2 id="related-news-heading" class="mb-4 font-berlin text-3xl font-bold text-blue">{{ dv ? "ގުޅުންހުރި ޚަބަރު" : "Related news" }}</h2>
                <ul class="flex flex-col gap-2">
                    <li v-for="item in content.related_news" :key="item.url">
                        <a :href="item.url" class="font-semibold text-dark_pink underline underline-offset-4">{{ item.title }}</a>
                    </li>
                </ul>
            </section>
        </article>
    </MainLayout>
</template>
