import { Box, Text, Group, NumberInput, Select, Textarea, FileInput, SimpleGrid } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import { motion, MotionConfig } from 'framer-motion';
import DatePicker from '../../../components/DatePicker';

export const STATES = {
    expired: { label: 'Expired', color: '#EF4444' },
    soon:    { label: 'Expiring soon', color: '#F59E0B' },
    valid:   { label: 'Valid', color: '#22C55E' },
    unknown: { label: 'No date', color: '#94A3B8' },
};

export const CURRENCIES = ['TZS', 'USD', 'KES', 'ZMW', 'ZAR'];

export const fmtDate = (d) => d ? new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—';

export const daysText = (days) => days === null ? '' : days < 0 ? `${-days} day(s) ago` : days === 0 ? 'today' : `in ${days} day(s)`;

/** Download a payment request built from the form. Nothing is saved. */
export async function downloadInvoice(data, { setError, clearErrors }) {
    clearErrors();
    const { receipt, certificate, ...fields } = data;
    const token = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
    const response = await fetch('/system/compliance/invoice', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': token },
        body: JSON.stringify(fields),
    });

    if (response.status === 422) {
        const { errors } = await response.json();
        setError(Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0]])));
        return;
    }
    if (!response.ok) {
        alert('The invoice could not be created. Refresh the page and try again.');
        return;
    }

    const link = document.createElement('a');
    link.href = URL.createObjectURL(await response.blob());
    link.download = response.headers.get('content-disposition')?.match(/filename="?([^";]+)/)?.[1] ?? 'invoice.pdf';
    link.click();
    URL.revokeObjectURL(link.href);
}

export function useTheme() {
    const { colorScheme } = useMantineColorScheme();
    const isDark = colorScheme === 'dark';
    const textPri = isDark ? '#E2E8F0' : '#1E293B';
    const textSec = isDark ? 'var(--c-text-secondary)' : '#64748B';
    const border  = isDark ? 'var(--c-border-color)' : '#E2E8F0';
    const card    = { background: isDark ? '#0F1E32' : '#fff', border: `1px solid ${border}`, borderRadius: 12 };
    const input   = {
        input: { background: isDark ? 'rgba(255,255,255,0.04)' : '#F8FAFC', border: `1px solid ${border}`, color: textPri, borderRadius: 8 },
        label: { color: textSec, marginBottom: 4 },
        dropdown: { background: isDark ? '#0F1E32' : '#fff', border: `1px solid ${border}` },
    };

    return { isDark, textPri, textSec, border, card, input };
}

export const primaryButton = {
    padding: '10px 20px', borderRadius: 10, border: 'none', cursor: 'pointer', textDecoration: 'none',
    background: 'linear-gradient(135deg,#1565C0,#2196F3)', color: '#fff', fontWeight: 700, fontSize: 14,
    boxShadow: '0 4px 14px rgba(33,150,243,0.3)',
};

const css = `
.cr-page button, .cr-page a[style] { transition: transform .15s ease, box-shadow .15s ease, filter .15s ease; }
.cr-page button:not(:disabled):hover { transform: translateY(-1px); filter: brightness(1.08); }
.cr-row { transition: background .15s ease; }
.cr-row:hover { background: rgba(33,150,243,0.06); }
.cr-pulse { animation: cr-pulse 1.6s ease-out infinite; }
@keyframes cr-pulse { 0% { box-shadow: 0 0 0 0 currentColor; } 100% { box-shadow: 0 0 0 7px transparent; } }
@media (prefers-reduced-motion: reduce) { .cr-pulse { animation: none; } .cr-page * { transition: none !important; } }
`;

/** Wraps a page: shared hover effects, and no movement for people who turn animations off. */
export function Page({ children }) {
    return (
        <MotionConfig reducedMotion="user">
            <style>{css}</style>
            <div className="cr-page">{children}</div>
        </MotionConfig>
    );
}

export function FadeIn({ delay = 0, children, ...props }) {
    return (
        <motion.div initial={{ opacity: 0, y: 14 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.35, delay }} {...props}>
            {children}
        </motion.div>
    );
}

/** Coloured header band with decorative circles. */
export function Banner({ icon, title, subtitle, children }) {
    const circle = (size, right, top) => (
        <motion.div aria-hidden initial={{ scale: 0.6, opacity: 0 }} animate={{ scale: 1, opacity: 1 }} transition={{ duration: 0.8 }}
            style={{ position: 'absolute', width: size, height: size, right, top, borderRadius: '50%', background: 'rgba(255,255,255,0.08)' }} />
    );

    return (
        <FadeIn style={{ position: 'relative', overflow: 'hidden', borderRadius: 16, padding: '22px 26px', marginBottom: 20, background: 'linear-gradient(120deg,#0A1628,#1565C0 60%,#2196F3)', boxShadow: '0 10px 30px rgba(21,101,192,0.25)' }}>
            {circle(180, -40, -70)}
            {circle(110, 120, 40)}
            <Group justify="space-between" style={{ position: 'relative' }}>
                <Group gap="md" wrap="nowrap">
                    <Box style={{ width: 52, height: 52, borderRadius: 14, background: 'rgba(255,255,255,0.14)', display: 'grid', placeItems: 'center', fontSize: 26 }}>{icon}</Box>
                    <div>
                        <Text fw={800} size="xl" style={{ color: '#fff' }}>{title}</Text>
                        <Text size="sm" component="div" style={{ color: 'rgba(255,255,255,0.75)' }}>{subtitle}</Text>
                    </div>
                </Group>
                <Group gap="sm">{children}</Group>
            </Group>
        </FadeIn>
    );
}

export function Section({ title, icon, delay = 0.1, children }) {
    const { card, textPri, border } = useTheme();

    return (
        <FadeIn delay={delay} style={{ ...card, marginBottom: 16, boxShadow: '0 4px 18px rgba(15,23,42,0.06)' }}>
            <Group gap={10} style={{ padding: '14px 20px', borderBottom: `1px solid ${border}` }}>
                <Box style={{ width: 4, height: 20, borderRadius: 2, background: 'linear-gradient(#1565C0,#2196F3)' }} />
                {icon && <Text>{icon}</Text>}
                <Text fw={700} size="sm" style={{ color: textPri }}>{title}</Text>
            </Group>
            <Box style={{ padding: 20 }}>{children}</Box>
        </FadeIn>
    );
}

export function StateBadge({ state }) {
    const { label, color } = STATES[state];
    const urgent = state === 'expired' || state === 'soon';

    return (
        <Box style={{ display: 'inline-flex', alignItems: 'center', gap: 8, padding: '4px 12px', borderRadius: 20, background: `${color}1A`, border: `1px solid ${color}44` }}>
            <Box className={urgent ? 'cr-pulse' : undefined} style={{ width: 8, height: 8, borderRadius: '50%', background: color, color: `${color}99` }} />
            <Text size="xs" fw={700} style={{ color, whiteSpace: 'nowrap' }}>{label}</Text>
        </Box>
    );
}

/** Bar showing how much of the last 90 days before expiry is left. */
export function TimeLeft({ days, state }) {
    if (days === null) return null;
    const left = Math.max(0, Math.min(days, 90)) / 90;

    return (
        <Box style={{ width: 120, height: 5, borderRadius: 3, marginTop: 6, background: `${STATES[state].color}22`, overflow: 'hidden' }}>
            <motion.div initial={{ width: 0 }} animate={{ width: `${days < 0 ? 100 : left * 100}%` }} transition={{ duration: 0.8, delay: 0.3 }}
                style={{ height: '100%', background: STATES[state].color }} />
        </Box>
    );
}

export const emptyPayment = {
    amount: '', currency: 'TZS', paid_date: '', issue_date: '',
    new_expiry_date: '', receipt: null, certificate: null, payment_notes: '',
};

/** Payment + receipt fields. `withExpiry` adds the new expiry date (renewals only). */
export function PaymentFields({ data, setData, errors, withExpiry = false }) {
    const { input } = useTheme();
    const field = (key) => ({ value: data[key] ?? '', onChange: (e) => setData(key, e.target.value), error: errors[key], styles: input });
    const date = (key, label, required = false) => (
        <DatePicker label={label} value={data[key]} onChange={(v) => setData(key, v)} error={errors[key]} required={required} styles={input} />
    );
    const file = (key, label, required = false) => (
        <FileInput label={label} withAsterisk={required} placeholder="PDF or photo, up to 10 MB" accept=".pdf,.jpg,.jpeg,.png" clearable
            value={data[key]} onChange={(v) => setData(key, v)} error={errors[key]} styles={input} />
    );

    return (
        <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
            <NumberInput label="Amount paid" min={0} thousandSeparator="," value={data.amount} onChange={(v) => setData('amount', v)} error={errors.amount} styles={input} />
            <Select label="Currency" data={CURRENCIES} value={data.currency} onChange={(v) => setData('currency', v ?? 'TZS')} styles={input} />
            {date('paid_date', 'Date paid', withExpiry)}
            {date('issue_date', 'Issue date')}
            {withExpiry && date('new_expiry_date', 'New expiry date', true)}
            {file('receipt', 'Official receipt')}
            {file('certificate', 'Certificate', true)}
            <Textarea label="Payment notes" {...field('payment_notes')} />
        </SimpleGrid>
    );
}
