import { Form } from '@inertiajs/react';
import { Button } from '@/components/ui';

export default function DeleteButton({ action, label }: { action: string; label: string }) {
    return (
        <Form action={action} method="delete">
            <Button variant="danger">{label}</Button>
        </Form>
    );
}
