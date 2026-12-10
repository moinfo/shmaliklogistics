import { Head, Link, router } from '@inertiajs/react';
import { Box, Text, Group, Stack, SimpleGrid, TextInput, Checkbox, ActionIcon, Pagination } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import { useState } from 'react';
import { motion } from 'framer-motion';
import DashboardLayout from '../../../layouts/DashboardLayout';
import { useCan } from '../../../lib/can';

const dk = { card: '#0F1E32', border: 'var(--c-border-color)', divider: 'rgba(255,255,255,0.06)', textPri: '#E2E8F0', textSec: 'var(--c-text-secondary)' };

const money = (n) => new Intl.NumberFormat().format(Number(n ?? 0));

export default function BorderLogsIndex({ logs, stats, filters, period }) {
    const { colorScheme } = useMantineColorScheme();
    const isDark = colorScheme === 'dark';
    const textPri    = isDark ? dk.textPri : '#1E293B';
    const textSec    = isDark ? dk.textSec : '#64748B';
    const cardBorder = isDark ? dk.border : '#E2E8F0';
    const rowHover    = isDark ? 'rgba(255,255,255,0.03)' : '#F8FAFC';

    const [search, setSearch]           = useState(filters.search ?? '');
    const [returnedOnly, setReturnedOnly] = useState(!!filters.returned_only);
    const [startDate, setStartDate]     = useState(period.start);
    const [endDate, setEndDate]         = useState(period.end);
    const can = useCan();

    const applyFilters = (overrides = {}) => {
        router.get('/system/border-logs', {
            search, returned_only: returnedOnly ? 1 : 0, start_date: startDate, end_date: endDate, ...overrides,
        }, { preserveState: true, replace: true });
    };

    const confirmDelete = (log) => {
        if (window.confirm(`Delete border log for ${log.vehicle_plate} on ${log.arrived_at}?`)) {
            router.delete(`/system/border-logs/${log.id}`);
        }
    };

    const fmtDateTime = (d) => d ? new Date(d).toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';

    const inputStyles = { input: { background: isDark ? 'rgba(255,255,255,0.04)' : '#F8FAFC', border: `1px solid ${cardBorder}`, color: textPri, borderRadius: 8 } };

    return (
        <DashboardLayout title="Border Logs">
            <Head title="Border Logs" />

            <Group justify="space-between" mb="xl" align="flex-start">
                <Stack gap={2}>
                    <Text fw={800} size="xl" style={{ color: textPri }}>Border Logs — Tunduma / Nakonde</Text>
                    <Text size="sm" style={{ color: textSec }}>Arrival, permit, amount paid vs official toll, officer, and any return to wait — reviewed monthly</Text>
                </Stack>
                {can('border_logs.create') && (
                    <motion.div whileHover={{ scale: 1.03 }} whileTap={{ scale: 0.97 }}>
                        <Box component={Link} href="/system/border-logs/create" style={{ padding: '10px 20px', borderRadius: 10, background: 'linear-gradient(135deg,#1565C0,#2196F3)', color: '#fff', textDecoration: 'none', fontWeight: 700, fontSize: 14, boxShadow: '0 4px 16px rgba(33,150,243,0.35)' }}>
                            + New Border Log
                        </Box>
                    </motion.div>
                )}
            </Group>

            <SimpleGrid cols={{ base: 2, sm: 3, md: 7 }} spacing="md" mb="xl">
                {[
                    { label: 'Crossings', value: stats.count, icon: '🚧', color: undefined },
                    { label: 'Official (USD)', value: money(stats.total_official), icon: '📋', color: undefined },
                    { label: 'Paid (USD)', value: money(stats.total_paid), icon: '💵', color: undefined },
                    { label: 'Overcharge (USD)', value: money(stats.total_overcharge), icon: '⚠️', color: '#F59E0B' },
                    { label: 'Returned to border', value: stats.returned_count, icon: '↩️', color: '#EF4444' },
                    { label: 'Delay (days)', value: stats.total_delay_days, icon: '⏱️', color: '#EF4444' },
                    stats.estimated_delay_cost !== null
                        ? { label: `Est. Delay Cost (USD @ ${money(stats.idle_day_cost)}/day)`, value: money(stats.estimated_delay_cost), icon: '📉', color: '#EF4444' }
                        : { label: 'Est. Delay Cost', value: 'Set $/day', icon: '📉', color: undefined, href: '/system/settings/company' },
                ].map(s => (
                    <Box key={s.label} component={s.href ? Link : 'div'} href={s.href} style={{ background: isDark ? dk.card : '#fff', border: `1px solid ${cardBorder}`, borderRadius: 12, padding: '14px 16px', textDecoration: 'none', display: 'block' }}>
                        <Group gap={8} wrap="nowrap">
                            <Text style={{ fontSize: 18 }}>{s.icon}</Text>
                            <div>
                                <Text size="lg" fw={800} style={{ color: s.color ?? textPri, lineHeight: 1 }}>{s.value}</Text>
                                <Text size="xs" style={{ color: textSec }}>{s.label}</Text>
                            </div>
                        </Group>
                    </Box>
                ))}
            </SimpleGrid>

            {/* Filters */}
            <Box style={{ background: isDark ? dk.card : '#fff', border: `1px solid ${cardBorder}`, borderRadius: 12, padding: '16px 20px', marginBottom: 16 }}>
                <Group gap="md" align="flex-end">
                    <TextInput label="Search" placeholder="Plate, officer, border…" value={search} onChange={e => setSearch(e.target.value)} onKeyDown={e => e.key === 'Enter' && applyFilters()} style={{ flex: 1 }}
                        styles={{ ...inputStyles, label: { color: textSec, fontSize: 12, marginBottom: 4 } }} />
                    <TextInput label="From" type="date" value={startDate} onChange={e => setStartDate(e.target.value)} styles={{ ...inputStyles, label: { color: textSec, fontSize: 12, marginBottom: 4 } }} />
                    <TextInput label="To" type="date" value={endDate} onChange={e => setEndDate(e.target.value)} styles={{ ...inputStyles, label: { color: textSec, fontSize: 12, marginBottom: 4 } }} />
                    <Checkbox label="Returned only" checked={returnedOnly} onChange={e => setReturnedOnly(e.currentTarget.checked)} styles={{ label: { color: textSec, fontSize: 13 } }} />
                    <Box component="button" onClick={() => applyFilters()} style={{ padding: '8px 18px', borderRadius: 8, background: '#2196F3', color: '#fff', border: 'none', cursor: 'pointer', fontWeight: 600, fontSize: 13 }}>Apply</Box>
                </Group>
            </Box>

            <Box style={{ background: isDark ? dk.card : '#fff', border: `1px solid ${cardBorder}`, borderRadius: 12, overflow: 'hidden' }}>
                <Box style={{ overflowX: 'auto' }}>
                    <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                        <thead>
                            <tr style={{ borderBottom: `1px solid ${isDark ? dk.divider : '#E2E8F0'}` }}>
                                {['Vehicle / Route', 'Officer', 'Arrived', 'Permit Received', 'Official', 'Paid', 'Overcharge', 'Returned', 'Delay (d)', ''].map((h, i) => (
                                    <th key={i} style={{ padding: '12px 16px', textAlign: 'left', fontSize: 12, fontWeight: 700, color: textSec }}>{h}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {logs.data.length === 0 ? (
                                <tr><td colSpan={10} style={{ padding: 40, textAlign: 'center', color: textSec }}>No border logs for this period.</td></tr>
                            ) : logs.data.map(l => (
                                <tr key={l.id} style={{ borderBottom: `1px solid ${isDark ? dk.divider : '#F1F5F9'}` }}
                                    onMouseEnter={e => e.currentTarget.style.background = rowHover}
                                    onMouseLeave={e => e.currentTarget.style.background = 'transparent'}>
                                    <td style={{ padding: '14px 16px' }}>
                                        <Text size="sm" fw={700} style={{ color: '#3B82F6', fontFamily: 'monospace' }}>{l.vehicle_plate}</Text>
                                        {l.toll_schedule && <Text size="xs" style={{ color: textSec }}>{l.toll_schedule.route_from} → {l.toll_schedule.route_to}</Text>}
                                        {l.trip && <Box component={Link} href={`/system/trips/${l.trip.id}`} style={{ color: textSec, textDecoration: 'none', fontSize: 11 }}>{l.trip.trip_number}</Box>}
                                    </td>
                                    <td style={{ padding: '14px 16px' }}><Text size="sm" style={{ color: textPri }}>{l.officer_name || '—'}</Text></td>
                                    <td style={{ padding: '14px 16px' }}><Text size="xs" style={{ color: textSec }}>{fmtDateTime(l.arrived_at)}</Text></td>
                                    <td style={{ padding: '14px 16px' }}><Text size="xs" style={{ color: textSec }}>{fmtDateTime(l.permit_received_at)}</Text></td>
                                    <td style={{ padding: '14px 16px' }}><Text size="sm" style={{ color: textSec }}>{l.currency} {money(l.official_amount)}</Text></td>
                                    <td style={{ padding: '14px 16px' }}><Text size="sm" fw={600} style={{ color: textPri }}>{l.currency} {money(l.amount_paid)}</Text></td>
                                    <td style={{ padding: '14px 16px' }}>
                                        <Text size="sm" fw={700} style={{ color: Number(l.overcharge_amount) > 0 ? '#F59E0B' : textSec }}>
                                            {Number(l.overcharge_amount) > 0 ? `${l.currency} ${money(l.overcharge_amount)}` : '—'}
                                        </Text>
                                    </td>
                                    <td style={{ padding: '14px 16px' }}>
                                        {l.returned_to_border ? (
                                            <Text size="xs" fw={700} style={{ color: '#EF4444' }}>↩ Yes</Text>
                                        ) : <Text size="xs" style={{ color: textSec }}>No</Text>}
                                    </td>
                                    <td style={{ padding: '14px 16px' }}><Text size="sm" style={{ color: l.delay_days > 0 ? '#EF4444' : textSec }}>{l.delay_days ?? '—'}</Text></td>
                                    <td style={{ padding: '14px 16px', textAlign: 'right' }}>
                                        <Group gap={6} justify="flex-end">
                                            {can('border_logs.edit') && (
                                                <ActionIcon component={Link} href={`/system/border-logs/${l.id}/edit`} variant="subtle" size="sm" style={{ color: textSec }}>✏️</ActionIcon>
                                            )}
                                            {can('border_logs.delete') && (
                                                <ActionIcon onClick={() => confirmDelete(l)} variant="subtle" size="sm" style={{ color: '#EF4444' }}>🗑️</ActionIcon>
                                            )}
                                        </Group>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Box>
                {logs.last_page > 1 && (
                    <Box style={{ padding: '16px 20px', borderTop: `1px solid ${isDark ? dk.divider : '#E2E8F0'}` }}>
                        <Pagination total={logs.last_page} value={logs.current_page} onChange={p => router.get('/system/border-logs', { ...filters, start_date: startDate, end_date: endDate, page: p })} size="sm" />
                    </Box>
                )}
            </Box>
        </DashboardLayout>
    );
}
