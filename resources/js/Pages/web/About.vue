<script setup lang="ts">
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const title = computed(() => dv.value ? "އަހަރެމެން" : "About us");

defineProps<{ about: { introduction: string; vision: string; mission: string } }>();
</script>

<template>
    <MainLayout>
        <Head :title="title" />
        <article class="mx-auto w-full max-w-4xl break-words px-6 py-12 text-blue sm:px-10 md:py-16 lg:px-14">
            <h1 class="inline-block bg-gradient-to-r from-blue to-pink bg-clip-text pb-2 font-berlin text-5xl font-extrabold leading-tight text-transparent md:text-6xl">
                {{ page.props.website.name }}
            </h1>
            <section class="mt-6">
                <h2 class="font-berlin text-3xl font-bold">{{ title }}</h2>
                <p class="mt-3 whitespace-pre-line text-lg leading-loose">{{ about.introduction }}</p>
            </section>
            <div class="mt-10 grid gap-8 border-t border-blue/15 pt-8 sm:grid-cols-2">
                <section>
                    <h2 class="font-berlin text-2xl font-bold text-dark_pink">{{ dv ? "ތަޞައްވުރު" : "Vision" }}</h2>
                    <p class="mt-3 whitespace-pre-line text-lg leading-loose">{{ about.vision }}</p>
                </section>
                <section>
                    <h2 class="font-berlin text-2xl font-bold text-dark_pink">{{ dv ? "އަމާޒު" : "Mission" }}</h2>
                    <p class="mt-3 whitespace-pre-line text-lg leading-loose">{{ about.mission }}</p>
                </section>
            </div>
        </article>
    </MainLayout>
</template>
