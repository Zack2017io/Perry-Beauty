import { Form, Link } from '@inertiajs/react';
import { NewPasswordFields } from '@/components/forms';
import { Button, Field } from '@/components/ui';
import { SignInLayout } from '@/layouts/AccountLayout';

export default function Register() {
    return (
        <SignInLayout title="Create an account">
            <Form action="/account/register" method="post" resetOnError={['password', 'password_confirmation']} className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Field label="Name" name="name" autoComplete="name" required error={errors.name} />
                        <Field label="Email" name="email" type="email" autoComplete="email" required error={errors.email} />
                        <NewPasswordFields error={errors.password} />
                        <Button disabled={processing} className="w-full">
                            Create account
                        </Button>
                    </>
                )}
            </Form>
            <p className="text-sm">
                Already have one?{' '}
                <Link href="/account/login" className="underline">
                    Sign in
                </Link>
            </p>
        </SignInLayout>
    );
}
