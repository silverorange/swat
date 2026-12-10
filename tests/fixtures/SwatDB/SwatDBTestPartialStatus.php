<?php

/**
 * Backed enum that is missing the "archived" case of the "product_status"
 * database enum type.
 */
enum SwatDBTestPartialStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
}
