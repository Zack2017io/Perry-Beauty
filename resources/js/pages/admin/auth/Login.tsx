import { Form, Link } from '@inertiajs/react';
import { Button, Field } from '@/components/ui';
import AuthLayout from '@/layouts/AuthLayout';

export default function Login({ status }: { status: string | null }) {
    return (
        <AuthLayout title="Sign in" status={status}>
            <Form action="/admin/login" method="post" resetOnError={['password']} className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Field label="Email" name="email" type="email" autoComplete="username" required autoFocus error={errors.email} />
                        <Field label="Password" name="password" type="password" autoComplete="current-password" required error={errors.password} />
                        <Button disabled={processing} className="w-full">
                            Sign in
                        </Button>
                        <Link href="/admin/forgot-password" className="block text-center text-sm underline">
                            Forgot password?
                        </Link>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
