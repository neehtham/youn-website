<script setup lang="ts">
import "primeicons/primeicons.css";
import { computed, ref } from "vue";
import { usePage } from "@inertiajs/vue3";
const navItems = [
    {
        label: "Home",
        route: "/",
        icon: "pi pi-home",
    },
    {
        label: "Our Programes",
        route: "/Programes",
        icon: "pi pi-clipboard",
    },
    {
        label: "News",
        route: "/News",
        icon: "pi pi-megaphone",
    },
    {
        label: "Unified podcast",
        route: "/Podcast",
        icon: "pi pi-headphones",
    },
    {
        label: "Gallery",
        route: "/Gallery",
        icon: "pi pi-images",
    },
    {
        label: "About us",
        route: "/About",
        icon: "pi pi-info-circle",
    },
    {
        label: "Donate",
        route: "/Donate",
        icon: "pi pi-money-bill",
    },
    {
        label: "Fundraising",
        route: "/Fundraising",
        icon: "pi pi-heart",
    },
];
const isMenuOpen = ref(false);
const page = usePage();
const localizedItems = computed(() => {
    const locale = page.props.publicLocale === 'dv' ? 'dv' : 'en';
    const prefix = page.props.localizedNavigation ? '/' + locale : '';
    const dhivehi = ['މައި ސަފްޙާ', 'ޕްރޮގްރާމްތައް', 'ޚަބަރު', 'ޔުނިފައިޑް ޕޮޑްކާސްޓް', 'ފޮޓޯ ގެލެރީ', 'އަހަރެމެން', 'އެހީ', 'ފަންޑު ހޯދުން'];
    return navItems.map((item, index) => ({
        ...item,
        label: locale === 'dv' ? dhivehi[index] : item.label,
        route: prefix + item.route,
    }));
});
</script>

<template>
    <nav>
        <div class="bg-white shadow">
            <div class="px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <a :href="localizedItems[0].route">
                        <img
                            class="h-14 max-w-[55vw] object-contain xl:max-w-56 mt-1"
                            :src="page.props.website.logo_url || '/images/logo.png'"
                            :alt="page.props.website.name"
                        />
                    </a>
                    <div class="xl:hidden">
                        <button
                            @click="isMenuOpen = !isMenuOpen"
                            class="p-4 focus:outline-none"
                        >
                            <i class="pi pi-bars" style="font-size: 2rem"></i>
                        </button>

                        <div
                            v-if="isMenuOpen"
                            class="absolute top-0 left-0 max-h-dvh w-full overflow-y-auto bg-white shadow-md z-50"
                        >
                            <div
                                class="flex justify-between items-center px-4 py-2"
                            >
                                <img
                                    class="h-14 max-w-[55vw] object-contain xl:max-w-56"
                                    :src="page.props.website.logo_url || '/images/logo.png'"
                                    :alt="page.props.website.name"
                                />
                                <button
                                    @click="isMenuOpen = false"
                                    class="p-2 focus:outline-none"
                                >
                                    <i
                                        class="pi pi-times"
                                        style="font-size: 1.5rem"
                                    ></i>
                                </button>
                            </div>

                            <div class="px-4 py-2">
                                <a
                                    v-for="item in localizedItems" :key="item.route"
                                    :href="item.route"
                                    class="flex items-center space-x-3 px-6 py-3 bg-lightPink text-blue font-hadings font-bold text-2xl gap-5 m-3 rounded-2xl shadow-lg"
                                >
                                    <i
                                        :class="item.icon"
                                        style="font-size: 2rem"
                                    />
                                    {{ item.label }}
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="hidden xl:flex">
                        <div class="flex-shrink-0 flex items-center"></div>
                        <div
                            class="hidden sm:-my-px sm:ml-6 sm:flex sm:space-x-8"
                        >
                            <a
                                v-for="item in localizedItems" :key="item.route"
                                :href="item.route"
                                class="border-transparent text-blue hover:text-lightBlue hover:border-gray-300 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                            >
                                {{ item.label }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</template>
