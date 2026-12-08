<script setup>
import { isSuperAdmin, useAuth } from '@/auth';
import { useSuspension } from '@/composables/useSuspension';
import { usePagedList } from '@/composables/usePagedList';
import { apiGet, apiSend } from '@/http';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();
const superAdmin = computed(() => isSuperAdmin(user.value));

const search = ref('');
const customerId = ref(null);
const customers = ref([]);
const { rows, total, loading, error, first, perPage, load, apply, onPage } = usePagedList(
    () => '/api/companies',
    () => ({ search: search.value, customer_id: superAdmin.value ? customerId.value : null })
);
const { confirmSuspension } = useSuspension('companies', load, (message) => (error.value = message));

const dialog = ref(false);
const saving = ref(false);
const fieldErrors = ref({});
const form = ref({ name: '', customer_id: null });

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
    saving.value = true;
    fieldErrors.value = {};

    const payload = { name: form.value.name };

    if (superAdmin.value) {
        payload.customer_id = form.value.customer_id;
    }

    try {
        await apiSend('/api/companies', 'POST', payload);
        dialog.value = false;
        toast.add({ severity: 'success', summary: t('companies.saved'), life: 3000 });
        await load();
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

onMounted(async () => {
    await loadCustomers();
    await load();
});
</script>

<template>
    <div class="card">
        <div class="flex items-center justify-between mb-4">
            <div class="font-semibold text-xl">{{ t('companies.title') }}</div>
            <Button :label="t('actions.new')" icon="pi pi-plus" @click="openCreate" />
        </div>
        <form class="flex flex-wrap gap-3 mb-4" @submit.prevent="apply">
            <Select v-if="superAdmin" v-model="customerId" :options="customers" optionLabel="name" optionValue="id" :placeholder="t('fields.allCustomers')" showClear filter class="w-full md:w-56" />
            <InputText v-model="search" :placeholder="t('fields.searchName')" class="w-full md:w-72" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column :header="t('fields.name')">
                <template #body="{ data }">
                    <router-link :to="{ name: 'companies.edit', params: { id: data.id } }" class="font-medium hover:underline">{{ data.name }}</router-link>
                    <Tag v-if="data.suspended" class="ml-2" :value="t('status.suspended')" severity="danger" />
                </template>
            </Column>
            <Column v-if="superAdmin" :header="t('fields.customer')">
                <template #body="{ data }">{{ data.customer?.name }}</template>
            </Column>
            <Column field="users_count" :header="t('fields.users')" />
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <router-link :to="{ name: 'companies.edit', params: { id: data.id } }">
                        <Button icon="pi pi-pencil" text rounded as="span" />
                    </router-link>
                    <Button :icon="data.suspended ? 'pi pi-lock-open' : 'pi pi-ban'" text rounded :severity="data.suspended ? 'success' : 'danger'" @click="confirmSuspension(data)" />
                </template>
            </Column>
            <template #empty>{{ t('companies.empty') }}</template>
        </DataTable>
    </div>

    <Dialog v-model:visible="dialog" modal :header="t('companies.create')" class="w-full md:w-[32rem]">
        <form class="flex flex-col gap-4" @submit.prevent="save">
            <div v-if="superAdmin" class="flex flex-col gap-2">
                <label for="company-customer">{{ t('fields.customer') }}</label>
                <Select id="company-customer" v-model="form.customer_id" :options="customers" optionLabel="name" optionValue="id" filter :placeholder="t('fields.customer')" />
                <small v-if="fieldErrors.customer_id" class="text-red-500">{{ fieldErrors.customer_id[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="company-name">{{ t('fields.name') }}</label>
                <InputText id="company-name" v-model="form.name" required />
                <small v-if="fieldErrors.name" class="text-red-500">{{ fieldErrors.name[0] }}</small>
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" @click="dialog = false" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </Dialog>
</template>
