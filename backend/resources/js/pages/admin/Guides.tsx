import AdminLayout from '@/layouts/AdminLayout';
import { Head } from '@inertiajs/react';

export default function AdminGuides() {
    return (
        <AdminLayout title="Guides Management">
            <Head title="Guides" />
            <div className="p-6">
                <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Guides Management</h1>
                <p className="text-gray-600 dark:text-gray-300 mt-2">
                    Manage cost guides and service guides for the platform.
                </p>
                <div className="mt-6 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
                    <p className="text-sm text-gray-500 dark:text-gray-400">
                        No cost guides configured yet. Add your first cost guide to get started.
                    </p>
                </div>
            </div>
        </AdminLayout>
    );
}
