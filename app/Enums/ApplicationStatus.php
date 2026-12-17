<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case DRAFT = 'draft';

    case GS_SCREENING = 'gs_screening';
    case GS_RETURNED = 'gs_returned';

    case UNIT_REVIEWING = 'unit_review';
    
    case GS_FINAL_REVIEW = 'gs_final_review';
    case ADMITTED = 'admitted';
    case DENIED = 'denied';

    case ENROLLED = 'enrolled';
    case DECLINED = 'declined';
    case DEFER_REQUEST = 'defer_request';
    case DEFERRED = 'deferred';
}