<script setup>
import { computed, ref, watch } from "vue";
import LmsIcon from "@/Components/Lms/LmsIcon.vue";

const props = defineProps({
    isOpen: {
        type: Boolean,
        default: false,
    },
    meetingNumber: {
        type: [Number, String],
        default: "",
    },
    hasAssignment: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["close", "select"]);

const searchQuery = ref("");
const activeCategory = ref("semua"); // 'semua' | 'sumber' | 'aktivitas'
const draggingItemKey = ref(null);
const isDropZoneActive = ref(false);

watch(
    () => props.isOpen,
    (open) => {
        if (open) {
            searchQuery.value = "";
            activeCategory.value = "semua";
            draggingItemKey.value = null;
            isDropZoneActive.value = false;
        }
    }
);

const catalogItems = computed(() => [
    {
        key: "material_file",
        title: "Berkas / File Materi",
        category: "sumber",
        categoryLabel: "Sumber Belajar",
        icon: "file",
        iconClass: "bg-sky-light text-sky-dark",
        badge: "Default",
        description: "Unggah modul PDF, PowerPoint, Word, Excel, gambar, atau arsip kode.",
        keywords: "file upload pdf modul ppt docx berkas materi",
    },
    {
        key: "material_editor",
        title: "Halaman Teks / Catatan",
        category: "sumber",
        categoryLabel: "Sumber Belajar",
        icon: "text",
        iconClass: "bg-lavender-light text-lavender-dark",
        badge: "Rich Text",
        description: "Tulis ringkasan materi, langkah praktik, atau catatan belajar langsung di halaman.",
        keywords: "teks text halaman artikel catatan editor html",
    },
    {
        key: "material_link",
        title: "Tautan / URL Eksternal",
        category: "sumber",
        categoryLabel: "Sumber Belajar",
        icon: "link",
        iconClass: "bg-sage-light text-sage-dark",
        badge: "Tautan",
        description: "Sematkan tautan referensi luar seperti Google Docs, GitHub, Figma, atau web.",
        keywords: "link url tautan web referensi eksternal",
    },
    {
        key: "video",
        title: "Video Pembelajaran",
        category: "sumber",
        categoryLabel: "Sumber Belajar",
        icon: "play",
        iconClass: "bg-red-100 text-red-600",
        badge: "Media",
        description: "Tampilkan pemutar video dari YouTube, TikTok, Instagram, Google Drive, atau MP4.",
        keywords: "video youtube tiktok instagram drive mp4 media",
    },
    {
        key: "assignment",
        title: "Penugasan / Tugas",
        category: "aktivitas",
        categoryLabel: "Aktivitas",
        icon: "task",
        iconClass: "bg-blossom-light text-blossom-dark",
        badge: props.hasAssignment ? "Sudah Ada • Ubah" : "Penilaian",
        description: "Buat tugas dengan instruksi, tenggat waktu, pengumpulan siswa, dan penilaian.",
        keywords: "tugas assignment penugasan kumpul nilai deadline",
    },
]);

const filteredItems = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return catalogItems.value.filter((item) => {
        if (activeCategory.value !== "semua" && item.category !== activeCategory.value) {
            return false;
        }

        if (!query) {
            return true;
        }

        return (
            item.title.toLowerCase().includes(query) ||
            item.description.toLowerCase().includes(query) ||
            item.categoryLabel.toLowerCase().includes(query) ||
            item.keywords.toLowerCase().includes(query)
        );
    });
});

const selectPackage = (itemKey) => {
    emit("select", itemKey);
};

const onDragStart = (event, item) => {
    draggingItemKey.value = item.key;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = "copy";
        event.dataTransfer.setData("text/plain", item.key);
    }
};

const onDragEnd = () => {
    draggingItemKey.value = null;
    isDropZoneActive.value = false;
};

const onDropTarget = (event) => {
    event.preventDefault();
    isDropZoneActive.value = false;
    const droppedKey = event.dataTransfer?.getData("text/plain") || draggingItemKey.value;
    if (droppedKey) {
        emit("select", droppedKey);
    }
    draggingItemKey.value = null;
};
</script>

<template>
    <Transition
        enter-active-class="transition-opacity duration-200"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity duration-150"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="isOpen"
            class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
            @click.self="$emit('close')"
        >
            <div class="bg-white rounded-t-[30px] sm:rounded-[28px] w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl">
                <!-- Header -->
                <div class="px-6 pt-6 pb-4 border-b border-[#F2F0EC] shrink-0">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="text-[11px] font-bold text-subtext uppercase tracking-wider">
                                Activity Chooser • Pertemuan {{ meetingNumber }}
                            </div>
                            <h3 class="text-[18px] font-extrabold text-charcoal mt-0.5">
                                Tambah Aktivitas atau Sumber Belajar
                            </h3>
                            <p class="text-[11px] text-subtext mt-1">
                                Cari jenis package yang dibutuhkan lalu klik atau seret ke area drop di bawah.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="$emit('close')"
                            class="w-8 h-8 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas active:scale-95 transition-all cursor-pointer shrink-0"
                            title="Tutup"
                        >
                            <LmsIcon name="x" className="w-4 h-4" />
                        </button>
                    </div>

                    <!-- Search & Category Filter -->
                    <div class="mt-4 flex flex-col sm:flex-row gap-2.5">
                        <div class="relative flex-1">
                            <LmsIcon name="search" className="w-4 h-4 text-subtext absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari aktivitas atau sumber (misal: tugas, link, teks, video, file)..."
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl pl-10 pr-4 py-2.5 text-xs font-medium text-charcoal placeholder:text-subtext/70 focus:outline-none focus:border-charcoal/50 transition-colors"
                            />
                        </div>
                        <div class="flex items-center gap-1.5 bg-canvas p-1 rounded-2xl border border-[#ECEAE4] shrink-0">
                            <button
                                v-for="tab in [
                                    { id: 'semua', label: 'Semua' },
                                    { id: 'sumber', label: 'Sumber Belajar' },
                                    { id: 'aktivitas', label: 'Aktivitas' },
                                ]"
                                :key="tab.id"
                                type="button"
                                @click="activeCategory = tab.id"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer"
                                :class="activeCategory === tab.id ? 'bg-charcoal text-white shadow-2xs' : 'text-subtext hover:text-charcoal'"
                            >
                                {{ tab.label }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Grid of Packages -->
                <div class="flex-1 overflow-y-auto p-6 space-y-4">
                    <div v-if="filteredItems.length" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div
                            v-for="item in filteredItems"
                            :key="item.key"
                            draggable="true"
                            @dragstart="onDragStart($event, item)"
                            @dragend="onDragEnd"
                            @click="selectPackage(item.key)"
                            class="group rounded-[22px] p-4 border border-[#ECEAE4] bg-white hover:border-charcoal/40 hover:bg-canvas/50 active:scale-[0.99] transition-all cursor-pointer flex items-start gap-3.5 soft-shadow"
                        >
                            <div
                                class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                                :class="item.iconClass"
                            >
                                <LmsIcon :name="item.icon" className="w-5 h-5" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-bold text-subtext uppercase tracking-wider">
                                        {{ item.categoryLabel }}
                                    </span>
                                    <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-full bg-canvas border border-[#ECEAE4] text-charcoal">
                                        {{ item.badge }}
                                    </span>
                                </div>
                                <h4 class="text-xs font-extrabold text-charcoal mt-1 leading-snug">
                                    {{ item.title }}
                                </h4>
                                <p class="text-[11px] text-subtext mt-1 leading-relaxed">
                                    {{ item.description }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="text-center py-10 rounded-2xl border border-dashed border-[#ECEAE4] bg-canvas/50"
                    >
                        <p class="text-xs font-extrabold text-charcoal">Package tidak ditemukan</p>
                        <p class="text-[11px] text-subtext mt-1">Coba kata kunci lain seperti file, teks, link, video, atau tugas.</p>
                    </div>

                    <!-- Drop Target Area -->
                    <div
                        @dragover.prevent="isDropZoneActive = true"
                        @dragleave="isDropZoneActive = false"
                        @drop="onDropTarget"
                        class="rounded-2xl border-2 border-dashed px-4 py-4 text-center transition-all"
                        :class="isDropZoneActive
                            ? 'border-charcoal bg-charcoal/5 scale-[1.01]'
                            : draggingItemKey
                                ? 'border-charcoal/50 bg-canvas'
                                : 'border-[#ECEAE4] bg-canvas/40'"
                    >
                        <p class="text-[11px] font-bold text-charcoal">
                            {{ isDropZoneActive ? 'Lepaskan di sini untuk menambahkan ke pertemuan' : 'Klik salah satu kartu di atas atau seret & jatuhkan ke area ini' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>
