import { Head, useForm } from '@inertiajs/react';
import DashboardLayout from '../../../layouts/DashboardLayout';
import ComplianceForm from './ComplianceForm';
import { Page, Banner, Section, PaymentFields, emptyPayment, downloadInvoice } from './shared';

export default function CreateCompliance({ categories, vehicles, vehicleDocuments }) {
    const { data, setData, post, processing, errors, setError, clearErrors } = useForm({
        name: '', category: 'business', authority: '', reference_number: '',
        vehicle_id: null, vehicle_document: null, asset_name: '', expiry_date: '', amount_due: '', amount_currency: 'TZS', notes: '',
        ...emptyPayment,
    });

    return (
        <DashboardLayout title="New Certificate">
            <Head title="New Certificate" />
            <Page>
            <Banner icon="➕" title="New certificate or licence" subtitle="Add it once, then get reminded before it expires" />
            <ComplianceForm {...{ data, setData, errors, categories, vehicles, vehicleDocuments, processing }}
                onSubmit={(e) => { e.preventDefault(); post('/system/compliance'); }}
                onGenerateInvoice={() => downloadInvoice(data, { setError, clearErrors })}
                backHref="/system/compliance" submitLabel="Save">
                <Section title="Payment and certificate" icon="💳" delay={0.2}>
                    <PaymentFields data={data} setData={setData} errors={errors} />
                </Section>
            </ComplianceForm>
            </Page>
        </DashboardLayout>
    );
}
