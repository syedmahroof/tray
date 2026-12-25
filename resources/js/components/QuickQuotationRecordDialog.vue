<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { store as storeBuilder } from '@/routes/builders';
import { store as storeContact } from '@/routes/contacts';
import { store as storeProject } from '@/routes/projects';
import type { NamedOption } from '@/types';

export type QuickRecordKind = 'contact' | 'project' | 'builder';
export type QuickRecord = NamedOption & {
    branch_id: number | null;
    gst_number: string | null;
    address?: string | null;
    phone: string | null;
    email: string | null;
    contact_type: NamedOption | null;
};

const props = defineProps<{
    kind: QuickRecordKind;
    initialName: string;
    branchId?: string;
    branches: NamedOption[];
    contactTypes: NamedOption[];
    projectCategories: NamedOption[];
}>();
const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{
    created: [kind: QuickRecordKind, record: QuickRecord];
}>();
type ContactPerson = {
    name: string;
    role: string;
    phone: string;
    email: string;
};

const form = useHttp<
    {
        name: string;
        contact_type_id: string;
        project_category_id: string;
        branch_id: string;
        status: string;
        is_active: boolean;
        phone: string;
        email: string;
        gst_number: string;
        address: string;
        owner_name: string;
        owner_phone: string;
        owner_email: string;
        builder_contacts: ContactPerson[];
        project_contacts: ContactPerson[];
        additional_contacts: ContactPerson[];
    },
    QuickRecord
>({
    name: '',
    contact_type_id: '',
    project_category_id: '',
    branch_id: '',
    status: 'planning',
    is_active: true,
    phone: '',
    email: '',
    gst_number: '',
    address: '',
    owner_name: '',
    owner_phone: '',
    owner_email: '',
    builder_contacts: [],
    project_contacts: [],
    additional_contacts: [],
});
const stores = {
    contact: storeContact,
    project: storeProject,
    builder: storeBuilder,
};

const contactLists = {
    contact: 'additional_contacts',
    project: 'project_contacts',
    builder: 'builder_contacts',
} as const;
const contactList = computed(() => contactLists[props.kind]);
const contactFields = [
    { key: 'name', label: 'Name', type: 'text' },
    { key: 'role', label: 'Role', type: 'text' },
    { key: 'phone', label: 'Phone', type: 'tel' },
    { key: 'email', label: 'Email', type: 'email' },
] as const;
const addContact = () => {
    form[contactList.value].push({ name: '', role: '', phone: '', email: '' });
};

watch(open, (isOpen) => {
    if (isOpen) {
        form.reset();
        form.clearErrors();
        form.name = props.initialName;
        form.branch_id = props.branches.length ? (props.branchId ?? '') : '';
    }
});

const submit = () => {
    const kind = props.kind;
    form.post(stores[kind].url(), {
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
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
            <form class="space-y-4" @submit.prevent.stop="submit">
                <DialogHeader>
                    <DialogTitle>New {{ kind }}</DialogTitle>
                    <DialogDescription
                        >The new {{ kind }} will be selected on this
                        quotation.</DialogDescription
                    >
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="quick-record-name">Name</Label>
                    <Input
                        id="quick-record-name"
                        v-model="form.name"
                        required
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div v-if="kind === 'contact'" class="grid gap-2">
                    <Label for="quick-contact-type">Contact type</Label>
                    <select
                        id="quick-contact-type"
                        v-model="form.contact_type_id"
                        class="rounded-md border bg-background p-2 text-sm"
                        required
                    >
                        <option disabled value="">Select a contact type</option>
                        <option
                            v-for="type in contactTypes"
                            :key="type.id"
                            :value="String(type.id)"
                        >
                            {{ type.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.contact_type_id" />
                </div>
                <div v-if="kind === 'project'" class="grid gap-2">
                    <Label for="quick-project-category">Project category</Label>
                    <select
                        id="quick-project-category"
                        v-model="form.project_category_id"
                        class="rounded-md border bg-background p-2 text-sm"
                        required
                    >
                        <option disabled value="">Select a category</option>
                        <option
                            v-for="category in projectCategories"
                            :key="category.id"
                            :value="String(category.id)"
                        >
                            {{ category.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.project_category_id" />
                </div>
                <div v-if="branches.length" class="grid gap-2">
                    <Label for="quick-record-branch">Branch</Label>
                    <select
                        id="quick-record-branch"
                        v-model="form.branch_id"
                        class="rounded-md border bg-background p-2 text-sm"
                        required
                    >
                        <option disabled value="">Select a branch</option>
                        <option
                            v-for="branch in branches"
                            :key="branch.id"
                            :value="String(branch.id)"
                        >
                            {{ branch.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.branch_id" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <template v-if="kind === 'project'">
                        <div class="grid gap-2">
                            <Label for="quick-owner-name">Owner name</Label>
                            <Input
                                id="quick-owner-name"
                                v-model="form.owner_name"
                            />
                            <InputError :message="form.errors.owner_name" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="quick-owner-phone">Owner phone</Label>
                            <Input
                                id="quick-owner-phone"
                                v-model="form.owner_phone"
                                type="tel"
                            />
                            <InputError :message="form.errors.owner_phone" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="quick-owner-email">Owner email</Label>
                            <Input
                                id="quick-owner-email"
                                v-model="form.owner_email"
                                type="email"
                            />
                            <InputError :message="form.errors.owner_email" />
                        </div>
                    </template>
                    <template v-else>
                        <div class="grid gap-2">
                            <Label for="quick-record-phone">Phone</Label>
                            <Input
                                id="quick-record-phone"
                                v-model="form.phone"
                                type="tel"
                            />
                            <InputError :message="form.errors.phone" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="quick-record-email">Email</Label>
                            <Input
                                id="quick-record-email"
                                v-model="form.email"
                                type="email"
                            />
                            <InputError :message="form.errors.email" />
                        </div>
                    </template>
                    <div class="grid gap-2">
                        <Label for="quick-record-gst">GST number</Label>
                        <Input
                            id="quick-record-gst"
                            v-model="form.gst_number"
                        />
                        <InputError :message="form.errors.gst_number" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="quick-record-address">Address</Label>
                        <Textarea
                            id="quick-record-address"
                            v-model="form.address"
                            rows="2"
                        />
                        <InputError :message="form.errors.address" />
                    </div>
                </div>
                <fieldset class="space-y-3 rounded-md border p-3">
                    <legend class="px-1 text-sm font-medium">
                        Contact people
                    </legend>
                    <div
                        v-for="(person, index) in form[contactList]"
                        :key="index"
                        class="grid gap-3 border-b pb-3 sm:grid-cols-2"
                    >
                        <div
                            v-for="field in contactFields"
                            :key="field.key"
                            class="grid gap-2"
                        >
                            <Label
                                :for="`quick-person-${index}-${field.key}`"
                                >{{ field.label }}</Label
                            >
                            <Input
                                :id="`quick-person-${index}-${field.key}`"
                                v-model="person[field.key]"
                                :type="field.type"
                                :required="field.key === 'name'"
                            />
                            <InputError
                                :message="
                                    form.errors[
                                        `${contactList}.${index}.${field.key}`
                                    ]
                                "
                            />
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            class="justify-self-start"
                            @click="form[contactList].splice(index, 1)"
                        >
                            Remove contact person
                        </Button>
                    </div>
                    <Button type="button" variant="outline" @click="addContact"
                        >Add contact person</Button
                    >
                </fieldset>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="form.processing"
                        >Create {{ kind }}</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
