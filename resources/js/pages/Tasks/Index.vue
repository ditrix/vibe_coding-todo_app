<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import tasksRoutes from '@/routes/tasks';
import type { Task } from '@/types';

const props = defineProps<{
    tasks: Task[];
    statusOptions: Task['status'][];
}>();

const statusLabels: Record<Task['status'], string> = {
    pending: 'Текущая',
    completed: 'Выполнена',
    snoozed: 'Отложена',
};

const statusAccentClasses: Record<Task['status'], string> = {
    pending: 'bg-[#e5f1ff] text-[#0a84ff] dark:bg-[#0a84ff1a] dark:text-[#7db6ff]',
    completed: 'bg-[#d6f9d8] text-[#1c7c3c] dark:bg-[#1f6f401a] dark:text-[#7de59b]',
    snoozed: 'bg-[#fdeacc] text-[#b86b00] dark:bg-[#b86b001a] dark:text-[#ffd9a1]',
};

const statusOptions = computed<Array<{ value: Task['status']; label: string }>>(() =>
    props.statusOptions.map((status) => ({
        value: status,
        label: statusLabels[status],
    })),
);

const localTasks = ref<Task[]>([...props.tasks]);

watch(
    () => props.tasks,
    (tasks) => {
        localTasks.value = [...tasks];
        isOrderDirty.value = false;
    },
    { deep: true },
);

const createForm = useForm({
    title: '',
    notes: '',
    status: 'pending' as Task['status'],
});

const titleInput = ref<HTMLInputElement | null>(null);

const submitNewTask = (): void => {
    if (!createForm.title.trim()) {
        createForm.setError('title', 'Введите название задачи');
        titleInput.value?.focus();
        return;
    }

    createForm
        .transform((data) => ({
            ...data,
            notes: data.notes?.trim() ? data.notes : null,
        }))
        .post(tasksRoutes.store().url, {
            preserveScroll: true,
            onSuccess: () => {
                createForm.reset();
                createForm.status = 'pending';
                createForm.clearErrors();
                titleInput.value?.focus();
            },
        });
};

const editModal = reactive({
    open: false,
    taskId: null as number | null,
});

const editForm = useForm({
    title: '',
    notes: '',
    status: 'pending' as Task['status'],
});

const openEdit = (task: Task): void => {
    editModal.open = true;
    editModal.taskId = task.id;
    editForm.defaults({
        title: task.title,
        notes: task.notes ?? '',
        status: task.status,
    });
    editForm.reset();
    editForm.clearErrors();
};

const closeEdit = (): void => {
    editModal.open = false;
    editModal.taskId = null;
    editForm.reset();
    editForm.clearErrors();
};

const saveEdit = (): void => {
    if (!editModal.taskId) {
        return;
    }

    editForm
        .transform((data) => ({
            ...data,
            notes: data.notes?.trim() ? data.notes : null,
        }))
        .patch(tasksRoutes.update(editModal.taskId).url, {
            preserveScroll: true,
            onSuccess: () => {
                closeEdit();
            },
        });
};

const toggleCompletion = (task: Task): void => {
    const nextStatus: Task['status'] = task.status === 'completed' ? 'pending' : 'completed';

    router.patch(
        tasksRoutes.update(task.id).url,
        { status: nextStatus },
        { preserveScroll: true },
    );
};

const toggleSnoozed = (task: Task): void => {
    const nextStatus: Task['status'] = task.status === 'snoozed' ? 'pending' : 'snoozed';

    router.patch(
        tasksRoutes.update(task.id).url,
        { status: nextStatus },
        { preserveScroll: true },
    );
};

const removeTask = (task: Task): void => {
    router.delete(tasksRoutes.destroy(task.id).url, {
        preserveScroll: true,
    });
};

const draggedTaskId = ref<number | null>(null);
const isOrderDirty = ref(false);
const isSubmittingOrder = ref(false);

const onDragStart = (taskId: number, event: DragEvent): void => {
    if (localTasks.value.length <= 1) {
        event.preventDefault();
        return;
    }

    draggedTaskId.value = taskId;
    event.dataTransfer?.setData('text/plain', String(taskId));
    event.dataTransfer?.setDragImage?.((event.currentTarget as HTMLElement) ?? document.body, 40, 20);
};

const onDragEnter = (taskId: number): void => {
    if (draggedTaskId.value === null || draggedTaskId.value === taskId) {
        return;
    }

    const tasks = [...localTasks.value];
    const fromIndex = tasks.findIndex((task) => task.id === draggedTaskId.value);
    const toIndex = tasks.findIndex((task) => task.id === taskId);

    if (fromIndex === -1 || toIndex === -1) {
        return;
    }

    const [moved] = tasks.splice(fromIndex, 1);
    tasks.splice(toIndex, 0, moved);

    localTasks.value = tasks;
    isOrderDirty.value = true;
};

const resetDragState = (): void => {
    draggedTaskId.value = null;
};

const persistOrder = (): void => {
    if (!isOrderDirty.value || isSubmittingOrder.value) {
        resetDragState();
        return;
    }

    isSubmittingOrder.value = true;

    const order = localTasks.value.map((task) => task.id);

    router.patch(
        tasksRoutes.reorder().url,
        { order },
        {
            preserveScroll: true,
            onError: () => {
                localTasks.value = [...props.tasks];
            },
            onFinish: () => {
                isSubmittingOrder.value = false;
                isOrderDirty.value = false;
                resetDragState();
            },
        },
    );
};

const isDragging = (taskId: number): boolean => draggedTaskId.value === taskId;

const totalTasks = computed(() => localTasks.value.length);
const completedTasks = computed(
    () => localTasks.value.filter((task) => task.status === 'completed').length,
);
</script>

<template>
    <Head title="Мои задачи" />

    <div class="relative min-h-screen bg-[#f2f2f7] text-[#1c1c1e] transition-colors duration-300 dark:bg-[#000000] dark:text-[#f2f2f7]">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[360px] rounded-b-[100px] bg-gradient-to-b from-[#dbe8ff] via-[#f2f2f7] to-transparent dark:from-[#1b1b1f] dark:via-[#050505]" />

        <div class="relative mx-auto flex w-full max-w-3xl flex-col gap-8 px-6 pb-24 pt-16 sm:px-8">
            <header class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm uppercase tracking-[0.35em] text-[#6e6e73] dark:text-[#8e8e93]">фокус</p>
                    <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">Мои задачи</h1>
                </div>
                <div class="flex items-center gap-3 text-sm text-[#6e6e73] dark:text-[#8e8e93]">
                    <span class="flex items-center gap-1 rounded-full bg-white/70 px-3 py-1 font-medium shadow-sm shadow-black/5 backdrop-blur dark:bg-white/10">
                        <span class="h-2 w-2 rounded-full bg-[#0a84ff]" />
                        {{ totalTasks }} всего
                    </span>
                    <span class="flex items-center gap-1 rounded-full bg-white/70 px-3 py-1 font-medium shadow-sm shadow-black/5 backdrop-blur dark:bg-white/10">
                        <span class="h-2 w-2 rounded-full bg-[#34c759]" />
                        {{ completedTasks }} выполнено
                    </span>
                </div>
            </header>

            <section class="rounded-3xl bg-white/80 p-6 shadow-[0_20px_45px_-30px_rgba(0,0,0,0.45)] backdrop-blur-lg ring-1 ring-white/60 dark:bg-white/5 dark:ring-white/10">
                <form class="space-y-5" @submit.prevent="submitNewTask">
                    <div class="space-y-2">
                        <label
                            class="text-xs font-semibold uppercase tracking-[0.2em] text-[#6e6e73] dark:text-[#8e8e93]"
                            for="task-title"
                        >
                            Название
                        </label>
                        <input
                            id="task-title"
                            ref="titleInput"
                            v-model="createForm.title"
                            type="text"
                            placeholder="Например, записаться к стоматологу"
                            class="w-full rounded-2xl border border-transparent bg-white/80 px-4 py-3 text-base font-medium text-[#1c1c1e] shadow-inner shadow-black/5 transition focus:border-[#0a84ff] focus:ring-4 focus:ring-[#0a84ff33] dark:bg-white/10 dark:text-white dark:focus:border-[#0a84ff] dark:focus:ring-[#0a84ff33]"
                        />
                        <p v-if="createForm.errors.title" class="text-sm text-[#ff453a]">
                            {{ createForm.errors.title }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase tracking-[0.2em] text-[#6e6e73] dark:text-[#8e8e93]" for="task-notes">
                            Заметка
                        </label>
                        <textarea
                            id="task-notes"
                            v-model="createForm.notes"
                            rows="3"
                            placeholder="Добавьте подробности или ссылку"
                            class="w-full resize-none rounded-2xl border border-transparent bg-white/80 px-4 py-3 text-base text-[#1c1c1e] shadow-inner shadow-black/5 transition focus:border-[#0a84ff] focus:ring-4 focus:ring-[#0a84ff33] dark:bg-white/10 dark:text-white dark:focus:border-[#0a84ff] dark:focus:ring-[#0a84ff33]"
                        />
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex flex-1 items-center justify-start gap-2 text-sm">
                            <span class="text-xs uppercase tracking-[0.2em] text-[#6e6e73] dark:text-[#8e8e93]">Статус</span>
                            <div class="flex gap-1 rounded-full bg-[#ececf1] p-1 text-xs font-medium text-[#3a3a3c] shadow-inner shadow-black/5 dark:bg-white/15 dark:text-[#f2f2f7]">
                                <button
                                    v-for="option in statusOptions"
                                    :key="option.value"
                                    type="button"
                                    class="rounded-full px-3 py-1.5 transition"
                                    :class="createForm.status === option.value ? 'bg-white text-[#0a84ff] shadow-sm shadow-black/10 dark:bg-white/90 dark:text-[#0a84ff]' : 'opacity-70 hover:opacity-100'"
                                    @click="createForm.status = option.value"
                                >
                                    {{ option.label }}
                                </button>
                            </div>
                        </div>
                        <button
                            type="submit"
                            class="flex items-center gap-2 rounded-full bg-[#0a84ff] px-5 py-2 text-sm font-semibold text-white shadow-lg shadow-[#0a84ff]/30 transition hover:bg-[#086ed8] disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="createForm.processing"
                        >
                            <span class="h-2 w-2 rounded-full bg-white/70" />
                            Добавить
                        </button>
                    </div>
                </form>
            </section>

            <section>
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-[0.25em] text-[#6e6e73] dark:text-[#8e8e93]">
                    Список
                </h2>

                <div
                    v-if="!localTasks.length"
                    class="flex flex-col items-center justify-center gap-4 rounded-3xl border border-dashed border-[#d1d1d6] bg-white/60 p-12 text-center text-[#6e6e73] backdrop-blur-lg dark:border-white/15 dark:bg-white/5 dark:text-[#8e8e93]"
                >
                    <span class="rounded-full bg-[#0a84ff1a] px-4 py-1 text-xs font-semibold uppercase tracking-[0.3em] text-[#0a84ff] dark:bg-[#0a84ff1a] dark:text-[#7db6ff]">
                        Нет задач
                    </span>
                    <p class="max-w-sm text-base font-medium">
                        Добавьте своё первое дело — всё выглядит лучше, когда находится под контролем.
                    </p>
                </div>

                <div
                    v-else
                    class="space-y-3"
                    @dragover.prevent
                    @drop.prevent="persistOrder"
                    @dragend="persistOrder"
                >
                    <article
                        v-for="task in localTasks"
                        :key="task.id"
                        class="group relative flex flex-col gap-3 rounded-3xl bg-white/90 px-5 pb-5 pt-4 shadow-[0_25px_60px_-35px_rgba(0,0,0,0.5)] backdrop-blur-lg transition-all duration-200 dark:bg-white/10 dark:shadow-[0_25px_60px_-40px_rgba(0,0,0,0.9)]"
                        :class="[
                            isDragging(task.id)
                                ? 'scale-[0.98] opacity-70 ring-2 ring-[#0a84ff]/40'
                                : 'hover:-translate-y-0.5 hover:shadow-[0_40px_90px_-45px_rgba(0,0,0,0.55)]',
                        ]"
                        :draggable="localTasks.length > 1"
                        @dragstart="onDragStart(task.id, $event)"
                        @dragenter.prevent="onDragEnter(task.id)"
                        @dragover.prevent
                        @dragend="persistOrder"
                    >
                        <div class="flex items-start justify-between gap-4">
                            <button
                                type="button"
                                class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full border border-transparent bg-white text-[#0a84ff] shadow-md shadow-[#0a84ff]/15 transition hover:bg-[#0a84ff] hover:text-white dark:bg-white/10 dark:text-[#7db6ff] dark:hover:bg-[#0a84ff] dark:hover:text-white"
                                @click="toggleCompletion(task)"
                            >
                                <svg
                                    v-if="task.status === 'completed'"
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <svg
                                    v-else
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <circle cx="12" cy="12" r="7" stroke-width="2" />
                                </svg>
                            </button>

                            <div class="flex grow flex-col gap-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3
                                        class="text-lg font-semibold leading-tight"
                                        :class="task.status === 'completed' ? 'text-[#6e6e73] line-through opacity-70' : ''"
                                    >
                                        {{ task.title }}
                                    </h3>
                                    <span
                                        class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="statusAccentClasses[task.status]"
                                    >
                                        <span class="h-2 w-2 rounded-full bg-current/70"></span>
                                        {{ statusLabels[task.status] }}
                                    </span>
                                </div>
                                <p v-if="task.notes" class="text-sm text-[#6e6e73] dark:text-[#b0b0b5]">
                                    {{ task.notes }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-2 opacity-0 transition group-hover:opacity-100">
                                <button
                                    type="button"
                                    class="rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-[#0a84ff] shadow-sm shadow-black/10 transition hover:bg-[#0a84ff] hover:text-white dark:bg-white/15 dark:text-[#7db6ff] dark:hover:bg-[#0a84ff] dark:hover:text-white"
                                    @click="toggleSnoozed(task)"
                                >
                                    {{ task.status === 'snoozed' ? 'Вернуть' : 'Отложить' }}
                                </button>
                                <button
                                    type="button"
                                    class="rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-[#6e6e73] shadow-sm shadow-black/10 transition hover:bg-[#0a84ff] hover:text-white dark:bg-white/15 dark:text-[#8e8e93] dark:hover:bg-[#0a84ff] dark:hover:text-white"
                                    @click="openEdit(task)"
                                >
                                    Изменить
                                </button>
                                <button
                                    type="button"
                                    class="rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-[#ff3b30] shadow-sm shadow-black/10 transition hover:bg-[#ff3b30] hover:text-white dark:bg-white/15 dark:text-[#ff453a] dark:hover:bg-[#ff453a]"
                                    @click="removeTask(task)"
                                >
                                    Удалить
                                </button>
                            </div>
                        </div>

                        <p class="text-xs uppercase tracking-[0.35em] text-[#d1d1d6] dark:text-[#3a3a3c]">
                            Перетащите карточку, чтобы изменить порядок
                        </p>
                    </article>
                </div>
            </section>
        </div>

        <transition name="fade">
            <div
                v-if="editModal.open"
                class="fixed inset-0 z-40 flex items-end justify-center bg-black/30 backdrop-blur-sm sm:items-center"
                @click.self="closeEdit"
            >
                <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl shadow-black/30 dark:bg-[#121212]">
                    <h3 class="text-lg font-semibold text-[#1c1c1e] dark:text-[#f2f2f7]">Редактирование</h3>

                    <form class="mt-4 space-y-4" @submit.prevent="saveEdit">
                        <div class="space-y-2">
                            <label class="text-xs uppercase tracking-[0.2em] text-[#6e6e73] dark:text-[#8e8e93]" for="edit-title">
                                Название
                            </label>
                            <input
                                id="edit-title"
                                v-model="editForm.title"
                                type="text"
                                class="w-full rounded-2xl border border-transparent bg-[#f2f2f7] px-4 py-3 text-base font-medium text-[#1c1c1e] shadow-inner shadow-black/10 focus:border-[#0a84ff] focus:outline-none focus:ring-4 focus:ring-[#0a84ff33] dark:bg-white/10 dark:text-white dark:focus:border-[#0a84ff]"
                            />
                        </div>

                        <div class="space-y-2">
                            <label class="text-xs uppercase tracking-[0.2em] text-[#6e6e73] dark:text-[#8e8e93]" for="edit-notes">
                                Заметка
                            </label>
                            <textarea
                                id="edit-notes"
                                v-model="editForm.notes"
                                rows="3"
                                class="w-full resize-none rounded-2xl border border-transparent bg-[#f2f2f7] px-4 py-3 text-base text-[#1c1c1e] shadow-inner shadow-black/10 focus:border-[#0a84ff] focus:outline-none focus:ring-4 focus:ring-[#0a84ff33] dark:bg-white/10 dark:text-white dark:focus:border-[#0a84ff]"
                            />
                        </div>

                        <div class="flex items-center justify-between">
                            <div class="flex gap-1 rounded-full bg-[#ececf1] p-1 text-xs font-medium text-[#3a3a3c] shadow-inner shadow-black/5 dark:bg-white/15 dark:text-[#f2f2f7]">
                                <button
                                    v-for="option in statusOptions"
                                    :key="`edit-${option.value}`"
                                    type="button"
                                    class="rounded-full px-3 py-1.5 transition"
                                    :class="editForm.status === option.value ? 'bg-white text-[#0a84ff] shadow-sm shadow-black/10 dark:bg-white/90 dark:text-[#0a84ff]' : 'opacity-70 hover:opacity-100'"
                                    @click="editForm.status = option.value"
                                >
                                    {{ option.label }}
                                </button>
                            </div>

                            <div class="flex gap-2">
                                <button
                                    type="button"
                                    class="rounded-full bg-[#f2f2f7] px-4 py-2 text-sm font-semibold text-[#6e6e73] shadow-sm shadow-black/10 transition hover:bg-[#e5e5ea] dark:bg-white/10 dark:text-[#8e8e93] dark:hover:bg-white/20"
                                    @click="closeEdit"
                                >
                                    Отмена
                                </button>
                                <button
                                    type="submit"
                                    class="rounded-full bg-[#0a84ff] px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-[#0a84ff]/30 transition hover:bg-[#086ed8] disabled:cursor-not-allowed disabled:opacity-60"
                                    :disabled="editForm.processing"
                                >
                                    Сохранить
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>

