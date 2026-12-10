import { Link } from '@inertiajs/react';
import { Box, Text, Group, Stack, TextInput, Textarea, NumberInput, Select, Switch } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import { motion } from 'framer-motion';

const dk = { card: '#0F1E32', border: 'var(--c-border-color)', textPri: '#E2E8F0', textSec: 'var(--c-text-secondary)' };

export default function TollScheduleForm({ data, setData, errors, processing, onSubmit, backHref, currencies, submitLabel = 'Save' }) {
    const { colorScheme } = useMantineColorScheme();
    const isDark = colorScheme === 'dark';

    const cardBg     = isDark ? dk.card : '#ffffff';
    const cardBorder = isDark ? dk.border : '#E2E8F0';
    const textPri    = isDark ? dk.textPri : '#1E293B';
    const textSec    = isDark ? dk.textSec : '#64748B';
    const inputBg    = isDark ? 'rgba(255,255,255,0.04)' : '#F8FAFC';
    const divider    = isDark ? 'rgba(255,255,255,0.06)' : '#E2E8F0';

    const inputStyles = {
        label: { color: textSec, marginBottom: 4, fontSize: 13 },
        input: { background: inputBg, border: `1px solid ${cardBorder}`, color: textPri, borderRadius: 8 },
    };

    return (
        <form onSubmit={onSubmit}>
            <Box style={{ background: cardBg, border: `1px solid ${cardBorder}`, borderRadius: 14, overflow: 'hidden', marginBottom: 16 }}>
                <Box style={{ padding: '14px 20px', borderBottom: `1px solid ${divider}` }}>
                    <Group gap={8}>
                        <Text style={{ fontSize: 16 }}>🧾</Text>
                        <Text fw={700} size="sm" style={{ color: textPri }}>Route &amp; Official Toll</Text>
                    </Group>
                </Box>
                <Box style={{ padding: 20 }}>
                    <Stack gap="md">
                        <Group grow>
                            <TextInput
                                label="From"
                                placeholder="Nakonde"
                                required
                                value={data.route_from}
                                onChange={e => setData('route_from', e.target.value)}
                                error={errors.route_from}
                                styles={inputStyles}
                            />
                            <TextInput
                                label="To"
                                placeholder="e.g. Kasumbalesa"
                                required
                                value={data.route_to}
                                onChange={e => setData('route_to', e.target.value)}
                                error={errors.route_to}
                                styles={inputStyles}
                            />
                        </Group>

                        <Group grow>
                            <NumberInput
                                label="Official Toll (per trip)"
                                placeholder="0"
                                min={0}
                                decimalScale={2}
                                required
                                value={data.official_toll === '' ? undefined : data.official_toll}
                                onChange={v => setData('official_toll', v ?? 0)}
                                error={errors.official_toll}
                                styles={inputStyles}
                            />
                            <Select
                                label="Currency"
                                data={currencies}
                                value={data.currency}
                                onChange={v => setData('currency', v)}
                                error={errors.currency}
                                styles={inputStyles}
                            />
                        </Group>

                        <Textarea
                            label="Notes"
                            placeholder="Optional"
                            minRows={2}
                            value={data.notes}
                            onChange={e => setData('notes', e.target.value)}
                            error={errors.notes}
                            styles={inputStyles}
                        />

                        <Box style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
                            <Switch
                                checked={data.is_active}
                                onChange={e => setData('is_active', e.currentTarget.checked)}
                                label="Active"
                                styles={{ label: { color: textSec, fontSize: 13 } }}
                            />
                            <Text size="xs" style={{ color: textSec }}>
                                Inactive routes won't appear when logging a border crossing.
                            </Text>
                        </Box>
                    </Stack>
                </Box>
            </Box>

            <Group justify="flex-end" gap="md">
                <Box component={Link} href={backHref} style={{ padding: '10px 20px', borderRadius: 10, border: `1px solid ${cardBorder}`, color: textSec, textDecoration: 'none', fontSize: 14, fontWeight: 600 }}>Cancel</Box>
                <motion.div whileHover={{ scale: 1.03 }} whileTap={{ scale: 0.97 }}>
                    <Box component="button" type="submit" disabled={processing} style={{ padding: '10px 28px', borderRadius: 10, border: 'none', cursor: processing ? 'not-allowed' : 'pointer', background: 'linear-gradient(135deg, #1565C0, #2196F3)', color: '#fff', fontWeight: 700, fontSize: 14, boxShadow: '0 4px 16px rgba(33,150,243,0.35)', opacity: processing ? 0.7 : 1 }}>
                        {processing ? 'Saving…' : submitLabel}
                    </Box>
                </motion.div>
            </Group>
        </form>
    );
}
