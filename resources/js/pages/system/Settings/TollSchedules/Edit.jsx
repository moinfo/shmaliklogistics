import { Head, useForm } from '@inertiajs/react';
import { Text, Stack } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import DashboardLayout from '../../../../layouts/DashboardLayout';
import TollScheduleForm from './TollScheduleForm';

export default function EditTollSchedule({ schedule, currencies }) {
    const { colorScheme } = useMantineColorScheme();
    const isDark = colorScheme === 'dark';
    const textPri = isDark ? '#E2E8F0' : '#1E293B';
    const textSec = isDark ? 'var(--c-text-secondary)' : '#64748B';

    const { data, setData, put, processing, errors } = useForm({
        route_from:    schedule.route_from,
        route_to:      schedule.route_to,
        official_toll: schedule.official_toll,
        currency:      schedule.currency,
        is_active:     schedule.is_active,
        notes:         schedule.notes ?? '',
    });

    const submit = (e) => { e.preventDefault(); put(`/system/settings/toll-schedules/${schedule.id}`); };

    return (
        <DashboardLayout title="Settings · Edit Toll Schedule">
            <Head title={`Edit ${schedule.route_from} → ${schedule.route_to}`} />
            <Stack gap={2} mb="xl">
                <Text fw={800} size="xl" style={{ color: textPri }}>Edit Toll Schedule</Text>
                <Text size="sm" style={{ color: textSec }}>{schedule.route_from} → {schedule.route_to}</Text>
            </Stack>
            <TollScheduleForm
                data={data} setData={setData} errors={errors}
                processing={processing} onSubmit={submit}
                backHref="/system/settings/toll-schedules"
                currencies={currencies}
                submitLabel="Save Changes"
            />
        </DashboardLayout>
    );
}
