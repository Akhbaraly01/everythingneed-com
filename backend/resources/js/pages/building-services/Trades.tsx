import WorkerDirectory from '@/components/building-services/WorkerDirectory';
import { Wrench } from 'lucide-react';

/**
 * Building trades vertical: hands-on trades with a server-side trade
 * filter (the workers API supports `type=`).
 */
export default function TradesPage() {
    return (
        <WorkerDirectory
            title="Building trades"
            subtitle="Plumbers, electricians, carpenters, masons, welders and more"
            heading="Trade providers"
            icon={<Wrench className="h-6 w-6 text-orange-600" />}
            tradeFilter
        />
    );
}
