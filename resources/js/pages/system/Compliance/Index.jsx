import { Head, Link, router } from '@inertiajs/react';
import { Box, Text, Group, SimpleGrid, TextInput, Select } from '@mantine/core';
import { useState } from 'react';
import { motion } from 'framer-motion';
import DashboardLayout from '../../../layouts/DashboardLayout';
import { useCan } from '../../../lib/can';
import { useTheme, Page, Banner, FadeIn, StateBadge, TimeLeft, STATES, fmtDate, daysText, primaryButton } from './shared';

const ICONS = { business: '🏢', vehicle: '🚛', property: '🏠', other: '📄' };

export default function ComplianceIndex({ items, stats, filters, categories }) {
    const { textPri, textSec, border, card, input } = useTheme();
    const [search, setSearch] = useState(filters.search ?? '');
    const can = useCan();
    const canDelete = can('compliance.delete');
    const canRenew = can('compliance.edit');
    const hasActions = canRenew || canDelete;
    const actionButton = { padding: '6px 14px', borderRadius: 8, background: 'transparent', fontWeight: 600, fontSize: 13, cursor: 'pointer', textDecoration: 'none' };
    const remove = (i) => confirm(`Delete ${i.name}?`) && router.delete(`/system/compliance/${i.id}`);

    const apply = (changes) => router.get('/system/compliance', { ...filters, search, ...changes }, { preserveState: true, replace: true });

    return (
        <DashboardLayout title="Certificates & Renewals">
            <Head title="Certificates & Renewals" />

            <Page>
            <Banner icon="📜" title="Certificates & Renewals" subtitle="Licences, certificates and their receipts, with expiry reminders">
                {can('compliance.create') && <Box component={Link} href="/system/compliance/create" style={{ ...primaryButton, background: '#fff', color: '#1565C0' }}>+ New</Box>}
            </Banner>

            <SimpleGrid cols={{ base: 2, sm: 4 }} spacing="md" mb="lg">
                {[
                    ['Total', stats.total, '#2196F3', '🗂️', ''],
                    ['Expired', stats.expired, STATES.expired.color, '⛔', 'expired'],
                    ['Expiring in 30 days', stats.soon, STATES.soon.color, '⏳', 'soon'],
                    ['Valid', stats.valid, STATES.valid.color, '✅', 'valid'],
                ].map(([label, value, color, icon, state], n) => (
                    <FadeIn key={label} delay={0.08 * n} whileHover={{ y: -4 }}
                        role="button" tabIndex={0} aria-pressed={(filters.state ?? '') === state}
                        onClick={() => apply({ state })}
                        onKeyDown={(e) => (e.key === 'Enter' || e.key === ' ') && (e.preventDefault(), apply({ state }))}
                        style={{
                            ...card, padding: '16px 18px', cursor: 'pointer', borderTop: `3px solid ${color}`,
                            boxShadow: `0 6px 18px ${color}1F`,
                            ...(state && filters.state === state ? { background: `${color}1F`, outline: `2px solid ${color}` } : {}),
                        }}>
                        <Group justify="space-between" wrap="nowrap">
                            <div>
                                <Text fw={800} style={{ color, fontSize: 28, lineHeight: 1.1 }}>{value}</Text>
                                <Text size="xs" style={{ color: textSec }}>{label}</Text>
                            </div>
                            <Box style={{ width: 42, height: 42, borderRadius: 12, background: `${color}1A`, display: 'grid', placeItems: 'center', fontSize: 20 }}>{icon}</Box>
                        </Group>
                    </FadeIn>
                ))}
            </SimpleGrid>

            <Group mb="md">
                <TextInput placeholder="Search name, plate, authority, number…" value={search} style={{ flex: 1 }} styles={input}
                    onChange={(e) => setSearch(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && apply({})} />
                <Select placeholder="All categories" clearable styles={input} value={filters.category ?? null}
                    data={Object.entries(categories).map(([value, label]) => ({ value, label }))} onChange={(v) => apply({ category: v ?? '' })} />
                <Select placeholder="All statuses" clearable styles={input} value={filters.state ?? null}
                    data={['expired', 'soon', 'valid'].map((value) => ({ value, label: STATES[value].label }))} onChange={(v) => apply({ state: v ?? '' })} />
            </Group>

            <Box style={{ ...card, overflowX: 'auto' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                    <thead>
                        <tr style={{ borderBottom: `1px solid ${border}` }}>
                            {['Name', 'For', 'Authority', 'Expires', 'Status', ...(hasActions ? ['Action'] : [])].map((h) => (
                                <th key={h} style={{ padding: '12px 16px', textAlign: 'left', fontSize: 12, color: textSec }}>{h}</th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {items.length === 0 && (
                            <tr><td colSpan={hasActions ? 6 : 5} style={{ padding: 48, textAlign: 'center', color: textSec }}>
                                <motion.div animate={{ y: [0, -6, 0] }} transition={{ duration: 2.4, repeat: Infinity }} style={{ fontSize: 40 }}>📭</motion.div>
                                Nothing here yet.
                            </td></tr>
                        )}
                        {items.map((i, n) => (
                            <motion.tr key={i.id} className="cr-row" style={{ borderBottom: `1px solid ${border}` }}
                                initial={{ opacity: 0, x: -12 }} animate={{ opacity: 1, x: 0 }} transition={{ delay: 0.3 + Math.min(n, 10) * 0.05 }}>
                                <td style={{ padding: '12px 16px', borderLeft: `4px solid ${STATES[i.state].color}` }}>
                                    <Group gap={12} wrap="nowrap">
                                    <Box style={{ width: 38, height: 38, flexShrink: 0, borderRadius: 10, background: 'rgba(33,150,243,0.1)', display: 'grid', placeItems: 'center', fontSize: 18 }}>{ICONS[i.category] ?? '📄'}</Box>
                                    <div>
                                    <Box component={Link} href={`/system/compliance/${i.id}`} style={{ color: '#3B82F6', textDecoration: 'none', fontWeight: 700, fontSize: 14 }}>{i.name}</Box>
                                    {i.reference_number && <Text size="xs" style={{ color: textSec }}>{i.reference_number}</Text>}
                                    </div>
                                    </Group>
                                </td>
                                <td style={{ padding: '12px 16px' }}>
                                    <Text size="sm" style={{ color: textPri }}>{i.subject}</Text>
                                    <Text size="xs" style={{ color: textSec }}>{i.category_label}</Text>
                                </td>
                                <td style={{ padding: '12px 16px' }}><Text size="sm" style={{ color: textSec }}>{i.authority ?? '—'}</Text></td>
                                <td style={{ padding: '12px 16px' }}>
                                    <Text size="sm" style={{ color: textPri }}>{fmtDate(i.expiry_date)}</Text>
                                    <Text size="xs" style={{ color: textSec }}>{daysText(i.days)}</Text>
                                    <TimeLeft days={i.days} state={i.state} />
                                </td>
                                <td style={{ padding: '12px 16px' }}><StateBadge state={i.state} /></td>
                                {hasActions && (
                                    <td style={{ padding: '12px 16px' }}>
                                        <Group gap={8} wrap="nowrap">
                                            {canRenew && (
                                                <Box component={Link} href={`/system/compliance/${i.id}#renew`} style={{ ...actionButton, border: '1px solid #2196F355', color: '#1565C0' }}>
                                                    Renew
                                                </Box>
                                            )}
                                            {canDelete && (
                                                <Box component="button" type="button" onClick={() => remove(i)} style={{ ...actionButton, border: '1px solid #EF444455', color: '#EF4444' }}>
                                                    Delete
                                                </Box>
                                            )}
                                        </Group>
                                    </td>
                                )}
                            </motion.tr>
                        ))}
                    </tbody>
                </table>
            </Box>
            </Page>
        </DashboardLayout>
    );
}
