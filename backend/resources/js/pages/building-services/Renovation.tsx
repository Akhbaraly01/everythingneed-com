import WorkerDirectory from '@/components/building-services/WorkerDirectory';
import { Hammer } from 'lucide-react';

const RENOVATION_TRADES = ['carpenter', 'mason', 'tiler', 'painter', 'general', 'contractor'];

/**
 * Renovation & repair vertical: the trades that take on remodelling,
 * repairs and upgrades rather than new builds.
 */
export default function RenovationPage() {
    return (
        <WorkerDirectory
            title="Renovation & repair"
            subtitle="Carpenters, masons, tilers, painters and contractors for upgrades and repairs"
            heading="Renovation providers"
            icon={<Hammer className="h-6 w-6 text-orange-600" />}
            types={RENOVATION_TRADES}
        />
    );
}
