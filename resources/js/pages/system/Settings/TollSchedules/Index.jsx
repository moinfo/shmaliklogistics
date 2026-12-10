import { Head, Link, router, usePage } from '@inertiajs/react';
import { Box, Text, Group, Stack, Tooltip, ActionIcon } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import { motion } from 'framer-motion';
import DashboardLayout from '../../../../layouts/DashboardLayout';
import { useCan } from '../../../../lib/can';

const dk = { card: '#0F1E32', border: 'var(--c-border-color)', divider: 'rgba(255,255,255,0.06)', textPri: '#E2E8F0', textSec: 'var(--c-text-secondary)', textMut: 'var(--c-text-muted)', cardHov: '#132436' };

function fmt(n) { return Number(n ?? 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }); }

export default function TollSchedulesIndex({ schedules }) {
    const { colorScheme } = useMantineColorScheme();
    const isDark = colorScheme === 'dark';
    const { props } = usePage();

    const cardBg     = isDark ? dk.card : '#ffffff';
    const cardBorder = isDark ? dk.border : '#E2E8F0';
    const textPri    = isDark ? dk.textPri : '#1E293B';
    const textSec    = isDark ? dk.textSec : '#64748B';
    const textMut    = isDark ? dk.textMut : 'var(--c-text-secondary)';
    const divider    = isDark ? dk.divider : '#E2E8F0';
    const rowHov     = isDark ? dk.cardHov : '#F8FAFC';

    const flash = props.flash ?? {};
    const can = useCan();
    const canManage = can('settings.edit');

    const confirmDelete = (s) => {
        if (window.confirm(`Remove toll schedule "${s.route_from} → ${s.route_to}"?`)) {
            router.delete(`/system/settings/toll-schedules/${s.id}`);
        }
    };

    return (
        <DashboardLayout title="Settings · Toll Schedule">
            <Head title="Toll Schedule" />

            {flash.success && (
                <motion.div initial={{ opacity: 0, y: -8 }} animate={{ opacity: 1, y: 0 }} style={{ background: 'rgba(34,197,94,0.12)', border: '1px solid rgba(34,197,94,0.3)', borderRadius: 10, padding: '10px 16px', marginBottom: 16 }}>
                    <Text size="sm" style={{ color: '#22C55E' }}>✓ {flash.success}</Text>
                </motion.div>
            )}

            <Group justify="space-between" mb="xl">
                <Stack gap={2}>
                    <Text fw={800} size="xl" style={{ color: textPri }}>Toll Schedule</Text>
                    <Text size="sm" style={{ color: textSec }}>Official per-route toll amounts — any permit or border payment above these is flagged as an overcharge</Text>
                </Stack>
                {canManage && (
                    <motion.div whileHover={{ scale: 1.03 }} whileTap={{ scale: 0.97 }}>
                        <Box
                            component={Link} href="/system/settings/toll-schedules/create"
                            style={{ display: 'inline-flex', alignItems: 'center', gap: 8, background: 'linear-gradient(135deg, #1565C0, #2196F3)', color: '#fff', fontWeight: 700, fontSize: 14, padding: '10px 20px', borderRadius: 10, textDecoration: 'none', boxShadow: '0 4px 16px rgba(33,150,243,0.35)' }}
                        >
                            <Text size="sm">＋</Text> Add Route
                        </Box>
                    </motion.div>
                )}
            </Group>

            <Box style={{ background: cardBg, border: `1px solid ${cardBorder}`, borderRadius: 14, overflow: 'hidden' }}>
                <Box style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 140px 90px 90px', borderBottom: `1px solid ${divider}`, padding: '10px 20px' }}>
                    {['From', 'To', 'Official Toll', 'Active', ''].map((h, i) => (
                        <Text key={i} size="10px" fw={700} style={{ color: textMut, textTransform: 'uppercase', letterSpacing: 1 }}>{h}</Text>
                    ))}
                </Box>

                {schedules.length === 0 ? (
                    <Box style={{ textAlign: 'center', padding: '60px 0' }}>
                        <Text style={{ fontSize: '2rem', marginBottom: 10 }}>🧾</Text>
                        <Text fw={600} style={{ color: textPri }}>No toll routes defined</Text>
                        <Text size="sm" style={{ color: textMut, marginTop: 4 }}>Add the official toll schedule to get started</Text>
                    </Box>
                ) : (
                    schedules.map((s, i) => (
                        <motion.div key={s.id} initial={{ opacity: 0 }} animate={{ opacity: 1 }} transition={{ delay: i * 0.03 }}>
                            <Box
                                style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 140px 90px 90px', padding: '13px 20px', borderBottom: `1px solid ${divider}`, alignItems: 'center', transition: 'background 0.15s' }}
                                onMouseEnter={e => e.currentTarget.style.background = rowHov}
                                onMouseLeave={e => e.currentTarget.style.background = 'transparent'}
                            >
                                <Text size="sm" fw={600} style={{ color: textPri }}>{s.route_from}</Text>
                                <Text size="sm" fw={600} style={{ color: textPri }}>{s.route_to}</Text>
                                <Text size="sm" style={{ color: textSec, fontFamily: 'monospace' }}>{s.currency} {fmt(s.official_toll)}</Text>

                                <Box>
                                    <Box style={{ display: 'inline-flex', alignItems: 'center', gap: 5, background: s.is_active ? 'rgba(34,197,94,0.1)' : 'rgba(239,68,68,0.08)', border: `1px solid ${s.is_active ? 'rgba(34,197,94,0.3)' : 'rgba(239,68,68,0.2)'}`, borderRadius: 20, padding: '3px 10px' }}>
                                        <Box style={{ width: 5, height: 5, borderRadius: '50%', background: s.is_active ? '#22C55E' : '#EF4444' }} />
                                        <Text size="xs" fw={600} style={{ color: s.is_active ? '#22C55E' : '#EF4444' }}>{s.is_active ? 'Active' : 'Inactive'}</Text>
                                    </Box>
                                </Box>

                                <Group gap={4} justify="flex-end">
                                    {canManage && (
                                        <Tooltip label="Edit">
                                            <ActionIcon component={Link} href={`/system/settings/toll-schedules/${s.id}/edit`} variant="subtle" size="sm" style={{ color: textMut }}>✏️</ActionIcon>
                                        </Tooltip>
                                    )}
                                    {canManage && (
                                        <Tooltip label="Delete">
                                            <ActionIcon onClick={() => confirmDelete(s)} variant="subtle" size="sm" style={{ color: '#EF4444' }}>🗑️</ActionIcon>
                                        </Tooltip>
                                    )}
                                </Group>
                            </Box>
                        </motion.div>
                    ))
                )}
            </Box>
        </DashboardLayout>
    );
}
