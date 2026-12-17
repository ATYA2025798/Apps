<?php

return [
    'role' => ['admin' => 'Admin', 'reviewer' => 'Reviewer', 'partner' => 'Partner', 'engineer' => 'Field engineer'],
    'damage_level' => ['total' => 'Total', 'severe' => 'Severe', 'partial' => 'Partial', 'minor' => 'Minor', 'none' => 'None'],
    'assessment_status' => ['draft' => 'Draft', 'submitted' => 'Awaiting review', 'returned' => 'Returned', 'approved' => 'Approved', 'rejected' => 'Rejected'],
    'case_stage' => [
        'surveyed' => 'Surveyed', 'verified' => 'Verified', 'approved' => 'Approved', 'funded' => 'Funded',
        'in_progress' => 'In progress', 'handed_over' => 'Handed over', 'closed' => 'Closed',
    ],
    'partner_type' => ['donor' => 'Donor', 'implementer' => 'Implementer'],
    'building_type' => ['residential' => 'Residential', 'mixed' => 'Mixed use'],
    'boq_unit' => ['m2' => 'm²', 'm3' => 'm³', 'count' => 'pcs', 'lm' => 'lm'],
    'duplicate_reason' => ['distance' => 'Same floor & number within 15 m', 'owner_id' => 'Same owner ID', 'both' => 'Distance and ID'],
    'duplicate_status' => ['open' => 'Open', 'merged' => 'Merged', 'dismissed' => 'Not a duplicate'],
    'appeal_status' => ['open' => 'Open', 'accepted' => 'Accepted', 'rejected' => 'Rejected'],
    'vulnerability' => [
        'elderly' => 'Elderly', 'disability' => 'Disability', 'chronic_illness' => 'Chronic illness', 'female_headed' => 'Female-headed',
        'children_under5' => 'Children under 5', 'pregnant' => 'Pregnant / nursing', 'orphans' => 'Orphans',
    ],
    'damage_element' => [
        'structure' => 'Structure', 'walls' => 'Walls', 'roof' => 'Roof', 'openings' => 'Doors & windows',
        'plumbing' => 'Plumbing', 'electrical' => 'Electrical', 'finishes' => 'Finishes',
    ],
];
