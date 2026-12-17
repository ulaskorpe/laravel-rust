<script setup>
import { isStaff, isSuperAdmin, useAuth } from '@/auth';
import { formatDateTime } from '@/format';
import { ApiError, apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();
const confirm = useConfirm();
const superAdmin = computed(() => isSuperAdmin(user.value));
const staff = computed(() => isStaff(user.value));

const search = ref('');
const customerId = ref(null);
const pending = ref(false);
const customers = ref([]);
const rows = ref([]);
const total = ref(0);
const pendingCount = ref(0);
const loading = ref(false);
const error = ref('');
const page = ref(1);
const perPage = 15;
const first = computed(() => (page.value - 1) * perPage);

const dialog = ref(false);
const saving = ref(false);
const fieldErrors = ref({});
const form = ref({ name: '', customer_id: null });

async function load() {
    loading.value = true;
    error.value = '';

    try {
        const payload = await apiGet('/api/keywords', {
            page: page.value,
            per_page: perPage,
            search: search.value,
            pending: pending.value ? 1 : '',
            customer_id: superAdmin.value ? customerId.value : null
        });
        rows.value = payload.data;
        total.value = payload.meta.total;
        pendingCount.value = payload.pending_count ?? 0;
    } catch {
        error.value = t('errors.load');
    } finally {
        loading.value = false;
    }
}

function apply() {
    page.value = 1;

    return load();
}

function onPage(event) {
    page.value = event.page + 1;

    return load();
}

function togglePending() {
    pending.value = !pending.value;

    return apply();
}

async function loadCustomers() {
    if (!superAdmin.value) {
        return;
    }

    const payload = await apiGet('/api/customers', { per_page: 100 });
    customers.value = payload.data;
}

function openCreate() {
    form.value = { name: '', customer_id: customerId.value };
    fieldErrors.value = {};
    dialog.value = true;
}

async function save() {
    fieldErrors.value = {};

    if (superAdmin.value && !form.value.customer_id) {
        fieldErrors.value = { customer_id: [t('tags.pickCustomer')] };

        return;
    }

    saving.value = true;

    try {
        const payload = await apiSend('/api/keywords', 'POST', {
            name: form.value.name,
            customer_id: superAdmin.value ? form.value.customer_id : null
        });
        dialog.value = false;
        const summary = !payload.created ? t('tags.exists') : payload.data.approved ? t('tags.saved') : t('tags.pendingSaved');
        toast.add({ severity: payload.data.approved ? 'success' : 'info', summary, life: 3000 });
        await load();
    } catch (exception) {
        fieldErrors.value = exception instanceof ApiError ? exception.errors : {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

function confirmDelete(row) {
    confirm.require({
        message: t('confirm.delete', { name: row.name }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: () => remove(row)
    });
}

async function remove(row) {
    try {
        await apiSend(`/api/keywords/${row.id}`, 'DELETE');
        toast.add({ severity: 'success', summary: t('tags.deleted'), life: 3000 });
        await load();
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
}

async function approve(row) {
    try {
        await apiSend(`/api/keywords/${row.id}/approve`, 'POST', {});
        toast.add({ severity: 'success', summary: t('tags.approvedDone'), life: 3000 });
        await load();
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
}

onMounted(async () => {
    await loadCustomers();
    await load();
});
</script>

<template>
    <div class="card">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="font-semibold text-xl">{{ t('tags.title') }}</div>
            <div class="flex flex-wrap justify-end gap-2">
                <Button v-if="staff && pending" :label="t('tags.showAll')" severity="secondary" @click="togglePending" />
                <Button v-if="staff" :label="t('tags.pending', { count: pendingCount })" icon="pi pi-clock" severity="warn" @click="togglePending" />
                <Button :label="t('actions.new')" icon="pi pi-plus" @click="openCreate" />
            </div>
        </div>
        <form class="mb-4 flex flex-wrap gap-3" @submit.prevent="apply">
            <Select v-if="superAdmin" v-model="customerId" :options="customers" optionLabel="name" optionValue="id" :placeholder="t('fields.allCustomers')" showClear filter class="w-full md:w-56" @change="apply" />
            <InputText v-model="search" :placeholder="t('tags.search')" class="w-full md:w-72" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column field="name" :header="t('tags.name')" />
            <Column field="slug" header="Slug" />
            <Column :header="t('tags.approved')">
                <template #body="{ data }">
                    <Tag :value="data.approved ? t('tags.approved') : t('tags.waiting')" :severity="data.approved ? 'success' : 'warn'" />
                </template>
            </Column>
            <Column field="attachments_count" :header="t('tags.records')" />
            <Column v-if="superAdmin" :header="t('fields.customer')">
                <template #body="{ data }">{{ data.customer?.name }}</template>
            </Column>
            <Column :header="t('fields.createdAt')">
                <template #body="{ data }">{{ formatDateTime(data.created_at) }}</template>
            </Column>
            <Column v-if="staff" :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <Button v-if="!data.approved" icon="pi pi-check" text rounded severity="success" :aria-label="t('tags.approve')" @click="approve(data)" />
                    <Button icon="pi pi-trash" text rounded severity="danger" :aria-label="t('actions.delete')" @click="confirmDelete(data)" />
                </template>
            </Column>
            <template #empty>{{ t('tags.empty') }}</template>
        </DataTable>
    </div>

    <Dialog v-model:visible="dialog" modal :header="t('tags.create')" class="w-full md:w-[28rem]">
        <form class="flex flex-col gap-4" @submit.prevent="save">
            <div v-if="superAdmin" class="flex flex-col gap-2">
                <label for="tag-customer">{{ t('fields.customer') }}</label>
                <Select id="tag-customer" v-model="form.customer_id" :options="customers" optionLabel="name" optionValue="id" filter :placeholder="t('fields.customer')" />
                <small v-if="fieldErrors.customer_id" class="text-red-500">{{ fieldErrors.customer_id[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="tag-name">{{ t('tags.name') }}</label>
                <InputText id="tag-name" v-model="form.name" required autofocus />
                <small v-if="fieldErrors.name" class="text-red-500">{{ fieldErrors.name[0] }}</small>
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" text @click="dialog = false" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </Dialog>
</template>
