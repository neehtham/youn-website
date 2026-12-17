<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";

const page = usePage();
const website = computed(() => page.props.website);
const dv = computed(() => page.props.publicLocale === "dv");
const year = new Date().getFullYear();
</script>

<template>
    <footer class="border-t border-blue/15 bg-white px-6 text-blue">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-8 py-10 text-center md:flex-row md:flex-wrap md:items-start md:text-start">
            <section class="min-w-0 max-w-full break-words md:max-w-xs">
                <h2 class="mb-3 text-xl font-bold">{{ dv ? "ގުޅުއްވާ" : "Contact us" }}</h2>
                <address class="flex flex-col gap-2 not-italic">
                    <a :href="'mailto:' + website.email" class="hover:underline"><bdi dir="ltr">{{ website.email }}</bdi></a>
                    <a v-if="website.phone" :href="'tel:' + website.phone.replace(/[^+0-9]/g, '')" class="hover:underline">
                        <bdi dir="ltr">{{ website.phone }}</bdi>
                    </a>
                    <p v-if="website.address" class="whitespace-pre-line leading-relaxed">{{ website.address }}</p>
                </address>
            </section>
            <nav v-if="website.links.length" aria-labelledby="footer-links" class="max-w-full break-words md:max-w-xs">
                <h2 id="footer-links" class="mb-3 text-xl font-bold">{{ dv ? "ލިންކުތައް" : "Quick links" }}</h2>
                <ul class="space-y-2">
                    <li v-for="(link, index) in website.links" :key="index">
                        <a :href="link.url" class="hover:underline">{{ link.label }}</a>
                    </li>
                </ul>
            </nav>
            <section v-if="website.socials.length || website.social_handle" class="max-w-full break-words md:max-w-xs">
                <h2 class="mb-3 text-xl font-bold">{{ dv ? "ފޮލޯ ކުރައްވާ" : "Follow us" }}</h2>
                <ul class="flex flex-wrap justify-center gap-4 md:justify-start">
                    <li v-for="social in website.socials" :key="social.platform">
                        <a :href="social.url" :aria-label="social.platform" :title="social.platform" class="inline-flex py-1 text-xl hover:text-dark_pink">
                            <i class="pi" :class="'pi-' + social.icon" aria-hidden="true" />
                        </a>
                    </li>
                </ul>
                <bdi v-if="website.social_handle" dir="ltr" class="mt-2 block">{{ website.social_handle }}</bdi>
            </section>
            <img :src="website.logo_url || '/images/logo_only.png'" :alt="website.name" class="h-20 max-w-48 object-contain md:self-center" />
        </div>
        <p class="mx-auto max-w-6xl border-t border-blue/10 py-5 text-center text-sm">
            <bdi>{{ website.name }}</bdi> © {{ year }} · {{ dv ? "ހުރިހާ ޙައްގެއް ރައްކާތެރި" : "All rights reserved" }}
        </p>
    </footer>
</template>
