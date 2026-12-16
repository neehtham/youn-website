<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";

const page = usePage();
</script>

<template>
    <footer
        class="bg-white border-t flex flex-col gap-10 border-t-gray-300 h-auto py-6"
    >
        <div
            class="flex flex-col md:flex-row justify-evenly mt-4 md:mt-10 px-3 md:px-5 gap-8 md:gap-0"
        >
            <div class="flex flex-col items-center space-y-2">
                <p class="text-lg md:text-2xl text-blue text-center">
                    <strong>{{ page.props.publicLocale === "dv" ? "ގުޅުއްވާ" : "Contact us" }} </strong>
                    <a href="mailto:youthunionmv@gmail.com"
                        >youthunionmv@gmail.com</a
                    >
                </p>
                <p class="text-lg md:text-2xl text-blue text-center">
                    <bdi>+960 9954290</bdi>
                </p>
            </div>
            <div class="flex flex-col items-center space-y-3 md:space-y-4">
                <div class="flex gap-3 md:gap-4">
                    <strong class="text-blue text-lg md:text-2xl"
                        >{{ page.props.publicLocale === "dv" ? "ފޮލޯ ކުރައްވާ" : "Follow us" }}
                    </strong>
                    <a href="https://www.instagram.com/youthunionmv/">
                        <i
                            class="pi pi-instagram text-blue"
                            style="font-size: 1.25rem"
                        ></i>
                    </a>
                    <a href="https://www.facebook.com/youthunionmv/">
                        <i
                            class="pi pi-facebook text-blue"
                            style="font-size: 1.25rem"
                        ></i>
                    </a>
                    <a href="https://tiktok.com/@youthunionmv">
                        <i
                            class="pi pi-tiktok text-blue"
                            style="font-size: 1.25rem"
                        ></i>
                    </a>
                    <a href="https://youtube.com/@youthunionmv">
                        <i
                            class="pi pi-youtube text-blue"
                            style="font-size: 1.25rem"
                        ></i>
                    </a>
                </div>
                <p class="text-lg md:text-2xl text-blue text-center">
                    @youthunionmv
                </p>
            </div>
            <div class="flex justify-center items-center">
                <img
                    src="/images/logo_only.png"
                    alt="logo"
                    class="h-16 w-16 md:h-20 md:w-20 object-cover mx-3"
                />
            </div>
        </div>
        <div class="flex justify-center items-end pb-2">
            <p class="text-xs md:text-sm text-blue pb-3 md:pb-5 text-center">
                <bdi>youthunionmv © 2025</bdi> {{ page.props.publicLocale === "dv" ? "ހުރިހާ ޙައްގެއް ރައްކާތެރި" : "All Rights Reserved" }}
            </p>
        </div>
    </footer>
</template>
