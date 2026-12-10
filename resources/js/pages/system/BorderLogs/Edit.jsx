import { Head, useForm } from '@inertiajs/react';
import { Text, Stack } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import DashboardLayout from '../../../layouts/DashboardLayout';
import BorderLogForm from './BorderLogForm';

export default function EditBorderLog({ log, tollSchedules, trips, permits, vehicles }) {
    const { colorScheme } = useMantineColorScheme();
    const isDark = colorScheme === 'dark';
    const textPri = isDark ? '#E2E8F0' : '#1E293B';
    const textSec = isDark ? 'var(--c-text-secondary)' : '#64748B';

    const { data, setData, put, processing, errors } = useForm({
        trip_id: log.trip_id,
        permit_id: log.permit_id,
        toll_schedule_id: log.toll_schedule_id,
        vehicle_plate: log.vehicle_plate,
        border_name: log.border_name,
        officer_name: log.officer_name ?? '',
        arrived_at: log.arrived_at,
        permit_received_at: log.permit_received_at ?? '',
        official_amount: log.official_amount,
        amount_paid: log.amount_paid,
        currency: log.currency,
        returned_to_border: log.returned_to_border,
        return_reason: log.return_reason ?? '',
        delay_days: log.delay_days ?? '',
        notes: log.notes ?? '',
    });

    const submit = (e) => { e.preventDefault(); put(`/system/border-logs/${log.id}`); };

    return (
        <DashboardLayout title="Border Logs · Edit">
            <Head title={`Edit — ${log.vehicle_plate}`} />
            <Stack gap={2} mb="xl">
                <Text fw={800} size="xl" style={{ color: textPri }}>Edit Border Log</Text>
                <Text size="sm" style={{ color: textSec }}>{log.vehicle_plate} — {log.border_name}</Text>
            </Stack>
            <BorderLogForm
                data={data} setData={setData} errors={errors}
                processing={processing} onSubmit={submit}
                backHref="/system/border-logs"
                tollSchedules={tollSchedules} trips={trips} permits={permits} vehicles={vehicles}
                submitLabel="Save Changes"
            />
        </DashboardLayout>
    );
}
