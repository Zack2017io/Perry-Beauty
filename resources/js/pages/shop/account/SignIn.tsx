import { Form, Link } from '@inertiajs/react';
import { Button, Checkbox, Field } from '@/components/ui';
import { SignInLayout } from '@/layouts/AccountLayout';

export default function SignIn({ status }: { status: string | null }) {
    return (
        <SignInLayout title="Sign in" status={status}>
            <Form action="/account/login" method="post" resetOnError={['password']} className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Field label="Email" name="email" type="email" autoComplete="email" required error={errors.email} />
                        <Field label="Password" name="password" type="password" autoComplete="current-password" required error={errors.password} />
                        <Checkbox label="Keep me signed in" name="remember" value="1" />
                        <Button disabled={processing} className="w-full">
                            Sign in
                        </Button>
                    </>
                )}
            </Form>
            <p className="flex flex-wrap justify-between gap-4 text-sm">
                <Link href="/account/register" className="underline">
                    Create an account
                </Link>
                <Link href="/account/forgot-password" className="underline">
                    Forgot your password?
                </Link>
            </p>
        </SignInLayout>
    );
}
