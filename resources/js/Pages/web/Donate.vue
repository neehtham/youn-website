<script setup lang="ts">
import DonationDetails, { type BankDetails } from "@/Components/content/DonationDetails.vue";
import MainLayout from "@/Layouts/MainLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";

const page = usePage();
defineProps<{ donation: BankDetails }>();
</script>
<template>
    <MainLayout>
        <Head :title="page.props.publicLocale === 'dv' ? 'އެހީ' : 'Donate'" />
        <div class="relative z-10 mx-auto w-full max-w-4xl px-6 py-12">
            <template v-if="page.props.publicLocale === 'dv'">
                <h1 class="text-center text-4xl font-bold leading-relaxed text-blue">އަހަރެމެންނާ ގުޅިލައްވާ</h1>
                <p class="mt-5 text-center text-xl leading-loose text-blue">ތިބާގެ އެހީއަކީ ޒުވާނުންނަށް އައު ފުރުޞަތުތައް ހޯދައިދެވޭ މަގެކެވެ.</p>
            </template>
            <template v-else>
            <h1
                class="text-5xl font-extrabold text-blue font-berlin text-center"
            >
                BECOME A PART OF US
            </h1>

            <p
                class="text-3xl font-bold text-blue mt-6 flex items-center justify-center"
            >
                <span class="text-5xl text-blue mr-2">❝</span>
                Your Donation Fuels Youth Empowerment and Community Growth
            </p>

            </template>
            <DonationDetails :details="donation" />
            <div v-if="page.props.publicLocale !== 'dv'">
            <p class="text-blue mt-6 leading-relaxed text-xl font-medium">
                Your contribution directly supports events and initiatives that
                empower youth, enhance their skills, and foster a stronger sense
                of community. Every amount you donate helps us create
                opportunities for young individuals to grow, engage, and thrive.
                Here’s how your generosity can make a difference:
            </p>

            <ul class="mt-4 space-y-3 text-blue text-xl font-medium">
                <li>
                    • <span class="font-semibold">20/-</span>: Provides
                    resources for one youth participant in a skill-building
                    workshop (e.g., arts, technology, or entrepreneurship).
                </li>
                <li>
                    • <span class="font-semibold">50/-</span>: Funds materials
                    for community activities that promote teamwork and healthy
                    lifestyles.
                </li>
                <li>
                    • <span class="font-semibold">100/-</span>: Covers the cost
                    of hosting an educational session to guide youth away from
                    harmful ideologies and inspire positive change.
                </li>
                <li>
                    • <span class="font-semibold">250/-</span>: Sponsors a
                    large-scale community event, engaging dozens of young
                    participants in productive, fun, and impactful activities.
                </li>
            </ul>

            <p class="text-blue mt-6 leading-relaxed text-xl font-medium">
                With your support, we can build a brighter future by equipping
                our youth with the tools they need to succeed and contribute
                meaningfully to their communities.
            </p>
            </div>
        </div>
    </MainLayout>
</template>
