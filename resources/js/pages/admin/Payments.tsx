import { Form } from '@inertiajs/react';
import { Button, Card, Checkbox, Field, FormError } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Props = { isOn: boolean; isOpen: boolean; collectsTax: boolean; problem: string | null; keyHint: string | null };

export default function Payments({ isOn, isOpen, collectsTax, problem, keyHint }: Props) {
    return (
        <AdminLayout title="Payments">
            <div className="space-y-6">
                <Card title={isOpen ? 'Checkout is open' : 'Checkout is closed'}>
                    <p className="text-sm">{problem ?? (isOpen ? 'Customers can order and pay.' : 'Everything is ready. Tick the box below to open it.')}</p>
                    {keyHint?.includes('_test_') && <p className="mt-2 text-sm font-medium">You are using a test key. No real money moves.</p>}
                </Card>
                <Card title="Stripe">
                    <Form action="/admin/payments" method="put" options={{ preserveScroll: true }} resetOnSuccess={['secret_key']} transform={(data) => ({ ...data, is_on: data.is_on === '1', collects_tax: data.collects_tax === '1' })} className="max-w-md space-y-5">
                        {({ errors, processing }) => (
                            <>
                                <Field
                                    label={keyHint ? 'New secret key' : 'Secret key'}
                                    name="secret_key"
                                    type="password"
                                    autoComplete="off"
                                    hint={keyHint ? `Saved: ${keyHint}. Leave empty to keep it.` : 'In Stripe, open Developers, then API keys.'}
                                    error={errors.secret_key}
                                />
                                <Checkbox label="Take orders and payments" name="is_on" value="1" defaultChecked={isOn} />
                                <div>
                                    <Checkbox label="Collect sales tax with Stripe Tax" name="collects_tax" value="1" defaultChecked={collectsTax} />
                                    <p className="text-sm">Added on the payment page, worked out for each address. Stripe charges a fee for this.</p>
                                    <FormError>{errors.collects_tax}</FormError>
                                </div>
                                <Button disabled={processing}>Save</Button>
                            </>
                        )}
                    </Form>
                </Card>
                <Card title="Set in your Stripe account">
                    <ul className="list-disc space-y-2 pl-5 text-sm">
                        <li>Bank account, and how often money is paid out to it</li>
                        <li>Ways to pay, such as cards, Apple Pay, Google Pay, Klarna and Afterpay</li>
                        <li>Sales tax: your address, the type of product you sell, and each state you are registered in. Stripe adds no tax anywhere else.</li>
                        <li>Logo and colours of the payment page</li>
                        <li>Receipts by email</li>
                    </ul>
                </Card>
            </div>
        </AdminLayout>
    );
}
