<?php

/**
 * Unit (non-backed) enum whose case names match the "product_status"
 * database enum type.
 */
enum SwatDBTestUnitStatus
{
    case draft;
    case published;
    case archived;
}
