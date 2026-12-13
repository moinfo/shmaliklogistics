import { Head, Link, router, useForm } from '@inertiajs/react';
import { Box, Text, Group, SimpleGrid } from '@mantine/core';
import { useEffect } from 'react';
import DashboardLayout from '../../../layouts/DashboardLayout';
import { useCan } from '../../../lib/can';
import { useTheme, Page, Banner, Section, StateBadge, PaymentFields, emptyPayment, fmtDate, daysText, primaryButton } from './shared';

export default function ShowCompliance({ item, renewals }) {
    const { textPri, textSec, border } = useTheme();
    const can = useCan();
    const { data, setData, post, processing, errors, reset } = useForm({ ...emptyPayment });

    // "Renew" in the list links here with #renew: bring the form into view.
    useEffect(() => {
        if (window.location.hash !== '#renew') return;
        const timer = setTimeout(() => document.getElementById('renew')?.scrollIntoView({ behavior: 'smooth' }), 500);

        return () => clearTimeout(timer);
    }, []);

    const submit = (e) => {
        e.preventDefault();
        post(`/system/compliance/${item.id}/renewals`, { preserveScroll: true, onSuccess: () => reset() });
    };
    const removeItem = () => confirm(`Delete ${item.name}?`) && router.delete(`/system/compliance/${item.id}`);
    const removePayment = (id) => confirm('Delete this payment and its files?') && router.delete(`/system/compliance/renewals/${id}`, { preserveScroll: true });

    const button = { padding: '8px 16px', borderRadius: 8, border: `1px solid ${border}`, background: 'transparent', color: textSec, textDecoration: 'none', fontWeight: 600, fontSize: 13, cursor: 'pointer' };
    const fileLink = (r, kind, label) => r[`${kind}_name`] && (
        <a href={`/system/compliance/renewals/${r.id}/${kind}`} style={{ color: '#3B82F6', fontSize: 13 }}>{label}</a>
    );

    return (
        <DashboardLayout title={item.name}>
            <Head title={item.name} />

            <Page>
            <Banner icon="📜" title={item.name} subtitle={<Box mt={6} style={{ background: '#fff', borderRadius: 20, display: 'inline-block' }}><StateBadge state={item.state} /></Box>}>
                {Number(item.amount_due) > 0 && <a href={`/system/compliance/${item.id}/invoice`} style={{ ...button, background: '#22C55E', borderColor: '#22C55E', color: '#fff' }}>Generate invoice</a>}
                {can('compliance.edit') && <Box component={Link} href={`/system/compliance/${item.id}/edit`} style={{ ...button, background: '#fff', color: '#1565C0' }}>Edit</Box>}
                {can('compliance.delete') && <Box component="button" onClick={removeItem} style={{ ...button, background: '#fff', color: '#EF4444' }}>Delete</Box>}
            </Banner>

            <Section title="Details" icon="🗒️">
                <SimpleGrid cols={{ base: 1, sm: 3 }} spacing="md">
                    {[
                        ['For', item.subject],
                        ['Category', item.category_label],
                        ['Authority', item.authority],
                        ['Reference number', item.reference_number],
                        ['Expiry date', item.expiry_date ? `${fmtDate(item.expiry_date)} (${daysText(item.days)})` : null],
                        ['Amount to be paid', Number(item.amount_due) > 0 ? `${item.amount_currency} ${new Intl.NumberFormat().format(item.amount_due)}` : 'Not set (add it in Edit to generate an invoice)'],
                        ['Notes', item.notes],
                    ].map(([label, value]) => (
                        <div key={label}>
                            <Text size="xs" style={{ color: textSec }}>{label}</Text>
                            <Text size="sm" fw={600} style={{ color: textPri, whiteSpace: 'pre-wrap' }}>{value || '—'}</Text>
                        </div>
                    ))}
                </SimpleGrid>
            </Section>

            <Section title="Payment history" icon="💳" delay={0.2}>
                {renewals.length === 0 ? (
                    <Text size="sm" style={{ color: textSec }}>No payments recorded yet.</Text>
                ) : (
                    <Box style={{ overflowX: 'auto' }}>
                        <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                            <thead>
                                <tr style={{ borderBottom: `1px solid ${border}` }}>
                                    {['Date paid', 'Amount', 'Valid until', 'Files', 'Entered by', ''].map((h, i) => (
                                        <th key={i} style={{ padding: '8px 10px', textAlign: 'left', fontSize: 12, color: textSec }}>{h}</th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {renewals.map((r) => (
                                    <tr key={r.id} className="cr-row" style={{ borderBottom: `1px solid ${border}`, color: textPri, fontSize: 13 }}>
                                        <td style={{ padding: 10 }}>{fmtDate(r.paid_date)}</td>
                                        <td style={{ padding: 10 }}>{r.amount === null ? '—' : `${r.currency} ${new Intl.NumberFormat().format(r.amount)}`}</td>
                                        <td style={{ padding: 10 }}>{fmtDate(r.expiry_date)}</td>
                                        <td style={{ padding: 10 }}>
                                            <Group gap={10}>{fileLink(r, 'receipt', 'Receipt')}{fileLink(r, 'certificate', 'Certificate')}</Group>
                                        </td>
                                        <td style={{ padding: 10 }}>{r.created_by ?? '—'}</td>
                                        <td style={{ padding: 10 }}>
                                            {can('compliance.delete') && <Box component="button" onClick={() => removePayment(r.id)} style={{ ...button, padding: '2px 8px', color: '#EF4444' }}>Delete</Box>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Box>
                )}
            </Section>

            {can('compliance.edit') && (
                <form id="renew" onSubmit={submit} style={{ scrollMarginTop: 80 }}>
                    <Section title="Renew / add a payment" icon="🔄" delay={0.3}>
                        <PaymentFields data={data} setData={setData} errors={errors} withExpiry />
                        <Group justify="flex-end" mt="md">
                            <Box component="button" type="submit" disabled={processing} style={{ ...primaryButton, opacity: processing ? 0.6 : 1 }}>
                                {processing ? 'Saving…' : 'Save payment'}
                            </Box>
                        </Group>
                    </Section>
                </form>
            )}

            <Box component={Link} href="/system/compliance" style={{ color: textSec, textDecoration: 'none', fontSize: 13 }}>← Back to the list</Box>
            </Page>
        </DashboardLayout>
    );
}
