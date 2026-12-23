import { Form } from '@inertiajs/react';
import { Button, Field } from '@/components/ui';
import { SignInLayout } from '@/layouts/AccountLayout';

export default function ForgotPassword({ status }: { status: string | null }) {
    return (
        <SignInLayout title="Forgot your password?" status={status}>
            <Form action="/account/forgot-password" method="post" className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Field label="Email" name="email" type="email" autoComplete="email" required hint="We will send you a link to choose a new one." error={errors.email} />
                        <Button disabled={processing}>Send link</Button>
                    </>
                )}
            </Form>
        </SignInLayout>
    );
}
