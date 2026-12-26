<script setup lang="ts">
import { formDataToObject } from '@inertiajs/core';
import { useHttp } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import BuilderFields from '@/components/BuilderFields.vue';
import ContactFields from '@/components/ContactFields.vue';
import CustomerFields from '@/components/CustomerFields.vue';
import ProjectFields from '@/components/ProjectFields.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { store as storeBuilder } from '@/routes/builders';
import { store as storeContact } from '@/routes/contacts';
import { quickStore as storeCustomer } from '@/routes/customers';
import { store as storeProject } from '@/routes/projects';
import type { NamedOption, RateTier, RecordFormOptions } from '@/types';

export type QuickRecordKind = 'customer' | 'contact' | 'project' | 'builder';
export type QuickRecord = NamedOption & {
    branch_id: number | null;
    gst_number: string | null;
    rate_tier?: RateTier | null;
    address?: string | null;
    phone: string | null;
    email: string | null;
    contact_type: NamedOption | null;
};

const props = defineProps<{
    kind: QuickRecordKind;
    /** What was typed in the picker, used as the starting name. */
    initialName: string;
    /** The quotation's branch, which the new record starts in. */
    branchId?: string;
    options: RecordFormOptions;
}>();

const emit = defineEmits<{
    created: [kind: QuickRecordKind, record: QuickRecord];
}>();

const open = defineModel<boolean>('open', { required: true });

/** Each kind shows the very fields its own create page does. */
const forms = {
    customer: { fields: CustomerFields, store: storeCustomer },
    contact: { fields: ContactFields, store: storeContact },
    project: { fields: ProjectFields, store: storeProject },
    builder: { fields: BuilderFields, store: storeBuilder },
};

const form = useHttp<Record<string, any>, QuickRecord>({});
const errors = computed(() => form.errors as Record<string, string>);

const startingBranchId = computed(
    () =>
        props.branchId ??
        (props.options.branches.length === 1
            ? String(props.options.branches[0].id)
            : undefined),
);

watch(open, (isOpen) => {
    if (isOpen) {
        form.clearErrors();
    }
});

const submit = (event: Event) => {
    const kind = props.kind;
    const data = formDataToObject(
        new FormData(event.currentTarget as HTMLFormElement),
    );

    form.transform(() => data).post(forms[kind].store.url(), {
        headers: { Accept: 'application/json' },
        onSuccess: (record) => {
            emit('created', kind, record);
            open.value = false;
        },
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-5xl">
            <form class="space-y-6" @submit.prevent.stop="submit">
                <DialogHeader>
                    <DialogTitle>New {{ kind }}</DialogTitle>
                    <DialogDescription>
                        The {{ kind }} is saved and selected on this quotation.
                        Fields marked * are needed.
                    </DialogDescription>
                </DialogHeader>

                <component
                    :is="forms[kind].fields"
                    :options="options"
                    :errors="errors"
                    :initial-name="initialName"
                    :initial-branch-id="startingBranchId"
                    id-prefix="quick-"
                />

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        data-test="create-quick-record"
                        :disabled="form.processing"
                    >
                        Create {{ kind }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
