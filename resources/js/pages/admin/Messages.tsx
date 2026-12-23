import { Form } from '@inertiajs/react';
import { Button, Card, TextArea } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Message = { key: string; label: string; text: string };

export default function Messages({ messages }: { messages: Message[] }) {
    return (
        <AdminLayout title="Messages">
            <Card>
                <p className="mb-6 text-sm">
                    What customers read in their emails and on their order page. {'{store}'} becomes your store's name and {'{order}'} the order number. Empty a box to get the original text back.
                </p>
                <Form action="/admin/messages" method="put" options={{ preserveScroll: true }} className="max-w-2xl space-y-5">
                    {({ errors, processing }) => (
                        <>
                            {messages.map(({ key, label, text }) => (
                                <TextArea key={`${key}-${text}`} label={label} name={key} rows={2} defaultValue={text} error={errors[key]} />
                            ))}
                            <Button disabled={processing}>Save messages</Button>
                        </>
                    )}
                </Form>
            </Card>
        </AdminLayout>
    );
}
