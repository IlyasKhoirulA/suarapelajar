<?php

namespace App\Enums;

enum GalleryAlbumStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}