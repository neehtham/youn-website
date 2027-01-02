<script setup lang="ts">
import VisitorForm from "@/Components/content/VisitorForm.vue";
import { usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";

export interface BankDetails {
    account_holder_name: string;
    bank_name: string;
    account_number: string;
    usd_account_number: string | null;
    branch_routing: string | null;
    payment_instructions: string | null;
}

const props = defineProps<{ details: BankDetails }>();
const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const accounts = computed(() => [
    { currency: "MVR", number: props.details.account_number },
    { currency: "USD", number: props.details.usd_account_number },
].filter(account => account.number));
const copied = ref("");

async function copy(number: string, currency: string) {
    try {
        await navigator.clipboard.writeText(number);
        copied.value = currency;
    } catch {
        copied.value = "";
        const range = document.createRange();
        range.selectNodeContents(document.getElementById("account-" + currency)!);
        window.getSelection()?.removeAllRanges();
        window.getSelection()?.addRange(range);
    }
}
</script>

<template>
    <div>
        <section class="my-10 rounded-2xl bg-blue px-6 py-8 text-white sm:px-10">
            <h2 class="text-2xl font-bold">{{ dv ? "ބޭންކު ޓްރާންސްފަރ" : "Bank transfer" }}</h2>
            <p v-if="details.account_holder_name" class="mt-4 text-xl">{{ details.account_holder_name }}</p>
            <p>{{ details.bank_name }} <span v-if="details.branch_routing">· {{ details.branch_routing }}</span></p>
            <div v-for="account in accounts" :key="account.currency" class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-white/30 pt-5">
                <span class="flex flex-wrap items-center gap-3" dir="ltr">
                    <strong class="text-sygBlue">{{ account.currency }}</strong>
                    <span :id="'account-' + account.currency" class="select-all break-all font-mono text-lg">{{ account.number }}</span>
                </span>
                <button type="button" class="rounded-md border border-white/50 px-4 py-2 hover:bg-white/10" aria-live="polite"
                    @click="copy(account.number!, account.currency)">
                    {{ copied === account.currency ? (dv ? "ކޮޕީވެއްޖެ" : "Copied") : (dv ? "ކޮޕީކުރޭ" : "Copy") }}
                </button>
            </div>
            <p v-if="details.payment_instructions" class="mt-6 whitespace-pre-line leading-loose">{{ details.payment_instructions }}</p>
        </section>
        <VisitorForm v-if="page.props.inquiryUrl" kind="inquiry" :action="String(page.props.inquiryUrl)" />
    </div>
</template>
