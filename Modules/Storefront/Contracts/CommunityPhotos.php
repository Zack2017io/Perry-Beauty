<?php

namespace Modules\Storefront\Contracts;

/**
 * Customers' own photos for the home page. The Reviews module supplies them.
 */
interface CommunityPhotos
{
    /** @return list<array<string, mixed>> */
    public function latest(int $limit): array;
}
