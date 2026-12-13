import { Link } from '@inertiajs/react';
import { Box, Group, TextInput, NumberInput, Select, Textarea, SimpleGrid } from '@mantine/core';
import DatePicker from '../../../components/DatePicker';
import { useTheme, Section, primaryButton, CURRENCIES } from './shared';

export default function ComplianceForm({ data, setData, errors, categories, vehicles, vehicleDocuments, processing, onSubmit, onGenerateInvoice, backHref, submitLabel, children }) {
    const { input, textSec } = useTheme();
    const field = (key) => ({ value: data[key] ?? '', onChange: (e) => setData(key, e.target.value), error: errors[key], styles: input });

    return (
        <form onSubmit={onSubmit}>
            <Section title="Item" icon="📝">
                <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
                    <TextInput label="Name" placeholder="e.g. Business Licence" required {...field('name')} />
                    <Select label="Category" required data={Object.entries(categories).map(([value, label]) => ({ value, label }))}
                        value={data.category} onChange={(v) => setData('category', v ?? '')} error={errors.category} styles={input} />
                    <TextInput label="Authority" placeholder="e.g. TRA, LATRA, BRELA" {...field('authority')} />
                    <TextInput label="Reference / certificate number" {...field('reference_number')} />
                    <Select label="Vehicle (if it belongs to one)" searchable clearable
                        data={vehicles.map((v) => ({ value: String(v.id), label: v.plate }))}
                        value={data.vehicle_id ? String(data.vehicle_id) : null}
                        onChange={(v) => setData((d) => ({ ...d, vehicle_id: v ? Number(v) : null, vehicle_document: v ? d.vehicle_document : null }))}
                        error={errors.vehicle_id} styles={input} />
                    {data.vehicle_id && (
                        <Select label="Vehicle document it renews" clearable description="Keeps the date on the vehicle in step"
                            data={Object.entries(vehicleDocuments).map(([value, label]) => ({ value, label }))}
                            value={data.vehicle_document} onChange={(v) => setData('vehicle_document', v)} error={errors.vehicle_document} styles={input} />
                    )}
                    <DatePicker label="Expiry date" value={data.expiry_date} onChange={(v) => setData('expiry_date', v)} error={errors.expiry_date} styles={input} />
                    <NumberInput label="Amount to be paid" description="Needed to generate an invoice" min={0} thousandSeparator=","
                        value={data.amount_due} onChange={(v) => setData('amount_due', v)} error={errors.amount_due} styles={input} />
                    <Select label="Currency" description="Of the amount to be paid" data={CURRENCIES}
                        value={data.amount_currency} onChange={(v) => setData('amount_currency', v ?? 'TZS')} styles={input} />
                    <Textarea label="Notes" {...field('notes')} />
                    <Box style={{ alignSelf: 'end' }}>
                        <Box component="button" type="button" disabled={processing} onClick={onGenerateInvoice}
                            style={{ ...primaryButton, width: '100%', background: 'linear-gradient(135deg,#15803D,#22C55E)', opacity: processing ? 0.6 : 1 }}>
                            Generate invoice
                        </Box>
                    </Box>
                </SimpleGrid>
            </Section>

            {children}

            <Group justify="space-between">
                <Box component={Link} href={backHref} style={{ color: textSec, textDecoration: 'none', fontSize: 13 }}>← Back</Box>
                <Box component="button" type="submit" disabled={processing} style={{ ...primaryButton, opacity: processing ? 0.6 : 1 }}>
                    {processing ? 'Saving…' : submitLabel}
                </Box>
            </Group>
        </form>
    );
}
