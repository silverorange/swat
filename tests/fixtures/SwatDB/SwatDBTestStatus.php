<?php

/**
 * Backed enum matching the "product_status" database enum type.
 */
enum SwatDBTestStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case ARCHIVED = 'archived';
}
