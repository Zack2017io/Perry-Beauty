/** For anything a customer applies for and the store decides on. */
export type ApplicationStatus = 'applied' | 'approved' | 'declined' | 'ended';

export const applicationStatusLabels: Record<ApplicationStatus, string> = { applied: 'Applied', approved: 'Approved', declined: 'Declined', ended: 'Ended' };
