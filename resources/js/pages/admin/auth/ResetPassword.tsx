import { Form } from '@inertiajs/react';
import { NewPasswordFields } from '@/components/forms';
import { Button, Field } from '@/components/ui';
import AuthLayout from '@/layouts/AuthLayout';

export default function ResetPassword({ token, email }: { token: string; email: string | null }) {
    return (
        <AuthLayout title="Choose a password">
            <Form
                action="/admin/reset-password"
                method="post"
                transform={(data) => ({ ...data, token })}
                resetOnError={['password', 'password_confirmation']}
                className="space-y-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Field label="Email" name="email" type="email" autoComplete="username" required defaultValue={email ?? ''} error={errors.email} />
                        <NewPasswordFields error={errors.password} />
                        <Button disabled={processing} className="w-full">
                            Save password
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
