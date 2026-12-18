<?php

namespace App\Enums;

enum GarmentSource: string
{
    case Catalog = 'catalog';
    case Url = 'url';
    case Upload = 'upload';
}
