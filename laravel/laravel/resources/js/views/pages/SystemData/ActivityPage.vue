<script setup>
import { ApiError, apiGet, apiSend } from '@/http';
import { usePagedList } from '@/composables/usePagedList';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const toast = useToast();
const confirm = useConfirm();

const search = ref('');
const logName = ref(null);
const eventName = ref(null);
const subjectType = ref(null);
const causerId = ref(null);
const start = ref('');
const end = ref('');

const logNames = ref([]);
const events = ref([]);
const subjects = ref([]);
const users = ref([]);

const dialog = ref(false);
const editingId = ref(null);
const saving = ref(false);
const fieldErrors = ref({});
const changes = ref(null);
const form = ref(emptyForm());

const filters = () => ({
    search: search.value,
    log_name: logName.value,
    event: eventName.value,
    subject_type: subjectType.value,
    causer_id: causerId.value,
    start: start.value,
    end: end.value
});

const { rows, total, loading, error, first, perPage, load, apply: applyList, onPage } = usePagedList(() => '/api/system/activity', filters);

async function loadUsers() {
    const payload = await apiGet('/api/system/activity/users', filters());
    users.value = payload.data;
}

function apply() {
    return Promise.all([applyList(), loadUsers()]);
}

function emptyForm() {
    return {
        log_name: 'manual',
        description: '',
        event: '',
        properties: ''
    };
}

function openCreate() {
    editingId.value = null;
    changes.value = null;
    fieldErrors.value = {};
    form.value = emptyForm();
    dialog.value = true;
}

function openEdit(row) {
    editingId.value = row.id;
    changes.value = row.attribute_changes;
    fieldErrors.value = {};
    form.value = {
        log_name: row.log_name || '',
        description: row.description || '',
        event: row.event || '',
        properties: row.properties && Object.keys(row.properties).length ? JSON.stringify(row.properties, null, 2) : ''
    };
    dialog.value = true;
}

function payload() {
    let properties = null;

    if (form.value.properties.trim() !== '') {
        properties = JSON.parse(form.value.properties);
    }

    return {
        log_name: form.value.log_name || null,
        description: form.value.description,
        event: form.value.event || null,
        properties
    };
}

async function save() {
    fieldErrors.value = {};
    let body;

    try {
        body = payload();
    } catch {
        fieldErrors.value = { properties: [t('system.invalidJson')] };

        return;
    }

    saving.value = true;

    try {
        if (editingId.value) {
            await apiSend(`/api/system/activity/${editingId.value}`, 'PUT', body);
        } else {
            await apiSend('/api/system/activity', 'POST', body);
        }

        toast.add({ severity: 'success', summary: t('system.saved'), life: 3000 });
        dialog.value = false;
        await refresh();
    } catch (exception) {
        fieldErrors.value = exception instanceof ApiError ? exception.errors : {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

function confirmDelete(row) {
    confirm.require({
        message: t('confirm.delete', { name: row.description || row.id }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: () => remove(row)
    });
}

async function remove(row) {
    try {
        await apiSend(`/api/system/activity/${row.id}`, 'DELETE');
        toast.add({ severity: 'success', summary: t('system.deleted'), life: 3000 });
        await refresh();
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
}

async function refresh() {
    const payload = await apiGet('/api/system/activity/options');
    logNames.value = payload.log_names;
    events.value = payload.events;
    subjects.value = payload.subjects;
    await Promise.all([load(), loadUsers()]);
}

function applyDates() {
    if (start.value && end.value && start.value > end.value) {
        error.value = t('dashboard.rangeOrder');

        return;
    }

    return apply();
}

onMounted(refresh);
</script>

<template>
    <div class="card">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="font-semibold text-xl">{{ t('menu.activity') }}</div>
            <Button :label="t('actions.new')" icon="pi pi-plus" @click="openCreate" />
        </div>
        <form class="mb-4 flex flex-wrap items-end gap-3" @submit.prevent="applyDates">
            <label class="flex flex-col gap-1 text-sm text-muted-color">
                {{ t('dashboard.start') }}
                <input v-model="start" type="date" class="p-inputtext w-full md:w-44" />
            </label>
            <label class="flex flex-col gap-1 text-sm text-muted-color">
                {{ t('dashboard.end') }}
                <input v-model="end" type="date" class="p-inputtext w-full md:w-44" />
            </label>
            <Select v-model="logName" :options="logNames" :placeholder="t('system.allLogs')" showClear class="w-full md:w-44" @change="apply" />
            <Select v-model="eventName" :options="events" :placeholder="t('system.allEvents')" showClear class="w-full md:w-44" @change="apply" />
            <Select v-model="subjectType" :options="subjects" optionLabel="label" optionValue="type" :placeholder="t('system.allSubjects')" showClear filter class="w-full md:w-48" @change="apply" />
            <Select v-model="causerId" :options="users" optionLabel="name" optionValue="id" :placeholder="t('system.causer')" showClear filter class="w-full md:w-48" @change="apply" />
            <InputText v-model="search" :placeholder="t('system.search')" class="w-full md:w-56" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column :header="t('fields.createdAt')"><template #body="{ data }">{{ data.created_at }}</template></Column>
            <Column :header="t('system.logName')"><template #body="{ data }">{{ data.log_name }}</template></Column>
            <Column :header="t('system.event')"><template #body="{ data }">{{ data.event }}</template></Column>
            <Column :header="t('system.description')"><template #body="{ data }">{{ data.description }}</template></Column>
            <Column :header="t('system.subject')"><template #body="{ data }">{{ data.subject }}</template></Column>
            <Column :header="t('system.causer')"><template #body="{ data }">{{ data.causer?.name }}</template></Column>
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <Button icon="pi pi-pencil" text rounded :aria-label="t('actions.edit')" @click="openEdit(data)" />
                    <Button icon="pi pi-trash" text rounded severity="danger" :aria-label="t('actions.delete')" @click="confirmDelete(data)" />
                </template>
            </Column>
            <template #empty>{{ t('system.empty') }}</template>
        </DataTable>
    </div>

    <Dialog v-model:visible="dialog" modal :header="editingId ? t('actions.edit') : t('actions.new')" class="w-full md:w-[36rem]">
        <form class="grid gap-4" @submit.prevent="save">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="flex flex-col gap-2">
                    <label for="activity-log">{{ t('system.logName') }}</label>
                    <InputText id="activity-log" v-model="form.log_name" />
                    <small v-if="fieldErrors.log_name" class="text-red-500">{{ fieldErrors.log_name[0] }}</small>
                </div>
                <div class="flex flex-col gap-2">
                    <label for="activity-event">{{ t('system.event') }}</label>
                    <InputText id="activity-event" v-model="form.event" />
                    <small v-if="fieldErrors.event" class="text-red-500">{{ fieldErrors.event[0] }}</small>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <label for="activity-description">{{ t('system.description') }}</label>
                <InputText id="activity-description" v-model="form.description" />
                <small v-if="fieldErrors.description" class="text-red-500">{{ fieldErrors.description[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="activity-properties">{{ t('system.properties') }}</label>
                <Textarea id="activity-properties" v-model="form.properties" rows="4" autoResize />
                <small v-if="fieldErrors.properties" class="text-red-500">{{ fieldErrors.properties[0] }}</small>
            </div>
            <div v-if="changes" class="flex flex-col gap-2">
                <label>{{ t('system.changes') }}</label>
                <pre class="overflow-auto rounded border border-surface p-3 text-sm">{{ JSON.stringify(changes, null, 2) }}</pre>
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" @click="dialog = false" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </Dialog>
</template>

<style scoped>
input[type='date'] {
    color-scheme: light;
}

:global(.app-dark) input[type='date'] {
    color-scheme: dark;
}
</style>
