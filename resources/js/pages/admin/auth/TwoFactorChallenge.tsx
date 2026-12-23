import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Field } from '@/components/ui';
import AuthLayout from '@/layouts/AuthLayout';

export default function TwoFactorChallenge() {
    const [useRecoveryCode, setUseRecoveryCode] = useState(false);

    return (
        <AuthLayout title="Two-factor authentication">
            <Form action="/admin/two-factor-challenge" method="post" resetOnError className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        {useRecoveryCode ? (
                            <Field key="recovery" label="Recovery code" name="recovery_code" autoComplete="off" required autoFocus error={errors.recovery_code} />
                        ) : (
                            <Field
                                key="code"
                                label="Code from your authenticator app"
                                name="code"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                required
                                autoFocus
                                error={errors.code}
                            />
                        )}
                        <Button disabled={processing} className="w-full">
                            Sign in
                        </Button>
                        <button type="button" className="w-full text-center text-sm underline" onClick={() => setUseRecoveryCode(!useRecoveryCode)}>
                            {useRecoveryCode ? 'Use your authenticator app' : 'Use a recovery code'}
                        </button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
