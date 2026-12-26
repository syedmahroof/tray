<script setup lang="ts">
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Building,
    CalendarDays,
    ClipboardList,
    EllipsisVertical,
    FileText,
    HardHat,
    IdCard,
    Pencil,
    Plus,
    Trash2,
    User,
    UserRound,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Combobox from '@/components/Combobox.vue';
import CompanyField from '@/components/CompanyField.vue';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import FilterSelect from '@/components/filters/FilterSelect.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    destroy,
    index,
    status as updateStatus,
    store,
    update,
} from '@/routes/tasks';
import type { NamedOption, Task, TaskLinkKind, TaskStatus } from '@/types';

const props = defineProps<{
    tasks: Task[];
    doneLimit: number;
    /** The records of each kind the user may pick; loads after the board. */
    linkOptions?: Partial<Record<TaskLinkKind, NamedOption[]>>;
    users: NamedOption[];
    filters: { assigned_to?: string | number | null };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tasks', href: index() }] },
});

const permissions = computed(() => usePage().props.auth.permissions);
const canUpdate = computed(() => permissions.value.includes('tasks.update'));
const canDelete = computed(() => permissions.value.includes('tasks.delete'));

const statuses: { status: TaskStatus; label: string; color: string }[] = [
    { status: 'todo', label: 'To do', color: '#3b82f6' },
    { status: 'in_progress', label: 'In progress', color: '#f59e0b' },
    { status: 'done', label: 'Done', color: '#10b981' },
];

const columns = computed(() =>
    statuses.map((column) => ({
        ...column,
        tasks: props.tasks.filter((task) => task.status === column.status),
    })),
);

const toOptions = (items: NamedOption[]) =>
    items.map((item) => ({ value: String(item.id), label: item.name }));

const userOptions = computed(() => toOptions(props.users));

const assigneeFilter = ref(
    props.filters.assigned_to ? String(props.filters.assigned_to) : 'all',
);

const applyFilter = () =>
    router.get(
        index.url(),
        {
            assigned_to:
                assigneeFilter.value !== 'all'
                    ? assigneeFilter.value
                    : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );

const draggedTask = ref<Task | null>(null);
const dragOverStatus = ref<TaskStatus | null>(null);

const onDragEnd = () => {
    draggedTask.value = null;
    dragOverStatus.value = null;
};

const moveTask = (task: Task, status: TaskStatus) => {
    if (task.status === status) {
        return;
    }

    router
        .optimistic<{ tasks: Task[] }>((page) => ({
            tasks: page.tasks.map((item) =>
                item.id === task.id ? { ...item, status } : item,
            ),
        }))
        .patch(
            updateStatus.url(task.id),
            { status },
            {
                preserveScroll: true,
                preserveState: true,
                only: ['tasks', 'taskAlerts'],
            },
        );
};

const onDrop = (status: TaskStatus) => {
    if (draggedTask.value) {
        moveTask(draggedTask.value, status);
    }

    onDragEnd();
};

const formOpen = ref(false);
const editing = ref<Task | null>(null);
const linkIds = ref<Partial<Record<TaskLinkKind, string>>>({});
const assignedTo = ref<string | undefined>();

const openForm = (task: Task | null = null) => {
    editing.value = task;
    linkIds.value = Object.fromEntries(
        task?.links.map((link) => [link.kind, String(link.id)]) ?? [],
    );
    assignedTo.value = task?.assigned_to ? String(task.assigned_to) : undefined;
    formOpen.value = true;
};

const linkKinds: Record<
    TaskLinkKind,
    { label: string; icon: typeof UserRound; color: string }
> = {
    customer: { label: 'Customer', icon: UserRound, color: '#65a30d' },
    contact: { label: 'Contact', icon: IdCard, color: '#2563eb' },
    builder: { label: 'Builder', icon: HardHat, color: '#ea580c' },
    project: { label: 'Project', icon: Building, color: '#4f46e5' },
    enquiry: { label: 'Enquiry', icon: ClipboardList, color: '#d97706' },
    quotation: { label: 'Quotation', icon: FileText, color: '#4f46e5' },
};

/**
 * A picker for each kind. The task's own record is always offered, even when
 * it is in a branch whose records are not listed, so saving never drops it.
 */
const linkFields = computed(() =>
    (Object.keys(linkKinds) as TaskLinkKind[]).map((kind) => {
        const listed = props.linkOptions?.[kind] ?? [];
        const current = editing.value?.links.find((link) => link.kind === kind);

        return {
            kind,
            label: linkKinds[kind].label,
            options: toOptions(
                current && !listed.some(({ id }) => id === current.id)
                    ? [current, ...listed]
                    : listed,
            ),
        };
    }),
);

const pendingDelete = ref<Task | null>(null);
const deleteOpen = computed({
    get: () => pendingDelete.value !== null,
    set: (value) => {
        if (!value) {
            pendingDelete.value = null;
        }
    },
});

const parseDate = (date: string) => new Date(`${date}T00:00:00`);

const formatDate = (date: string) =>
    parseDate(date).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

const isOverdue = (task: Task) =>
    task.status !== 'done' &&
    task.due_date !== null &&
    parseDate(task.due_date) < new Date(new Date().setHours(0, 0, 0, 0));
</script>

<template>
    <div class="flex flex-col space-y-6">
        <Head title="Tasks" />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Tasks"
                description="Give work to your team and drag a card as it moves along"
            />

            <div class="flex flex-wrap items-center gap-2">
                <FilterSelect
                    v-model="assigneeFilter"
                    :options="userOptions"
                    all-label="Everyone"
                    class="w-48"
                    aria-label="Assigned to"
                    @change="applyFilter"
                />
                <Button
                    v-if="permissions.includes('tasks.create')"
                    data-test="new-task"
                    @click="openForm()"
                >
                    <Plus /> New task
                </Button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div
                v-for="column in columns"
                :key="column.status"
                class="flex min-w-0 flex-col gap-3 rounded-lg border bg-muted/30 p-3 transition-colors"
                :class="
                    dragOverStatus === column.status
                        ? 'border-primary bg-muted/60'
                        : ''
                "
                :data-test="`task-column-${column.status}`"
                @dragover.prevent="dragOverStatus = column.status"
                @dragleave="dragOverStatus = null"
                @drop.prevent="onDrop(column.status)"
            >
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-2">
                        <span
                            class="size-2 rounded-full"
                            :style="{ backgroundColor: column.color }"
                        />
                        <span class="text-sm font-medium">{{
                            column.label
                        }}</span>
                    </div>
                    <Badge variant="secondary">{{ column.tasks.length }}</Badge>
                </div>

                <div class="flex min-h-16 flex-col gap-2">
                    <Card
                        v-for="task in column.tasks"
                        :key="task.id"
                        :draggable="canUpdate"
                        class="gap-2 py-3"
                        :class="
                            canUpdate
                                ? 'cursor-grab active:cursor-grabbing'
                                : ''
                        "
                        :data-test="`task-card-${task.id}`"
                        @dragstart="draggedTask = task"
                        @dragend="onDragEnd"
                    >
                        <CardContent class="space-y-2 px-3">
                            <div class="flex items-start justify-between gap-2">
                                <p
                                    class="min-w-0 text-sm font-medium break-words"
                                >
                                    {{ task.title }}
                                </p>
                                <DropdownMenu v-if="canUpdate || canDelete">
                                    <DropdownMenuTrigger as-child>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="-mt-1 -mr-1 size-7 shrink-0"
                                            :aria-label="`Actions for ${task.title}`"
                                            :data-test="`task-menu-${task.id}`"
                                        >
                                            <EllipsisVertical />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <template v-if="canUpdate">
                                            <DropdownMenuItem
                                                v-for="target in statuses.filter(
                                                    ({ status }) =>
                                                        status !== task.status,
                                                )"
                                                :key="target.status"
                                                @select="
                                                    moveTask(
                                                        task,
                                                        target.status,
                                                    )
                                                "
                                            >
                                                <span
                                                    class="mx-1 size-2 rounded-full"
                                                    :style="{
                                                        backgroundColor:
                                                            target.color,
                                                    }"
                                                />
                                                Move to {{ target.label }}
                                            </DropdownMenuItem>
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem
                                                @select="openForm(task)"
                                            >
                                                <Pencil /> Edit
                                            </DropdownMenuItem>
                                        </template>
                                        <DropdownMenuItem
                                            v-if="canDelete"
                                            variant="destructive"
                                            @select="pendingDelete = task"
                                        >
                                            <Trash2 /> Delete
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>

                            <p
                                v-if="task.description"
                                class="line-clamp-3 text-xs break-words whitespace-pre-wrap text-muted-foreground"
                            >
                                {{ task.description }}
                            </p>

                            <ul v-if="task.links.length" class="space-y-1">
                                <li
                                    v-for="link in task.links"
                                    :key="link.kind"
                                    class="flex items-center gap-1.5 text-xs"
                                    :title="linkKinds[link.kind].label"
                                >
                                    <component
                                        :is="linkKinds[link.kind].icon"
                                        class="size-3.5 shrink-0"
                                        :style="{
                                            color: linkKinds[link.kind].color,
                                        }"
                                        :aria-label="linkKinds[link.kind].label"
                                    />
                                    <Link
                                        v-if="link.url"
                                        :href="link.url"
                                        class="min-w-0 break-words hover:underline"
                                    >
                                        {{ link.name }}
                                    </Link>
                                    <span v-else class="min-w-0 break-words">{{
                                        link.name
                                    }}</span>
                                </li>
                            </ul>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground"
                            >
                                <span
                                    class="flex items-center gap-1.5"
                                    :title="
                                        task.creator
                                            ? `Created by ${task.creator.name}`
                                            : undefined
                                    "
                                >
                                    <User
                                        class="size-3.5 shrink-0 text-purple-500"
                                    />
                                    {{ task.assignee?.name ?? 'Unassigned' }}
                                </span>
                                <span
                                    v-if="task.due_date"
                                    class="flex items-center gap-1.5"
                                    :class="
                                        isOverdue(task)
                                            ? 'font-medium text-destructive'
                                            : ''
                                    "
                                >
                                    <CalendarDays class="size-3.5 shrink-0" />
                                    {{ isOverdue(task) ? 'Overdue · ' : ''
                                    }}{{ formatDate(task.due_date) }}
                                </span>
                            </div>
                        </CardContent>
                    </Card>

                    <p
                        v-if="column.tasks.length === 0"
                        class="px-1 py-4 text-center text-xs text-muted-foreground"
                    >
                        No tasks
                    </p>
                    <p
                        v-else-if="
                            column.status === 'done' &&
                            column.tasks.length >= doneLimit
                        "
                        class="px-1 text-center text-xs text-muted-foreground"
                    >
                        Showing the latest {{ doneLimit }}
                    </p>
                </div>
            </div>
        </div>

        <Dialog v-model:open="formOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto">
                <Form
                    :key="editing?.id ?? 'new'"
                    v-bind="editing ? update.form(editing.id) : store.form()"
                    :options="{ preserveScroll: true }"
                    class="space-y-4"
                    @success="formOpen = false"
                    v-slot="{ errors, processing }"
                >
                    <DialogHeader>
                        <DialogTitle>{{
                            editing ? 'Edit task' : 'New task'
                        }}</DialogTitle>
                        <DialogDescription>
                            Say what needs doing, and who should do it.
                        </DialogDescription>
                    </DialogHeader>

                    <CompanyField v-if="!editing" :error="errors.company_id" />

                    <div class="grid gap-2">
                        <Label for="task-title">Task *</Label>
                        <Input
                            id="task-title"
                            name="title"
                            :default-value="editing?.title"
                            placeholder="e.g. Send statement"
                            maxlength="255"
                            required
                        />
                        <InputError :message="errors.title" />
                    </div>

                    <fieldset class="space-y-2">
                        <legend class="text-sm font-medium">
                            About (optional)
                        </legend>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div
                                v-for="field in linkFields"
                                :key="field.kind"
                                class="min-w-0"
                                :data-test="`task-link-${field.kind}`"
                            >
                                <Combobox
                                    v-model="linkIds[field.kind]"
                                    :name="`${field.kind}_id`"
                                    :options="field.options"
                                    :placeholder="field.label"
                                    :empty-text="
                                        linkOptions
                                            ? 'No results found.'
                                            : 'Loading…'
                                    "
                                />
                                <InputError
                                    :message="errors[`${field.kind}_id`]"
                                />
                            </div>
                        </div>
                    </fieldset>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label>Assign to</Label>
                            <Combobox
                                v-model="assignedTo"
                                name="assigned_to"
                                :options="userOptions"
                                placeholder="Select a person"
                            />
                            <InputError :message="errors.assigned_to" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="task-due-date">Due date</Label>
                            <Input
                                id="task-due-date"
                                name="due_date"
                                type="date"
                                :default-value="editing?.due_date ?? undefined"
                            />
                            <InputError :message="errors.due_date" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="task-description">Details</Label>
                        <Textarea
                            id="task-description"
                            name="description"
                            :default-value="editing?.description ?? undefined"
                            rows="3"
                            maxlength="2000"
                        />
                        <InputError :message="errors.description" />
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="formOpen = false"
                            >Cancel</Button
                        >
                        <Button
                            type="submit"
                            :disabled="processing"
                            data-test="save-task"
                            >Save task</Button
                        >
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteModal
            v-model:open="deleteOpen"
            title="Delete task?"
            description="This will permanently remove the task from the board."
            :delete-url="pendingDelete ? destroy.url(pendingDelete.id) : null"
        />
    </div>
</template>
