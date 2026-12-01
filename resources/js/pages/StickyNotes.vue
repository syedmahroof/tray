<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, StickyNote, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { destroy, index, store, update } from '@/routes/sticky-notes';

const colors = {
    yellow: 'bg-amber-100 text-amber-950',
    blue: 'bg-sky-100 text-sky-950',
    purple: 'bg-violet-100 text-violet-950',
    peach: 'bg-orange-100 text-orange-950',
};
type Color = keyof typeof colors;
type Note = { id: number; body: string; color: Color };
defineProps<{ notes: Note[] }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Notes', href: index() }] },
});

const open = ref(false);
const editing = ref<Note | null>(null);
const pendingDelete = ref<Note | null>(null);
const deleteOpen = computed({
    get: () => pendingDelete.value !== null,
    set: (value) => {
        if (!value) {
            pendingDelete.value = null;
        }
    },
});
const form = useForm<{ body: string; color: Color }>({
    body: '',
    color: 'yellow',
});

const openEditor = (note: Note | null = null) => {
    editing.value = note;
    form.reset();
    form.clearErrors();

    if (note) {
        form.body = note.body;
        form.color = note.color;
    }

    open.value = true;
};
const save = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };

    if (editing.value) {
        form.put(update.url(editing.value.id), options);
    } else {
        form.post(store.url(), options);
    }
};
</script>

<template>
    <div class="space-y-6">
        <Head title="Notes" />
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                variant="small"
                title="Notes"
                description="Your private sticky notes for quick reminders and ideas."
            />
            <Button type="button" @click="openEditor()"
                ><Plus /> Add note</Button
            >
        </div>

        <div
            v-if="notes.length"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <article
                v-for="note in notes"
                :key="note.id"
                :class="colors[note.color]"
                class="flex min-h-44 flex-col rounded-lg border border-black/5 p-4 shadow-sm"
            >
                <p
                    class="flex-1 text-sm leading-relaxed break-words whitespace-pre-wrap"
                >
                    {{ note.body }}
                </p>
                <div class="mt-3 flex justify-end gap-1">
                    <Button
                        type="button"
                        size="icon"
                        variant="ghost"
                        class="hover:bg-black/10 hover:text-inherit"
                        aria-label="Edit note"
                        @click="openEditor(note)"
                        ><Pencil
                    /></Button>
                    <Button
                        type="button"
                        size="icon"
                        variant="ghost"
                        class="hover:bg-black/10 hover:text-inherit"
                        aria-label="Delete note"
                        @click="pendingDelete = note"
                        ><Trash2
                    /></Button>
                </div>
            </article>
        </div>
        <div
            v-else
            class="grid justify-items-center gap-3 rounded-xl border border-dashed p-10 text-center"
        >
            <StickyNote
                class="size-7 text-muted-foreground"
                aria-hidden="true"
            />
            <p class="text-sm text-muted-foreground">
                No notes yet. Add one to get started.
            </p>
        </div>

        <Dialog v-model:open="open">
            <DialogContent>
                <form class="space-y-4" @submit.prevent="save">
                    <DialogHeader>
                        <DialogTitle>{{
                            editing ? 'Edit note' : 'New note'
                        }}</DialogTitle>
                        <DialogDescription
                            >Only you can see this note.</DialogDescription
                        >
                    </DialogHeader>
                    <div class="grid gap-2">
                        <Label for="sticky-note-body">Note</Label>
                        <Textarea
                            id="sticky-note-body"
                            v-model="form.body"
                            rows="5"
                            maxlength="2000"
                            required
                        />
                        <InputError :message="form.errors.body" />
                    </div>
                    <fieldset class="space-y-2">
                        <legend class="text-sm font-medium">Color</legend>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="(style, color) in colors"
                                :key="color"
                                :class="style"
                                class="flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-sm capitalize"
                            >
                                <input
                                    v-model="form.color"
                                    type="radio"
                                    name="note-color"
                                    :value="color"
                                />
                                {{ color }}
                            </label>
                        </div>
                        <InputError :message="form.errors.color" />
                    </fieldset>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="open = false"
                            >Cancel</Button
                        >
                        <Button
                            type="submit"
                            :disabled="form.processing || !form.body.trim()"
                            >Save note</Button
                        >
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteModal
            v-model:open="deleteOpen"
            title="Delete note?"
            description="This will permanently remove the note from your board."
            :delete-url="pendingDelete ? destroy.url(pendingDelete.id) : null"
        />
    </div>
</template>
