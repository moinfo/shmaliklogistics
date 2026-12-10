import { Head, useForm } from '@inertiajs/react';
import { Text, Stack } from '@mantine/core';
import { useMantineColorScheme } from '@mantine/core';
import DashboardLayout from '../../../../layouts/DashboardLayout';
import TollScheduleForm from './TollScheduleForm';

export default function CreateTollSchedule({ currencies }) {
    const { colorScheme } = useMantineColorScheme();
    const isDark = colorScheme === 'dark';
    const textPri = isDark ? '#E2E8F0' : '#1E293B';
    const textSec = isDark ? 'var(--c-text-secondary)' : '#64748B';

    const { data, setData, post, processing, errors } = useForm({
        route_from: 'Nakonde', route_to: '', official_toll: '', currency: 'USD', is_active: true, notes: '',
    });

    const submit = (e) => { e.preventDefault(); post('/system/settings/toll-schedules'); };

    return (
        <DashboardLayout title="Settings · Add Toll Schedule">
            <Head title="Add Toll Schedule" />
            <Stack gap={2} mb="xl">
                <Text fw={800} size="xl" style={{ color: textPri }}>Add Toll Schedule</Text>
                <Text size="sm" style={{ color: textSec }}>The approved official toll amount for a route — used to flag overcharges</Text>
            </Stack>
            <TollScheduleForm
                data={data} setData={setData} errors={errors}
                processing={processing} onSubmit={submit}
                backHref="/system/settings/toll-schedules"
                currencies={currencies}
                submitLabel="Add Schedule"
            />
        </DashboardLayout>
    );
}
