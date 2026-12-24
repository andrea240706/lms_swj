<script setup>
import { computed, ref, watch } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import LmsIcon from "@/Components/Lms/LmsIcon.vue";
import LmsTopBar from "@/Components/Lms/LmsTopBar.vue";
import LmsActivityChooserModal from "@/Components/Lms/Shared/LmsActivityChooserModal.vue";
import LmsTinyMceEditor from "@/Components/Lms/Shared/LmsTinyMceEditor.vue";
import LmsVideoEmbed from "@/Components/Lms/Shared/LmsVideoEmbed.vue";
import LmsCountdownBadge from "@/Components/Lms/Shared/LmsCountdownBadge.vue";
import { notify } from "@/Utils/notify";

const props = defineProps({
    role: { type: Object, required: true },
    isSidebarCollapsed: { type: Boolean, default: false },
});

const emit = defineEmits(["openMenu", "openProfile", "toggleSidebar", "openSettings"]);

const page = usePage();

// ===== REAL COURSES FROM DATABASE =====
const mapelList = computed(() => {
    const value = page.props.guruCourses;
    return Array.isArray(value) ? value : [];
});

const canManageMaterials = computed(() => Boolean(page.props.canManageMaterials));

const materialConfig = computed(() => page.props.materialConfig ?? {
    max_files: 10,
    max_file_size_kb: 51200,
    max_total_size_kb: 204800,
    allowed_extensions: [],
});

// Navigation state: 'list' | 'mapel_detail' | 'meeting_detail' | 'submissions_detail'
const currentView = ref("list");
const selectedMapelId = ref(null);
const selectedMeetingId = ref(null);

const selectedMapel = computed(() =>
    mapelList.value.find((m) => m.id === selectedMapelId.value) || null
);

const selectedMeeting = computed(() => {
    if (!selectedMapel.value) return null;
    return selectedMapel.value.meetings?.find((mt) => mt.id === selectedMeetingId.value) || null;
});

const showToast = (msg, type = "success", title = "Berhasil") => {
    notify.show({ message: msg, type, title, model: "toast" });
};

// ===== MEETING ACTIVITIES (ORDERED FROM DB + DRAG & DROP) =====
const orderedActivities = ref([]);
const draggingUid = ref(null);
const dragOverUid = ref(null);
const isDefaultDropActive = ref(false);

watch(
    () => selectedMeeting.value?.activities,
    (activities) => {
        orderedActivities.value = Array.isArray(activities) ? [...activities] : [];
    },
    { immediate: true, deep: true }
);

const persistActivityOrder = (items) => {
    if (!selectedMeeting.value || items.length < 2) return;

    router.post(
        route("guru.pertemuan.reorder-activities", selectedMeeting.value.id),
        {
            items: items.map((item) => ({ kind: item.kind, id: item.id })),
        },
        {
            preserveScroll: true,
            preserveState: true,
            onError: () => {
                orderedActivities.value = [...(selectedMeeting.value?.activities ?? [])];
                showToast("Gagal menyimpan urutan aktivitas.", "error", "Gagal");
            },
        }
    );
};

const onActivityDragStart = (event, uid) => {
    draggingUid.value = uid;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = "move";
        event.dataTransfer.setData("text/plain", uid);
    }
};

const onActivityDragOver = (event, uid) => {
    event.preventDefault();
    if (draggingUid.value && draggingUid.value !== uid) {
        dragOverUid.value = uid;
    }
};

const onActivityDrop = (event, targetUid) => {
    event.preventDefault();
    const sourceUid = draggingUid.value;
    draggingUid.value = null;
    dragOverUid.value = null;

    if (!sourceUid || sourceUid === targetUid) return;

    const list = [...orderedActivities.value];
    const fromIndex = list.findIndex((item) => item.uid === sourceUid);
    const toIndex = list.findIndex((item) => item.uid === targetUid);

    if (fromIndex === -1 || toIndex === -1) return;

    const [moved] = list.splice(fromIndex, 1);
    list.splice(toIndex, 0, moved);
    orderedActivities.value = list;
    persistActivityOrder(list);
};

const onActivityDragEnd = () => {
    draggingUid.value = null;
    dragOverUid.value = null;
};

const moveActivity = (index, direction) => {
    const targetIndex = index + direction;
    if (targetIndex < 0 || targetIndex >= orderedActivities.value.length) return;

    const list = [...orderedActivities.value];
    const [moved] = list.splice(index, 1);
    list.splice(targetIndex, 0, moved);
    orderedActivities.value = list;
    persistActivityOrder(list);
};

// ===== ACTIVITY CHOOSER MODAL =====
const isActivityChooserOpen = ref(false);

const openActivityChooser = () => {
    if (!selectedMeeting.value) return;
    isActivityChooserOpen.value = true;
};

const handleActivitySelect = (packageKey) => {
    isActivityChooserOpen.value = false;

    if (packageKey === "material_file") {
        openCreateMaterial("file");
    } else if (packageKey === "material_editor") {
        openCreateMaterial("editor");
    } else if (packageKey === "material_link") {
        openCreateMaterial("link");
    } else if (packageKey === "video") {
        openCreateVideo();
    } else if (packageKey === "assignment") {
        openEditAssignment(selectedMeeting.value?.assignment ?? null);
    }
};

// ===== MEETING CREATE / EDIT / LOCK / DELETE =====
const isMeetingModalOpen = ref(false);
const editingMeeting = ref(null);
const meetingForm = useForm({
    teaching_assignment_id: null,
    title: "",
    date: "",
    start_time: "",
    end_time: "",
    summary: "",
    status: "Sedang Berlangsung",
    is_locked: false,
});

const openCreateMeeting = () => {
    if (!selectedMapel.value) return;
    editingMeeting.value = null;
    meetingForm.reset();
    meetingForm.clearErrors();
    meetingForm.teaching_assignment_id = selectedMapel.value.teaching_assignment_id;
    meetingForm.date = new Date().toISOString().slice(0, 10);
    meetingForm.status = "Sedang Berlangsung";
    meetingForm.is_locked = false;
    isMeetingModalOpen.value = true;
};

const openEditMeeting = (meeting) => {
    editingMeeting.value = meeting;
    meetingForm.clearErrors();
    meetingForm.teaching_assignment_id = meeting.teaching_assignment_id;
    meetingForm.title = meeting.title;
    meetingForm.date = meeting.date ?? "";
    meetingForm.start_time = meeting.start_time ?? "";
    meetingForm.end_time = meeting.end_time ?? "";
    meetingForm.summary = meeting.summary ?? "";
    meetingForm.status = meeting.status ?? "Sedang Berlangsung";
    meetingForm.is_locked = Boolean(meeting.is_locked);
    isMeetingModalOpen.value = true;
};

const submitMeeting = () => {
    if (meetingForm.processing) return;

    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isMeetingModalOpen.value = false;
        },
        onError: (errors) => {
            const firstError = Object.values(errors)[0];
            if (firstError) showToast(firstError, "error", "Gagal");
        },
    };

    if (editingMeeting.value) {
        meetingForm.patch(route("guru.pertemuan.update", editingMeeting.value.id), options);
        return;
    }

    meetingForm.post(route("guru.pertemuan.store"), options);
};

const toggleLock = (meeting) => {
    if (!meeting) return;
    router.patch(
        route("guru.pertemuan.toggle-lock", meeting.id),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onError: () => showToast("Gagal mengubah status kunci pertemuan.", "error", "Gagal"),
        }
    );
};

const requestDeleteMeeting = (meeting) => {
    askConfirm(
        "Hapus pertemuan?",
        `Pertemuan ${meeting.number} "${meeting.title}" beserta seluruh aktivitas di dalamnya akan dihapus.`,
        () => {
            router.delete(route("guru.pertemuan.destroy", meeting.id), {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    if (selectedMeetingId.value === meeting.id) {
                        backToMapelDetail();
                    }
                },
                onError: () => showToast("Pertemuan gagal dihapus.", "error", "Gagal"),
            });
        }
    );
};

// ===== MATERIALS (FILE / TEXT / LINK) =====
const materialAccept = computed(() =>
    (materialConfig.value.allowed_extensions ?? []).map((extension) => `.${extension}`).join(",")
);

const isMaterialModalOpen = ref(false);
const isMaterialDropActive = ref(false);
const editingMaterial = ref(null);
const fileSelectionError = ref("");
const materiSourceType = ref("file"); // 'file' | 'link' | 'editor'
const addFileInput = ref(null);
const addFileTarget = ref(null);

const materialForm = useForm({
    meeting_id: null,
    mapel_key: "",
    meeting_number: null,
    title: "",
    description: "",
    content_html: "",
    link_url: "",
    available_from: "",
    is_published: true,
    files: [],
});
const fileUploadForm = useForm({ files: [] });

const materialTypeInfo = (material) => {
    if (material.content_html) {
        return { kind: "editor", label: "Halaman Teks", icon: "text", tone: "bg-lavender-light text-lavender-dark" };
    }
    if (material.link_url) {
        return { kind: "link", label: "Tautan URL", icon: "link", tone: "bg-sage-light text-sage-dark" };
    }
    return { kind: "file", label: "File Materi", icon: "file", tone: "bg-sky-light text-sky-dark" };
};

const formatBytes = (bytes) => {
    const value = Number(bytes ?? 0);
    if (!Number.isFinite(value) || value <= 0) return "0 KB";
    if (value >= 1024 * 1024) return `${(value / (1024 * 1024)).toFixed(1)} MB`;
    return `${Math.max(1, Math.round(value / 1024))} KB`;
};

const formatMaterialDate = (value) => {
    if (!value) return "-";
    return new Date(value).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
};

const fileTone = (extension) => {
    const value = String(extension ?? "").toLowerCase();

    if (value === "pdf") return "bg-[#FF4444]/10 text-[#FF4444]";
    if (["doc", "docx", "odt", "rtf", "txt", "md"].includes(value)) return "bg-sky-light text-sky-dark";
    if (["xls", "xlsx", "csv", "ods"].includes(value)) return "bg-sage-light text-sage-dark";
    if (["ppt", "pptx", "odp"].includes(value)) return "bg-[#FFF3E0] text-[#E65100]";
    if (["jpg", "jpeg", "png", "webp", "gif"].includes(value)) return "bg-blossom-light text-blossom-dark";
    if (["mp3", "wav", "ogg", "mp4", "webm", "mov"].includes(value)) return "bg-[#EDE7F6] text-[#5E35B1]";

    return "bg-muted text-charcoal";
};

const fileExtensionOf = (file) => {
    const parts = String(file.name ?? "").split(".");
    return parts.length > 1 ? parts.pop().toLowerCase() : "";
};

const validateSelectedFiles = (files, material = null) => {
    const allowedExtensions = materialConfig.value.allowed_extensions ?? [];
    const maxFiles = Number(materialConfig.value.max_files ?? 10);
    const maxFileSize = Number(materialConfig.value.max_file_size_kb ?? 51200) * 1024;
    const maxTotalSize = Number(materialConfig.value.max_total_size_kb ?? 204800) * 1024;
    const existingCount = material?.files?.length ?? 0;
    const existingSize = (material?.files ?? []).reduce((total, file) => total + Number(file.size ?? 0), 0);

    if (existingCount + files.length > maxFiles) {
        return `Maksimal ${maxFiles} file per materi. Saat ini sudah ada ${existingCount} file.`;
    }

    const invalidFile = files.find((file) => !allowedExtensions.includes(fileExtensionOf(file)));
    if (invalidFile) {
        return `Format .${fileExtensionOf(invalidFile) || "tidak dikenal"} tidak diizinkan.`;
    }

    const oversizedFile = files.find((file) => file.size > maxFileSize);
    if (oversizedFile) {
        return `Ukuran ${oversizedFile.name} melebihi batas ${formatBytes(maxFileSize)}.`;
    }

    const totalSize = existingSize + files.reduce((total, file) => total + Number(file.size ?? 0), 0);
    if (totalSize > maxTotalSize) {
        return `Total ukuran file melebihi batas ${formatBytes(maxTotalSize)}.`;
    }

    return "";
};

const openCreateMaterial = (sourceType = "file", prefilledFiles = []) => {
    editingMaterial.value = null;
    materialForm.reset();
    materialForm.clearErrors();
    materialForm.meeting_id = selectedMeeting.value?.id ?? null;
    materialForm.mapel_key = selectedMapel.value?.mapel_key ?? "";
    materialForm.meeting_number = selectedMeeting.value?.number ?? null;
    materialForm.content_html = "";
    materialForm.link_url = "";
    materialForm.available_from = "";
    materialForm.is_published = true;
    materialForm.files = [];
    materiSourceType.value = sourceType;
    fileSelectionError.value = "";

    if (prefilledFiles.length > 0) {
        const error = validateSelectedFiles(prefilledFiles);
        if (error) {
            fileSelectionError.value = error;
        } else {
            materialForm.files = prefilledFiles;
            if (!materialForm.title) {
                materialForm.title = prefilledFiles[0].name.replace(/\.[^/.]+$/, "");
            }
        }
    }

    isMaterialModalOpen.value = true;
};

const openEditMaterial = (material) => {
    editingMaterial.value = material;
    materialForm.clearErrors();
    materialForm.meeting_id = material.meeting_id ?? selectedMeeting.value?.id ?? null;
    materialForm.mapel_key = material.mapel_key;
    materialForm.meeting_number = material.meeting_number;
    materialForm.title = material.title;
    materialForm.description = material.description ?? "";
    materialForm.content_html = material.content_html ?? "";
    materialForm.link_url = material.link_url ?? "";
    materialForm.available_from = material.available_from ? material.available_from.substring(0, 16) : "";
    materialForm.is_published = Boolean(material.is_published);
    materialForm.files = [];

    if (material.content_html) {
        materiSourceType.value = "editor";
    } else if (material.link_url) {
        materiSourceType.value = "link";
    } else {
        materiSourceType.value = "file";
    }

    fileSelectionError.value = "";
    isMaterialModalOpen.value = true;
};

const closeMaterialModal = () => {
    if (materialForm.processing) return;
    isMaterialModalOpen.value = false;
};

const handleMaterialFiles = (event) => {
    const files = Array.from(event.target.files ?? []);
    const error = validateSelectedFiles(files);

    if (error) {
        fileSelectionError.value = error;
        materialForm.files = [];
        event.target.value = "";
        return;
    }

    fileSelectionError.value = "";
    materialForm.files = files;
};

const handleMaterialDrop = (event) => {
    event.preventDefault();
    isMaterialDropActive.value = false;
    const files = Array.from(event.dataTransfer?.files ?? []);
    if (files.length === 0) return;

    const error = validateSelectedFiles(files);
    if (error) {
        fileSelectionError.value = error;
        return;
    }

    fileSelectionError.value = "";
    materialForm.files = files;
};

const handleDefaultZoneDrop = (event) => {
    event.preventDefault();
    isDefaultDropActive.value = false;
    if (!canManageMaterials.value) return;

    const files = Array.from(event.dataTransfer?.files ?? []);
    if (files.length > 0) {
        openCreateMaterial("file", files);
    }
};

const removeSelectedMaterialFile = (index) => {
    materialForm.files = materialForm.files.filter((_, fileIndex) => fileIndex !== index);
};

const submitMaterial = () => {
    if (materialForm.processing) return;

    if (materiSourceType.value === "link") {
        materialForm.files = [];
        materialForm.content_html = "";
    } else if (materiSourceType.value === "editor") {
        materialForm.files = [];
        materialForm.link_url = "";
    } else {
        materialForm.link_url = "";
        materialForm.content_html = "";
    }

    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isMaterialModalOpen.value = false;
            materialForm.reset();
        },
        onError: (errors) => {
            const firstError = Object.values(errors)[0];
            if (firstError) showToast(firstError, "error", "Gagal");
        },
    };

    if (editingMaterial.value) {
        materialForm.patch(route("guru.materi.update", editingMaterial.value.id), options);
        return;
    }

    materialForm.post(route("guru.materi.store"), {
        ...options,
        forceFormData: true,
    });
};

const requestDeleteMaterial = (material) => {
    askConfirm(
        "Hapus materi?",
        `Materi "${material.title}" beserta semua filenya akan dihapus.`,
        () => {
            router.delete(route("guru.materi.destroy", material.id), {
                preserveScroll: true,
                preserveState: true,
                onError: () => showToast("Materi gagal dihapus.", "error", "Gagal"),
            });
        }
    );
};

const requestDeleteFile = (material, file) => {
    askConfirm(
        "Hapus file?",
        `File "${file.original_name}" akan dihapus dari materi.`,
        () => {
            router.delete(route("guru.materi.files.destroy", [material.id, file.id]), {
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    const firstError = Object.values(errors)[0];
                    showToast(firstError ?? "File gagal dihapus.", "error", "Gagal");
                },
            });
        }
    );
};

const triggerAddFile = (material) => {
    addFileTarget.value = material;
    addFileInput.value?.click();
};

const handleAddFiles = (event) => {
    const files = Array.from(event.target.files ?? []);
    const material = addFileTarget.value;

    if (!material || files.length === 0) {
        event.target.value = "";
        addFileTarget.value = null;
        return;
    }

    const error = validateSelectedFiles(files, material);
    if (error) {
        showToast(error, "error", "Gagal");
        event.target.value = "";
        addFileTarget.value = null;
        return;
    }

    fileUploadForm.clearErrors();
    fileUploadForm.files = files;
    fileUploadForm.post(route("guru.materi.files.store", material.id), {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        onError: (errors) => {
            const firstError = Object.values(errors)[0];
            showToast(firstError ?? "File gagal diunggah.", "error", "Gagal");
        },
        onFinish: () => {
            fileUploadForm.reset();
            event.target.value = "";
            addFileTarget.value = null;
        },
    });
};

// ===== VIDEO (CREATE / EDIT / DELETE) =====
const isVideoModalOpen = ref(false);
const editingVideo = ref(null);
const videoForm = useForm({
    meeting_id: null,
    title: "",
    url: "",
    available_from: "",
    is_published: true,
});

const openCreateVideo = () => {
    if (!selectedMeeting.value) return;
    editingVideo.value = null;
    videoForm.reset();
    videoForm.clearErrors();
    videoForm.meeting_id = selectedMeeting.value.id;
    videoForm.title = `Video Pembelajaran Pertemuan ${selectedMeeting.value.number}`;
    videoForm.url = "";
    videoForm.available_from = "";
    videoForm.is_published = true;
    isVideoModalOpen.value = true;
};

const openEditVideo = (video) => {
    editingVideo.value = video;
    videoForm.clearErrors();
    videoForm.meeting_id = video.meeting_id;
    videoForm.title = video.title;
    videoForm.url = video.url;
    videoForm.available_from = video.available_from ? video.available_from.substring(0, 16) : "";
    videoForm.is_published = Boolean(video.is_published);
    isVideoModalOpen.value = true;
};

const submitVideo = () => {
    if (videoForm.processing) return;

    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isVideoModalOpen.value = false;
        },
        onError: (errors) => {
            const firstError = Object.values(errors)[0];
            showToast(firstError ?? "Pastikan tautan video valid.", "error", "Gagal");
        },
    };

    if (editingVideo.value) {
        videoForm.patch(route("guru.video.update", editingVideo.value.id), options);
        return;
    }

    videoForm.post(route("guru.video.store"), options);
};

const requestDeleteVideo = (video) => {
    askConfirm(
        "Hapus video pembelajaran?",
        `Video "${video.title}" akan dihapus dari pertemuan ini.`,
        () => {
            router.delete(route("guru.video.destroy", video.id), {
                preserveScroll: true,
                preserveState: true,
                onError: () => showToast("Video gagal dihapus.", "error", "Gagal"),
            });
        }
    );
};

// ===== ASSIGNMENT (CREATE / EDIT / DELETE) =====
const isAssignmentModalOpen = ref(false);
const assignmentForm = useForm({
    meeting_id: null,
    title: "",
    instructions_html: "",
    attachment_link_url: "",
    submission_mode: "both",
    available_from: "",
    submission_due_at: "",
    allow_late_submission: true,
    allow_revision: true,
    is_published: true,
    files: [],
});

const openEditAssignment = (assignment = null) => {
    if (!selectedMeeting.value) return;
    assignmentForm.clearErrors();
    assignmentForm.meeting_id = selectedMeeting.value.id;
    assignmentForm.title = assignment?.title ?? `Tugas Pertemuan ${selectedMeeting.value.number}`;
    assignmentForm.instructions_html = assignment?.instructions_html ?? "";
    assignmentForm.attachment_link_url = assignment?.attachment_link_url ?? "";
    assignmentForm.submission_mode = assignment?.submission_mode ?? "both";
    assignmentForm.available_from = assignment?.available_from ? assignment.available_from.substring(0, 16) : "";
    assignmentForm.submission_due_at = assignment?.submission_due_at ? assignment.submission_due_at.substring(0, 16) : "";
    assignmentForm.allow_late_submission = assignment?.allow_late_submission ?? true;
    assignmentForm.allow_revision = assignment?.allow_revision ?? true;
    assignmentForm.is_published = assignment?.is_published ?? true;
    assignmentForm.files = [];
    isAssignmentModalOpen.value = true;
};

const handleAssignmentFiles = (event) => {
    assignmentForm.files = Array.from(event.target.files ?? []);
};

const submitAssignment = () => {
    if (assignmentForm.processing) return;
    assignmentForm.post(route("guru.tugas.store"), {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isAssignmentModalOpen.value = false;
        },
        onError: (errors) => {
            const firstError = Object.values(errors)[0];
            showToast(firstError ?? "Periksa kembali isian formulir tugas.", "error", "Gagal");
        },
    });
};

const requestDeleteAssignment = (assignment) => {
    askConfirm(
        "Hapus penugasan?",
        `Tugas "${assignment.title}" beserta seluruh data pengumpulan siswa akan dihapus.`,
        () => {
            router.delete(route("guru.tugas.destroy", assignment.id), {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    if (currentView.value === "submissions_detail") {
                        currentView.value = "meeting_detail";
                    }
                },
                onError: () => showToast("Tugas gagal dihapus.", "error", "Gagal"),
            });
        }
    );
};

const requestDeleteAssignmentFile = (assignment, file) => {
    askConfirm(
        "Hapus lampiran tugas?",
        `Berkas "${file.original_name}" akan dihapus dari penugasan.`,
        () => {
            router.delete(route("guru.tugas.files.destroy", [assignment.id, file.id]), {
                preserveScroll: true,
                preserveState: true,
                onError: () => showToast("Lampiran gagal dihapus.", "error", "Gagal"),
            });
        }
    );
};

// ===== SUBMISSIONS & REAL GRADING =====
const submissionSearchQuery = ref("");
const submissionActiveFilter = ref("semua");

const buildSubmissionRows = (assignment, students) => {
    if (!assignment) return [];
    const submissions = Array.isArray(assignment.submissions) ? assignment.submissions : [];
    const byStudentId = new Map(submissions.map((s) => [s.student_id, s]));

    const rows = (students ?? []).map((student) => {
        const sub = byStudentId.get(student.id) ?? null;
        return {
            id: student.id,
            submission_id: sub?.id ?? null,
            name: student.name,
            nisn: student.nisn,
            hasSubmitted: Boolean(sub),
            submittedAt: sub?.submitted_at ? formatDateTime(sub.submitted_at) : null,
            isLate: Boolean(sub?.is_late),
            status: sub ? (sub.is_late ? "Terlambat" : "Tepat Waktu") : "Belum Mengumpulkan",
            files: sub?.files ?? [],
            link_url: sub?.link_url ?? null,
            note: sub?.note ?? null,
            score: sub?.score ?? null,
            grade: gradeFromScore(sub?.score ?? null),
            feedback: sub?.feedback ?? "",
            gradedAt: sub?.graded_at ? formatDateTime(sub.graded_at) : null,
        };
    });

    // Include any submissions from students no longer in roster just in case
    submissions.forEach((sub) => {
        if (!rows.some((r) => r.id === sub.student_id)) {
            rows.push({
                id: sub.student_id,
                submission_id: sub.id,
                name: sub.student?.name ?? `Siswa #${sub.student_id}`,
                nisn: sub.student?.username ?? "-",
                hasSubmitted: true,
                submittedAt: sub.submitted_at ? formatDateTime(sub.submitted_at) : null,
                isLate: Boolean(sub.is_late),
                status: sub.is_late ? "Terlambat" : "Tepat Waktu",
                files: sub.files ?? [],
                link_url: sub.link_url ?? null,
                note: sub.note ?? null,
                score: sub.score ?? null,
                grade: gradeFromScore(sub.score ?? null),
                feedback: sub.feedback ?? "",
                gradedAt: sub.graded_at ? formatDateTime(sub.graded_at) : null,
            });
        }
    });

    return rows;
};

const allMeetingSubmissions = computed(() =>
    buildSubmissionRows(selectedMeeting.value?.assignment, selectedMapel.value?.students ?? [])
);

const getAssignmentCounts = (assignment, students) => {
    const rows = buildSubmissionRows(assignment, students);
    const total = rows.length;
    const sudah = rows.filter((r) => r.hasSubmitted).length;
    const belum = total - sudah;
    const perluDinilai = rows.filter((r) => r.hasSubmitted && r.score === null).length;
    const sudahDinilai = rows.filter((r) => r.score !== null).length;

    return { total, sudah, belum, perluDinilai, sudahDinilai };
};

const submissionCounts = computed(() =>
    getAssignmentCounts(selectedMeeting.value?.assignment, selectedMapel.value?.students ?? [])
);

const filteredMeetingSubmissions = computed(() => {
    let list = allMeetingSubmissions.value;

    const q = submissionSearchQuery.value.trim().toLowerCase();
    if (q) {
        list = list.filter(
            (s) => s.name.toLowerCase().includes(q) || (s.nisn && String(s.nisn).toLowerCase().includes(q))
        );
    }

    if (submissionActiveFilter.value === "sudah") return list.filter((s) => s.hasSubmitted);
    if (submissionActiveFilter.value === "belum") return list.filter((s) => !s.hasSubmitted);
    if (submissionActiveFilter.value === "perlu_dinilai") return list.filter((s) => s.hasSubmitted && s.score === null);

    return list;
});

const isGradingOpen = ref(false);
const gradingStudent = ref(null);
const gradeForm = useForm({
    score: "",
    feedback: "",
});

const openGradeModal = (student) => {
    if (!student.submission_id) return;
    gradingStudent.value = student;
    gradeForm.clearErrors();
    gradeForm.score = student.score ?? "";
    gradeForm.feedback = student.feedback ?? "";
    isGradingOpen.value = true;
};

const saveGrade = () => {
    if (!gradingStudent.value?.submission_id || gradeForm.processing) return;

    gradeForm.post(route("guru.pengumpulan.grade", gradingStudent.value.submission_id), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isGradingOpen.value = false;
            gradingStudent.value = null;
        },
        onError: (errors) => {
            const firstError = Object.values(errors)[0];
            showToast(firstError ?? "Nilai gagal disimpan.", "error", "Gagal");
        },
    });
};

// ===== CONFIRM MODAL =====
const confirmState = ref({
    open: false,
    title: "",
    message: "",
    action: null,
});

const askConfirm = (title, message, action) => {
    confirmState.value = { open: true, title, message, action };
};

const closeConfirm = () => {
    confirmState.value.open = false;
};

const confirmAction = () => {
    const action = confirmState.value.action;
    closeConfirm();
    if (action) action();
};

// ===== NAVIGATION =====
const openMapel = (mapelId) => {
    selectedMapelId.value = mapelId;
    currentView.value = "mapel_detail";
};

const openMeeting = (meetingId) => {
    selectedMeetingId.value = meetingId;
    currentView.value = "meeting_detail";
};

const openSubmissionsView = () => {
    submissionSearchQuery.value = "";
    submissionActiveFilter.value = "semua";
    currentView.value = "submissions_detail";
};

const backToMeetingDetail = () => {
    currentView.value = "meeting_detail";
};

const backToList = () => {
    currentView.value = "list";
    selectedMapelId.value = null;
    selectedMeetingId.value = null;
};

const backToMapelDetail = () => {
    currentView.value = "mapel_detail";
    selectedMeetingId.value = null;
};

// ===== HELPERS =====
const formatDateTime = (value) => {
    if (!value) return "-";
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return String(value);
    return (
        d.toLocaleDateString("id-ID", {
            day: "numeric",
            month: "short",
            year: "numeric",
        }) +
        ", " +
        d.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" }) +
        " WIB"
    );
};

const statusColor = (status) => {
    if (status === "Selesai") return "bg-sage-light text-sage-dark";
    if (status === "Sedang Berlangsung") return "bg-sky-light text-sky-dark";
    return "bg-muted text-subtext";
};

const gradeFromScore = (score) => {
    if (score === null || score === "" || score === undefined) return "-";
    const n = Number(score);
    if (Number.isNaN(n)) return "-";
    return n >= 90 ? "A" : n >= 80 ? "B" : n >= 70 ? "C" : n >= 60 ? "D" : "E";
};

const providerLabel = (provider) => {
    const map = {
        youtube: "YouTube",
        tiktok: "TikTok",
        instagram: "Instagram",
        drive: "Google Drive",
    };
    return map[provider] || "Video";
};
</script>

<template>
    <div class="flex-1 flex flex-col h-full overflow-hidden relative">
        <!-- ============================================ -->
        <!-- LEVEL 1: DAFTAR MAPEL YANG DIAJAR            -->
        <!-- ============================================ -->
        <template v-if="currentView === 'list'">
            <div class="flex-1 flex flex-col h-full overflow-hidden">
                <LmsTopBar
                    :role="role"
                    title="Mata Pelajaran Ampu"
                    :isSidebarCollapsed="isSidebarCollapsed"
                    @toggleSidebar="$emit('toggleSidebar')"
                    @openMenu="$emit('openMenu')"
                    @openProfile="$emit('openProfile')"
                    @openSettings="$emit('openSettings')"
                    class="shrink-0"
                />
                <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 pb-28 lg:pb-8">
                    <div class="w-full max-w-[1800px] mx-auto">
                        <!-- Header Banner -->
                        <div class="hero-blossom rounded-[28px] py-7 px-6 sm:py-8 sm:px-8 soft-shadow mb-4 relative overflow-hidden flex flex-col justify-center min-h-[115px]">
                            <div class="relative z-10">
                                <h2 class="text-[20px] sm:text-[23px] font-black text-charcoal leading-tight">Kelola Mapel &amp; Penilaian</h2>
                                <p class="text-xs sm:text-[13px] text-charcoal/80 mt-1.5 max-w-xl leading-relaxed">
                                    Pilih mata pelajaran untuk menyusun pertemuan, mengunggah materi, menambahkan aktivitas lewat Activity Chooser, dan menilai tugas siswa.
                                </p>
                            </div>
                            <div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-white/20 pointer-events-none"></div>
                        </div>

                        <!-- Mapel Cards Grid -->
                        <div v-if="mapelList.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div
                                v-for="mapel in mapelList"
                                :key="mapel.id"
                                @click="openMapel(mapel.id)"
                                class="bg-white rounded-[26px] p-4 sm:p-5 border border-[#ECEAE4] soft-shadow cursor-pointer hover:border-charcoal/30 active:scale-[0.99] transition-all relative overflow-hidden group flex flex-col"
                            >
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full border" :class="mapel.badgeColor">
                                        {{ mapel.code }} • {{ mapel.category }}
                                    </span>
                                    <span class="text-[11px] font-bold text-subtext">
                                        {{ mapel.totalMeetings }} Pertemuan
                                    </span>
                                </div>
                                <h3 class="text-[16px] font-extrabold text-charcoal leading-snug group-hover:text-black mb-1">
                                    {{ mapel.name }}
                                </h3>
                                <div class="flex flex-wrap gap-1.5 mb-3">
                                    <span
                                        v-for="r in mapel.rombel"
                                        :key="r"
                                        class="px-2 py-0.5 rounded-full bg-canvas text-[10px] font-bold text-charcoal border border-[#ECEAE4]"
                                    >
                                        {{ r }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between pt-3 border-t border-[#F2F0EC] mt-auto">
                                    <div class="text-[11px] text-subtext font-medium">
                                        {{ mapel.dayTime }}<br />
                                        <span class="font-bold text-charcoal/70">{{ mapel.room }}</span>
                                    </div>
                                    <div class="flex flex-col items-end gap-1">
                                        <div class="flex items-center gap-1.5">
                                            <div class="w-20 h-1.5 bg-muted rounded-full overflow-hidden">
                                                <div
                                                    class="h-full bg-charcoal rounded-full transition-all"
                                                    :style="`width:${mapel.totalMeetings ? (mapel.completedMeetings / mapel.totalMeetings) * 100 : 0}%`"
                                                ></div>
                                            </div>
                                            <span class="text-[10px] font-bold text-charcoal">
                                                {{ mapel.totalMeetings ? Math.round((mapel.completedMeetings / mapel.totalMeetings) * 100) : 0 }}%
                                            </span>
                                        </div>
                                        <span class="text-[10px] text-subtext">{{ mapel.totalStudents }} Siswa</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-else
                            class="bg-white rounded-[26px] border border-dashed border-[#ECEAE4] p-10 text-center soft-shadow"
                        >
                            <div class="w-12 h-12 rounded-full bg-blossom-light text-blossom-dark flex items-center justify-center mx-auto mb-3">
                                <LmsIcon name="book" className="w-5 h-5" />
                            </div>
                            <h3 class="text-sm font-extrabold text-charcoal">Belum Ada Kelas &amp; Mata Pelajaran Terdaftar</h3>
                            <p class="text-xs text-subtext mt-1 max-w-md mx-auto">
                                Mata pelajaran akan muncul otomatis setelah penugasan mengajar (plotting guru &amp; rombel) tersimpan di database.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- ============================================ -->
        <!-- LEVEL 2: DAFTAR PERTEMUAN DALAM MAPEL        -->
        <!-- ============================================ -->
        <template v-else-if="currentView === 'mapel_detail' && selectedMapel">
            <div class="flex-1 flex flex-col h-full overflow-hidden">
                <header class="px-4 sm:px-6 lg:px-8 xl:px-10 pt-4 pb-3 shrink-0">
                    <div class="w-full max-w-[1800px] mx-auto flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <button
                                type="button"
                                @click="backToList"
                                class="w-10 h-10 rounded-2xl bg-white border border-[#ECEAE4] flex items-center justify-center text-charcoal soft-shadow hover:bg-canvas active:scale-95 transition-all cursor-pointer shrink-0"
                            >
                                <LmsIcon name="back" className="w-4 h-4" />
                            </button>
                            <div class="min-w-0">
                                <h1 class="text-[16px] font-extrabold text-charcoal leading-tight line-clamp-1">
                                    {{ selectedMapel.name }}
                                </h1>
                                <span class="text-[11px] text-subtext font-medium">
                                    {{ selectedMapel.rombel.join(", ") }} • {{ selectedMapel.room }}
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="hidden sm:inline-block text-[11px] font-bold text-subtext bg-white border border-[#ECEAE4] px-3 py-1.5 rounded-xl">
                                KKM: {{ selectedMapel.kkm }} • {{ selectedMapel.totalStudents }} Siswa
                            </span>
                            <button
                                v-if="canManageMaterials"
                                type="button"
                                @click="openCreateMeeting"
                                class="px-3.5 py-2 rounded-full bg-charcoal text-white text-xs font-bold hover:opacity-90 active:scale-95 transition-all cursor-pointer flex items-center gap-1.5 shadow-xs"
                            >
                                <LmsIcon name="plus" className="w-3.5 h-3.5" />
                                <span>Tambah Pertemuan</span>
                            </button>
                        </div>
                    </div>
                </header>

                <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 pb-28 lg:pb-8">
                    <div class="w-full max-w-[1800px] mx-auto">
                        <!-- Pending Alert (Real ungraded submissions from DB) -->
                        <div
                            v-if="selectedMapel.meetings.some((m) => getAssignmentCounts(m.assignment, selectedMapel.students).perluDinilai > 0)"
                            class="bg-[#FFF3E0] border border-[#FFB74D] rounded-2xl p-3.5 mb-4 flex items-start gap-3"
                        >
                            <span class="text-lg mt-0.5">⚠️</span>
                            <div>
                                <div class="text-xs font-extrabold text-[#E65100]">Tugas Menunggu Penilaian</div>
                                <div class="text-[11px] text-[#BF360C] mt-0.5">
                                    Ada {{ selectedMapel.meetings.reduce((a, m) => a + getAssignmentCounts(m.assignment, selectedMapel.students).perluDinilai, 0) }} pengumpulan yang belum dinilai.
                                </div>
                            </div>
                        </div>

                        <h3 class="text-[14px] font-extrabold text-charcoal mb-3">Daftar Pertemuan</h3>

                        <div v-if="selectedMapel.meetings.length" class="space-y-3">
                            <div
                                v-for="meeting in selectedMapel.meetings"
                                :key="meeting.id"
                                @click="openMeeting(meeting.id)"
                                class="bg-white rounded-[24px] p-4 border border-[#ECEAE4] soft-shadow cursor-pointer hover:border-charcoal/30 active:scale-[0.99] transition-all flex items-center gap-4"
                            >
                                <div
                                    class="w-11 h-11 rounded-full flex items-center justify-center font-black text-sm shrink-0"
                                    :class="meeting.is_locked ? 'bg-muted text-subtext' : 'bg-charcoal text-white'"
                                >
                                    {{ meeting.is_locked ? '🔒' : meeting.number }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap mb-0.5">
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" :class="statusColor(meeting.status)">
                                            {{ meeting.status }}
                                        </span>
                                        <span
                                            v-if="meeting.assignment && getAssignmentCounts(meeting.assignment, selectedMapel.students).perluDinilai > 0"
                                            class="text-[10px] font-extrabold text-[#E65100]"
                                        >
                                            • {{ getAssignmentCounts(meeting.assignment, selectedMapel.students).perluDinilai }} Belum Dinilai
                                        </span>
                                    </div>
                                    <div class="text-sm font-extrabold text-charcoal leading-snug line-clamp-1">
                                        Pertemuan {{ meeting.number }}: {{ meeting.title }}
                                    </div>
                                    <div class="text-[11px] text-subtext mt-0.5">
                                        <span>{{ meeting.date_label }} &bull; {{ meeting.time }}</span>
                                        <span v-if="meeting.assignment">
                                            &bull; {{ getAssignmentCounts(meeting.assignment, selectedMapel.students).sudah }}/{{ selectedMapel.totalStudents }} Mengumpulkan
                                        </span>
                                    </div>
                                    <div v-if="meeting.activities?.length" class="flex items-center gap-1.5 flex-wrap mt-2">
                                        <span
                                            v-if="meeting.materials?.length"
                                            class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-light text-sky-dark"
                                        >
                                            {{ meeting.materials.length }} Materi
                                        </span>
                                        <span
                                            v-if="meeting.videos?.length"
                                            class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-50 text-red-700"
                                        >
                                            {{ meeting.videos.length }} Video
                                        </span>
                                        <span
                                            v-if="meeting.assignment"
                                            class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blossom-light text-blossom-dark"
                                        >
                                            Tugas
                                        </span>
                                    </div>
                                </div>
                                <LmsIcon name="chevronRight" className="w-4 h-4 text-subtext shrink-0" />
                            </div>
                        </div>

                        <div
                            v-else
                            class="bg-white rounded-[24px] border-2 border-dashed border-[#ECEAE4] p-10 text-center"
                        >
                            <p class="text-sm font-extrabold text-charcoal">Belum ada pertemuan</p>
                            <p class="text-xs text-subtext mt-1">Tambahkan pertemuan pertama untuk mulai mengunggah materi dan menyusun aktivitas kelas.</p>
                            <button
                                v-if="canManageMaterials"
                                type="button"
                                @click="openCreateMeeting"
                                class="mt-4 px-4 py-2 rounded-full bg-charcoal text-white text-xs font-bold hover:opacity-90 active:scale-95 transition-all cursor-pointer inline-flex items-center gap-1.5"
                            >
                                <LmsIcon name="plus" className="w-3.5 h-3.5" />
                                <span>Buat Pertemuan 1</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- ============================================ -->
        <!-- LEVEL 3: DETAIL PERTEMUAN                    -->
        <!-- ============================================ -->
        <template v-else-if="currentView === 'meeting_detail' && selectedMapel && selectedMeeting">
            <div class="flex-1 flex flex-col h-full overflow-hidden">
                <header class="px-4 sm:px-6 lg:px-8 xl:px-10 pt-4 pb-3 shrink-0">
                    <div class="w-full max-w-[1800px] mx-auto flex items-center gap-3">
                        <button
                            type="button"
                            @click="backToMapelDetail"
                            class="w-10 h-10 rounded-2xl bg-white border border-[#ECEAE4] flex items-center justify-center text-charcoal soft-shadow hover:bg-canvas active:scale-95 transition-all cursor-pointer shrink-0"
                        >
                            <LmsIcon name="back" className="w-4 h-4" />
                        </button>
                        <div class="flex-1 min-w-0">
                            <div class="text-[11px] text-subtext font-medium">{{ selectedMapel.name }}</div>
                            <h1 class="text-[15px] font-extrabold text-charcoal leading-tight line-clamp-1">
                                Pertemuan {{ selectedMeeting.number }}: {{ selectedMeeting.title }}
                            </h1>
                        </div>
                        <div v-if="canManageMaterials" class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="openEditMeeting(selectedMeeting)"
                                class="w-10 h-10 rounded-2xl bg-white border border-[#ECEAE4] text-charcoal flex items-center justify-center hover:bg-canvas active:scale-95 transition-all cursor-pointer"
                                title="Edit detail pertemuan"
                            >
                                <LmsIcon name="edit" className="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="toggleLock(selectedMeeting)"
                                class="w-10 h-10 rounded-2xl border flex items-center justify-center transition-all active:scale-95 cursor-pointer"
                                :class="selectedMeeting.is_locked ? 'bg-muted border-[#ECEAE4] text-charcoal' : 'bg-charcoal border-charcoal text-white'"
                                :title="selectedMeeting.is_locked ? 'Buka akses ke siswa' : 'Kunci akses siswa'"
                            >
                                <LmsIcon :name="selectedMeeting.is_locked ? 'lock' : 'unlock'" className="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="requestDeleteMeeting(selectedMeeting)"
                                class="w-10 h-10 rounded-2xl bg-white border border-[#ECEAE4] text-[#C62828] flex items-center justify-center hover:bg-[#FFEBEE] active:scale-95 transition-all cursor-pointer"
                                title="Hapus pertemuan"
                            >
                                <LmsIcon name="trash" className="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </header>

                <!-- Meeting Detail Content -->
                <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 pb-28 lg:pb-8">
                    <div class="w-full max-w-[1800px] mx-auto space-y-4">
                        <!-- TOP CARD UI: Pertemuan Info Header -->
                        <div
                            class="rounded-[28px] p-5 relative overflow-hidden soft-shadow"
                            :class="selectedMapel.heroBg"
                        >
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="inline-block bg-white/95 px-3 py-1 rounded-full text-[11px] font-extrabold text-charcoal shadow-2xs">
                                    Pertemuan {{ selectedMeeting.number }} • {{ selectedMeeting.date_label }}
                                </span>
                                <span
                                    class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full"
                                    :class="selectedMeeting.is_locked ? 'bg-muted text-subtext' : 'bg-sage-light text-sage-dark'"
                                >
                                    {{ selectedMeeting.is_locked ? 'Akses Siswa Dikunci' : 'Akses Terbuka' }}
                                </span>
                            </div>

                            <h2 class="text-[18px] font-extrabold text-charcoal mt-3 leading-tight">
                                {{ selectedMeeting.title }}
                            </h2>
                            <p v-if="selectedMeeting.summary" class="text-xs font-medium text-charcoal/80 mt-1 leading-relaxed">
                                {{ selectedMeeting.summary }}
                            </p>

                            <div class="mt-3 pt-3 border-t border-charcoal/10 flex items-center justify-between text-[11px] font-semibold text-charcoal/80">
                                <span class="flex items-center gap-1.5">
                                    <LmsIcon name="user" className="w-3.5 h-3.5 text-charcoal/70" />
                                    <span>Kelas {{ selectedMeeting.rombel }}</span>
                                </span>
                                <span class="flex items-center gap-1.5">
                                    <LmsIcon name="home" className="w-3.5 h-3.5 text-charcoal/70" />
                                    <span>{{ selectedMapel.room }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- ======================================================== -->
                        <!-- UNIFIED DYNAMIC ACTIVITY FEED (DEFAULT: UPLOAD MATERI)   -->
                        <!-- ======================================================== -->
                        <div class="bg-white rounded-[26px] border border-[#ECEAE4] soft-shadow divide-y divide-[#ECEAE4] overflow-hidden">
                            <!-- Top Section Bar -->
                            <div class="px-5 sm:px-6 py-3.5 bg-[#FAF9F6] flex items-center justify-between gap-3 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-charcoal"></span>
                                    <span class="text-xs font-extrabold text-charcoal uppercase tracking-wider">Aktivitas &amp; Sumber Pembelajaran</span>
                                    <span v-if="orderedActivities.length > 1" class="hidden sm:inline-block text-[10px] text-subtext font-medium">
                                        • Seret untuk ubah urutan
                                    </span>
                                </div>
                                <button
                                    v-if="canManageMaterials"
                                    type="button"
                                    @click="openActivityChooser"
                                    class="px-3.5 py-1.5 rounded-full bg-charcoal text-white text-[11px] font-bold hover:opacity-90 active:scale-95 transition-all cursor-pointer inline-flex items-center gap-1.5 shadow-2xs"
                                >
                                    <LmsIcon name="plus" className="w-3.5 h-3.5" />
                                    <span>Tambah Aktivitas / Sumber</span>
                                </button>
                            </div>

                            <!-- DEFAULT STATE: HANYA UPLOAD MATERI (TIDAK ADA JEJAK TUGAS/VIDEO) -->
                            <div v-if="orderedActivities.length === 0" class="p-5 sm:p-6">
                                <div class="flex items-start gap-3 sm:gap-4">
                                    <div class="w-9 h-9 rounded-xl bg-sky-light text-sky-dark flex items-center justify-center shrink-0 mt-0.5">
                                        <LmsIcon name="upload" className="w-4 h-4" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-3 flex-wrap">
                                            <div>
                                                <h3 class="text-sm font-extrabold text-charcoal leading-snug">
                                                    Upload Materi Pertemuan {{ selectedMeeting.number }}
                                                </h3>
                                                <p class="text-xs text-subtext mt-0.5">
                                                    Secara default pertemuan dimulai dengan unggah materi. Gunakan Activity Chooser untuk menambahkan tugas, video, tautan, atau teks.
                                                </p>
                                            </div>
                                        </div>

                                        <div
                                            @dragover.prevent="isDefaultDropActive = true"
                                            @dragleave="isDefaultDropActive = false"
                                            @drop="handleDefaultZoneDrop"
                                            class="mt-3 rounded-2xl border-2 border-dashed px-4 py-7 text-center transition-all"
                                            :class="isDefaultDropActive ? 'border-charcoal bg-charcoal/5 scale-[1.01]' : 'border-[#ECEAE4] bg-canvas/60'"
                                        >
                                            <div class="w-10 h-10 rounded-full bg-sky-50 text-sky-dark flex items-center justify-center mx-auto mb-2">
                                                <LmsIcon name="upload" className="w-4 h-4" />
                                            </div>
                                            <p class="text-xs font-extrabold text-charcoal">
                                                {{ isDefaultDropActive ? 'Lepaskan file untuk mengunggah materi' : 'Seret file materi ke sini atau klik tombol di bawah' }}
                                            </p>
                                            <p class="text-[11px] text-subtext mt-0.5">Mendukung PDF, Word, PowerPoint, Excel, gambar, maupun kode sumber.</p>
                                            <div v-if="canManageMaterials" class="mt-3 flex items-center justify-center gap-2 flex-wrap">
                                                <button
                                                    type="button"
                                                    @click="openCreateMaterial('file')"
                                                    class="px-4 py-2 rounded-full bg-charcoal text-white text-[11px] font-bold hover:opacity-90 active:scale-95 transition-all cursor-pointer inline-flex items-center gap-1.5"
                                                >
                                                    <LmsIcon name="upload" className="w-3.5 h-3.5" />
                                                    <span>Upload Materi</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openActivityChooser"
                                                    class="px-4 py-2 rounded-full bg-white border border-[#ECEAE4] text-charcoal text-[11px] font-bold hover:bg-canvas active:scale-95 transition-all cursor-pointer inline-flex items-center gap-1.5"
                                                >
                                                    <LmsIcon name="plus" className="w-3.5 h-3.5" />
                                                    <span>Pilih via Activity Chooser</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- DYNAMIC ORDERED ACTIVITIES -->
                            <template v-else>
                                <div
                                    v-for="(activity, actIdx) in orderedActivities"
                                    :key="activity.uid"
                                    :draggable="canManageMaterials"
                                    @dragstart="onActivityDragStart($event, activity.uid)"
                                    @dragover="onActivityDragOver($event, activity.uid)"
                                    @drop="onActivityDrop($event, activity.uid)"
                                    @dragend="onActivityDragEnd"
                                    class="p-5 sm:p-6 transition-all"
                                    :class="[
                                        dragOverUid === activity.uid ? 'bg-sky-light/30 ring-2 ring-inset ring-charcoal/30' : 'hover:bg-[#FAF9F6]/50',
                                        draggingUid === activity.uid ? 'opacity-50' : '',
                                    ]"
                                >
                                    <!-- ========== 1. MATERIAL (FILE / EDITOR / LINK) ========== -->
                                    <div v-if="activity.kind === 'material'" class="flex items-start gap-3 sm:gap-4">
                                        <div class="flex flex-col items-center gap-1 shrink-0 mt-0.5">
                                            <div
                                                class="w-9 h-9 rounded-xl flex items-center justify-center"
                                                :class="materialTypeInfo(activity.data).tone"
                                            >
                                                <LmsIcon :name="materialTypeInfo(activity.data).icon" className="w-4 h-4" />
                                            </div>
                                            <span
                                                v-if="canManageMaterials && orderedActivities.length > 1"
                                                class="text-subtext/60 hover:text-charcoal cursor-grab active:cursor-grabbing p-0.5"
                                                title="Seret untuk mengubah urutan"
                                            >
                                                <LmsIcon name="grip" className="w-3.5 h-3.5" />
                                            </span>
                                        </div>

                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <h4 class="text-sm font-extrabold text-charcoal leading-snug">{{ activity.data.title }}</h4>
                                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-canvas text-subtext border border-[#ECEAE4]">
                                                            {{ materialTypeInfo(activity.data).label }}
                                                        </span>
                                                        <span
                                                            class="text-[9px] font-extrabold px-2 py-0.5 rounded-full"
                                                            :class="activity.data.is_published ? 'bg-sage-light text-sage-dark' : 'bg-muted text-subtext'"
                                                        >
                                                            {{ activity.data.is_published ? 'Publik' : 'Draft' }}
                                                        </span>
                                                        <LmsCountdownBadge
                                                            v-if="activity.data.available_from"
                                                            :targetDate="activity.data.available_from"
                                                            mode="release"
                                                        />
                                                    </div>

                                                    <p v-if="activity.data.description" class="text-xs text-charcoal/80 mt-1.5 leading-relaxed">
                                                        {{ activity.data.description }}
                                                    </p>

                                                    <div v-if="activity.data.link_url" class="mt-2.5">
                                                        <a
                                                            :href="activity.data.link_url"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-[#ECEAE4] rounded-xl text-[11px] font-bold text-sky-dark hover:bg-canvas transition-colors"
                                                        >
                                                            <LmsIcon name="link" className="w-3 h-3 text-sky-dark" />
                                                            <span class="truncate max-w-md">{{ activity.data.link_url }}</span>
                                                            <span class="text-[10px]">↗</span>
                                                        </a>
                                                    </div>

                                                    <div v-if="activity.data.content_html" class="mt-2.5 p-3.5 bg-canvas/50 rounded-xl border border-[#ECEAE4] text-xs text-charcoal prose prose-sm max-w-none">
                                                        <div v-html="activity.data.content_html"></div>
                                                    </div>

                                                    <div v-if="activity.data.files?.length" class="mt-2.5 flex flex-wrap gap-2">
                                                        <div
                                                            v-for="file in activity.data.files"
                                                            :key="file.id"
                                                            class="flex items-center gap-2 rounded-xl bg-white border border-[#ECEAE4] px-3 py-1.5 shadow-2xs"
                                                        >
                                                            <span
                                                                class="w-7 h-7 rounded-lg flex items-center justify-center font-black text-[9px] shrink-0"
                                                                :class="fileTone(file.extension)"
                                                            >
                                                                {{ file.extension }}
                                                            </span>
                                                            <div class="min-w-0 max-w-[180px]">
                                                                <div class="text-xs font-bold text-charcoal truncate">{{ file.original_name }}</div>
                                                                <div class="text-[10px] text-subtext">{{ file.human_size }}</div>
                                                            </div>
                                                            <a
                                                                :href="file.download_url"
                                                                class="w-7 h-7 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas active:scale-95 transition-all cursor-pointer shrink-0 ml-1"
                                                                title="Unduh file"
                                                            >
                                                                <LmsIcon name="download" className="w-3 h-3" />
                                                            </a>
                                                            <button
                                                                v-if="canManageMaterials"
                                                                type="button"
                                                                @click="requestDeleteFile(activity.data, file)"
                                                                class="w-7 h-7 rounded-full bg-white text-[#C62828] border border-[#ECEAE4] flex items-center justify-center hover:bg-[#FFEBEE] active:scale-95 transition-all cursor-pointer shrink-0"
                                                                title="Hapus file"
                                                            >
                                                                <LmsIcon name="trash" className="w-3 h-3" />
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <div class="text-[10px] font-semibold text-subtext mt-2">
                                                        Diperbarui {{ formatMaterialDate(activity.data.updated_at) }}
                                                        <template v-if="activity.data.files?.length">
                                                            &middot; {{ activity.data.files.length }} file ({{ activity.data.human_total_size || '0 KB' }})
                                                        </template>
                                                    </div>
                                                </div>

                                                <div v-if="canManageMaterials" class="flex items-center gap-1 shrink-0">
                                                    <button
                                                        v-if="orderedActivities.length > 1"
                                                        type="button"
                                                        :disabled="actIdx === 0"
                                                        @click="moveActivity(actIdx, -1)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted disabled:opacity-30 cursor-pointer text-[10px] font-bold"
                                                        title="Geser ke atas"
                                                    >
                                                        ↑
                                                    </button>
                                                    <button
                                                        v-if="orderedActivities.length > 1"
                                                        type="button"
                                                        :disabled="actIdx === orderedActivities.length - 1"
                                                        @click="moveActivity(actIdx, 1)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted disabled:opacity-30 cursor-pointer text-[10px] font-bold"
                                                        title="Geser ke bawah"
                                                    >
                                                        ↓
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="openEditMaterial(activity.data)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted active:scale-95 transition-all cursor-pointer"
                                                        title="Edit materi"
                                                    >
                                                        <LmsIcon name="edit" className="w-3 h-3" />
                                                    </button>
                                                    <button
                                                        v-if="materialTypeInfo(activity.data).kind === 'file'"
                                                        type="button"
                                                        @click="triggerAddFile(activity.data)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted active:scale-95 transition-all cursor-pointer"
                                                        title="Tambah file"
                                                    >
                                                        <LmsIcon name="upload" className="w-3 h-3" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="requestDeleteMaterial(activity.data)"
                                                        class="w-7 h-7 rounded-full bg-white text-[#C62828] border border-[#ECEAE4] flex items-center justify-center hover:bg-[#FFEBEE] active:scale-95 transition-all cursor-pointer"
                                                        title="Hapus materi"
                                                    >
                                                        <LmsIcon name="trash" className="w-3 h-3" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ========== 2. VIDEO PEMBELAJARAN ========== -->
                                    <div v-else-if="activity.kind === 'video'" class="flex items-start gap-3 sm:gap-4">
                                        <div class="flex flex-col items-center gap-1 shrink-0 mt-0.5">
                                            <div class="w-9 h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center">
                                                <LmsIcon name="play" className="w-4 h-4 fill-current ml-0.5" />
                                            </div>
                                            <span
                                                v-if="canManageMaterials && orderedActivities.length > 1"
                                                class="text-subtext/60 hover:text-charcoal cursor-grab active:cursor-grabbing p-0.5"
                                                title="Seret untuk mengubah urutan"
                                            >
                                                <LmsIcon name="grip" className="w-3.5 h-3.5" />
                                            </span>
                                        </div>

                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-start justify-between gap-3 flex-wrap">
                                                <div class="flex items-center gap-2 flex-wrap min-w-0">
                                                    <h4 class="text-sm font-extrabold text-charcoal leading-snug">
                                                        {{ activity.data.title }}
                                                    </h4>
                                                    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200">
                                                        {{ providerLabel(activity.data.provider) }}
                                                    </span>
                                                    <LmsCountdownBadge
                                                        v-if="activity.data.available_from"
                                                        :targetDate="activity.data.available_from"
                                                        mode="release"
                                                    />
                                                </div>

                                                <div v-if="canManageMaterials" class="flex items-center gap-1 shrink-0">
                                                    <button
                                                        v-if="orderedActivities.length > 1"
                                                        type="button"
                                                        :disabled="actIdx === 0"
                                                        @click="moveActivity(actIdx, -1)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted disabled:opacity-30 cursor-pointer text-[10px] font-bold"
                                                        title="Geser ke atas"
                                                    >
                                                        ↑
                                                    </button>
                                                    <button
                                                        v-if="orderedActivities.length > 1"
                                                        type="button"
                                                        :disabled="actIdx === orderedActivities.length - 1"
                                                        @click="moveActivity(actIdx, 1)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted disabled:opacity-30 cursor-pointer text-[10px] font-bold"
                                                        title="Geser ke bawah"
                                                    >
                                                        ↓
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="openEditVideo(activity.data)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted active:scale-95 transition-all cursor-pointer"
                                                        title="Edit video"
                                                    >
                                                        <LmsIcon name="edit" className="w-3 h-3" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="requestDeleteVideo(activity.data)"
                                                        class="w-7 h-7 rounded-full bg-white text-[#C62828] border border-[#ECEAE4] flex items-center justify-center hover:bg-[#FFEBEE] active:scale-95 transition-all cursor-pointer"
                                                        title="Hapus video"
                                                    >
                                                        <LmsIcon name="trash" className="w-3 h-3" />
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="mt-3 max-w-2xl rounded-2xl overflow-hidden border border-[#ECEAE4] bg-black shadow-sm">
                                                <LmsVideoEmbed :url="activity.data.url" :title="activity.data.title" />
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ========== 3. PENUGASAN + PENGUMPULAN (ONLY WHEN ADDED) ========== -->
                                    <div v-else-if="activity.kind === 'assignment'" class="flex items-start gap-3 sm:gap-4">
                                        <div class="flex flex-col items-center gap-1 shrink-0 mt-0.5">
                                            <div class="w-9 h-9 rounded-xl bg-blossom-light text-blossom-dark flex items-center justify-center">
                                                <LmsIcon name="task" className="w-4 h-4" />
                                            </div>
                                            <span
                                                v-if="canManageMaterials && orderedActivities.length > 1"
                                                class="text-subtext/60 hover:text-charcoal cursor-grab active:cursor-grabbing p-0.5"
                                                title="Seret untuk mengubah urutan"
                                            >
                                                <LmsIcon name="grip" className="w-3.5 h-3.5" />
                                            </span>
                                        </div>

                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-start justify-between gap-3 flex-wrap">
                                                <div class="flex items-center gap-2 flex-wrap min-w-0">
                                                    <h4 class="text-sm font-extrabold text-charcoal leading-snug">
                                                        {{ activity.data.title }}
                                                    </h4>
                                                    <span
                                                        class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full"
                                                        :class="activity.data.is_open ? 'bg-[#FFF3E0] text-[#E65100] border border-[#FFE0B2]' : 'bg-muted text-subtext'"
                                                    >
                                                        {{ activity.data.is_open ? 'Tugas Aktif' : 'Ditutup' }}
                                                    </span>
                                                    <LmsCountdownBadge
                                                        v-if="activity.data.submission_due_at"
                                                        :targetDate="activity.data.submission_due_at"
                                                        mode="deadline"
                                                    />
                                                </div>

                                                <div v-if="canManageMaterials" class="flex items-center gap-1 shrink-0">
                                                    <button
                                                        v-if="orderedActivities.length > 1"
                                                        type="button"
                                                        :disabled="actIdx === 0"
                                                        @click="moveActivity(actIdx, -1)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted disabled:opacity-30 cursor-pointer text-[10px] font-bold"
                                                        title="Geser ke atas"
                                                    >
                                                        ↑
                                                    </button>
                                                    <button
                                                        v-if="orderedActivities.length > 1"
                                                        type="button"
                                                        :disabled="actIdx === orderedActivities.length - 1"
                                                        @click="moveActivity(actIdx, 1)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted disabled:opacity-30 cursor-pointer text-[10px] font-bold"
                                                        title="Geser ke bawah"
                                                    >
                                                        ↓
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="openEditAssignment(activity.data)"
                                                        class="w-7 h-7 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center hover:bg-muted active:scale-95 transition-all cursor-pointer"
                                                        title="Edit pengaturan tugas"
                                                    >
                                                        <LmsIcon name="edit" className="w-3 h-3" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="requestDeleteAssignment(activity.data)"
                                                        class="w-7 h-7 rounded-full bg-white text-[#C62828] border border-[#ECEAE4] flex items-center justify-center hover:bg-[#FFEBEE] active:scale-95 transition-all cursor-pointer"
                                                        title="Hapus tugas"
                                                    >
                                                        <LmsIcon name="trash" className="w-3 h-3" />
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Metadata & Instructions -->
                                            <div class="mt-2.5 text-xs space-y-1.5 text-charcoal/80">
                                                <div v-if="activity.data.submission_due_at" class="flex items-center gap-2 flex-wrap">
                                                    <span class="font-bold text-charcoal">Batas Waktu:</span>
                                                    <span class="font-semibold">{{ formatDateTime(activity.data.submission_due_at) }}</span>
                                                </div>
                                                <div class="flex items-center gap-2 text-[11px] font-medium text-subtext">
                                                    <span class="font-bold text-charcoal">Format Pengumpulan:</span>
                                                    <span class="px-2 py-0.5 rounded bg-muted text-charcoal font-semibold">
                                                        {{ activity.data.submission_mode === 'file' ? '📁 Berkas File Saja' : activity.data.submission_mode === 'link' ? '🔗 Tautan Link Saja' : '📂 Berkas File atau Tautan' }}
                                                    </span>
                                                </div>
                                                <div v-if="activity.data.instructions_html" class="mt-2 p-3.5 bg-canvas/60 rounded-xl border border-[#ECEAE4] prose prose-sm max-w-none text-charcoal" v-html="activity.data.instructions_html"></div>
                                                <div v-if="activity.data.attachment_link_url" class="mt-2">
                                                    <a
                                                        :href="activity.data.attachment_link_url"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-[#ECEAE4] rounded-xl text-[11px] font-bold text-sky-dark hover:bg-canvas transition-colors"
                                                    >
                                                        <LmsIcon name="link" className="w-3 h-3 text-sky-dark" />
                                                        <span>{{ activity.data.attachment_link_url }}</span>
                                                        <span class="text-[10px]">↗</span>
                                                    </a>
                                                </div>
                                            </div>

                                            <!-- Lampiran File Soal -->
                                            <div v-if="activity.data.files?.length" class="mt-2.5 flex flex-wrap gap-2">
                                                <div
                                                    v-for="file in activity.data.files"
                                                    :key="file.id"
                                                    class="flex items-center gap-2 rounded-xl bg-white border border-[#ECEAE4] px-3 py-1.5 shadow-2xs"
                                                >
                                                    <span class="text-xs font-bold text-charcoal truncate max-w-[200px]">{{ file.original_name }}</span>
                                                    <a
                                                        :href="file.download_url"
                                                        class="w-6 h-6 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas"
                                                        title="Unduh lampiran"
                                                    >
                                                        <LmsIcon name="download" className="w-3 h-3" />
                                                    </a>
                                                    <button
                                                        v-if="canManageMaterials"
                                                        type="button"
                                                        @click="requestDeleteAssignmentFile(activity.data, file)"
                                                        class="w-6 h-6 rounded-full bg-white text-[#C62828] border border-[#ECEAE4] flex items-center justify-center hover:bg-[#FFEBEE] cursor-pointer"
                                                        title="Hapus lampiran"
                                                    >
                                                        <LmsIcon name="trash" className="w-3 h-3" />
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Panel Status Pengumpulan Tugas (Hanya tampil saat Tugas ada) -->
                                            <div class="mt-3.5 rounded-2xl border border-[#ECEAE4] p-4 bg-canvas/70">
                                                <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
                                                    <span class="text-xs font-extrabold text-charcoal">
                                                        Pengumpulan: {{ submissionCounts.sudah }}/{{ submissionCounts.total }} Siswa
                                                    </span>
                                                    <span
                                                        class="text-[11px] font-bold"
                                                        :class="submissionCounts.perluDinilai > 0 ? 'text-[#E65100]' : 'text-sage-dark'"
                                                    >
                                                        {{ submissionCounts.perluDinilai > 0 ? submissionCounts.perluDinilai + ' Perlu Dinilai' : 'Semua Sudah Dinilai ✓' }}
                                                    </span>
                                                </div>
                                                <div class="w-full h-1.5 bg-muted rounded-full overflow-hidden mb-3">
                                                    <div
                                                        class="h-full bg-charcoal rounded-full transition-all"
                                                        :style="'width:' + (submissionCounts.total ? (submissionCounts.sudah / submissionCounts.total) * 100 : 0) + '%'"
                                                    ></div>
                                                </div>
                                                <button
                                                    type="button"
                                                    @click="openSubmissionsView"
                                                    class="text-xs font-bold text-charcoal underline underline-offset-4 decoration-charcoal/60 hover:decoration-charcoal hover:opacity-80 transition-all cursor-pointer inline-flex items-center gap-1.5 group"
                                                >
                                                    <span>Lihat daftar pengumpulan &amp; beri nilai</span>
                                                    <LmsIcon name="chevronRight" className="w-3.5 h-3.5 text-charcoal/70 group-hover:translate-x-0.5 transition-transform" />
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Quick Drop/Add Footer when activities already exist -->
                                <div v-if="canManageMaterials" class="px-5 sm:px-6 py-4 bg-[#FAF9F6]/60 flex items-center justify-between gap-3 flex-wrap">
                                    <span class="text-[11px] text-subtext font-medium">
                                        Ingin menambah berkas materi, tautan, teks, video, atau tugas?
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openCreateMaterial('file')"
                                            class="px-3 py-1.5 rounded-full bg-white border border-[#ECEAE4] text-charcoal text-[11px] font-bold hover:bg-canvas active:scale-95 transition-all cursor-pointer inline-flex items-center gap-1.5"
                                        >
                                            <LmsIcon name="upload" className="w-3 h-3" />
                                            <span>Upload Materi</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="openActivityChooser"
                                            class="px-3 py-1.5 rounded-full bg-charcoal text-white text-[11px] font-bold hover:opacity-90 active:scale-95 transition-all cursor-pointer inline-flex items-center gap-1.5"
                                        >
                                            <LmsIcon name="plus" className="w-3 h-3" />
                                            <span>Activity Chooser</span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- ============================================ -->
        <!-- LEVEL 4: DAFTAR PENGUMPULAN TUGAS PERTEMUAN  -->
        <!-- ============================================ -->
        <template v-else-if="currentView === 'submissions_detail' && selectedMeeting?.assignment">
            <div class="flex-1 flex flex-col h-full overflow-hidden">
                <header class="px-4 sm:px-6 lg:px-8 xl:px-10 pt-4 pb-3 shrink-0 bg-white border-b border-[#ECEAE4]">
                    <div class="w-full max-w-[1800px] mx-auto flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <button
                                type="button"
                                @click="backToMeetingDetail"
                                class="w-10 h-10 rounded-2xl bg-white border border-[#ECEAE4] flex items-center justify-center text-charcoal soft-shadow hover:bg-canvas active:scale-95 transition-all cursor-pointer shrink-0"
                                title="Kembali ke Detail Pertemuan"
                            >
                                <LmsIcon name="back" className="w-4 h-4" />
                            </button>
                            <div class="flex-1 min-w-0">
                                <div class="text-[11px] text-subtext font-medium truncate">
                                    {{ selectedMapel?.name }} &bull; Pertemuan {{ selectedMeeting?.number }} &bull; {{ selectedMeeting?.rombel }}
                                </div>
                                <h1 class="text-[15px] sm:text-[17px] font-extrabold text-charcoal leading-tight truncate">
                                    Daftar Pengumpulan: {{ selectedMeeting.assignment.title }}
                                </h1>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="openEditAssignment(selectedMeeting.assignment)"
                            class="px-3.5 py-2 rounded-2xl bg-canvas border border-[#ECEAE4] text-xs font-bold text-charcoal hover:bg-white active:scale-95 transition-all cursor-pointer flex items-center gap-1.5 shadow-2xs shrink-0"
                        >
                            <LmsIcon name="edit" className="w-3.5 h-3.5" />
                            <span class="hidden sm:inline">Pengaturan Tugas</span>
                        </button>
                    </div>
                </header>

                <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 py-5 pb-28 lg:pb-8">
                    <div class="w-full max-w-[1800px] mx-auto space-y-4">
                        <!-- Stats Summary Cards -->
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="bg-white rounded-2xl p-4 border border-[#ECEAE4] soft-shadow">
                                <div class="text-[10px] font-bold text-subtext uppercase tracking-wider">Total Siswa</div>
                                <div class="text-2xl font-black text-charcoal mt-1">{{ submissionCounts.total }}</div>
                                <div class="text-[10px] text-subtext mt-0.5">{{ selectedMapel?.rombel?.[0] || 'Rombel' }}</div>
                            </div>
                            <div class="bg-[#E8F5E9]/80 rounded-2xl p-4 border border-[#C8DFCD]">
                                <div class="text-[10px] font-bold text-[#2E7D32] uppercase tracking-wider">Sudah Mengumpulkan</div>
                                <div class="text-2xl font-black text-[#2E7D32] mt-1">{{ submissionCounts.sudah }}</div>
                                <div class="text-[10px] text-[#2E7D32]/80 mt-0.5">
                                    {{ submissionCounts.total ? Math.round((submissionCounts.sudah / submissionCounts.total) * 100) : 0 }}% terkumpul
                                </div>
                            </div>
                            <div class="bg-[#FFF3E0]/80 rounded-2xl p-4 border border-[#FFE0B2]">
                                <div class="text-[10px] font-bold text-[#E65100] uppercase tracking-wider">Belum Mengumpulkan</div>
                                <div class="text-2xl font-black text-[#E65100] mt-1">{{ submissionCounts.belum }}</div>
                                <div class="text-[10px] text-[#E65100]/80 mt-0.5">Menunggu pengumpulan</div>
                            </div>
                            <div class="bg-white rounded-2xl p-4 border border-[#ECEAE4] soft-shadow">
                                <div class="text-[10px] font-bold text-subtext uppercase tracking-wider">Perlu Dinilai</div>
                                <div class="text-2xl font-black" :class="submissionCounts.perluDinilai > 0 ? 'text-[#E65100]' : 'text-sage-dark'">
                                    {{ submissionCounts.perluDinilai }}
                                </div>
                                <div class="text-[10px] text-subtext mt-0.5">
                                    {{ submissionCounts.perluDinilai > 0 ? 'Menunggu nilai guru' : 'Semua sudah dinilai ✓' }}
                                </div>
                            </div>
                        </div>

                        <!-- Search & Filter Bar -->
                        <div class="bg-white rounded-[22px] p-3.5 border border-[#ECEAE4] soft-shadow flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                            <div class="relative flex-1">
                                <LmsIcon name="search" className="w-4 h-4 text-subtext absolute left-3.5 top-1/2 -translate-y-1/2" />
                                <input
                                    v-model="submissionSearchQuery"
                                    type="text"
                                    placeholder="Cari siswa berdasarkan nama atau NISN..."
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-xl pl-10 pr-4 py-2 text-xs font-medium text-charcoal placeholder:text-subtext/70 focus:outline-none focus:border-charcoal/40 transition-colors"
                                />
                            </div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <button
                                    v-for="tab in [
                                        { id: 'semua', label: `Semua (${submissionCounts.total})` },
                                        { id: 'sudah', label: `Sudah (${submissionCounts.sudah})` },
                                        { id: 'belum', label: `Belum (${submissionCounts.belum})` },
                                        { id: 'perlu_dinilai', label: `Perlu Dinilai (${submissionCounts.perluDinilai})` },
                                    ]"
                                    :key="tab.id"
                                    type="button"
                                    @click="submissionActiveFilter = tab.id"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap"
                                    :class="submissionActiveFilter === tab.id ? 'bg-charcoal text-white shadow-2xs' : 'bg-canvas text-charcoal/70 hover:bg-muted'"
                                >
                                    {{ tab.label }}
                                </button>
                            </div>
                        </div>

                        <!-- Student Submissions Cards List -->
                        <div class="space-y-2.5">
                            <div
                                v-if="filteredMeetingSubmissions.length === 0"
                                class="bg-white rounded-[22px] p-8 border border-[#ECEAE4] text-center text-subtext text-xs font-medium"
                            >
                                Tidak ada data siswa pada rombel ini yang cocok dengan filter.
                            </div>

                            <div
                                v-for="(student, idx) in filteredMeetingSubmissions"
                                :key="student.id"
                                class="bg-white rounded-[22px] p-4 border border-[#ECEAE4] soft-shadow transition-all hover:border-charcoal/20 flex flex-col md:flex-row md:items-center justify-between gap-4"
                            >
                                <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                                    <div class="w-9 h-9 rounded-full bg-canvas border border-[#ECEAE4] flex items-center justify-center text-xs font-extrabold text-charcoal shrink-0">
                                        {{ idx + 1 }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="text-sm font-extrabold text-charcoal truncate">{{ student.name }}</h3>
                                            <span
                                                class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full"
                                                :class="student.hasSubmitted ? (student.isLate ? 'bg-[#FFF3E0] text-[#E65100] border border-[#FFE0B2]' : 'bg-[#E8F5E9] text-[#2E7D32] border border-[#C8DFCD]') : 'bg-muted text-subtext border border-[#ECEAE4]'"
                                            >
                                                {{ student.status }}
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-subtext mt-0.5">NISN: {{ student.nisn }}</div>

                                        <div class="mt-1.5 flex items-center gap-3 text-[11px] text-charcoal/80 flex-wrap">
                                            <span v-if="student.submittedAt" class="font-medium">
                                                Dikumpulkan: {{ student.submittedAt }}
                                            </span>
                                            <span v-else class="text-subtext italic">
                                                Belum ada jawaban yang dikirim
                                            </span>

                                            <a
                                                v-for="file in student.files"
                                                :key="file.id"
                                                :href="file.download_url"
                                                class="font-bold text-charcoal underline underline-offset-2 hover:opacity-80 inline-flex items-center gap-1"
                                            >
                                                <span>📎 {{ file.original_name }}</span>
                                            </a>

                                            <a
                                                v-if="student.link_url"
                                                :href="student.link_url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="font-bold text-sky-dark underline underline-offset-2 hover:opacity-80 inline-flex items-center gap-1"
                                            >
                                                <span>🔗 Tautan Jawaban ↗</span>
                                            </a>
                                        </div>

                                        <div v-if="student.note" class="mt-1 text-[10px] text-charcoal/80 bg-canvas px-2.5 py-1 rounded-lg border border-[#ECEAE4]/60 w-fit">
                                            Catatan siswa: "{{ student.note }}"
                                        </div>
                                        <div v-if="student.feedback" class="mt-1 text-[10px] italic text-charcoal/70 bg-sage-light/40 px-2.5 py-1 rounded-lg border border-[#C8DFCD] w-fit">
                                            Umpan balik guru: "{{ student.feedback }}"
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between md:justify-end gap-3 shrink-0 pt-2 md:pt-0 border-t md:border-t-0 border-[#ECEAE4]">
                                    <div v-if="student.score !== null" class="flex items-center gap-2">
                                        <div class="flex flex-col items-end">
                                            <div class="text-xs font-black text-[#2E7D32]">Skor: {{ student.score }}/100</div>
                                            <div class="text-[10px] font-bold text-subtext">Grade {{ student.grade }}</div>
                                        </div>
                                        <button
                                            type="button"
                                            @click="openGradeModal(student)"
                                            class="px-3 py-1.5 rounded-full bg-canvas border border-[#ECEAE4] hover:bg-white text-charcoal text-[11px] font-bold transition-all active:scale-95 cursor-pointer flex items-center gap-1 shadow-2xs"
                                        >
                                            <LmsIcon name="edit" className="w-3 h-3" />
                                            <span>Edit Nilai</span>
                                        </button>
                                    </div>

                                    <div v-else-if="student.hasSubmitted" class="flex items-center gap-2">
                                        <span class="text-[11px] font-bold text-[#E65100]">Belum Dinilai</span>
                                        <button
                                            type="button"
                                            @click="openGradeModal(student)"
                                            class="px-3.5 py-1.5 rounded-full bg-charcoal text-white text-[11px] font-bold hover:bg-black transition-all active:scale-95 cursor-pointer flex items-center gap-1 shadow-xs"
                                        >
                                            <LmsIcon name="task" className="w-3 h-3" />
                                            <span>Beri Nilai</span>
                                        </button>
                                    </div>

                                    <div v-else class="text-[11px] text-subtext font-medium">
                                        Menunggu siswa
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <input
            ref="addFileInput"
            type="file"
            multiple
            :accept="materialAccept"
            class="hidden"
            @change="handleAddFiles"
        />

        <!-- ============================================ -->
        <!-- ACTIVITY CHOOSER MODAL                       -->
        <!-- ============================================ -->
        <LmsActivityChooserModal
            :isOpen="isActivityChooserOpen"
            :meetingNumber="selectedMeeting?.number ?? ''"
            :hasAssignment="Boolean(selectedMeeting?.assignment)"
            @close="isActivityChooserOpen = false"
            @select="handleActivitySelect"
        />

        <!-- ============================================ -->
        <!-- MEETING CREATE / EDIT MODAL                  -->
        <!-- ============================================ -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isMeetingModalOpen"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-4"
                @click.self="isMeetingModalOpen = false"
            >
                <div class="bg-white rounded-[28px] w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div>
                            <div class="text-[11px] font-bold text-subtext uppercase tracking-wider">
                                {{ editingMeeting ? 'Edit Pertemuan' : 'Pertemuan Baru' }}
                            </div>
                            <h3 class="text-[17px] font-extrabold text-charcoal mt-0.5">
                                {{ editingMeeting ? `Pertemuan ${editingMeeting.number}` : 'Tambah Pertemuan Pembelajaran' }}
                            </h3>
                        </div>
                        <button
                            type="button"
                            @click="isMeetingModalOpen = false"
                            class="w-8 h-8 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas cursor-pointer shrink-0"
                        >
                            <LmsIcon name="x" className="w-4 h-4" />
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Judul Topik Pertemuan</label>
                            <input
                                v-model="meetingForm.title"
                                type="text"
                                maxlength="180"
                                placeholder="Contoh: Arsitektur MVC & Routing Dasar"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                            />
                            <p v-if="meetingForm.errors.title" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                {{ meetingForm.errors.title }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-extrabold text-charcoal mb-2">Tanggal</label>
                                <input
                                    v-model="meetingForm.date"
                                    type="date"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3.5 py-2.5 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold text-charcoal mb-2">Jam Mulai</label>
                                <input
                                    v-model="meetingForm.start_time"
                                    type="time"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3.5 py-2.5 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold text-charcoal mb-2">Jam Selesai</label>
                                <input
                                    v-model="meetingForm.end_time"
                                    type="time"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3.5 py-2.5 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Ringkasan Pertemuan (Opsional)</label>
                            <textarea
                                v-model="meetingForm.summary"
                                rows="3"
                                maxlength="2000"
                                placeholder="Tujuan pembelajaran atau ringkasan singkat..."
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50 resize-none"
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Status Pertemuan</label>
                            <select
                                v-model="meetingForm.status"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                            >
                                <option value="Terjadwal">Terjadwal</option>
                                <option value="Sedang Berlangsung">Sedang Berlangsung</option>
                                <option value="Selesai">Selesai</option>
                            </select>
                        </div>

                        <label class="flex items-center justify-between gap-3 bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 cursor-pointer">
                            <span>
                                <span class="block text-xs font-extrabold text-charcoal">Kunci akses siswa</span>
                                <span class="block text-[10px] text-subtext mt-0.5">Pertemuan terkunci belum dapat dibuka siswa.</span>
                            </span>
                            <input v-model="meetingForm.is_locked" type="checkbox" class="w-4 h-4 rounded border-[#D7D4CD] text-charcoal focus:ring-charcoal" />
                        </label>
                    </div>

                    <div class="flex gap-2 mt-6">
                        <button
                            type="button"
                            @click="isMeetingModalOpen = false"
                            class="flex-1 py-3 rounded-2xl bg-muted text-charcoal text-sm font-bold hover:bg-canvas cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="submitMeeting"
                            :disabled="meetingForm.processing"
                            class="flex-1 py-3 rounded-2xl bg-charcoal text-white text-sm font-bold hover:opacity-90 cursor-pointer disabled:opacity-60"
                        >
                            {{ meetingForm.processing ? 'Menyimpan...' : (editingMeeting ? 'Simpan Perubahan' : 'Buat Pertemuan') }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- ============================================ -->
        <!-- MATERIAL FORM MODAL (FILE / EDITOR / LINK)   -->
        <!-- ============================================ -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isMaterialModalOpen"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-4"
                @click.self="closeMaterialModal"
            >
                <div class="bg-white rounded-[28px] w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div>
                            <div class="text-[11px] font-bold text-subtext uppercase tracking-wider">
                                {{ editingMaterial ? 'Edit Materi' : 'Sumber Belajar Baru' }}
                            </div>
                            <h3 class="text-[17px] font-extrabold text-charcoal mt-0.5">
                                {{
                                    materiSourceType === 'editor'
                                        ? 'Halaman Teks / Catatan Materi'
                                        : materiSourceType === 'link'
                                            ? 'Tautan / URL Eksternal'
                                            : 'Unggah File Materi'
                                }}
                            </h3>
                            <p class="text-[11px] text-subtext mt-1">
                                {{ selectedMapel?.name }} &middot; Pertemuan {{ selectedMeeting?.number }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="closeMaterialModal"
                            class="w-8 h-8 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas cursor-pointer shrink-0"
                        >
                            <LmsIcon name="x" className="w-4 h-4" />
                        </button>
                    </div>

                    <div class="space-y-4">
                        <!-- Source Type Switcher (for new materials) -->
                        <div v-if="!editingMaterial" class="grid grid-cols-3 gap-1.5 bg-canvas p-1 rounded-2xl border border-[#ECEAE4]">
                            <button
                                type="button"
                                @click="materiSourceType = 'file'"
                                class="py-2 rounded-xl text-[11px] font-bold transition-all cursor-pointer"
                                :class="materiSourceType === 'file' ? 'bg-white text-charcoal shadow-2xs' : 'text-subtext hover:text-charcoal'"
                            >
                                📁 Upload File
                            </button>
                            <button
                                type="button"
                                @click="materiSourceType = 'editor'"
                                class="py-2 rounded-xl text-[11px] font-bold transition-all cursor-pointer"
                                :class="materiSourceType === 'editor' ? 'bg-white text-charcoal shadow-2xs' : 'text-subtext hover:text-charcoal'"
                            >
                                📝 Teks / Editor
                            </button>
                            <button
                                type="button"
                                @click="materiSourceType = 'link'"
                                class="py-2 rounded-xl text-[11px] font-bold transition-all cursor-pointer"
                                :class="materiSourceType === 'link' ? 'bg-white text-charcoal shadow-2xs' : 'text-subtext hover:text-charcoal'"
                            >
                                🔗 Tautan URL
                            </button>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Judul</label>
                            <input
                                v-model="materialForm.title"
                                type="text"
                                maxlength="150"
                                placeholder="Contoh: Modul Routing & Controller Laravel"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal placeholder:text-subtext/70 focus:outline-none focus:border-charcoal/50"
                            />
                            <p v-if="materialForm.errors.title" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                {{ materialForm.errors.title }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Deskripsi Singkat (Opsional)</label>
                            <textarea
                                v-model="materialForm.description"
                                rows="2"
                                maxlength="2000"
                                placeholder="Ringkasan singkat isi materi..."
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal placeholder:text-subtext/70 focus:outline-none focus:border-charcoal/50 resize-none"
                            ></textarea>
                        </div>

                        <!-- MODE 1: FILE UPLOAD -->
                        <template v-if="materiSourceType === 'file'">
                            <div v-if="!editingMaterial">
                                <label class="block text-xs font-extrabold text-charcoal mb-2">File Materi</label>
                                <label
                                    @dragover.prevent="isMaterialDropActive = true"
                                    @dragleave="isMaterialDropActive = false"
                                    @drop="handleMaterialDrop"
                                    class="flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-4 py-7 text-center cursor-pointer transition-all"
                                    :class="isMaterialDropActive ? 'border-charcoal bg-charcoal/5' : 'border-[#ECEAE4] bg-canvas/60 hover:border-charcoal/30'"
                                >
                                    <span class="w-10 h-10 rounded-full bg-white text-charcoal border border-[#ECEAE4] flex items-center justify-center">
                                        <LmsIcon name="upload" className="w-4 h-4" />
                                    </span>
                                    <span class="text-xs font-extrabold text-charcoal">
                                        {{ isMaterialDropActive ? 'Lepaskan file di sini' : 'Pilih atau seret file materi ke sini' }}
                                    </span>
                                    <span class="text-[10px] text-subtext">Bisa pilih beberapa file sekaligus</span>
                                    <input
                                        type="file"
                                        multiple
                                        :accept="materialAccept"
                                        class="hidden"
                                        @change="handleMaterialFiles"
                                    />
                                </label>
                                <p class="text-[10px] text-subtext mt-2">
                                    Maksimal {{ materialConfig.max_files }} file, {{ formatBytes((materialConfig.max_file_size_kb ?? 51200) * 1024) }} per file.
                                </p>
                                <p v-if="fileSelectionError" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                    {{ fileSelectionError }}
                                </p>
                                <p v-if="materialForm.errors.files" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                    {{ materialForm.errors.files }}
                                </p>
                                <p v-if="materialForm.errors.materi_source" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                    {{ materialForm.errors.materi_source }}
                                </p>

                                <div v-if="materialForm.files.length" class="mt-3 space-y-1.5">
                                    <div
                                        v-for="(file, index) in materialForm.files"
                                        :key="`${file.name}-${index}`"
                                        class="flex items-center gap-2 rounded-xl bg-white border border-[#ECEAE4] px-2.5 py-2"
                                    >
                                        <span class="w-8 h-8 rounded-lg bg-muted text-charcoal flex items-center justify-center shrink-0">
                                            <LmsIcon name="file" className="w-4 h-4" />
                                        </span>
                                        <div class="flex-1 min-w-0">
                                            <div class="text-[11px] font-bold text-charcoal truncate">{{ file.name }}</div>
                                            <div class="text-[10px] text-subtext">{{ formatBytes(file.size) }}</div>
                                        </div>
                                        <button
                                            type="button"
                                            @click="removeSelectedMaterialFile(index)"
                                            class="w-7 h-7 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas cursor-pointer shrink-0"
                                        >
                                            <LmsIcon name="x" className="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="rounded-2xl bg-canvas border border-[#ECEAE4] px-4 py-3 text-[11px] text-subtext">
                                Untuk menambah atau menghapus file lampiran, gunakan tombol pada kartu materi di halaman pertemuan.
                            </div>
                        </template>

                        <!-- MODE 2: TEXT / EDITOR -->
                        <div v-else-if="materiSourceType === 'editor'">
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Konten Teks Materi</label>
                            <LmsTinyMceEditor v-model="materialForm.content_html" height="240" placeholder="Tuliskan isi materi pembelajaran secara terstruktur..." />
                            <p v-if="materialForm.errors.materi_source" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                {{ materialForm.errors.materi_source }}
                            </p>
                        </div>

                        <!-- MODE 3: EXTERNAL LINK -->
                        <div v-else-if="materiSourceType === 'link'">
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Tautan URL Eksternal</label>
                            <input
                                v-model="materialForm.link_url"
                                type="url"
                                placeholder="https://docs.google.com/... atau https://github.com/..."
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                            />
                            <p v-if="materialForm.errors.link_url" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                {{ materialForm.errors.link_url }}
                            </p>
                            <p v-if="materialForm.errors.materi_source" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                {{ materialForm.errors.materi_source }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Jadwal Rilis ke Siswa (Opsional)</label>
                            <input
                                v-model="materialForm.available_from"
                                type="datetime-local"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                            />
                        </div>

                        <label class="flex items-center justify-between gap-3 bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 cursor-pointer">
                            <span>
                                <span class="block text-xs font-extrabold text-charcoal">Publikasikan ke siswa</span>
                                <span class="block text-[10px] text-subtext mt-0.5">Materi draft hanya terlihat oleh guru.</span>
                            </span>
                            <input v-model="materialForm.is_published" type="checkbox" class="w-4 h-4 rounded border-[#D7D4CD] text-charcoal focus:ring-charcoal" />
                        </label>

                        <div v-if="materialForm.progress" class="space-y-1">
                            <div class="flex items-center justify-between text-[10px] font-bold text-subtext">
                                <span>Mengunggah...</span>
                                <span>{{ materialForm.progress.percentage }}%</span>
                            </div>
                            <div class="w-full h-1.5 bg-muted rounded-full overflow-hidden">
                                <div class="h-full bg-charcoal rounded-full transition-all" :style="{ width: `${materialForm.progress.percentage}%` }"></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-2 mt-6">
                        <button
                            type="button"
                            @click="closeMaterialModal"
                            class="flex-1 py-3 rounded-2xl bg-muted text-charcoal text-sm font-bold hover:bg-canvas cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="submitMaterial"
                            :disabled="materialForm.processing"
                            class="flex-1 py-3 rounded-2xl bg-charcoal text-white text-sm font-bold hover:opacity-90 cursor-pointer disabled:opacity-60"
                        >
                            {{ materialForm.processing ? 'Menyimpan...' : (editingMaterial ? 'Simpan Perubahan' : 'Simpan Materi') }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- ============================================ -->
        <!-- CONFIRM MODAL                                -->
        <!-- ============================================ -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="confirmState.open"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-4"
                @click.self="closeConfirm"
            >
                <div class="bg-white rounded-[28px] w-full max-w-sm p-6 shadow-2xl">
                    <div class="w-11 h-11 rounded-full bg-[#FFEBEE] text-[#C62828] flex items-center justify-center mb-4">
                        <LmsIcon name="trash" className="w-5 h-5" />
                    </div>
                    <h3 class="text-[17px] font-extrabold text-charcoal">{{ confirmState.title }}</h3>
                    <p class="text-xs text-subtext mt-2 leading-relaxed">{{ confirmState.message }}</p>
                    <div class="flex gap-2 mt-6">
                        <button
                            type="button"
                            @click="closeConfirm"
                            class="flex-1 py-3 rounded-2xl bg-muted text-charcoal text-sm font-bold hover:bg-canvas cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="confirmAction"
                            class="flex-1 py-3 rounded-2xl bg-[#C62828] text-white text-sm font-bold hover:opacity-90 cursor-pointer"
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- ============================================ -->
        <!-- GRADING MODAL                                -->
        <!-- ============================================ -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isGradingOpen"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-4"
                @click.self="isGradingOpen = false"
            >
                <div class="bg-white rounded-[28px] w-full max-w-md p-6 shadow-2xl">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <div class="text-[11px] font-bold text-subtext uppercase tracking-wider">Beri / Edit Nilai</div>
                            <h3 class="text-[17px] font-extrabold text-charcoal mt-0.5">{{ gradingStudent?.name }}</h3>
                        </div>
                        <button
                            type="button"
                            @click="isGradingOpen = false"
                            class="w-8 h-8 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas cursor-pointer text-xs font-bold"
                        >
                            ✕
                        </button>
                    </div>

                    <div v-if="gradingStudent?.files?.length" class="space-y-2 mb-3">
                        <a
                            v-for="file in gradingStudent.files"
                            :key="file.id"
                            :href="file.download_url"
                            class="bg-canvas rounded-2xl p-3 border border-[#ECEAE4] flex items-center gap-2 hover:border-charcoal/30"
                        >
                            <span class="text-xs font-bold text-charcoal/60">📎</span>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-extrabold text-charcoal truncate">{{ file.original_name }}</div>
                                <div class="text-[10px] text-subtext">{{ gradingStudent?.submittedAt }}</div>
                            </div>
                            <span class="text-[10px] font-bold text-charcoal underline">Unduh</span>
                        </a>
                    </div>

                    <div v-if="gradingStudent?.link_url" class="bg-canvas rounded-2xl p-3 border border-[#ECEAE4] mb-3">
                        <a :href="gradingStudent.link_url" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-sky-dark underline break-all">
                            🔗 {{ gradingStudent.link_url }} ↗
                        </a>
                    </div>

                    <div class="mb-4">
                        <label class="block text-xs font-extrabold text-charcoal mb-2">Nilai (0 - 100)</label>
                        <div class="flex items-center gap-3">
                            <input
                                v-model="gradeForm.score"
                                type="number"
                                min="0"
                                max="100"
                                placeholder="0 - 100"
                                class="flex-1 bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-2xl font-extrabold text-charcoal text-center focus:outline-none focus:border-charcoal/50"
                            />
                            <div class="w-14 h-14 rounded-full bg-charcoal text-white flex items-center justify-center font-black text-lg shrink-0">
                                {{ gradeFromScore(gradeForm.score) }}
                            </div>
                        </div>
                        <p v-if="gradeForm.errors.score" class="text-[10px] font-semibold text-[#C62828] mt-1">
                            {{ gradeForm.errors.score }}
                        </p>
                    </div>

                    <div class="mb-5">
                        <label class="block text-xs font-extrabold text-charcoal mb-2">Umpan Balik / Catatan (Opsional)</label>
                        <textarea
                            v-model="gradeForm.feedback"
                            rows="3"
                            placeholder="Tuliskan catatan atau umpan balik untuk siswa..."
                            class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal placeholder:text-subtext/70 focus:outline-none focus:border-charcoal/50 resize-none"
                        ></textarea>
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="button"
                            @click="isGradingOpen = false"
                            class="flex-1 py-3 rounded-2xl bg-muted text-charcoal text-sm font-bold hover:bg-canvas cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="saveGrade"
                            :disabled="gradeForm.processing"
                            class="flex-1 py-3 rounded-2xl bg-charcoal text-white text-sm font-bold hover:opacity-90 cursor-pointer disabled:opacity-60"
                        >
                            {{ gradeForm.processing ? 'Menyimpan...' : 'Simpan Nilai' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- ============================================ -->
        <!-- ASSIGNMENT SETTINGS MODAL                    -->
        <!-- ============================================ -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isAssignmentModalOpen"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-4"
                @click.self="isAssignmentModalOpen = false"
            >
                <div class="bg-white rounded-[28px] w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div>
                            <div class="text-[11px] font-bold text-subtext uppercase tracking-wider">
                                Kelola Tugas Pertemuan
                            </div>
                            <h3 class="text-[17px] font-extrabold text-charcoal mt-0.5">
                                Pengaturan Tugas &amp; Batas Waktu
                            </h3>
                            <p class="text-[11px] text-subtext mt-1">
                                Pertemuan {{ selectedMeeting?.number }} &middot; {{ selectedMapel?.name }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="isAssignmentModalOpen = false"
                            class="w-8 h-8 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas cursor-pointer shrink-0"
                        >
                            <LmsIcon name="x" className="w-4 h-4" />
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Judul Tugas</label>
                            <input
                                v-model="assignmentForm.title"
                                type="text"
                                placeholder="Contoh: Tugas Praktik 01 - Pembuatan Controller"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                            />
                            <p v-if="assignmentForm.errors.title" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                {{ assignmentForm.errors.title }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Instruksi Tugas</label>
                            <LmsTinyMceEditor v-model="assignmentForm.instructions_html" height="220" placeholder="Tuliskan petunjuk pengerjaan tugas secara rinci..." />
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Lampiran File Soal (Opsional)</label>
                            <input
                                type="file"
                                multiple
                                @change="handleAssignmentFiles"
                                class="w-full text-xs text-charcoal file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-charcoal file:text-white hover:file:opacity-90"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Tautan Referensi Tugas (Opsional)</label>
                            <input
                                v-model="assignmentForm.attachment_link_url"
                                type="url"
                                placeholder="https://..."
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Format Pengumpulan Siswa</label>
                            <div class="grid grid-cols-3 gap-2 bg-canvas p-1 rounded-2xl border border-[#ECEAE4]">
                                <button
                                    type="button"
                                    @click="assignmentForm.submission_mode = 'file'"
                                    class="py-2.5 rounded-xl text-xs font-bold transition-all flex flex-col items-center justify-center gap-1 cursor-pointer"
                                    :class="assignmentForm.submission_mode === 'file' ? 'bg-white text-charcoal shadow-xs' : 'text-subtext hover:text-charcoal'"
                                >
                                    <span>📁 Berkas Saja</span>
                                    <span class="text-[9px] font-medium opacity-70">Wajib upload file</span>
                                </button>
                                <button
                                    type="button"
                                    @click="assignmentForm.submission_mode = 'link'"
                                    class="py-2.5 rounded-xl text-xs font-bold transition-all flex flex-col items-center justify-center gap-1 cursor-pointer"
                                    :class="assignmentForm.submission_mode === 'link' ? 'bg-white text-charcoal shadow-xs' : 'text-subtext hover:text-charcoal'"
                                >
                                    <span>🔗 Tautan Saja</span>
                                    <span class="text-[9px] font-medium opacity-70">Wajib input link</span>
                                </button>
                                <button
                                    type="button"
                                    @click="assignmentForm.submission_mode = 'both'"
                                    class="py-2.5 rounded-xl text-xs font-bold transition-all flex flex-col items-center justify-center gap-1 cursor-pointer"
                                    :class="assignmentForm.submission_mode === 'both' ? 'bg-white text-charcoal shadow-xs' : 'text-subtext hover:text-charcoal'"
                                >
                                    <span>📂 Fleksibel</span>
                                    <span class="text-[9px] font-medium opacity-70">File atau Link</span>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-extrabold text-charcoal mb-2">Buka Akses Tugas</label>
                                <input
                                    v-model="assignmentForm.available_from"
                                    type="datetime-local"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold text-charcoal mb-2">Batas Tenggat (Deadline)</label>
                                <input
                                    v-model="assignmentForm.submission_due_at"
                                    type="datetime-local"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                                />
                            </div>
                        </div>

                        <div class="space-y-2 pt-1">
                            <label class="flex items-center justify-between gap-3 bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 cursor-pointer">
                                <div>
                                    <span class="block text-xs font-extrabold text-charcoal">Izinkan Pengumpulan Terlambat</span>
                                    <span class="block text-[10px] text-subtext mt-0.5">Siswa tetap dapat mengirim setelah deadline dengan status "Terlambat".</span>
                                </div>
                                <input v-model="assignmentForm.allow_late_submission" type="checkbox" class="w-4 h-4 rounded border-[#D7D4CD] text-charcoal focus:ring-charcoal" />
                            </label>

                            <label class="flex items-center justify-between gap-3 bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 cursor-pointer">
                                <div>
                                    <span class="block text-xs font-extrabold text-charcoal">Izinkan Revisi Jawaban</span>
                                    <span class="block text-[10px] text-subtext mt-0.5">Siswa dapat mengunggah ulang tugas sebelum dinilai guru.</span>
                                </div>
                                <input v-model="assignmentForm.allow_revision" type="checkbox" class="w-4 h-4 rounded border-[#D7D4CD] text-charcoal focus:ring-charcoal" />
                            </label>

                            <label class="flex items-center justify-between gap-3 bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 cursor-pointer">
                                <div>
                                    <span class="block text-xs font-extrabold text-charcoal">Publikasikan Tugas ke Siswa</span>
                                    <span class="block text-[10px] text-subtext mt-0.5">Jika nonaktif, tugas hanya terlihat di sisi guru.</span>
                                </div>
                                <input v-model="assignmentForm.is_published" type="checkbox" class="w-4 h-4 rounded border-[#D7D4CD] text-charcoal focus:ring-charcoal" />
                            </label>
                        </div>
                    </div>

                    <div class="flex gap-2 mt-6">
                        <button
                            type="button"
                            @click="isAssignmentModalOpen = false"
                            class="flex-1 py-3 rounded-2xl bg-muted text-charcoal text-sm font-bold hover:bg-canvas cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="submitAssignment"
                            :disabled="assignmentForm.processing"
                            class="flex-1 py-3 rounded-2xl bg-charcoal text-white text-sm font-bold hover:opacity-90 cursor-pointer disabled:opacity-60"
                        >
                            {{ assignmentForm.processing ? 'Menyimpan...' : 'Simpan Tugas' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- ============================================ -->
        <!-- VIDEO SETTINGS MODAL                         -->
        <!-- ============================================ -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isVideoModalOpen"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-4"
                @click.self="isVideoModalOpen = false"
            >
                <div class="bg-white rounded-[28px] w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div>
                            <div class="text-[11px] font-bold text-subtext uppercase tracking-wider">
                                Materi Video Pembelajaran
                            </div>
                            <h3 class="text-[17px] font-extrabold text-charcoal mt-0.5">
                                {{ editingVideo ? 'Ubah Video Pembelajaran' : 'Tambah Video Pembelajaran' }}
                            </h3>
                            <p class="text-[11px] text-subtext mt-1">
                                Mendukung YouTube, TikTok, Instagram Reels, Google Drive, &amp; MP4
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="isVideoModalOpen = false"
                            class="w-8 h-8 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas cursor-pointer shrink-0"
                        >
                            <LmsIcon name="x" className="w-4 h-4" />
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Judul Video</label>
                            <input
                                v-model="videoForm.title"
                                type="text"
                                placeholder="Contoh: Tutorial Praktik Routing & Controller"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                            />
                            <p v-if="videoForm.errors.title" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                {{ videoForm.errors.title }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Tautan URL Video</label>
                            <input
                                v-model="videoForm.url"
                                type="url"
                                placeholder="https://www.youtube.com/watch?v=... atau link TikTok / IG"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                            />
                            <p v-if="videoForm.errors.url" class="text-[10px] font-semibold text-[#C62828] mt-1">
                                {{ videoForm.errors.url }}
                            </p>
                        </div>

                        <div v-if="videoForm.url" class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-subtext">Pratinjau Pemutar Video:</label>
                            <LmsVideoEmbed :url="videoForm.url" :title="videoForm.title || 'Pratinjau Video'" />
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-charcoal mb-2">Jadwal Akses Video Siswa (Opsional)</label>
                            <input
                                v-model="videoForm.available_from"
                                type="datetime-local"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                            />
                        </div>

                        <label class="flex items-center justify-between gap-3 bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 cursor-pointer">
                            <span>
                                <span class="block text-xs font-extrabold text-charcoal">Publikasikan video ke siswa</span>
                                <span class="block text-[10px] text-subtext mt-0.5">Video draft hanya terlihat oleh guru.</span>
                            </span>
                            <input v-model="videoForm.is_published" type="checkbox" class="w-4 h-4 rounded border-[#D7D4CD] text-charcoal focus:ring-charcoal" />
                        </label>
                    </div>

                    <div class="flex gap-2 mt-6">
                        <button
                            type="button"
                            @click="isVideoModalOpen = false"
                            class="flex-1 py-3 rounded-2xl bg-muted text-charcoal text-sm font-bold hover:bg-canvas cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="submitVideo"
                            :disabled="videoForm.processing"
                            class="flex-1 py-3 rounded-2xl bg-charcoal text-white text-sm font-bold hover:opacity-90 cursor-pointer disabled:opacity-60"
                        >
                            {{ videoForm.processing ? 'Menyimpan...' : 'Simpan Video' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
input[type='number']::-webkit-inner-spin-button,
input[type='number']::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
input[type='number'] {
    -moz-appearance: textfield;
}
</style>
