import AppLayout from '@/layouts/app';
import type { PageNode } from '@/lib/tree';

export default function Dashboard({ tree = [] }: { tree?: PageNode[] }) {
  return (
    <AppLayout tree={tree}>
      <div className="mx-auto max-w-3xl p-8">
        <h1 className="text-xl font-semibold">Dashboard</h1>
        <p className="mt-4 text-sm text-ink-muted">
          Pilih atau buat halaman dari sidebar.
        </p>
      </div>
    </AppLayout>
  )
}
