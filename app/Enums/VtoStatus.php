<?php

namespace App\Enums;

enum VtoStatus: string
{
    case Queued = 'queued';
    case Uploading = 'uploading';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
