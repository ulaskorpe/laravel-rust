import { apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { useI18n } from 'vue-i18n';

/**
 * Ask for confirmation, then suspend or unsuspend a record.
 *
 * @param {'users'|'companies'|'customers'} entity  API collection and i18n namespace
 * @param {(data: object) => void} onDone           called with the updated record
 * @param {(message: string) => void} onError
 */
export function useSuspension(entity, onDone, onError = () => {}) {
    const { t } = useI18n();
    const confirm = useConfirm();
    const toast = useToast();

    async function toggle(row) {
        const suspended = Boolean(row.suspended);

        try {
            const payload = await apiSend(`/api/${entity}/${row.id}/${suspended ? 'unsuspend' : 'suspend'}`, 'POST');
            toast.add({ severity: 'success', summary: t(`${entity}.${suspended ? 'unsuspended' : 'suspended'}`), life: 3000 });
            onDone(payload.data);
        } catch (exception) {
            onError(exception.message || t('errors.save'));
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
            accept: () => toggle(row)
        });
    }

    return { confirmSuspension };
}
