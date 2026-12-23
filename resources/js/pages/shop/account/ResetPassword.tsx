import { Form } from '@inertiajs/react';
import { NewPasswordFields } from '@/components/forms';
import { Button, Field } from '@/components/ui';
import { SignInLayout } from '@/layouts/AccountLayout';

export default function ResetPassword({ token, email }: { token: string; email: string }) {
    return (
        <SignInLayout title="Choose a new password">
            <Form action="/account/reset-password" method="post" transform={(data) => ({ ...data, token })} className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Field label="Email" name="email" type="email" autoComplete="email" defaultValue={email} required error={errors.email} />
                        <NewPasswordFields error={errors.password} />
                        <Button disabled={processing}>Save password</Button>
                    </>
                )}
            </Form>
        </SignInLayout>
    );
}
