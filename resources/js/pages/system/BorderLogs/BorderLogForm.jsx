import { Link } from '@inertiajs/react';
import { Box, Text, Group, Stack, SimpleGrid, TextInput, Textarea, Select, NumberInput, Switch } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import { motion } from 'framer-motion';

const dk = { card: '#0F1E32', border: 'var(--c-border-color)', divider: 'rgba(255,255,255,0.06)', textPri: '#E2E8F0', textSec: 'var(--c-text-secondary)' };

function Section({ title, icon, children, isDark }) {
    const cardBg     = isDark ? dk.card : '#ffffff';
    const cardBorder = isDark ? dk.border : '#E2E8F0';
    const textPri    = isDark ? dk.textPri : '#1E293B';
    const divider    = isDark ? dk.divider : '#E2E8F0';
    return (
        <Box style={{ background: cardBg, border: `1px solid ${cardBorder}`, borderRadius: 14, overflow: 'hidden', marginBottom: 16 }}>
            <Box style={{ padding: '14px 20px', borderBottom: `1px solid ${divider}` }}>
                <Group gap={8}>
                    {icon && <Text style={{ fontSize: 16 }}>{icon}</Text>}
                    <Text fw={700} size="sm" style={{ color: textPri }}>{title}</Text>
                </Group>
            </Box>
            <Box style={{ padding: '20px' }}>{children}</Box>
        </Box>
    );
}

// datetime-local wants "YYYY-MM-DDTHH:mm" — trims the seconds/offset a raw DB value carries.
const toLocalInput = (v) => (v ? String(v).slice(0, 16).replace(' ', 'T') : '');

export default function BorderLogForm({
    data, setData, errors, processing, onSubmit, backHref,
    tollSchedules = [], trips = [], permits = [], vehicles = [],
    submitLabel = 'Save Border Log',
}) {
    const { colorScheme } = useMantineColorScheme();
    const isDark     = colorScheme === 'dark';
    const cardBorder = isDark ? dk.border : '#E2E8F0';
    const textPri    = isDark ? dk.textPri : '#1E293B';
    const textSec    = isDark ? dk.textSec : '#64748B';
    const inputBg    = isDark ? 'rgba(255,255,255,0.04)' : '#F8FAFC';

    const inputStyles = {
        label: { color: textSec, marginBottom: 4, fontSize: 13 },
        input: { background: inputBg, border: `1px solid ${cardBorder}`, color: textPri, borderRadius: 8 },
    };
    const dropdownStyle = { background: isDark ? '#0F1E32' : '#fff', border: `1px solid ${cardBorder}` };
    const numStyles = { ...inputStyles, section: { color: textSec } };

    const tripData = [
        { value: '', label: 'Not linked to a trip' },
        ...trips.map(t => ({ value: String(t.id), label: `${t.trip_number} · ${t.route_from} → ${t.route_to} (${t.vehicle_plate})` })),
    ];
    const permitData = [
        { value: '', label: 'Not linked to a permit' },
        ...permits.map(p => ({ value: String(p.id), label: `${p.permit_type}${p.permit_number ? ' · ' + p.permit_number : ''} (${p.vehicle_plate})` })),
    ];
    const vehicleData = vehicles.map(v => ({ value: v.plate, label: v.plate }));
    const scheduleData = [
        { value: '', label: 'No matching route' },
        ...tollSchedules.map(s => ({ value: String(s.id), label: `${s.route_from} → ${s.route_to} (${s.currency} ${Number(s.official_toll).toLocaleString()})` })),
    ];

    const handleTripChange = (val) => {
        const trip = trips.find(t => String(t.id) === val);
        setData({ ...data, trip_id: val ? Number(val) : null, ...(trip?.vehicle_plate ? { vehicle_plate: trip.vehicle_plate } : {}) });
    };

    const handleScheduleChange = (val) => {
        const schedule = tollSchedules.find(s => String(s.id) === val);
        setData({ ...data, toll_schedule_id: val ? Number(val) : null, official_amount: schedule ? Number(schedule.official_toll) : data.official_amount, currency: schedule?.currency ?? data.currency });
    };

    const overcharge = Math.max(0, Number(data.amount_paid || 0) - Number(data.official_amount || 0));

    return (
        <form onSubmit={onSubmit}>
            <Section title="Crossing" icon="🚧" isDark={isDark}>
                <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
                    <Select
                        label="Vehicle Plate" required
                        placeholder="Select vehicle…"
                        searchable clearable
                        value={data.vehicle_plate || null}
                        onChange={v => setData('vehicle_plate', v ?? '')}
                        data={vehicleData}
                        error={errors.vehicle_plate}
                        styles={{ ...inputStyles, dropdown: dropdownStyle }}
                        nothingFoundMessage="No vehicles found"
                    />
                    <TextInput
                        label="Border Name" required
                        value={data.border_name}
                        onChange={e => setData('border_name', e.target.value)}
                        error={errors.border_name}
                        styles={inputStyles}
                    />
                    <Select
                        label="Linked Trip (optional)"
                        placeholder="None"
                        value={data.trip_id ? String(data.trip_id) : ''}
                        onChange={handleTripChange}
                        data={tripData}
                        searchable
                        styles={{ ...inputStyles, dropdown: dropdownStyle }}
                    />
                    <Select
                        label="Linked Permit (optional)"
                        placeholder="None"
                        value={data.permit_id ? String(data.permit_id) : ''}
                        onChange={v => setData('permit_id', v ? Number(v) : null)}
                        data={permitData}
                        searchable
                        styles={{ ...inputStyles, dropdown: dropdownStyle }}
                    />
                    <TextInput
                        label="Border Officer"
                        placeholder="Name of accountable officer"
                        value={data.officer_name ?? ''}
                        onChange={e => setData('officer_name', e.target.value)}
                        error={errors.officer_name}
                        styles={inputStyles}
                    />
                </SimpleGrid>
            </Section>

            <Section title="Times" icon="🕐" isDark={isDark}>
                <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
                    <TextInput
                        label="Arrived At" required type="datetime-local"
                        value={toLocalInput(data.arrived_at)}
                        onChange={e => setData('arrived_at', e.target.value)}
                        error={errors.arrived_at}
                        styles={inputStyles}
                    />
                    <TextInput
                        label="Permit Received At" type="datetime-local"
                        description="Leave blank if still waiting"
                        value={toLocalInput(data.permit_received_at)}
                        onChange={e => setData('permit_received_at', e.target.value)}
                        error={errors.permit_received_at}
                        styles={{ ...inputStyles, description: { color: textSec, fontSize: 12 } }}
                    />
                </SimpleGrid>
            </Section>

            <Section title="Toll / Permit Amount" icon="💵" isDark={isDark}>
                <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
                    <Select
                        label="Route (official schedule)"
                        placeholder="Select route…"
                        value={data.toll_schedule_id ? String(data.toll_schedule_id) : ''}
                        onChange={handleScheduleChange}
                        data={scheduleData}
                        searchable
                        styles={{ ...inputStyles, dropdown: dropdownStyle }}
                    />
                    <Select
                        label="Currency"
                        value={data.currency ?? 'USD'}
                        onChange={v => setData('currency', v)}
                        data={['USD', 'TZS', 'ZMW', 'CDF', 'MWK', 'KES', 'ZAR'].map(c => ({ value: c, label: c }))}
                        styles={{ ...inputStyles, dropdown: dropdownStyle }}
                    />
                    <NumberInput
                        label="Official Amount" required min={0} decimalScale={2}
                        description="From the toll schedule — adjust only if the route isn't listed"
                        value={data.official_amount === '' ? undefined : data.official_amount}
                        onChange={v => setData('official_amount', v ?? 0)}
                        error={errors.official_amount}
                        styles={{ ...numStyles, description: { color: textSec, fontSize: 12 } }}
                    />
                    <NumberInput
                        label="Amount Actually Paid" required min={0} decimalScale={2}
                        value={data.amount_paid === '' ? undefined : data.amount_paid}
                        onChange={v => setData('amount_paid', v ?? 0)}
                        error={errors.amount_paid}
                        styles={numStyles}
                    />
                </SimpleGrid>

                {overcharge > 0 && (
                    <Box mt="md" style={{ background: 'rgba(245,158,11,0.1)', border: '1px solid rgba(245,158,11,0.3)', borderRadius: 10, padding: '10px 16px' }}>
                        <Text size="sm" fw={700} style={{ color: '#F59E0B' }}>
                            ⚠️ Overcharge: {data.currency} {overcharge.toLocaleString()} above the official amount
                        </Text>
                    </Box>
                )}
            </Section>

            <Section title="Border Return / Delay" icon="⏱️" isDark={isDark}>
                <Stack gap="md">
                    <Switch
                        checked={data.returned_to_border}
                        onChange={e => setData('returned_to_border', e.currentTarget.checked)}
                        label="Driver was sent back to wait for permit/toll"
                        styles={{ label: { color: textPri, fontSize: 14, fontWeight: 600 } }}
                    />
                    {data.returned_to_border && (
                        <Textarea
                            label="Return Reason" required
                            placeholder="What were they told to wait for?"
                            minRows={2}
                            value={data.return_reason ?? ''}
                            onChange={e => setData('return_reason', e.target.value)}
                            error={errors.return_reason}
                            styles={inputStyles}
                        />
                    )}
                    <NumberInput
                        label="Days Lost on This Trip" min={0} decimalScale={2}
                        placeholder="0"
                        value={data.delay_days === '' || data.delay_days === null ? undefined : data.delay_days}
                        onChange={v => setData('delay_days', v ?? null)}
                        error={errors.delay_days}
                        styles={{ ...numStyles, root: { maxWidth: 220 } }}
                    />
                </Stack>
            </Section>

            <Section title="Notes" icon="📝" isDark={isDark}>
                <Textarea placeholder="Additional notes…" minRows={3} value={data.notes ?? ''} onChange={e => setData('notes', e.target.value)} styles={{ label: inputStyles.label, input: { ...inputStyles.input, resize: 'vertical' } }} />
            </Section>

            <Group justify="flex-end" gap="md">
                <Box component={Link} href={backHref} style={{ padding: '10px 20px', borderRadius: 10, border: `1px solid ${cardBorder}`, color: textSec, textDecoration: 'none', fontSize: 14, fontWeight: 600 }}>Cancel</Box>
                <motion.div whileHover={{ scale: 1.03 }} whileTap={{ scale: 0.97 }}>
                    <Box component="button" type="submit" disabled={processing} style={{ padding: '10px 28px', borderRadius: 10, border: 'none', cursor: processing ? 'not-allowed' : 'pointer', background: 'linear-gradient(135deg,#1565C0,#2196F3)', color: '#fff', fontWeight: 700, fontSize: 14, boxShadow: '0 4px 16px rgba(33,150,243,0.35)', opacity: processing ? 0.7 : 1 }}>
                        {processing ? 'Saving…' : submitLabel}
                    </Box>
                </motion.div>
            </Group>
        </form>
    );
}
