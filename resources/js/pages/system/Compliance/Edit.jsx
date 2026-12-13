import { Head, useForm } from '@inertiajs/react';
import DashboardLayout from '../../../layouts/DashboardLayout';
import ComplianceForm from './ComplianceForm';
import { Page, Banner, downloadInvoice } from './shared';

export default function EditCompliance({ item, categories, vehicles, vehicleDocuments }) {
    const { data, setData, put, processing, errors, setError, clearErrors } = useForm({
        name: item.name, category: item.category,
        authority: item.authority ?? '', reference_number: item.reference_number ?? '',
        vehicle_id: item.vehicle_id, vehicle_document: item.vehicle_document,
        asset_name: item.asset_name ?? '', expiry_date: item.expiry_date ?? '', notes: item.notes ?? '',
        amount_due: item.amount_due ?? '', amount_currency: item.amount_currency ?? 'TZS',
    });

    return (
        <DashboardLayout title={`Edit · ${item.name}`}>
            <Head title={`Edit ${item.name}`} />
            <Page>
            <Banner icon="✏️" title={`Edit ${item.name}`} subtitle="Update the details, amount or expiry date" />
            <ComplianceForm {...{ data, setData, errors, categories, vehicles, vehicleDocuments, processing }}
                onSubmit={(e) => { e.preventDefault(); put(`/system/compliance/${item.id}`); }}
                onGenerateInvoice={() => downloadInvoice({ ...data, item_id: item.id }, { setError, clearErrors })}
                backHref={`/system/compliance/${item.id}`} submitLabel="Save changes" />
            </Page>
        </DashboardLayout>
    );
}
