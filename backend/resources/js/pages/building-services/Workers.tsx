import WorkerDirectory from '@/components/building-services/WorkerDirectory';
import { HardHat } from 'lucide-react';

/**
 * Full building-services provider directory: every approved, available
 * trade in one place. Listings come live from the public workers API.
 */
export default function WorkersPage() {
    return (
        <WorkerDirectory
            title="Building providers"
            subtitle="Vetted masons, electricians, welders and general contractors"
            heading="Available providers"
            icon={<HardHat className="h-6 w-6 text-orange-600" />}
        />
    );
}
