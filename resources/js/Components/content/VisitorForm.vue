<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, nextTick, ref } from "vue";

const props = defineProps<{ action: string; kind: "inquiry" | "feedback" }>();
const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const inquiry = computed(() => props.kind === "inquiry");
const received = computed(() => inquiry.value
    ? typeof page.props.inquiryReceived === "string"
    : page.props.feedbackReceived === true);
const form = useForm({ name: "", email: "", message: "", website: "" });
const container = ref<HTMLElement>();

function submit() {
    form.post(props.action, {
        preserveScroll: true,
        errorBag: props.kind,
        onSuccess: async () => {
            form.reset();
            await nextTick();
            container.value?.querySelector<HTMLElement>('[role="status"]')?.focus();
        },
        onError: async () => {
            await nextTick();
            container.value?.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
        },
    });
}
</script>

<template>
    <section ref="container" class="my-8 rounded-2xl border border-blue/15 bg-white p-6 text-blue sm:p-8">
        <h2 class="text-2xl font-bold leading-relaxed">
            {{ inquiry ? (dv ? "އެހީދިނުމާމެދު ސުވާލެއް އެބަހުއްޓެވިތޯ؟" : "Questions about donating?")
                : (dv ? "ޚިޔާލު ހުށަހަޅުއްވާ" : "Share your feedback") }}
        </h2>
        <div v-if="received" role="status" tabindex="-1" class="mt-4 leading-loose">
            <p>{{ dv ? "ޝުކުރިއްޔާ! ތިޔަ ފޮނުއްވި މެސެޖު ލިބިއްޖެއެވެ." : "Thank you! We’ve received your message." }}</p>
            <p v-if="inquiry">{{ page.props.inquiryReceived }}</p>
        </div>
        <form v-else class="mt-4 grid gap-5 sm:grid-cols-2" novalidate @submit.prevent="submit">
            <label class="grid content-start gap-2">
                <span>{{ dv ? "ނަން" : "Name" }}</span>
                <input v-model="form.name" required name="name" autocomplete="name" dir="auto" maxlength="255"
                    class="w-full rounded-lg border-blue/30 focus:border-blue focus:ring-blue"
                    :aria-invalid="!!form.errors.name" :aria-describedby="kind + '-name-error'" />
                <span :id="kind + '-name-error'" class="text-sm text-red-700">{{ form.errors.name }}</span>
            </label>
            <label class="grid content-start gap-2">
                <span>{{ dv ? "އީމެއިލް އެޑްރެސް" : "Email address" }}</span>
                <input v-model="form.email" required name="email" type="email" autocomplete="email" dir="ltr" maxlength="254"
                    class="w-full rounded-lg border-blue/30 focus:border-blue focus:ring-blue"
                    :aria-invalid="!!form.errors.email" :aria-describedby="kind + '-email-error'" />
                <span :id="kind + '-email-error'" class="text-sm text-red-700">{{ form.errors.email }}</span>
            </label>
            <label class="grid gap-2 sm:col-span-2">
                <span>{{ dv ? "މެސެޖު" : "Message" }}</span>
                <textarea v-model="form.message" required name="message" dir="auto" rows="4" maxlength="5000"
                    class="w-full rounded-lg border-blue/30 focus:border-blue focus:ring-blue"
                    :aria-invalid="!!form.errors.message" :aria-describedby="kind + '-message-error'"></textarea>
                <span :id="kind + '-message-error'" class="text-sm text-red-700">{{ form.errors.message }}</span>
            </label>
            <label class="sr-only" aria-hidden="true">
                Website
                <input v-model="form.website" name="website" tabindex="-1" autocomplete="off" />
            </label>
            <p v-if="form.errors.website" role="alert" class="text-red-700 sm:col-span-2">{{ form.errors.website }}</p>
            <button type="submit" :disabled="form.processing"
                class="justify-self-start rounded-lg bg-blue px-6 py-3 font-semibold text-white hover:bg-blue/90 disabled:opacity-60">
                {{ inquiry ? (dv ? "ސުވާލު ފޮނުއްވާ" : "Send inquiry") : (dv ? "ޚިޔާލު ފޮނުއްވާ" : "Send feedback") }}
            </button>
        </form>
    </section>
</template>
