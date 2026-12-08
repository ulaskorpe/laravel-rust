<script setup>
import { isSuperAdmin, useAuth } from '@/auth';
import { useSuspension } from '@/composables/useSuspension';
import { usePagedList } from '@/composables/usePagedList';
import { apiSend } from '@/http';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();
const superAdmin = computed(() => isSuperAdmin(user.value));

const search = ref('');
const { rows, total, loading, error, first, perPage, load, apply, onPage } = usePagedList(
    () => '/api/customers',
    () => ({ search: search.value })
);
const { confirmSuspension } = useSuspension('customers', load, (message) => (error.value = message));

const dialog = ref(false);
const saving = ref(false);
const fieldErrors = ref({});
const form = ref({ name: '' });

function openCreate() {
    form.value = { name: '' };
    fieldErrors.value = {};
    dialog.value = true;
}

async function save() {
    saving.value = true;
    fieldErrors.value = {};

    try {
        await apiSend('/api/customers', 'POST', form.value);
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
        <DataTable :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column :header="t('fields.name')">
                <template #body="{ data }">
                    <router-link :to="{ name: 'customers.edit', params: { id: data.id } }" class="font-medium hover:underline">{{ data.name }}</router-link>
                    <Tag v-if="data.suspended" class="ml-2" :value="t('status.suspended')" severity="danger" />
                </template>
            </Column>
            <Column field="companies_count" :header="t('fields.companies')" />
            <Column field="users_count" :header="t('fields.users')" />
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <router-link :to="{ name: 'customers.edit', params: { id: data.id } }">
                        <Button :icon="superAdmin ? 'pi pi-pencil' : 'pi pi-eye'" text rounded as="span" />
                    </router-link>
                    <Button :icon="data.suspended ? 'pi pi-lock-open' : 'pi pi-ban'" text rounded :severity="data.suspended ? 'success' : 'danger'" @click="confirmSuspension(data)" />
                </template>
            </Column>
            <template #empty>{{ t('customers.empty') }}</template>
        </DataTable>
    </div>

    <Dialog v-model:visible="dialog" modal :header="t('customers.create')" class="w-full md:w-[32rem]">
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
