import { Form } from '@inertiajs/react';
import { Button, Card, Field } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Props = {
    settings: {
        name: string;
        tagline: string | null;
        support_email: string | null;
        colors: Record<string, string>;
        currencies: string[];
        default_currency: string;
    };
};

const colorLabels: Record<string, string> = {
    background: 'Main background',
    primary: 'Text and primary buttons',
    accent: 'Small decorative accents',
    campaign: 'Campaign sections',
    surface: 'Product cards and pages',
    contrast: 'Footer and contrast',
};

// The server sets these on a full page load, which saving does not cause.
function applyColors(colors: Record<string, string>) {
    Object.entries(colors).forEach(([name, color]) => document.documentElement.style.setProperty(`--brand-${name}`, color));
}

export default function Settings({ settings }: Props) {
    return (
        <AdminLayout title="Settings">
            <Form action="/admin/settings" method="put" onSuccess={(page) => applyColors((page.props as unknown as Props).settings.colors)} className="space-y-6">
                {({ errors, processing }) => (
                    <>
                        <Card title="Store">
                            <div className="max-w-md space-y-5">
                                <Field label="Store name" name="name" defaultValue={settings.name} required error={errors.name} />
                                <Field label="Tagline" name="tagline" defaultValue={settings.tagline ?? ''} error={errors.tagline} />
                                <Field label="Support email" name="support_email" type="email" defaultValue={settings.support_email ?? ''} error={errors.support_email} />
                                <Field label="Logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" hint="PNG, JPG or WebP, up to 2 MB." error={errors.logo} />
                            </div>
                        </Card>
                        <Card title="Colours">
                            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {Object.entries(colorLabels).map(([key, label]) => (
                                    <Field key={key} label={label} name={`colors[${key}]`} type="color" defaultValue={settings.colors[key]} error={errors[`colors.${key}`]} />
                                ))}
                            </div>
                        </Card>
                        <Card title="Currencies">
                            <div className="max-w-md space-y-5">
                                <Field
                                    label="Store currencies"
                                    name="currencies"
                                    defaultValue={settings.currencies.join(', ')}
                                    required
                                    hint="Three-letter codes, separated by commas."
                                    error={errors.currencies ?? Object.entries(errors).find(([key]) => key.startsWith('currencies.'))?.[1]}
                                />
                                <Field label="Default currency" name="default_currency" defaultValue={settings.default_currency} required error={errors.default_currency} />
                            </div>
                        </Card>
                        <Button disabled={processing}>Save settings</Button>
                    </>
                )}
            </Form>
        </AdminLayout>
    );
}
