import { Form } from '@inertiajs/react';
import { Button, Field } from '@/components/ui';
import AuthLayout from '@/layouts/AuthLayout';

export default function ConfirmPassword() {
    return (
        <AuthLayout title="Confirm it's you">
            <p className="mb-5 text-sm">Enter your password again to continue to your security settings.</p>
            <Form action="/admin/user/confirm-password" method="post" resetOnError className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Field label="Password" name="password" type="password" autoComplete="current-password" required autoFocus error={errors.password} />
                        <Button disabled={processing} className="w-full">
                            Continue
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
