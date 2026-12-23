import { Form, Link } from '@inertiajs/react';
import { Button, Field } from '@/components/ui';
import AuthLayout from '@/layouts/AuthLayout';

export default function ForgotPassword({ status }: { status: string | null }) {
    return (
        <AuthLayout title="Reset your password" status={status}>
            <Form action="/admin/forgot-password" method="post" className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Field label="Email" name="email" type="email" autoComplete="username" required autoFocus error={errors.email} />
                        <Button disabled={processing} className="w-full">
                            Email me a reset link
                        </Button>
                        <Link href="/admin/login" className="block text-center text-sm underline">
                            Back to sign in
                        </Link>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
