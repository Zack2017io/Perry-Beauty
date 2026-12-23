import { Form } from '@inertiajs/react';
import { useState } from 'react';
import CurrencyFields from '@/components/CurrencyFields';
import { Button, Card, Checkbox, Field } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Props = {
    settings: {
        name: string;
        tagline: string | null;
        announcement: string | null;
        support_email: string | null;
        colors: Record<string, string>;
        currencies: string[];
        default_currency: string;
        exchange_rates: Record<string, string>;
        automatic_rates: string[];
        rates_updated_at: string | null;
        low_stock_threshold: number;
        minutes_to_pay: number;
        bag_days: number;
        gift_card_months: number | null;
        disabled_modules: string[];
    };
    modules: Record<string, string>;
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

export default function Settings({ settings, modules }: Props) {
    const [disabled, setDisabled] = useState(settings.disabled_modules);
    const toggle = (module: string) => setDisabled(disabled.includes(module) ? disabled.filter((item) => item !== module) : [...disabled, module]);

    return (
        <AdminLayout title="Settings">
            <Form action="/admin/settings" method="put" transform={(data) => ({ ...data, disabled_modules: disabled })} onSuccess={(page) => applyColors((page.props as unknown as Props).settings.colors)} className="space-y-6">
                {({ errors, processing }) => (
                    <>
                        <Card title="Store">
                            <div className="max-w-md space-y-5">
                                <Field label="Store name" name="name" defaultValue={settings.name} required error={errors.name} />
                                <Field label="Tagline" name="tagline" defaultValue={settings.tagline ?? ''} error={errors.tagline} />
                                <Field label="Announcement" name="announcement" defaultValue={settings.announcement ?? ''} hint="Shown above the shop's menu. Leave empty to hide it." error={errors.announcement} />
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
                            <CurrencyFields settings={settings} errors={errors} />
                        </Card>
                        <Card title="Orders">
                            <div className="grid max-w-2xl gap-5 sm:grid-cols-2">
                                <Field label="Minutes to pay" name="minutes_to_pay" type="number" min={31} max={1400} defaultValue={settings.minutes_to_pay} required hint="Items stay reserved this long while someone pays." error={errors.minutes_to_pay} />
                                <Field label="Days to keep a bag" name="bag_days" type="number" min={1} max={365} defaultValue={settings.bag_days} required hint="A bag nobody touches is deleted after this." error={errors.bag_days} />
                                <Field label="Months a gift card works" name="gift_card_months" type="number" min={1} max={1200} defaultValue={settings.gift_card_months ?? ''} hint="Leave empty for no end. US law asks for at least 60, and some states allow no end date. Only for new cards." error={errors.gift_card_months} />
                            </div>
                        </Card>
                        <Card title="Features">
                            {Object.entries(modules).map(([module, label]) => (
                                <Checkbox key={module} label={label} checked={!disabled.includes(module)} onChange={() => toggle(module)} />
                            ))}
                            <p className="mb-5 text-sm">Switching a feature off hides it for everyone. Its data is kept.</p>
                            <div className="max-w-md">
                                <Field
                                    label="Low stock level"
                                    name="low_stock_threshold"
                                    type="number"
                                    min={0}
                                    defaultValue={settings.low_stock_threshold}
                                    required
                                    hint="Warn when a variant has this many or fewer left."
                                    error={errors.low_stock_threshold}
                                />
                            </div>
                        </Card>
                        <Button disabled={processing}>Save settings</Button>
                    </>
                )}
            </Form>
        </AdminLayout>
    );
}
