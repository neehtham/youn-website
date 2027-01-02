<script setup lang="ts">
import ContentBody from "@/Components/content/ContentBody.vue";
import ContentGallery from "@/Components/content/ContentGallery.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const props = defineProps<{
    preview?: boolean;
    indexUrl?: string;
    intro?: {
        title: string;
        html: string;
        cover_url: string | null;
        cover_alt: string;
        gallery: { id: string; url: string; alt: string }[];
    } | null;
    episodes: {
        title: string | null;
        description: string | null;
        published_at: string | null;
        released_at: string | null;
        is_sample: boolean;
        original_fields?: string[];
        cover_url: string | null;
        alt_text: string | null;
        url: string;
        youtube_url: string;
        spotify_url: string;
    }[];
}>();

const showTitle = computed(() => props.intro?.title || (dv.value ? "ޔުނިފައިޑް ޕޮޑްކާސްޓް" : "Unified podcast"));
const platforms = computed(() => [
    { key: "youtube_url", icon: "pi-youtube", label: dv.value ? "ޔޫޓިއުބުން ބައްލަވާ" : "Watch on YouTube" },
    { key: "spotify_url", icon: "pi-headphones", label: dv.value ? "ސްޕޮޓިފައިން އަޑުއައްސަވާ" : "Listen on Spotify" },
] as const);
</script>

<template>
    <MainLayout>
        <Head :title="indexUrl ? episodes[0]?.title || showTitle : showTitle" />
        <div class="mx-auto w-full max-w-5xl px-6 py-10 text-blue sm:px-10 md:py-16">
            <p v-if="preview" class="mb-6 rounded-lg bg-yellow-100 p-3">
                {{ dv ? "ޑްރާފްޓް ޕްރިވިއު" : "Draft preview" }}
            </p>
            <a v-if="indexUrl" :href="indexUrl" class="font-semibold text-dark_pink underline underline-offset-4">
                {{ dv ? "ހުރިހާ އެޕިސޯޑްތައް" : "All episodes" }}
            </a>
            <header v-else class="mb-10">
                <div class="flex flex-col items-center gap-6 sm:flex-row-reverse sm:gap-12">
                    <img :src="intro?.cover_url || '/images/program_logos/unified.png'" :alt="intro?.cover_alt ?? ''" class="max-h-56 w-48 rounded-xl object-contain sm:w-1/3" />
                    <div class="min-w-0 flex-1">
                        <h1 class="font-berlin text-4xl font-bold md:text-5xl">{{ showTitle }}</h1>
                        <ContentBody v-if="intro" class="mt-5" :html="intro.html" />
                    </div>
                </div>
                <ContentGallery v-if="intro" :images="intro.gallery" />
            </header>
            <p v-if="!episodes.length" class="border-t border-blue/15 pt-6">
                {{ dv ? "މިހާތަނަށް އެޕިސޯޑެއް ޝާއިޢުކޮށްފައެއް ނުވޭ." : "No episodes have been published yet." }}
            </p>
            <article v-for="episode in episodes" :key="episode.url" class="grid gap-6 py-8" :class="{ 'border-t border-blue/15 md:grid-cols-[35%_1fr] md:gap-9': !indexUrl }">
                <img v-if="episode.cover_url" :src="episode.cover_url" :alt="episode.alt_text || ''" :lang="episode.original_fields?.includes('alt_text') ? 'en' : undefined" loading="lazy" class="aspect-video w-full rounded-xl object-cover" />
                <div class="min-w-0 break-words">
                    <span v-if="episode.is_sample" class="me-3 rounded-full bg-blue/10 px-3 py-1 text-sm font-semibold">
                        {{ dv ? "ނަމޫނާ" : "Sample episode" }}
                    </span>
                    <time v-if="episode.published_at" :datetime="episode.released_at ?? episode.published_at" dir="ltr" class="text-sm font-semibold text-dark_pink">
                        {{ (episode.released_at ?? episode.published_at).slice(0, 10) }}
                    </time>
                    <h1 v-if="indexUrl" dir="auto" :lang="episode.original_fields?.includes('title') ? 'en' : undefined" class="mt-2 font-berlin text-4xl font-bold">{{ episode.title }}</h1>
                    <h2 v-else dir="auto" :lang="episode.original_fields?.includes('title') ? 'en' : undefined" class="mt-2 font-berlin text-3xl font-bold">
                        <a :href="episode.url" class="hover:underline">{{ episode.title }}</a>
                    </h2>
                    <p v-if="episode.description !== episode.title" dir="auto" :lang="episode.original_fields?.includes('description') ? 'en' : undefined"
                       class="mt-4 whitespace-pre-line leading-relaxed">{{ episode.description }}</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a v-for="platform in platforms" :key="platform.key" :href="episode[platform.key]"
                           :aria-label="[platform.label, episode.title].join(' · ')" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 rounded-full bg-blue px-4 py-3 text-sm font-semibold text-white first:bg-dark_pink hover:underline">
                            <i class="pi" :class="platform.icon" aria-hidden="true" />
                            {{ platform.label }}
                        </a>
                    </div>
                </div>
            </article>
        </div>
    </MainLayout>
</template>
