<script setup lang="ts">
export interface ProgrammeCard {
    title: string;
    excerpt: string | null;
    cover_url: string | null;
    cover_alt: string;
    url: string;
    starts_at: string | null;
    location: string | null;
}

defineProps<{ items: ProgrammeCard[] }>();
</script>

<template>
    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="item in items" :key="item.url">
            <a :href="item.url" class="group block h-full overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-blue/15 hover:ring-pink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue">
                <img v-if="item.cover_url" :src="item.cover_url" :alt="item.cover_alt" loading="lazy" class="aspect-video w-full object-cover" />
                <div class="p-5 text-blue">
                    <time v-if="item.starts_at" :datetime="item.starts_at" class="text-sm font-semibold text-dark_pink" dir="ltr">
                        {{ item.starts_at.slice(0, 16).replace("T", " ") }}
                    </time>
                    <h3 class="font-berlin text-2xl font-bold group-hover:underline">{{ item.title }}</h3>
                    <p v-if="item.location" class="mt-1 font-semibold">{{ item.location }}</p>
                    <p v-if="item.excerpt" class="mt-2 leading-relaxed">{{ item.excerpt }}</p>
                </div>
            </a>
        </li>
    </ul>
</template>
