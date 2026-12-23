import MenuForm, { type EditableLink } from '@/components/content/MenuForm';
import { ButtonLink, Card, RecordLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Section = { id: number; heading: string; type: string; position: number; is_visible: boolean };
type Page = { id: number; title: string; slug: string; is_visible: boolean };
type Props = { sections: Section[]; pages: Page[]; links: EditableLink[] };

const visibility = (isVisible: boolean) => (isVisible ? 'Visible' : 'Hidden');

export default function ContentIndex({ sections, pages, links }: Props) {
    return (
        <AdminLayout title="Shop content">
            <div className="space-y-6">
                <Card title="Home page">
                    <p className="mb-4 text-sm">Sections that list products, collections or shades stay hidden until there is something to list.</p>
                    {sections.length > 0 && (
                        <Table headings={['Order', 'Heading', 'Kind', 'In the shop']}>
                            {sections.map((section) => (
                                <tr key={section.id}>
                                    <td>{section.position}</td>
                                    <td>
                                        <RecordLink href={`/admin/content/sections/${section.id}/edit`} enabled>
                                            {section.heading}
                                        </RecordLink>
                                    </td>
                                    <td>{section.type}</td>
                                    <td>{visibility(section.is_visible)}</td>
                                </tr>
                            ))}
                        </Table>
                    )}
                    <p className="mt-4">
                        <ButtonLink href="/admin/content/sections/create">Add section</ButtonLink>
                    </p>
                </Card>
                <Card title="Information pages">
                    <p className="mb-4 text-sm">Such as shipping, returns and privacy. Add each one to a menu below so shoppers can find it.</p>
                    {pages.length > 0 && (
                        <Table headings={['Title', 'Address', 'In the shop']}>
                            {pages.map((page) => (
                                <tr key={page.id}>
                                    <td>
                                        <RecordLink href={`/admin/content/pages/${page.id}/edit`} enabled>
                                            {page.title}
                                        </RecordLink>
                                    </td>
                                    <td>/pages/{page.slug}</td>
                                    <td>{visibility(page.is_visible)}</td>
                                </tr>
                            ))}
                        </Table>
                    )}
                    <p className="mt-4">
                        <ButtonLink href="/admin/content/pages/create">Add page</ButtonLink>
                    </p>
                </Card>
                <Card title="Menus">
                    <MenuForm key={JSON.stringify(links)} links={links} />
                </Card>
            </div>
        </AdminLayout>
    );
}
