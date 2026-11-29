import { Head, useForm } from '@inertiajs/react';
import { Box, Text, Group, Stack } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import { useEffect } from 'react';
import DashboardLayout from '../../../../layouts/DashboardLayout';
import { useCan } from '../../../../lib/can';

const dk = { card: '#0F1E32', border: 'var(--c-border-color)', divider: 'rgba(255,255,255,0.06)', textPri: '#E2E8F0', textSec: 'var(--c-text-secondary)' };

export default function InspectionAlertsIndex({ users }) {
    const { colorScheme } = useMantineColorScheme();
    const isDark = colorScheme === 'dark';
    const textPri    = isDark ? dk.textPri : '#1E293B';
    const textSec    = isDark ? dk.textSec : '#64748B';
    const cardBg     = isDark ? dk.card : '#ffffff';
    const cardBorder = isDark ? dk.border : '#E2E8F0';
    const divider    = isDark ? dk.divider : '#F1F5F9';

    const can = useCan();
    const canManage = can('settings.edit');

    const { data, setData, post, processing, recentlySuccessful } = useForm({
        user_ids: users.filter(u => u.notify_inspection_reports).map(u => u.id),
    });

    useEffect(() => {
        setData('user_ids', users.filter(u => u.notify_inspection_reports).map(u => u.id));
    }, [users]);

    const toggle = (id) => {
        setData('user_ids', data.user_ids.includes(id) ? data.user_ids.filter(x => x !== id) : [...data.user_ids, id]);
    };

    const save = () => {
        post('/system/settings/inspection-alerts', { preserveScroll: true });
    };

    return (
        <DashboardLayout title="Inspection Alerts">
            <Head title="Inspection Alerts" />

            <Group justify="space-between" mb="xl" align="flex-start">
                <Stack gap={2}>
                    <Text fw={800} size="xl" style={{ color: textPri }}>Inspection Alerts</Text>
                    <Text size="sm" style={{ color: textSec }}>
                        Chagua wafanyakazi watakaopokea taarifa ya push pale dereva akiwasilisha ukaguzi wa gari (asubuhi/mchana/jioni).
                    </Text>
                </Stack>
                {canManage && (
                    <Box component="button" onClick={save} disabled={processing}
                        style={{ padding: '10px 22px', borderRadius: 10, background: 'linear-gradient(135deg,#1565C0,#2196F3)', color: '#fff', border: 'none', cursor: processing ? 'default' : 'pointer', fontWeight: 700, fontSize: 14, boxShadow: '0 4px 16px rgba(33,150,243,0.35)', opacity: processing ? 0.7 : 1 }}>
                        {processing ? 'Inasave…' : recentlySuccessful ? 'Imesave ✓' : 'Save'}
                    </Box>
                )}
            </Group>

            <Box style={{ background: cardBg, border: `1px solid ${cardBorder}`, borderRadius: 12, overflow: 'hidden' }}>
                {users.length === 0 ? (
                    <Box style={{ padding: '40px 20px', textAlign: 'center' }}>
                        <Text size="sm" style={{ color: textSec }}>Hakuna watumiaji wa staff waliopatikana.</Text>
                    </Box>
                ) : users.map((u, i) => (
                    <Box key={u.id} style={{ padding: '14px 20px', borderBottom: i < users.length - 1 ? `1px solid ${divider}` : 'none', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
                        <Box>
                            <Text fw={700} size="sm" style={{ color: textPri }}>{u.name}</Text>
                            <Text size="xs" style={{ color: textSec }}>{u.email}</Text>
                        </Box>
                        <Group gap="sm" align="center">
                            <input
                                type="checkbox"
                                id={`notify-${u.id}`}
                                checked={data.user_ids.includes(u.id)}
                                disabled={!canManage}
                                onChange={() => toggle(u.id)}
                            />
                            <Text size="sm" style={{ color: textSec }} component="label" htmlFor={`notify-${u.id}`}>Pokea taarifa</Text>
                        </Group>
                    </Box>
                ))}
            </Box>
        </DashboardLayout>
    );
}
