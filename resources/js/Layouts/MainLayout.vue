<script setup lang="ts">
import VisitorForm from "@/Components/content/VisitorForm.vue";
import Navbar from "@/Components/webCompornents/Navbar.vue";
import WebFooter from "@/Components/webCompornents/webFooter.vue";
import { Head } from "@inertiajs/vue3";
import { watch } from "vue";
import { usePage } from "@inertiajs/vue3";

const page = usePage();
watch(() => page.props.publicLocale, (locale) => {
    if (typeof document !== 'undefined') {
        document.documentElement.lang = locale === 'dv' ? 'dv' : 'en';
        document.documentElement.dir = locale === 'dv' ? 'rtl' : 'ltr';
    }
}, { immediate: true });
</script>
<template>
    <Head>
        <link rel="icon" type="image/icon" href="/images/favicon.ico" />
    </Head>

    <div class="flex flex-col h-screen">
        <div class="sticky top-0 z-50">
            <Navbar />
            <div v-if="page.props.alternateUrl" class="mx-auto max-w-4xl px-6 py-2 text-end">
                <a :href="String(page.props.alternateUrl)" :lang="page.props.publicLocale === 'dv' ? 'en' : 'dv'" class="text-blue underline">
                    {{ page.props.publicLocale === 'dv' ? 'English' : 'ދިވެހި' }}
                </a>
            </div>
        </div>
        <div class="flex-1 flex flex-col items-center justify-center w-full">
            <slot />
        </div>
        <div v-if="page.props.feedbackUrl" class="relative mx-auto w-full max-w-4xl px-6">
            <VisitorForm :key="String(page.props.feedbackUrl)" kind="feedback" :action="String(page.props.feedbackUrl)" />
        </div>
        <WebFooter />
    </div>
</template>
