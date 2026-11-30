<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Open = 'open';           // sales period
    case Closed = 'closed';       // sales ended, pickup period
    case Completed = 'completed'; // school paid out
}
