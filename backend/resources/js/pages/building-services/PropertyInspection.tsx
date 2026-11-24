import WorkerDirectory from '@/components/building-services/WorkerDirectory';
import { ClipboardCheck } from 'lucide-react';

const INSPECTION_ROLES = ['inspector', 'architect'];

/**
 * Property inspection vertical: certified inspectors and architects for
 * pre-purchase checks, condition reports and structural assessments.
 */
export default function PropertyInspectionPage() {
    return (
        <WorkerDirectory
            title="Property inspection"
            subtitle="Certified inspectors and architects for condition reports and assessments"
            heading="Inspection providers"
            icon={<ClipboardCheck className="h-6 w-6 text-orange-600" />}
            types={INSPECTION_ROLES}
            emptyHint="No certified inspectors are available right now. Check back soon."
        />
    );
}
