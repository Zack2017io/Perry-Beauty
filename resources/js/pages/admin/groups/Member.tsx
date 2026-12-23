import { Form } from '@inertiajs/react';
import DeleteButton from '@/components/DeleteButton';
import { Button, Card, Select } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { applicationStatusLabels, type ApplicationStatus } from '@/lib/applications';

/** The value of a document only says whether there is one. */
type Answer = { label: string; type: 'text'; value: string | null } | { label: string; type: 'file'; value: boolean };
type Props = {
    member: { id: number; name: string; email: string; status: ApplicationStatus; customer_group_id: number; answers: Answer[] };
    groups: { id: number; name: string }[];
};

export default function GroupMember({ member, groups }: Props) {
    const { status } = member;
    const url = `/admin/group-members/${member.id}`;

    return (
        <AdminLayout title={member.name} action={(status === 'applied' || status === 'approved') && <DeleteButton action={url} label={status === 'applied' ? 'Decline' : 'End membership'} />}>
            <div className="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
                <Card title="Application">
                    <a href={`mailto:${member.email}`} className="text-sm break-all underline">
                        {member.email}
                    </a>
                    <dl className="mt-4 space-y-4 text-sm">
                        {member.answers.map((answer, index) => (
                            <div key={index}>
                                <dt className="font-medium">{answer.label}</dt>
                                <dd className="break-words whitespace-pre-line">
                                    {answer.type === 'file' && answer.value ? (
                                        <a href={`${url}/files/${index}`} className="underline">
                                            Download the document
                                        </a>
                                    ) : (
                                        answer.value || 'No answer'
                                    )}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </Card>
                <Card title={applicationStatusLabels[status]}>
                    <Form action={url} method="put" className="space-y-4">
                        {({ errors, processing }) => (
                            <>
                                <Select label="Group" name="customer_group_id" defaultValue={member.customer_group_id} error={errors.customer_group_id}>
                                    {groups.map(({ id, name }) => (
                                        <option key={id} value={id}>
                                            {name}
                                        </option>
                                    ))}
                                </Select>
                                <Button disabled={processing}>{status === 'approved' ? 'Save' : 'Approve'}</Button>
                            </>
                        )}
                    </Form>
                </Card>
            </div>
        </AdminLayout>
    );
}
