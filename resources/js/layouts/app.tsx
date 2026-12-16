import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

import { flattenTree, buildTree, type PageNode, type TreeItem } from '@/lib/tree';
import { cn } from '@/lib/utils';
import { show as showPageRoute, store as storePageRoute } from '@/routes/pages';
import { logout as logoutRoute } from '@/routes';

const MIN_WIDTH = 180;
const MAX_WIDTH = 480;
const DEFAULT_WIDTH = 240;

type PageSummary = {
    uuid: string;
    title: string;
    icon: string | null;
};

function PageLink({ item, active, collapsed, onToggle, onCreateChild }: {
    item: TreeItem;
    active: boolean;
    collapsed: boolean;
    onToggle: (uuid: string) => void;
    onCreateChild: (uuid: string) => void;
}) {
    const { page, depth } = item;
    const hasChildren = item.children.length > 0;

    return (
        <div
            className="group flex items-center rounded-md pr-1 text-sm"
            style={{ paddingLeft: depth * 12 }}
        >
            {hasChildren ? (
                <button
                    type="button"
                    aria-label={collapsed ? 'Expand' : 'Collapse'}
                    onClick={() => onToggle(page.uuid)}
                    className="flex h-5 w-5 shrink-0 items-center justify-center rounded text-ink-muted hover:bg-line"
                >
                    <svg viewBox="0 0 12 12" className={cn('h-3 w-3 transition-transform', !collapsed && 'rotate-90')}>
                        <path d="M4 2l4 4-4 4" fill="none" stroke="currentColor" strokeWidth="1.5" />
                    </svg>
                </button>
            ) : (
                <span className="h-5 w-5 shrink-0" />
            )}
            <a
                href={showPageRoute.url({ page: page.uuid })}
                className={cn(
                    'flex min-w-0 flex-1 items-center gap-1.5 rounded px-1.5 py-1 hover:bg-surface-2',
                    active && 'bg-surface-2 font-medium',
                )}
            >
                <span className="shrink-0">{page.icon ?? (page.type === 'database' ? '🗃️' : '📄')}</span>
                <span className="truncate text-ink">{page.title || 'Untitled'}</span>
            </a>
            <button
                type="button"
                aria-label="Add child page"
                onClick={() => onCreateChild(page.uuid)}
                className="hidden h-5 w-5 shrink-0 items-center justify-center rounded text-ink-muted hover:bg-line group-hover:flex"
            >
                +
            </button>
        </div>
    );
}

export default function AppLayout({
    children,
    tree,
}: {
    children: React.ReactNode;
    tree: PageNode[];
}) {
    const page = usePage();
    const auth = usePage().props.auth;
    const currentUuid = (page.props as { page?: PageSummary }).page?.uuid;

    const [open, setOpen] = useState(true);
    const [width, setWidth] = useState(DEFAULT_WIDTH);
    const [collapsedIds, setCollapsedIds] = useState<Set<string>>(new Set());
    const resizing = useRef(false);

    const items = buildTree(tree);
    const visible = flattenTree(items, collapsedIds);

    const toggleCollapse = useCallback((uuid: string) => {
        setCollapsedIds((prev) => {
            const next = new Set(prev);
            if (next.has(uuid)) {
                next.delete(uuid);
            } else {
                next.add(uuid);
            }
            return next;
        });
    }, []);

    useEffect(() => {
        function onMove(event: MouseEvent) {
            if (!resizing.current) {
                return;
            }
            setWidth(Math.min(MAX_WIDTH, Math.max(MIN_WIDTH, event.clientX)));
        }
        function onUp() {
            resizing.current = false;
            document.body.style.cursor = '';
        }
        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
        return () => {
            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onUp);
        };
    }, []);

    function startResize(event: React.MouseEvent) {
        event.preventDefault();
        resizing.current = true;
        document.body.style.cursor = 'col-resize';
    }

    function createPage(parentId?: string) {
        router.post(storePageRoute.url(), parentId ? { parent_id: parentId } : {});
    }

    return (
        <div className="flex h-screen bg-surface text-ink">
            {open ? (
                <aside
                    className="relative flex shrink-0 flex-col border-r border-line bg-surface-2"
                    style={{ width }}
                >
                    <div className="flex items-center justify-between px-2 py-2">
                        <span className="truncate px-1 text-sm font-semibold">{auth.user.name}</span>
                        <button
                            type="button"
                            aria-label="Close sidebar"
                            onClick={() => setOpen(false)}
                            className="rounded p-1 text-ink-muted hover:bg-line"
                        >
                            <svg viewBox="0 0 16 16" className="h-4 w-4">
                                <path d="M3 8h10M8 3l5 5-5 5" fill="none" stroke="currentColor" strokeWidth="1.5" transform="rotate(180 8 8)" />
                            </svg>
                        </button>
                    </div>
                    <div className="flex-1 overflow-y-auto px-2 pb-2">
                        {visible.map((item) => (
                            <PageLink
                                key={item.page.uuid}
                                item={item}
                                active={item.page.uuid === currentUuid}
                                collapsed={collapsedIds.has(item.page.uuid)}
                                onToggle={toggleCollapse}
                                onCreateChild={createPage}
                            />
                        ))}
                    </div>
                    <button
                        type="button"
                        onClick={() => createPage()}
                        className="mx-2 mb-2 rounded-md border border-line px-2 py-1.5 text-left text-sm text-ink-muted hover:bg-surface"
                    >
                        + New page
                    </button>
                    <div
                        onMouseDown={startResize}
                        className="absolute inset-y-0 right-0 w-1 cursor-col-resize hover:bg-accent/30"
                    />
                </aside>
            ) : (
                <button
                    type="button"
                    aria-label="Open sidebar"
                    onClick={() => setOpen(true)}
                    className="flex w-8 shrink-0 items-start justify-center border-r border-line py-2 text-ink-muted hover:bg-surface-2"
                >
                    <svg viewBox="0 0 16 16" className="h-4 w-4">
                        <path d="M3 8h10M8 3l5 5-5 5" fill="none" stroke="currentColor" strokeWidth="1.5" />
                    </svg>
                </button>
            )}
            <main className="min-w-0 flex-1 overflow-y-auto">{children}</main>
            <form onSubmit={(e) => { e.preventDefault(); router.post(logoutRoute.url()); }}>
                <button type="submit" className="sr-only">Log out</button>
            </form>
        </div>
    );
}
