import { Form } from '@inertiajs/react';
import { Button, Field, FormError, TextArea } from '@/components/ui';
import AccountLayout from '@/layouts/AccountLayout';

type Question = { label: string; type: 'text' | 'file'; is_required: boolean };

export default function GroupApplication({ group: { name, slug, questions } }: { group: { name: string; slug: string; questions: Question[] } }) {
    return (
        <AccountLayout title={`Apply to ${name}`}>
            <Form action={`/account/groups/${slug}`} method="post" className="max-w-2xl space-y-5">
                {({ errors, processing }) => (
                    <>
                        {questions.map(({ label, type, is_required }, index) => {
                            const field = { label, name: `answers[${index}]`, required: is_required, error: errors[`answers.${index}`] };

                            return type === 'file' ? (
                                <Field key={index} {...field} type="file" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG or PNG, up to 10 MB." />
                            ) : (
                                <TextArea key={index} {...field} rows={2} />
                            );
                        })}
                        <FormError>{errors.answers}</FormError>
                        <Button disabled={processing}>Send application</Button>
                    </>
                )}
            </Form>
        </AccountLayout>
    );
}
