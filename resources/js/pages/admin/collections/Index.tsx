import { ButtonLink, RecordLink, Table, Thumbnail } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type CollectionRow = { id: number; name: string; isVisible: boolean; productCount: number; photoUrl: string | null };

export default function CollectionsIndex({ collections }: { collections: CollectionRow[] }) {
    return (
        <AdminLayout title="Collections" action={<ButtonLink href="/admin/collections/create">Add collection</ButtonLink>}>
            {collections.length === 0 ? (
                <p>No collections yet. Use them to group products in the shop.</p>
            ) : (
                <Table headings={['Photo', 'Name', 'Products', 'In the shop']}>
                    {collections.map((collection) => (
                        <tr key={collection.id}>
                            <td>
                                <Thumbnail url={collection.photoUrl} />
                            </td>
                            <td>
                                <RecordLink href={`/admin/collections/${collection.id}/edit`} enabled>
                                    {collection.name}
                                </RecordLink>
                            </td>
                            <td>{collection.productCount}</td>
                            <td>{collection.isVisible ? 'Visible' : 'Hidden'}</td>
                        </tr>
                    ))}
                </Table>
            )}
        </AdminLayout>
    );
}
