import { Form, router } from '@inertiajs/react';
import { Button, Card, Field } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Props = {
    twoFactor: { confirmed: boolean; qrCodeSvg: string | null; secretKey: string | null; recoveryCodes: string[] };
};

// Fortify answers these forms, so the message is added here instead of on the server.
const notify = (message: string) => router.flash('notification', { type: 'success', message });

export default function Security({ twoFactor }: Props) {
    return (
        <AdminLayout title="My security">
            <div className="space-y-6">
                <Card title="Two-factor authentication">{twoFactor.confirmed ? <Enabled codes={twoFactor.recoveryCodes} /> : <Setup {...twoFactor} />}</Card>
                <Card title="Change password">
                    <Form action="/admin/user/password" method="put" onSuccess={() => notify('Password changed.')} resetOnSuccess resetOnError className="max-w-md space-y-5">
                        {({ errors, processing }) => (
                            <>
                                <Field label="Current password" name="current_password" type="password" autoComplete="current-password" required error={errors.current_password} />
                                <Field
                                    label="New password"
                                    name="password"
                                    type="password"
                                    autoComplete="new-password"
                                    required
                                    hint="At least 12 characters, with letters and numbers."
                                    error={errors.password}
                                />
                                <Field label="Repeat new password" name="password_confirmation" type="password" autoComplete="new-password" required />
                                <Button disabled={processing}>Change password</Button>
                            </>
                        )}
                    </Form>
                </Card>
            </div>
        </AdminLayout>
    );
}

function Setup({ qrCodeSvg, secretKey }: Pick<Props['twoFactor'], 'qrCodeSvg' | 'secretKey'>) {
    if (!qrCodeSvg) {
        return (
            <Form action="/admin/user/two-factor-authentication" method="post">
                {({ processing }) => (
                    <>
                        <p className="mb-5 text-sm">Everyone must use an authenticator app, such as Google Authenticator or 1Password, before using the admin.</p>
                        <Button disabled={processing}>Set up</Button>
                    </>
                )}
            </Form>
        );
    }

    return (
        <div className="space-y-5">
            <p className="text-sm">Scan this code with your authenticator app, then enter the six-digit code it shows.</p>
            <div className="w-fit bg-white p-3" role="img" aria-label="QR code for your authenticator app" dangerouslySetInnerHTML={{ __html: qrCodeSvg }} />
            <p className="text-sm">
                Can't scan it? Enter this key instead: <code className="font-semibold break-all">{secretKey}</code>
            </p>
            <Form
                action="/admin/user/confirmed-two-factor-authentication"
                method="post"
                errorBag="confirmTwoFactorAuthentication"
                onSuccess={() => notify('Two-factor authentication is on. Save your recovery codes.')}
                className="max-w-md space-y-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Field label="Six-digit code" name="code" inputMode="numeric" autoComplete="one-time-code" required error={errors.code} />
                        <Button disabled={processing}>Turn on</Button>
                    </>
                )}
            </Form>
        </div>
    );
}

function Enabled({ codes }: { codes: string[] }) {
    return (
        <div className="space-y-5 text-sm">
            <p>Two-factor authentication is on. Save these recovery codes somewhere safe: each one signs you in once if you lose your phone.</p>
            <ul className="grid gap-2 rounded-md bg-background p-4 font-mono sm:grid-cols-2">
                {codes.map((code) => (
                    <li key={code}>{code}</li>
                ))}
            </ul>
            <div className="flex flex-wrap gap-3">
                <Form action="/admin/user/two-factor-recovery-codes" method="post">
                    <Button variant="secondary">Replace recovery codes</Button>
                </Form>
                <Form action="/admin/user/two-factor-authentication" method="delete">
                    <Button variant="secondary">Set up a new phone</Button>
                </Form>
            </div>
        </div>
    );
}
