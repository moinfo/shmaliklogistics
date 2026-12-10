import { Head, useForm } from '@inertiajs/react';
import { Text, Stack } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import DashboardLayout from '../../../layouts/DashboardLayout';
import BorderLogForm from './BorderLogForm';

export default function CreateBorderLog({ tollSchedules, trips, permits, vehicles, prefillTripId }) {
    const { colorScheme } = useMantineColorScheme();
    const isDark = colorScheme === 'dark';
    const textPri = isDark ? '#E2E8F0' : '#1E293B';
    const textSec = isDark ? 'var(--c-text-secondary)' : '#64748B';

    const prefillTrip = prefillTripId ? trips.find(t => String(t.id) === String(prefillTripId)) : null;

    const { data, setData, post, processing, errors } = useForm({
        trip_id: prefillTrip?.id ?? null,
        permit_id: null,
        toll_schedule_id: null,
        vehicle_plate: prefillTrip?.vehicle_plate ?? '',
        border_name: 'Tunduma / Nakonde',
        officer_name: '',
        arrived_at: '',
        permit_received_at: '',
        official_amount: 0,
        amount_paid: 0,
        currency: 'USD',
        returned_to_border: false,
        return_reason: '',
        delay_days: '',
        notes: '',
    });

    const submit = (e) => { e.preventDefault(); post('/system/border-logs'); };

    return (
        <DashboardLayout title="Border Logs · New">
            <Head title="New Border Log" />
            <Stack gap={2} mb="xl">
                <Text fw={800} size="xl" style={{ color: textPri }}>New Border Log</Text>
                <Text size="sm" style={{ color: textSec }}>Record this crossing — arrival, permit, amount paid vs the official schedule, and any return to wait</Text>
            </Stack>
            <BorderLogForm
                data={data} setData={setData} errors={errors}
                processing={processing} onSubmit={submit}
                backHref="/system/border-logs"
                tollSchedules={tollSchedules} trips={trips} permits={permits} vehicles={vehicles}
                submitLabel="Save Border Log"
            />
        </DashboardLayout>
    );
}
