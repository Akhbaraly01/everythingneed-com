import WorkerDirectory from '@/components/building-services/WorkerDirectory';
import { Paintbrush } from 'lucide-react';

const FINISHING_TRADES = ['painter', 'tiler', 'carpenter', 'landscaper'];

/**
 * Interior & exterior finishing vertical: painting, tiling, joinery and
 * landscaping providers.
 */
export default function InteriorExteriorPage() {
    return (
        <WorkerDirectory
            title="Interior & exterior"
            subtitle="Painters, tilers, carpenters and landscapers for finishing work"
            heading="Finishing providers"
            icon={<Paintbrush className="h-6 w-6 text-orange-600" />}
            types={FINISHING_TRADES}
        />
    );
}
