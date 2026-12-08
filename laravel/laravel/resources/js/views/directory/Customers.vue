<script setup>
import { isSuperAdmin, useAuth } from '@/auth';
import { apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { user } = useAuth();
const superAdmin = computed(() => isSuperAdmin(user.value));
const { t } = useI18n();
const confirm = useConfirm();
const toast = useToast();

const rows = ref([]);
const total = ref(0);
const loading = ref(false);
const error = ref('');
const page = ref(1);
const search = ref('');
const dialog = ref(false);
const saving = ref(false);
const editingId = ref(null);
const fieldErrors = ref({});
const form = ref({ name: '' });

const dialogTitle = computed(() => (editingId.value ? t('customers.edit') : t('customers.create')));

async function load() {
    loading.value = true;
    error.value = '';

    try {
        const payload = await apiGet('/api/customers', {
            page: page.value,
            per_page: 15,
            search: search.value
        });
        rows.value = payload.data;
        total.value = payload.meta.total;
    } catch {
        error.value = t('errors.load');
    } finally {
        loading.value = false;
    }
}

function apply() {
    page.value = 1;
    load();
}

function onPage(event) {
    page.value = event.page + 1;
    load();
}

function openCreate() {
    editingId.value = null;
    form.value = { name: '' };
    fieldErrors.value = {};
    dialog.value = true;
}

function openEdit(row) {
    editingId.value = row.id;
    form.value = { name: row.name };
    fieldErrors.value = {};
    dialog.value = true;
}

async function save() {
    saving.value = true;
    fieldErrors.value = {};

    try {
        if (editingId.value) {
            await apiSend(`/api/customers/${editingId.value}`, 'PUT', form.value);
        } else {
            await apiSend('/api/customers', 'POST', form.value);
        }

        dialog.value = false;
        toast.add({ severity: 'success', summary: t('customers.saved'), life: 3000 });
        await load();
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

function confirmSuspension(row) {
    const suspended = Boolean(row.suspended);

    confirm.require({
        message: t(suspended ? 'confirm.unsuspend' : 'confirm.suspend', { name: row.name }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t(suspended ? 'actions.unsuspend' : 'actions.suspend'),
        rejectLabel: t('actions.cancel'),
        accept: () => toggleSuspension(row)
    });
}

async function toggleSuspension(row) {
    const suspended = Boolean(row.suspended);

    try {
        await apiSend(`/api/customers/${row.id}/${suspended ? 'unsuspend' : 'suspend'}`, 'POST');
        toast.add({ severity: 'success', summary: t(suspended ? 'customers.unsuspended' : 'customers.suspended'), life: 3000 });
        await load();
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
}

onMounted(load);
</script>

<template>
    <div class="card">
        <div class="flex items-center justify-between mb-4">
            <div class="font-semibold text-xl">{{ t('customers.title') }}</div>
            <Button v-if="superAdmin" :label="t('actions.new')" icon="pi pi-plus" @click="openCreate" />
        </div>
        <form class="flex flex-wrap gap-3 mb-4" @submit.prevent="apply">
            <InputText v-model="search" :placeholder="t('fields.searchName')" class="w-full md:w-80" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :rows="15" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column :header="t('fields.name')">
                <template #body="{ data }">
                    <span>{{ data.name }}</span>
                    <Tag v-if="data.suspended" class="ml-2" :value="t('status.suspended')" severity="danger" />
                </template>
            </Column>
            <Column field="companies_count" :header="t('fields.companies')" />
            <Column field="users_count" :header="t('fields.users')" />
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <Button v-if="superAdmin" icon="pi pi-pencil" text rounded @click="openEdit(data)" />
                    <Button :icon="data.suspended ? 'pi pi-lock-open' : 'pi pi-ban'" text rounded :severity="data.suspended ? 'success' : 'danger'" @click="confirmSuspension(data)" />
                </template>
            </Column>
            <template #empty>{{ t('customers.empty') }}</template>
        </DataTable>
    </div>

    <Dialog v-model:visible="dialog" modal :header="dialogTitle" class="w-full md:w-[32rem]">
        <form class="flex flex-col gap-4" @submit.prevent="save">
            <div class="flex flex-col gap-2">
                <label for="customer-name">{{ t('fields.name') }}</label>
                <InputText id="customer-name" v-model="form.name" autofocus required />
                <small v-if="fieldErrors.name" class="text-red-500">{{ fieldErrors.name[0] }}</small>
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" @click="dialog = false" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </Dialog>
</template>
